<?php

namespace App\Http\Controllers;

use App\Models\MovimientoStock;
use App\Models\Product;
use App\Models\TurnoCaja;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class POSController extends Controller
{
    public const METODOS_PAGO = ['Efectivo', 'Débito', 'Crédito', 'Transferencia'];
    public function index()
    {
        $turno = TurnoCaja::abierto()
            ->where('user_id', auth()->id())
            ->first();

        $turnoData = null;
        $ultimaBoletaTurno = null;
        if ($turno) {
            $esCajero = auth()->user()->role === 'cajero';
            $turnoData = [
                'id' => $turno->id,
                'monto_inicial' => $turno->monto_inicial,
                'monto_retiros' => (int) ($turno->monto_retiros ?? 0),
                'lock_version' => (int) ($turno->lock_version ?? 1),
                'fecha_apertura' => $turno->fecha_apertura ? $turno->fecha_apertura->format('H:i d/m/Y') : null,
                'ventas_debito' => $turno->monto_ventas_debito,
                'ventas_credito' => $turno->monto_ventas_credito,
                'ventas_tarjeta' => $turno->monto_ventas_tarjeta,
                'ventas_transferencia' => $turno->monto_ventas_transferencia,
                'total_ventas' => (int) $turno->ventas()->sum('total'),
            ];

            // DEF-21 / ADR-04: Omitir efectivo en gaveta y total esperado en props del cajero mientras el turno está abierto
            if (!$esCajero) {
                $turnoData['ventas_efectivo'] = $turno->monto_ventas_efectivo;
                $turnoData['total_esperado'] = $turno->total_esperado;
            }

            $ultimaVenta = Venta::where('turno_caja_id', $turno->id)
                ->where('user_id', auth()->id())
                ->with(['detalles.product' => fn ($q) => $q->withTrashed(), 'user', 'negocio'])
                ->latest('id')
                ->first();

            if ($ultimaVenta) {
                $ultimaBoletaTurno = self::formatBoleta($ultimaVenta);
            }
        }

        return Inertia::render('POS/Index', [
            'turnoActivo' => $turnoData,
            'ultimaBoletaTurno' => $ultimaBoletaTurno,
        ]);
    }

    public function search(Request $request)
    {
        $query = $request->input('q');

        if (!$query) {
            return response()->json([]);
        }

        // Buscar por SKU exacto o coincidencia en nombre.
        // El Trait HasNegocio filtra automáticamente por el negocio del usuario.
        $products = Product::where(function ($q) use ($query) {
                $q->where('sku', $query)
                  ->orWhere('name', 'like', '%' . $query . '%');
            })
            ->limit(10)
            ->get();

        return response()->json($products);
    }

    public function checkout(Request $request)
    {
        // 1. Validar que exista un turno de caja abierto para este cajero en este negocio
        $turnoActivo = TurnoCaja::abierto()
            ->where('user_id', auth()->id())
            ->first();

        if (!$turnoActivo) {
            return back()->withErrors(['checkout' => 'Debe abrir un turno de caja antes de registrar ventas.']);
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|distinct',
            'items.*.quantity' => 'required|integer|min:1',
            'payment_method' => ['required', 'string', Rule::in(self::METODOS_PAGO)],
            'amount_received' => 'nullable|integer|min:0',
        ], [
            'items.*.product_id.distinct' => 'El mismo producto no puede venir repetido en la venta; agrupe las cantidades.',
            'payment_method.in' => 'Medio de pago no válido.',
        ]);

        try {
            DB::beginTransaction();

            // Re-lectura con bloqueo: el turno no puede cerrarse mientras esta venta se registra (DEF-14)
            $turnoActivo = TurnoCaja::whereKey($turnoActivo->id)->lockForUpdate()->first();

            if (!$turnoActivo || $turnoActivo->estado !== 'abierto') {
                throw new \Exception('El turno de caja fue cerrado. Abra un nuevo turno para registrar ventas.');
            }

            $totalCalculado = 0;
            $itemsDetalles = [];

            // 2. Procesar ítems bloqueando filas y calculando precios exclusivamente en servidor
            foreach ($validated['items'] as $item) {
                $product = Product::where('id', $item['product_id'])->lockForUpdate()->first();

                if (!$product) {
                    throw new \Exception("Uno de los productos seleccionados no se encuentra disponible.");
                }

                if ($product->stock < $item['quantity']) {
                    throw new \Exception("Stock insuficiente para el producto: {$product->name}");
                }

                $subtotal = (int) $product->price * (int) $item['quantity'];
                $totalCalculado += $subtotal;

                $itemsDetalles[] = [
                    'product' => $product,
                    'quantity' => (int) $item['quantity'],
                    'price' => (int) $product->price,
                    'subtotal' => $subtotal,
                ];
            }

            // 3. Cálculos tributarios oficiales
            $neto = (int) round($totalCalculado / 1.19);
            $iva = $totalCalculado - $neto;

            // 4. Validación de efectivo y cálculo de vuelto en servidor
            $esEfectivo = $validated['payment_method'] === 'Efectivo';
            $amountReceived = null;
            $change = null;

            if ($esEfectivo) {
                $amountReceived = (int) ($validated['amount_received'] ?? 0);
                if ($amountReceived < $totalCalculado) {
                    throw new \Exception("El monto recibido ($" . number_format($amountReceived, 0, ',', '.') . ") es insuficiente para cubrir el total ($" . number_format($totalCalculado, 0, ',', '.') . ").");
                }
                $change = $amountReceived - $totalCalculado;
            }

            // 5. Crear la venta con importes garantizados por el servidor
            $venta = Venta::create([
                'negocio_id' => auth()->user()->negocio_id,
                'user_id' => auth()->id(),
                'turno_caja_id' => $turnoActivo->id,
                'total' => $totalCalculado,
                'neto' => $neto,
                'iva' => $iva,
                'payment_method' => $validated['payment_method'],
                'amount_received' => $amountReceived,
                'change' => $change,
            ]);

            // 6. Descontar stock, registrar detalles y dejar trazabilidad en el Kardex (ADR-07)
            foreach ($itemsDetalles as $detalle) {
                $prod = $detalle['product'];
                $cantidadAnterior = (int) $prod->stock;
                $cantidadNueva = $cantidadAnterior - $detalle['quantity'];

                $prod->stock = $cantidadNueva;
                $prod->save();

                VentaDetalle::create([
                    'venta_id' => $venta->id,
                    'product_id' => $prod->id,
                    'product_name' => $prod->name,
                    'quantity' => $detalle['quantity'],
                    'price' => $detalle['price'],
                    'subtotal' => $detalle['subtotal'],
                ]);

                MovimientoStock::create([
                    'product_id' => $prod->id,
                    'user_id' => auth()->id(),
                    'cantidad_anterior' => $cantidadAnterior,
                    'cantidad_nueva' => $cantidadNueva,
                    'diferencia' => -$detalle['quantity'],
                    'motivo' => "Venta #{$venta->id}",
                ]);
            }

            // 7. Sincronizar totales del turno activo tras la venta y avanzar versión optimista
            $turnoActivo->sincronizarTotales();
            $turnoActivo->increment('lock_version');

            DB::commit();

            return redirect()->back()->with([
                'success' => 'Venta procesada exitosamente.',
                'ultimaBoleta' => self::formatBoleta($venta),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['checkout' => $e->getMessage()]);
        }
    }

    /**
     * Devuelve el comprobante estructurado de una venta para impresión/reimpresión térmica.
     * Por política de arqueo ciego (ADR-04 / DEF-21), un cajero solo puede consultar la última boleta de su turno activo.
     */
    public function boleta(int $id)
    {
        $venta = Venta::with(['detalles.product' => fn ($q) => $q->withTrashed(), 'user', 'negocio'])
            ->findOrFail($id);

        if (auth()->user()->role === 'cajero') {
            $turnoActivo = TurnoCaja::abierto()
                ->where('user_id', auth()->id())
                ->first();

            $ultimaId = $turnoActivo
                ? Venta::where('turno_caja_id', $turnoActivo->id)
                    ->where('user_id', auth()->id())
                    ->latest('id')
                    ->value('id')
                : null;

            if (!$ultimaId || (int) $venta->id !== (int) $ultimaId) {
                abort(403, 'Por política de arqueo ciego, el cajero solo puede reimprimir la última boleta emitida en su turno activo.');
            }
        }

        return response()->json([
            'boleta' => self::formatBoleta($venta),
        ]);
    }

    /**
     * Formatea una Venta con sus ítems y desglose tributario para vista previa e impresión térmica (58 mm / 80 mm).
     */
    public static function formatBoleta(Venta $venta): array
    {
        $venta->loadMissing([
            'detalles.product' => fn ($q) => $q->withTrashed(),
            'user',
            'negocio',
        ]);

        $fecha = $venta->created_at ?? now();
        $items = $venta->detalles->map(function ($d) {
            return [
                'id' => $d->id,
                'sku' => $d->product?->sku ?? 'S/N',
                'name' => $d->product_name,
                'quantity' => (int) $d->quantity,
                'price' => (int) $d->price,
                'subtotal' => (int) $d->subtotal,
            ];
        })->values()->all();

        $totalArticulos = array_reduce($items, fn (int $carry, array $item) => $carry + $item['quantity'], 0);

        return [
            'id' => $venta->id,
            'folio' => str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT),
            'codigo_verificacion' => 'GS-'
                . str_pad((string) $venta->negocio_id, 2, '0', STR_PAD_LEFT)
                . '-'
                . str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT),
            'negocio_nombre' => $venta->negocio?->name ?? 'GestiSoft',
            'turno_caja_id' => (int) $venta->turno_caja_id,
            'cajero' => $venta->user?->name ?? 'Cajero',
            'fecha' => $fecha->format('d/m/Y'),
            'hora' => $fecha->format('H:i:s'),
            'fecha_hora' => $fecha->format('d/m/Y H:i:s'),
            'payment_method' => $venta->payment_method,
            'neto' => (int) $venta->neto,
            'iva' => (int) $venta->iva,
            'total' => (int) $venta->total,
            'amount_received' => $venta->amount_received !== null ? (int) $venta->amount_received : null,
            'change' => $venta->change !== null ? (int) $venta->change : null,
            'total_articulos' => $totalArticulos,
            'items' => $items,
        ];
    }
}
