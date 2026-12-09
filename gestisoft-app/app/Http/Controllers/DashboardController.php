<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\TurnoCaja;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /**
     * Panel estadístico y de analítica comercial para el administrador del negocio (PBI-05).
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Protección RBAC: el cajero opera exclusivamente en POS
        if ($user->role === 'cajero') {
            return redirect()->route('pos.index');
        }

        $validated = $request->validate([
            'periodo' => ['nullable', 'string', Rule::in(['7d', 'mes', '30d', '90d', 'personalizado'])],
            'fecha_inicio' => ['nullable', 'date', 'required_if:periodo,personalizado'],
            'fecha_fin' => ['nullable', 'date', 'required_if:periodo,personalizado', 'after_or_equal:fecha_inicio'],
        ], [
            'fecha_inicio.required_if' => 'Debe seleccionar la fecha de inicio para el rango personalizado.',
            'fecha_fin.required_if' => 'Debe seleccionar la fecha de término para el rango personalizado.',
            'fecha_fin.after_or_equal' => 'La fecha de término debe ser igual o posterior a la fecha de inicio.',
        ]);

        $tz = config('app.timezone', 'America/Santiago');
        $now = now()->timezone($tz);
        $negocioId = $user->negocio_id;
        $negocio = $user->negocio;

        [$periodo, $inicio, $fin, $etiquetaPeriodo] = $this->resolvePeriod($validated, $now, $tz);
        $diasPeriodo = max(1, (int) $inicio->copy()->startOfDay()->diffInDays($fin->copy()->startOfDay()) + 1);

        $prevFin = $inicio->copy()->subSecond();
        $prevInicio = $inicio->copy()->subDays($diasPeriodo)->startOfDay();

        // 1. Ventas del periodo y del periodo anterior equivalente
        $ventasPeriodo = Venta::where('negocio_id', $negocioId)
            ->whereBetween('created_at', [$inicio, $fin])
            ->get(['id', 'total', 'neto', 'iva', 'payment_method', 'created_at']);

        $cantidadVentas = $ventasPeriodo->count();
        $tieneDatos = $cantidadVentas > 0;
        $tieneDatosHistoricos = $tieneDatos
            ? true
            : Venta::where('negocio_id', $negocioId)->exists();

        $ingresosPeriodo = (int) $ventasPeriodo->sum('total');
        $netoPeriodo = (int) $ventasPeriodo->sum('neto');
        $ivaPeriodo = (int) $ventasPeriodo->sum('iva');
        $ticketPromedio = $cantidadVentas > 0 ? (int) round($ingresosPeriodo / $cantidadVentas) : 0;

        $ventasPrev = Venta::where('negocio_id', $negocioId)
            ->whereBetween('created_at', [$prevInicio, $prevFin])
            ->get(['total']);
        $prevIngresos = (int) $ventasPrev->sum('total');
        $prevCantidad = $ventasPrev->count();
        $prevTicket = $prevCantidad > 0 ? (int) round($prevIngresos / $prevCantidad) : 0;

        // Pulso fijo de Últimos 7 Días (RF-12)
        $inicio7d = $now->copy()->subDays(6)->startOfDay();
        $fin7d = $now->copy()->endOfDay();
        $ventas7d = Venta::where('negocio_id', $negocioId)
            ->whereBetween('created_at', [$inicio7d, $fin7d])
            ->get(['total']);
        $ingresos7d = (int) $ventas7d->sum('total');
        $cantidad7d = $ventas7d->count();

        $prev7d = (int) Venta::where('negocio_id', $negocioId)
            ->whereBetween('created_at', [$inicio7d->copy()->subDays(7), $inicio7d->copy()->subSecond()])
            ->sum('total');

        // 2. Agregación por producto en el periodo (sin JOIN a products para conservar SoftDeletes / ADR-05)
        $detallesAgg = VentaDetalle::query()
            ->join('ventas', 'venta_detalles.venta_id', '=', 'ventas.id')
            ->where('ventas.negocio_id', $negocioId)
            ->whereBetween('ventas.created_at', [$inicio, $fin])
            ->groupBy('venta_detalles.product_id')
            ->selectRaw('venta_detalles.product_id as product_id, MAX(venta_detalles.product_name) as nombre, SUM(venta_detalles.quantity) as unidades_vendidas, SUM(venta_detalles.subtotal) as ingresos_totales')
            ->get();

        $unidadesVendidas = (int) $detallesAgg->sum('unidades_vendidas');
        $promedioItemsBoleta = $cantidadVentas > 0 ? round($unidadesVendidas / $cantidadVentas, 1) : 0.0;

        $mapTop = fn ($row) => [
            'product_id' => (int) $row->product_id,
            'nombre' => $row->nombre,
            'unidades_vendidas' => (int) $row->unidades_vendidas,
            'ingresos_totales' => (int) $row->ingresos_totales,
            'porcentaje_ingresos' => $ingresosPeriodo > 0
                ? round(((int) $row->ingresos_totales / $ingresosPeriodo) * 100, 1)
                : 0.0,
        ];

        $topProductos = $detallesAgg
            ->sortBy([
                ['unidades_vendidas', 'desc'],
                ['ingresos_totales', 'desc'],
            ])
            ->take(5)
            ->values()
            ->map($mapTop)
            ->all();

        $topProductosIngresos = $detallesAgg
            ->sortBy([
                ['ingresos_totales', 'desc'],
                ['unidades_vendidas', 'desc'],
            ])
            ->take(5)
            ->values()
            ->map($mapTop)
            ->all();

        // 3. Serie diaria + media móvil 7d real (con ventana previa de 6 días) + mejor día
        [$ventasPorDia, $mejorDia] = $this->buildDailySeries($negocioId, $ventasPeriodo, $inicio, $fin, $tz);

        // 4. Desglose por medios de pago
        $desglosePagos = $this->buildPaymentBreakdown($ventasPeriodo, $ingresosPeriodo);

        // 5. Salud de inventario, Análisis ABC y Pronóstico 15 días (HU-06)
        $productosCatalogo = Product::where('negocio_id', $negocioId)
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'price', 'stock']);

        $unidades30dPorProducto = VentaDetalle::query()
            ->join('ventas', 'venta_detalles.venta_id', '=', 'ventas.id')
            ->where('ventas.negocio_id', $negocioId)
            ->whereBetween('ventas.created_at', [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()])
            ->groupBy('venta_detalles.product_id')
            ->selectRaw('venta_detalles.product_id as product_id, SUM(venta_detalles.quantity) as unidades_30d')
            ->pluck('unidades_30d', 'product_id');

        $analisisAbc = $this->buildAbcAndForecast($productosCatalogo, $detallesAgg, $unidades30dPorProducto);

        // 6. Combos frecuentes en la misma boleta (Market Basket)
        $combosFrecuentes = $this->buildFrequentCombos($negocioId, $inicio, $fin, $cantidadVentas);

        // 7. Patrones horarios (horas punta y días de la semana)
        $patronesHorarios = $this->buildTimePatterns($ventasPeriodo, $tz);

        // 8. Salud de cajas en el periodo
        $turnosCerrados = TurnoCaja::where('negocio_id', $negocioId)
            ->where('estado', 'cerrado')
            ->whereBetween('fecha_apertura', [$inicio, $fin])
            ->get(['diferencia']);
        $totalTurnosCerrados = $turnosCerrados->count();
        $turnosCuadrados = $turnosCerrados->where('diferencia', 0)->count();

        return Inertia::render('Dashboard', [
            'negocio' => [
                'id' => $negocio?->id,
                'nombre' => $negocio?->name ?? 'Mi Negocio',
            ],
            'filtros' => [
                'periodo' => $periodo,
                'fecha_inicio' => $inicio->toDateString(),
                'fecha_fin' => $fin->toDateString(),
                'etiqueta_periodo' => $etiquetaPeriodo,
                'etiqueta_periodo_anterior' => $prevInicio->format('d/m') . '–' . $prevFin->format('d/m'),
                'etiqueta_7d_previos' => $inicio7d->copy()->subDays(7)->format('d/m') . '–' . $inicio7d->copy()->subDay()->format('d/m'),
                'dias_periodo' => $diasPeriodo,
            ],
            'tiene_datos' => $tieneDatos,
            'tiene_datos_historicos' => $tieneDatosHistoricos,
            'kpis' => [
                'ingresos_periodo' => $ingresosPeriodo,
                'neto_periodo' => $netoPeriodo,
                'iva_periodo' => $ivaPeriodo,
                'cantidad_ventas' => $cantidadVentas,
                'ticket_promedio' => $ticketPromedio,
                'unidades_vendidas' => $unidadesVendidas,
                'promedio_items_boleta' => $promedioItemsBoleta,
                'variacion_ingresos_pct' => $this->computePctChange($ingresosPeriodo, $prevIngresos),
                'variacion_ventas_pct' => $this->computePctChange($cantidadVentas, $prevCantidad),
                'variacion_ticket_pct' => $this->computePctChange($ticketPromedio, $prevTicket),
                'ingresos_ultimos_7_dias' => $ingresos7d,
                'ventas_ultimos_7_dias' => $cantidad7d,
                'variacion_7d_pct' => $this->computePctChange($ingresos7d, $prev7d),
                'productos_activos' => $productosCatalogo->count(),
                'productos_bajo_stock' => $productosCatalogo->filter(fn ($p) => $p->stock > 0 && $p->stock <= 5)->count(),
                'productos_agotados' => $productosCatalogo->filter(fn ($p) => $p->stock === 0)->count(),
                'salud_cajas' => [
                    'turnos_cerrados' => $totalTurnosCerrados,
                    'turnos_cuadrados' => $turnosCuadrados,
                    'tasa_cuadratura_pct' => $totalTurnosCerrados > 0
                        ? round(($turnosCuadrados / $totalTurnosCerrados) * 100, 1)
                        : 100.0,
                    'diferencia_neta' => (int) $turnosCerrados->sum('diferencia'),
                ],
            ],
            'ventas_por_dia' => $ventasPorDia,
            'mejor_dia' => $mejorDia,
            'top_productos' => $topProductos,
            'top_productos_ingresos' => $topProductosIngresos,
            'desglose_pagos' => $desglosePagos,
            'analisis_abc' => $analisisAbc,
            'combos_frecuentes' => $combosFrecuentes,
            'patrones_horarios' => $patronesHorarios,
        ]);
    }

    private function resolvePeriod(array $validated, Carbon $now, string $tz): array
    {
        $periodo = $validated['periodo'] ?? null;
        if (!$periodo && !empty($validated['fecha_inicio']) && !empty($validated['fecha_fin'])) {
            $periodo = 'personalizado';
        }
        $periodo = $periodo ?: 'mes';

        $meses = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        return match ($periodo) {
            '7d' => [
                '7d',
                $now->copy()->subDays(6)->startOfDay(),
                $now->copy()->endOfDay(),
                'Últimos 7 días',
            ],
            '30d' => [
                '30d',
                $now->copy()->subDays(29)->startOfDay(),
                $now->copy()->endOfDay(),
                'Últimos 30 días',
            ],
            '90d' => [
                '90d',
                $now->copy()->subDays(89)->startOfDay(),
                $now->copy()->endOfDay(),
                'Últimos 90 días',
            ],
            'personalizado' => [
                'personalizado',
                Carbon::parse($validated['fecha_inicio'], $tz)->startOfDay(),
                Carbon::parse($validated['fecha_fin'], $tz)->endOfDay(),
                Carbon::parse($validated['fecha_inicio'], $tz)->format('d/m/Y')
                    . ' – '
                    . Carbon::parse($validated['fecha_fin'], $tz)->format('d/m/Y'),
            ],
            default => [
                'mes',
                $now->copy()->startOfMonth()->startOfDay(),
                $now->copy()->endOfDay(),
                ($meses[(int) $now->month] ?? '') . ' ' . $now->year,
            ],
        };
    }

    private function buildDailySeries(int $negocioId, Collection $ventas, Carbon $inicio, Carbon $fin, string $tz): array
    {
        $porFecha = [];
        foreach ($ventas as $v) {
            $fecha = $v->created_at->copy()->timezone($tz)->toDateString();
            if (!isset($porFecha[$fecha])) {
                $porFecha[$fecha] = ['total' => 0, 'cantidad' => 0];
            }
            $porFecha[$fecha]['total'] += (int) $v->total;
            $porFecha[$fecha]['cantidad']++;
        }

        // Cargar los 6 días previos al inicio del periodo para que la media móvil de 7 días sea exacta desde el día 1
        $lookbackInicio = $inicio->copy()->subDays(6)->startOfDay();
        $lookbackFin = $inicio->copy()->subSecond();
        $ventasPrevias = Venta::where('negocio_id', $negocioId)
            ->whereBetween('created_at', [$lookbackInicio, $lookbackFin])
            ->get(['total', 'created_at']);

        foreach ($ventasPrevias as $vp) {
            $fecha = $vp->created_at->copy()->timezone($tz)->toDateString();
            if (!isset($porFecha[$fecha])) {
                $porFecha[$fecha] = ['total' => 0, 'cantidad' => 0];
            }
            $porFecha[$fecha]['total'] += (int) $vp->total;
        }

        $primeraVenta = Venta::where('negocio_id', $negocioId)->min('created_at');
        $primerDiaNegocio = $primeraVenta
            ? Carbon::parse($primeraVenta)->timezone($tz)->startOfDay()
            : $inicio->copy()->startOfDay();

        $serie = [];
        $cursor = $inicio->copy()->startOfDay();
        $limite = $fin->copy()->startOfDay();
        $mejorDia = null;

        while ($cursor->lessThanOrEqualTo($limite)) {
            $fechaKey = $cursor->toDateString();
            $total = $porFecha[$fechaKey]['total'] ?? 0;
            $cantidad = $porFecha[$fechaKey]['cantidad'] ?? 0;

            $ventanaInicio = $cursor->copy()->subDays(6);
            if ($ventanaInicio->lessThan($primerDiaNegocio)) {
                $ventanaInicio = $primerDiaNegocio->copy();
            }
            $diasVentana = max(1, (int) $ventanaInicio->diffInDays($cursor) + 1);
            $sumaVentana = 0;
            for ($d = 0; $d < $diasVentana; $d++) {
                $k = $cursor->copy()->subDays($d)->toDateString();
                $sumaVentana += $porFecha[$k]['total'] ?? 0;
            }

            $item = [
                'fecha' => $fechaKey,
                'etiqueta' => $cursor->format('d/m'),
                'total' => $total,
                'cantidad' => $cantidad,
                'media_movil' => (int) round($sumaVentana / $diasVentana),
            ];

            if ($total > 0 && ($mejorDia === null || $total > $mejorDia['total'])) {
                $mejorDia = [
                    'fecha' => $fechaKey,
                    'etiqueta' => $cursor->format('d/m/Y'),
                    'total' => $total,
                    'cantidad' => $cantidad,
                ];
            }

            $serie[] = $item;
            $cursor->addDay();
        }

        return [$serie, $mejorDia];
    }

    private function buildPaymentBreakdown(Collection $ventas, int $ingresosPeriodo): array
    {
        $grupos = [
            'Efectivo' => ['total' => 0, 'cantidad' => 0],
            'Débito' => ['total' => 0, 'cantidad' => 0],
            'Crédito' => ['total' => 0, 'cantidad' => 0],
            'Transferencia' => ['total' => 0, 'cantidad' => 0],
        ];

        foreach ($ventas as $v) {
            $metodo = $this->normalizePaymentMethod($v->payment_method);
            if (!isset($grupos[$metodo])) {
                $grupos[$metodo] = ['total' => 0, 'cantidad' => 0];
            }
            $grupos[$metodo]['total'] += (int) $v->total;
            $grupos[$metodo]['cantidad']++;
        }

        $resultado = [];
        foreach ($grupos as $metodo => $datos) {
            $resultado[] = [
                'metodo' => $metodo,
                'total' => $datos['total'],
                'cantidad' => $datos['cantidad'],
                'porcentaje' => $ingresosPeriodo > 0
                    ? round(($datos['total'] / $ingresosPeriodo) * 100, 1)
                    : 0.0,
            ];
        }

        return $resultado;
    }

    private function buildAbcAndForecast(Collection $productos, Collection $detallesAgg, Collection $unidades30dPorProducto): array
    {
        $statsPorProducto = $detallesAgg->keyBy('product_id');

        $filas = $productos->map(function ($prod) use ($statsPorProducto, $unidades30dPorProducto) {
            $stat = $statsPorProducto->get($prod->id);
            $ingresos = $stat ? (int) $stat->ingresos_totales : 0;
            $unidades = $stat ? (int) $stat->unidades_vendidas : 0;
            $unidades30d = (int) ($unidades30dPorProducto->get($prod->id) ?? 0);
            $velocidadDiaria = round($unidades30d / 30, 2);
            $stock = (int) $prod->stock;

            $diasRestantes = null;
            if ($stock === 0) {
                $diasRestantes = 0;
            } elseif ($velocidadDiaria > 0) {
                $diasRestantes = (int) floor($stock / $velocidadDiaria);
            }

            $sugerenciaCompra = $velocidadDiaria > 0
                ? (int) max(0, ceil($velocidadDiaria * 15) - $stock)
                : 0;

            return [
                'id' => (int) $prod->id,
                'sku' => $prod->sku,
                'nombre' => $prod->name,
                'precio' => (int) $prod->price,
                'stock' => $stock,
                'unidades_periodo' => $unidades,
                'ingresos_periodo' => $ingresos,
                'unidades_30d' => $unidades30d,
                'velocidad_diaria_30d' => $velocidadDiaria,
                'dias_restantes' => $diasRestantes,
                'sugerencia_compra_15d' => $sugerenciaCompra,
                'capital_bodega' => $stock * (int) $prod->price,
            ];
        })->sortBy([
            ['ingresos_periodo', 'desc'],
            ['unidades_periodo', 'desc'],
            ['capital_bodega', 'desc'],
        ])->values();

        $totalIngresosCatalogo = (int) $filas->sum('ingresos_periodo');
        $acumulado = 0;

        $resumen = [
            'clase_a' => ['cantidad' => 0, 'ingresos' => 0, 'porcentaje' => 0.0],
            'clase_b' => ['cantidad' => 0, 'ingresos' => 0, 'porcentaje' => 0.0],
            'clase_c' => ['cantidad' => 0, 'ingresos' => 0, 'porcentaje' => 0.0, 'capital_inmovilizado' => 0],
        ];

        $productosAbc = $filas->map(function ($fila) use ($totalIngresosCatalogo, &$acumulado, &$resumen) {
            if ($fila['ingresos_periodo'] <= 0 || $totalIngresosCatalogo <= 0) {
                $clase = 'C';
            } else {
                $pctAntes = ($acumulado / $totalIngresosCatalogo) * 100;
                $clase = $pctAntes < 80.0 ? 'A' : ($pctAntes < 95.0 ? 'B' : 'C');
            }

            $acumulado += $fila['ingresos_periodo'];
            $pctIngresos = $totalIngresosCatalogo > 0
                ? round(($fila['ingresos_periodo'] / $totalIngresosCatalogo) * 100, 1)
                : 0.0;
            $pctAcumulado = $totalIngresosCatalogo > 0
                ? round(($acumulado / $totalIngresosCatalogo) * 100, 1)
                : 0.0;

            $estadoStock = 'optimo';
            if ($fila['stock'] === 0) {
                $estadoStock = 'agotado';
            } elseif ($fila['stock'] <= 5 || ($fila['dias_restantes'] !== null && $fila['dias_restantes'] <= 7)) {
                $estadoStock = 'critico';
            } elseif ($clase === 'C' && $fila['unidades_30d'] === 0 && $fila['stock'] > 0) {
                $estadoStock = 'estancado';
            }

            $key = 'clase_' . strtolower($clase);
            $resumen[$key]['cantidad']++;
            $resumen[$key]['ingresos'] += $fila['ingresos_periodo'];
            if ($clase === 'C' && $fila['unidades_30d'] === 0) {
                $resumen['clase_c']['capital_inmovilizado'] += $fila['capital_bodega'];
            }

            $fila['clase'] = $clase;
            $fila['porcentaje_ingresos'] = $pctIngresos;
            $fila['porcentaje_acumulado'] = $pctAcumulado;
            $fila['estado_stock'] = $estadoStock;

            return $fila;
        })->all();

        foreach (['clase_a', 'clase_b', 'clase_c'] as $key) {
            $resumen[$key]['porcentaje'] = $totalIngresosCatalogo > 0
                ? round(($resumen[$key]['ingresos'] / $totalIngresosCatalogo) * 100, 1)
                : 0.0;
        }

        return [
            'resumen' => $resumen,
            'productos' => $productosAbc,
        ];
    }

    private function buildFrequentCombos(int $negocioId, Carbon $inicio, Carbon $fin, int $totalBoletas): array
    {
        if ($totalBoletas === 0) {
            return [];
        }

        $lineas = VentaDetalle::query()
            ->join('ventas', 'venta_detalles.venta_id', '=', 'ventas.id')
            ->where('ventas.negocio_id', $negocioId)
            ->whereBetween('ventas.created_at', [$inicio, $fin])
            ->get(['venta_detalles.venta_id', 'venta_detalles.product_id', 'venta_detalles.product_name']);

        $porVenta = [];
        $nombres = [];
        foreach ($lineas as $linea) {
            $pid = (int) $linea->product_id;
            $nombres[$pid] = $linea->product_name;
            $porVenta[(int) $linea->venta_id][$pid] = $pid;
        }

        $pares = [];
        foreach ($porVenta as $pidsMap) {
            if (count($pidsMap) < 2) {
                continue;
            }
            $pids = array_values($pidsMap);
            sort($pids);
            $n = count($pids);
            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    $key = $pids[$i] . '|' . $pids[$j];
                    if (!isset($pares[$key])) {
                        $pares[$key] = [
                            'id_a' => $pids[$i],
                            'id_b' => $pids[$j],
                            'frecuencia' => 0,
                        ];
                    }
                    $pares[$key]['frecuencia']++;
                }
            }
        }

        if (empty($pares)) {
            return [];
        }

        usort($pares, fn ($a, $b) => $b['frecuencia'] <=> $a['frecuencia']);

        return array_map(function ($par) use ($nombres, $totalBoletas) {
            return [
                'producto_a' => $nombres[$par['id_a']] ?? 'Producto #' . $par['id_a'],
                'producto_b' => $nombres[$par['id_b']] ?? 'Producto #' . $par['id_b'],
                'frecuencia' => $par['frecuencia'],
                'porcentaje_boletas' => round(($par['frecuencia'] / $totalBoletas) * 100, 1),
            ];
        }, array_slice($pares, 0, 3));
    }

    private function buildTimePatterns(Collection $ventas, string $tz): array
    {
        $horas = [];
        for ($h = 0; $h <= 23; $h++) {
            $horas[$h] = ['total' => 0, 'cantidad' => 0];
        }

        $dias = [
            1 => ['dia' => 'Lun', 'nombre' => 'Lunes', 'total' => 0, 'cantidad' => 0],
            2 => ['dia' => 'Mar', 'nombre' => 'Martes', 'total' => 0, 'cantidad' => 0],
            3 => ['dia' => 'Mié', 'nombre' => 'Miércoles', 'total' => 0, 'cantidad' => 0],
            4 => ['dia' => 'Jue', 'nombre' => 'Jueves', 'total' => 0, 'cantidad' => 0],
            5 => ['dia' => 'Vie', 'nombre' => 'Viernes', 'total' => 0, 'cantidad' => 0],
            6 => ['dia' => 'Sáb', 'nombre' => 'Sábado', 'total' => 0, 'cantidad' => 0],
            7 => ['dia' => 'Dom', 'nombre' => 'Domingo', 'total' => 0, 'cantidad' => 0],
        ];

        foreach ($ventas as $v) {
            $local = $v->created_at->copy()->timezone($tz);
            $h = (int) $local->hour;
            $dow = (int) $local->dayOfWeekIso;

            $horas[$h]['total'] += (int) $v->total;
            $horas[$h]['cantidad']++;

            $dias[$dow]['total'] += (int) $v->total;
            $dias[$dow]['cantidad']++;
        }

        $porHora = [];
        $horaPunta = null;
        for ($h = 0; $h <= 23; $h++) {
            $tieneActividad = $horas[$h]['cantidad'] > 0;
            if ($h >= 8 && $h <= 22 || $tieneActividad) {
                $etiquetaHora = str_pad((string) $h, 2, '0', STR_PAD_LEFT) . ':00';
                $entry = [
                    'hora' => $etiquetaHora,
                    'total' => $horas[$h]['total'],
                    'cantidad' => $horas[$h]['cantidad'],
                ];
                $porHora[] = $entry;

                if ($tieneActividad && ($horaPunta === null || $entry['total'] > $horaPunta['total'])) {
                    $horaPunta = $entry;
                }
            }
        }

        $porDiaSemana = array_values($dias);
        $mejorDiaSemana = null;
        foreach ($porDiaSemana as $d) {
            if ($d['cantidad'] > 0 && ($mejorDiaSemana === null || $d['total'] > $mejorDiaSemana['total'])) {
                $mejorDiaSemana = [
                    'dia' => $d['nombre'],
                    'total' => $d['total'],
                    'cantidad' => $d['cantidad'],
                ];
            }
        }

        return [
            'por_hora' => $porHora,
            'hora_punta' => $horaPunta,
            'por_dia_semana' => $porDiaSemana,
            'mejor_dia_semana' => $mejorDiaSemana,
        ];
    }

    private function computePctChange(int $actual, int $previo): ?float
    {
        if ($previo <= 0) {
            return null;
        }
        return round((($actual - $previo) / $previo) * 100, 1);
    }

    private function normalizePaymentMethod(?string $method): string
    {
        $m = mb_strtolower(trim((string) $method));
        if (in_array($m, ['efectivo', 'cash'], true)) {
            return 'Efectivo';
        }
        if (in_array($m, ['débito', 'debito', 'debit'], true)) {
            return 'Débito';
        }
        if (in_array($m, ['crédito', 'credito', 'credit'], true)) {
            return 'Crédito';
        }
        if (in_array($m, ['transferencia', 'transfer'], true)) {
            return 'Transferencia';
        }
        return 'Débito';
    }
}
