<?php

namespace Database\Seeders;

use App\Models\MovimientoStock;
use App\Models\Negocio;
use App\Models\Product;
use App\Models\RetiroCaja;
use App\Models\TurnoCaja;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoVentasHistoricasSeeder extends Seeder
{
    private const SEED_TAG = '[SEED-HIST-V1]';

    public function run(): void
    {
        mt_srand(5242026);

        $configs = [
            'Completos Hugo' => $this->configCompletosHugo(),
            'PokéStore TCG & Coleccionables' => $this->configPokeStore(),
        ];

        foreach ($configs as $negocioName => $config) {
            $negocio = Negocio::where('name', $negocioName)->first();
            if (!$negocio) {
                continue;
            }

            $yaPoblado = TurnoCaja::withoutGlobalScopes()
                ->where('negocio_id', $negocio->id)
                ->where('observaciones', 'like', '%' . self::SEED_TAG . '%')
                ->exists();

            if ($yaPoblado) {
                $this->command?->line("   [{$negocioName}] Historial [SEED-HIST-V1] ya existente, omitiendo.");
                continue;
            }

            $admin = User::where('negocio_id', $negocio->id)->where('role', 'admin')->first();
            if (!$admin) {
                continue;
            }

            $cajeros = User::where('negocio_id', $negocio->id)
                ->where('role', 'cajero')
                ->pluck('id')
                ->all();
            if (empty($cajeros)) {
                $cajeros = [$admin->id];
            }

            $this->seedNegocioHistory($negocio, $admin, $cajeros, $config);
        }
    }

    private function seedNegocioHistory(Negocio $negocio, User $admin, array $cajeros, array $config): void
    {
        $now = now()->timezone(config('app.timezone', 'America/Santiago'));
        $startDate = $now->copy()->subDays(105)->startOfDay();

        DB::transaction(function () use ($negocio, $admin, $cajeros, $config, $now, $startDate) {
            $products = Product::withoutGlobalScopes()
                ->where('negocio_id', $negocio->id)
                ->get()
                ->keyBy('sku');

            if ($products->isEmpty()) {
                return;
            }

            // 1. Reconciliar cualquier desfase Kardex previo a ADR-07
            foreach ($products as $product) {
                $sumKardex = (int) MovimientoStock::where('product_id', $product->id)->sum('diferencia');
                $gap = (int) $product->stock - $sumKardex;
                if ($gap !== 0) {
                    $reconcile = new MovimientoStock();
                    $reconcile->forceFill([
                        'product_id' => $product->id,
                        'user_id' => $admin->id,
                        'cantidad_anterior' => $sumKardex,
                        'cantidad_nueva' => (int) $product->stock,
                        'diferencia' => $gap,
                        'motivo' => 'Conciliación histórica previa a ADR-07 ' . self::SEED_TAG,
                        'created_at' => $startDate->copy()->subMinutes(10),
                        'updated_at' => $startDate->copy()->subMinutes(10),
                    ])->save();
                }
            }

            // 2. Generar plan determinista de días, turnos y ventas en memoria
            $daysPlan = $this->buildDaysPlan($now, $cajeros, $config, $products);

            // Sumar demanda total por SKU
            $totalSoldBySku = [];
            foreach ($products->keys() as $sku) {
                $totalSoldBySku[$sku] = 0;
            }
            foreach ($daysPlan as $day) {
                foreach ($day['sales'] as $sale) {
                    foreach ($sale['items'] as $sku => $qty) {
                        $totalSoldBySku[$sku] = ($totalSoldBySku[$sku] ?? 0) + $qty;
                    }
                }
            }

            // 3. Abastecer stock inicial necesario para cubrir ventas + stock objetivo final
            $runningStock = [];
            foreach ($products as $sku => $product) {
                $sold = $totalSoldBySku[$sku] ?? 0;
                $targetFinal = $config['final_stock'][$sku] ?? max(10, (int) $product->stock);
                $needed = $sold + $targetFinal - (int) $product->stock;

                if ($needed > 0) {
                    $anterior = (int) $product->stock;
                    $nuevo = $anterior + $needed;
                    $product->stock = $nuevo;
                    $product->save();

                    $abastecimiento = new MovimientoStock();
                    $abastecimiento->forceFill([
                        'product_id' => $product->id,
                        'user_id' => $admin->id,
                        'cantidad_anterior' => $anterior,
                        'cantidad_nueva' => $nuevo,
                        'diferencia' => $needed,
                        'motivo' => 'Abastecimiento proveedores ' . self::SEED_TAG,
                        'created_at' => $startDate->copy()->subMinutes(5),
                        'updated_at' => $startDate->copy()->subMinutes(5),
                    ])->save();
                }

                $runningStock[$sku] = (int) $product->stock;
            }

            // 4. Persistir Turnos de Caja, Ventas, Detalles y Kardex
            $totalVentasCreadas = 0;
            $descuadresAplicados = 0;
            $retirosAplicados = 0;
            $motivosRetiro = [
                'Pago proveedor insumos menores',
                'Retiro parcial a caja fuerte',
                'Compra de cambio en efectivo',
                'Gastos operativos menores autorizados',
            ];

            foreach ($daysPlan as $dayIndex => $day) {
                $fondoInicial = $config['fondo_inicial'];
                $turno = new TurnoCaja();
                $turno->forceFill([
                    'negocio_id' => $negocio->id,
                    'user_id' => $day['cajero_id'],
                    'estado' => 'abierto',
                    'monto_inicial' => $fondoInicial,
                    'monto_ventas_efectivo' => 0,
                    'monto_ventas_debito' => 0,
                    'monto_ventas_credito' => 0,
                    'monto_ventas_tarjeta' => 0,
                    'monto_ventas_transferencia' => 0,
                    'total_esperado' => $fondoInicial,
                    'fecha_apertura' => $day['apertura'],
                    'observaciones' => 'Turno histórico ' . self::SEED_TAG,
                    'created_at' => $day['apertura'],
                    'updated_at' => $day['apertura'],
                ])->save();

                $sumEfectivo = 0;
                $sumDebito = 0;
                $sumCredito = 0;
                $sumTransferencia = 0;

                foreach ($day['sales'] as $sale) {
                    $saleTotal = 0;
                    $detallesData = [];

                    foreach ($sale['items'] as $sku => $qty) {
                        $prod = $products->get($sku);
                        if (!$prod) {
                            continue;
                        }
                        $subtotal = (int) $prod->price * $qty;
                        $saleTotal += $subtotal;
                        $detallesData[] = [
                            'product' => $prod,
                            'sku' => $sku,
                            'quantity' => $qty,
                            'price' => (int) $prod->price,
                            'subtotal' => $subtotal,
                        ];
                    }

                    if ($saleTotal <= 0 || empty($detallesData)) {
                        continue;
                    }

                    $neto = (int) round($saleTotal / 1.19);
                    $iva = $saleTotal - $neto;
                    $method = $sale['payment_method'];

                    $amountReceived = null;
                    $change = null;
                    if ($method === 'Efectivo') {
                        $billete = (int) (ceil($saleTotal / 1000) * 1000);
                        if ($billete === $saleTotal && mt_rand(1, 100) <= 35) {
                            $billete += 5000;
                        }
                        $amountReceived = $billete;
                        $change = $amountReceived - $saleTotal;
                        $sumEfectivo += $saleTotal;
                    } elseif ($method === 'Débito') {
                        $sumDebito += $saleTotal;
                    } elseif ($method === 'Crédito') {
                        $sumCredito += $saleTotal;
                    } else {
                        $sumTransferencia += $saleTotal;
                    }

                    $venta = new Venta();
                    $venta->forceFill([
                        'negocio_id' => $negocio->id,
                        'user_id' => $day['cajero_id'],
                        'turno_caja_id' => $turno->id,
                        'total' => $saleTotal,
                        'neto' => $neto,
                        'iva' => $iva,
                        'payment_method' => $method,
                        'amount_received' => $amountReceived,
                        'change' => $change,
                        'created_at' => $sale['timestamp'],
                        'updated_at' => $sale['timestamp'],
                    ])->save();

                    foreach ($detallesData as $d) {
                        $detalle = new VentaDetalle();
                        $detalle->forceFill([
                            'venta_id' => $venta->id,
                            'product_id' => $d['product']->id,
                            'product_name' => $d['product']->name,
                            'quantity' => $d['quantity'],
                            'price' => $d['price'],
                            'subtotal' => $d['subtotal'],
                            'created_at' => $sale['timestamp'],
                            'updated_at' => $sale['timestamp'],
                        ])->save();

                        $anterior = $runningStock[$d['sku']];
                        $nuevo = $anterior - $d['quantity'];
                        $runningStock[$d['sku']] = $nuevo;

                        $mov = new MovimientoStock();
                        $mov->forceFill([
                            'product_id' => $d['product']->id,
                            'user_id' => $day['cajero_id'],
                            'cantidad_anterior' => $anterior,
                            'cantidad_nueva' => $nuevo,
                            'diferencia' => -$d['quantity'],
                            'motivo' => "Venta #{$venta->id}",
                            'created_at' => $sale['timestamp'],
                            'updated_at' => $sale['timestamp'],
                        ])->save();
                    }

                    $totalVentasCreadas++;
                }

                $disponibleGaveta = $fondoInicial + $sumEfectivo;
                $montoRetirosTurno = 0;
                if ($retirosAplicados < 4 && $dayIndex > 20 && $disponibleGaveta >= 15000 && $dayIndex % 18 === 0) {
                    $montoRetiro = 5000;
                    $retiroTimestamp = $day['cierre']->copy()->subMinutes(45);
                    if ($retiroTimestamp->lessThan($day['apertura'])) {
                        $retiroTimestamp = $day['apertura']->copy()->addMinutes(10);
                    }
                    $retiro = new RetiroCaja();
                    $retiro->forceFill([
                        'negocio_id' => $negocio->id,
                        'turno_caja_id' => $turno->id,
                        'user_id' => $day['cajero_id'],
                        'monto' => $montoRetiro,
                        'motivo' => $motivosRetiro[$retirosAplicados % count($motivosRetiro)],
                        'created_at' => $retiroTimestamp,
                        'updated_at' => $retiroTimestamp,
                    ])->save();
                    $montoRetirosTurno = $montoRetiro;
                    $retirosAplicados++;
                }

                $totalEsperado = $disponibleGaveta - $montoRetirosTurno;
                $diferencia = 0;
                if ($dayIndex > 5 && $dayIndex < 70 && $descuadresAplicados < 2 && mt_rand(1, 100) <= 5) {
                    $diferencia = -1000;
                    $descuadresAplicados++;
                }
                $montoDeclarado = max(0, $totalEsperado + $diferencia);

                $turno->forceFill([
                    'estado' => 'cerrado',
                    'monto_ventas_efectivo' => $sumEfectivo,
                    'monto_ventas_debito' => $sumDebito,
                    'monto_ventas_credito' => $sumCredito,
                    'monto_ventas_tarjeta' => $sumDebito + $sumCredito,
                    'monto_ventas_transferencia' => $sumTransferencia,
                    'monto_retiros' => $montoRetirosTurno,
                    'total_esperado' => $totalEsperado,
                    'monto_declarado' => $montoDeclarado,
                    'diferencia' => $diferencia,
                    'lock_version' => 2,
                    'fecha_cierre' => $day['cierre'],
                    'observaciones' => $diferencia === 0
                        ? 'Cierre normal de jornada ' . self::SEED_TAG
                        : 'Diferencia menor en conteo de sencillo ' . self::SEED_TAG,
                    'updated_at' => $day['cierre'],
                ])->save();
            }

            // 5. Persistir stock final exacto en products
            foreach ($products as $sku => $product) {
                $product->stock = $runningStock[$sku];
                $product->save();
            }

            $this->command?->info("      ✓ [{$negocio->name}] {$totalVentasCreadas} ventas históricas sembradas hasta " . $now->format('d/m/Y') . ".");
        });
    }

    private function buildDaysPlan(Carbon $now, array $cajeros, array $config, $products): array
    {
        $days = [];
        $paymentPool = $config['payment_pool'];

        for ($offset = 105; $offset >= 0; $offset--) {
            $date = $now->copy()->subDays($offset)->startOfDay();
            $dow = $date->dayOfWeekIso; // 1 (Lun) .. 7 (Dom)

            // Saltar ~12% de domingos o lunes antiguos, pero mantener continuos los últimos 14 días
            if ($offset > 14 && $dow === 7 && mt_rand(1, 100) <= 55) {
                continue;
            }
            if ($offset > 14 && $dow === 1 && mt_rand(1, 100) <= 15) {
                continue;
            }

            $cajeroId = $cajeros[array_rand($cajeros)];

            if ($offset === 0) {
                // Hoy: asegurar timestamps estrictamente <= $now
                if ($now->hour < 10) {
                    $apertura = $date->copy()->addMinutes(2);
                    $cierre = $now->copy()->subMinute();
                    if ($cierre->lessThanOrEqualTo($apertura)) {
                        $cierre = $apertura->copy()->addMinute();
                    }
                } else {
                    $apertura = $date->copy()->setTime(9, 0);
                    $cierre = $now->copy()->subMinutes(2);
                }
            } else {
                $apertura = $date->copy()->setTime(9, 0);
                $cierre = $date->copy()->setTime(21, 45);
            }

            // Volumen diario realista: picos Jue-Sab, crecimiento gradual en los últimos 30 días
            $baseSales = match ($dow) {
                5, 6 => mt_rand(2, 4),
                4 => mt_rand(2, 3),
                default => mt_rand(1, 2),
            };
            if ($offset <= 6) {
                $baseSales = max($baseSales, 2);
            }

            $sales = [];
            for ($s = 0; $s < $baseSales; $s++) {
                $saleTime = $this->pickSaleTimestamp($date, $apertura, $cierre, $config['peak_hours'], $offset === 0);
                $items = $this->pickSaleItems($offset, $config, $products);
                if (empty($items)) {
                    continue;
                }

                $sales[] = [
                    'timestamp' => $saleTime,
                    'payment_method' => $paymentPool[array_rand($paymentPool)],
                    'items' => $items,
                ];
            }

            usort($sales, fn ($a, $b) => $a['timestamp']->timestamp <=> $b['timestamp']->timestamp);

            if (!empty($sales)) {
                $lastSale = end($sales)['timestamp'];
                if ($lastSale->greaterThan($cierre)) {
                    $cierre = $lastSale->copy()->addMinute();
                }

                $days[] = [
                    'apertura' => $apertura,
                    'cierre' => $cierre,
                    'cajero_id' => $cajeroId,
                    'sales' => $sales,
                ];
            }
        }

        return $days;
    }

    private function pickSaleTimestamp(Carbon $date, Carbon $apertura, Carbon $cierre, array $peakHours, bool $isToday): Carbon
    {
        if ($isToday) {
            $minTs = $apertura->timestamp + 60;
            $maxTs = max($minTs + 60, $cierre->timestamp - 60);
            return Carbon::createFromTimestamp(mt_rand($minTs, $maxTs), $date->timezone);
        }

        if (mt_rand(1, 100) <= 68) {
            $hour = $peakHours[array_rand($peakHours)];
        } else {
            $hour = mt_rand(10, 21);
        }

        return $date->copy()->setTime($hour, mt_rand(0, 59), mt_rand(0, 59));
    }

    private function pickSaleItems(int $offset, array $config, $products): array
    {
        $items = [];

        // En el último mes (offset <= 30), excluir productos estancados (Clase C) para generar alertas reales de capital inmovilizado
        $excludeStagnant = $offset <= 35;

        // 40% probabilidad de combo frecuente (para Análisis de Canasta)
        if (mt_rand(1, 100) <= 42) {
            $combo = $config['combos'][array_rand($config['combos'])];
            foreach ($combo as $sku) {
                if ($products->has($sku)) {
                    $items[$sku] = ($items[$sku] ?? 0) + 1;
                }
            }
            return $items;
        }

        $pool = [];
        foreach ($config['weights'] as $sku => $weight) {
            if ($excludeStagnant && in_array($sku, $config['stagnant_skus'], true)) {
                continue;
            }
            if ($offset <= 21 && in_array($sku, $config['out_of_stock_recent_skus'], true)) {
                continue;
            }
            if ($products->has($sku)) {
                for ($i = 0; $i < $weight; $i++) {
                    $pool[] = $sku;
                }
            }
        }

        if (empty($pool)) {
            return [];
        }

        $lineCount = mt_rand(1, 100) <= 65 ? 1 : 2;
        for ($l = 0; $l < $lineCount; $l++) {
            $sku = $pool[array_rand($pool)];
            $maxQty = $config['max_qty'][$sku] ?? 2;
            $qty = mt_rand(1, $maxQty);
            $items[$sku] = min(4, ($items[$sku] ?? 0) + $qty);
        }

        return $items;
    }

    private function configCompletosHugo(): array
    {
        return [
            'fondo_inicial' => 30000,
            'peak_hours' => [12, 13, 13, 14, 19, 20, 20, 21],
            'payment_pool' => ['Efectivo', 'Efectivo', 'Efectivo', 'Débito', 'Débito', 'Débito', 'Crédito', 'Transferencia'],
            'combos' => [
                ['HUG-004', 'HUG-009'],
                ['HUG-004', 'HUG-009'],
                ['HUG-007', 'HUG-008'],
                ['HUG-005', 'HUG-009'],
            ],
            'weights' => [
                'HUG-004' => 26, // Completo Italiano Gigante (Clase A)
                'HUG-007' => 20, // Churrasco Palta Mayo (Clase A - bajo stock final)
                'HUG-005' => 16, // Completo Dinámico (Clase A)
                'HUG-003' => 14, // Sobre Pokemon (Clase A/B)
                'HUG-008' => 10, // Papas Fritas (Clase B)
                'HUG-009' => 10, // Coca-Cola 350ml (Clase B)
                'HUG-006' => 7,  // As Italiano Vacuno (Clase B)
                'HUG-002' => 2,  // Caja Sobres Pokemon (se agota antes de fin del mes)
                'HUG-001' => 1,  // Figura Pokemon (Clase C estancado)
                'HUG-010' => 1,  // Empanada de Pino (Clase C estancado)
            ],
            'stagnant_skus' => ['HUG-001', 'HUG-010'],
            'out_of_stock_recent_skus' => ['HUG-002'],
            'max_qty' => [
                'HUG-002' => 1,
                'HUG-004' => 3,
                'HUG-009' => 3,
            ],
            'final_stock' => [
                'HUG-001' => 14,
                'HUG-002' => 0,  // Agotado
                'HUG-003' => 45,
                'HUG-004' => 28,
                'HUG-005' => 24,
                'HUG-006' => 18,
                'HUG-007' => 4,  // Quiebre próximo (alta rotación + stock <= 5)
                'HUG-008' => 19,
                'HUG-009' => 42,
                'HUG-010' => 30,
            ],
        ];
    }

    private function configPokeStore(): array
    {
        return [
            'fondo_inicial' => 50000,
            'peak_hours' => [16, 17, 17, 18, 18, 19, 20],
            'payment_pool' => ['Efectivo', 'Efectivo', 'Débito', 'Débito', 'Débito', 'Crédito', 'Crédito', 'Transferencia'],
            'combos' => [
                ['PKM-001', 'PKM-006'],
                ['PKM-001', 'PKM-006'],
                ['PKM-002', 'PKM-005'],
                ['PKM-004', 'PKM-009'],
            ],
            'weights' => [
                'PKM-001' => 28, // Sobre Booster Pack (Clase A)
                'PKM-002' => 14, // Elite Trainer Box (Clase A por alto ticket)
                'PKM-004' => 12, // Lata Charizard ex (Clase A)
                'PKM-006' => 15, // Sleeves Pikachu (Clase B)
                'PKM-003' => 8,  // Baraja Meowscarada (Clase B)
                'PKM-005' => 7,  // Carpeta 9 Bolsillos (Clase B)
                'PKM-007' => 7,  // Mini Tin Paldea (Clase B)
                'PKM-009' => 5,  // Playmat Charizard (Clase B/C)
                'PKM-008' => 4,  // Caja Colección Especial (bajo stock)
                'PKM-010' => 1,  // Figura Mewtwo (Clase C estancado)
            ],
            'stagnant_skus' => ['PKM-010'],
            'out_of_stock_recent_skus' => [],
            'max_qty' => [
                'PKM-001' => 4,
                'PKM-002' => 1,
                'PKM-008' => 1,
            ],
            'final_stock' => [
                'PKM-001' => 65,
                'PKM-002' => 3,  // Alerta reposición Clase A
                'PKM-003' => 11,
                'PKM-004' => 8,
                'PKM-005' => 14,
                'PKM-006' => 38,
                'PKM-007' => 18,
                'PKM-008' => 2,  // Alerta crítica stock <= 5
                'PKM-009' => 10,
                'PKM-010' => 9,
            ],
        ];
    }
}
