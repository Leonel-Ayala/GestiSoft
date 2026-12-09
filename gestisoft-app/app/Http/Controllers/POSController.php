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
        }

        return Inertia::render('POS/Index', [
            'turnoActivo' => $turnoData,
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

            return redirect()->back()->with('success', 'Venta procesada exitosamente.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['checkout' => $e->getMessage()]);
        }
    }
}
