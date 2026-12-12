import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    DoughnutController,
    Filler,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js';
import { Bar, Chart, Doughnut } from 'react-chartjs-2';

ChartJS.register(
    CategoryScale,
    LinearScale,
    BarController,
    BarElement,
    LineController,
    LineElement,
    PointElement,
    DoughnutController,
    ArcElement,
    Filler,
    Tooltip,
    Legend
);

const formatCLP = (val) => '$' + Number(val || 0).toLocaleString('es-CL');

function VariationBadge({ pct, label = 'vs. periodo anterior', title }) {
    if (pct === null || pct === undefined) {
        return (
            <span
                title={title}
                className="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-gray-100 text-gray-700"
            >
                Sin referencia previa
            </span>
        );
    }

    const isPositive = pct >= 0;
    return (
        <span
            title={title}
            className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold ${
                isPositive
                    ? 'bg-emerald-50 text-emerald-800 border border-emerald-200'
                    : 'bg-rose-50 text-rose-800 border border-rose-200'
            }`}
        >
            <span>{isPositive ? '+' : ''}{pct}%</span>
            <span className="font-normal">{label}</span>
        </span>
    );
}

function OwnerTip({ text }) {
    return (
        <div className="mt-3 flex items-start gap-2 rounded-xl bg-slate-50 border border-slate-200/80 px-3 py-2 text-xs text-slate-600">
            <svg className="w-4 h-4 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p className="leading-relaxed">
                <span className="font-semibold text-slate-800">¿Para qué sirve? </span>
                {text}
            </p>
        </div>
    );
}

export default function Dashboard({
    errors = {},
    negocio = { nombre: 'Mi Negocio' },
    filtros = { periodo: 'mes', fecha_inicio: '', fecha_fin: '', etiqueta_periodo: 'Mes Actual', dias_periodo: 30 },
    tiene_datos = false,
    tiene_datos_historicos = false,
    kpis = {},
    ventas_por_dia = [],
    mejor_dia = null,
    top_productos = [],
    top_productos_ingresos = [],
    desglose_pagos = [],
    analisis_abc = { resumen: {}, productos: [] },
    combos_frecuentes = [],
    patrones_horarios = { por_hora: [], hora_punta: null, por_dia_semana: [], mejor_dia_semana: null },
}) {
    const [modoPersonalizado, setModoPersonalizado] = useState(filtros.periodo === 'personalizado');
    const [fechaInicio, setFechaInicio] = useState(filtros.fecha_inicio || '');
    const [fechaFin, setFechaFin] = useState(filtros.fecha_fin || '');
    const [modoTop5, setModoTop5] = useState('unidades');
    const [filtroAbc, setFiltroAbc] = useState('todos');

    const seleccionarPeriodo = (periodo) => {
        if (periodo === 'personalizado') {
            setModoPersonalizado(true);
            return;
        }
        setModoPersonalizado(false);
        router.get(route('dashboard'), { periodo }, { preserveState: true, preserveScroll: true });
    };

    const aplicarFechasPersonalizadas = (e) => {
        e.preventDefault();
        router.get(
            route('dashboard'),
            {
                periodo: 'personalizado',
                fecha_inicio: fechaInicio,
                fecha_fin: fechaFin,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    // Serie diaria + Media móvil 7 días (RF-12)
    const dailyChartData = useMemo(() => ({
        labels: ventas_por_dia.map((d) => d.etiqueta),
        datasets: [
            {
                type: 'line',
                label: 'Tendencia (Promedio 7 días)',
                data: ventas_por_dia.map((d) => d.media_movil),
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245, 158, 11, 0.12)',
                borderWidth: 2.5,
                pointRadius: ventas_por_dia.length > 35 ? 0 : 2.5,
                tension: 0.35,
                order: 1,
            },
            {
                type: 'bar',
                label: 'Ventas del día ($ CLP)',
                data: ventas_por_dia.map((d) => d.total),
                backgroundColor: 'rgba(79, 70, 229, 0.82)',
                hoverBackgroundColor: '#4338ca',
                borderRadius: 6,
                maxBarThickness: 28,
                order: 2,
            },
        ],
    }), [ventas_por_dia]);

    const dailyChartOptions = useMemo(() => ({
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { position: 'top', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } },
            tooltip: {
                callbacks: {
                    label: (ctx) => `${ctx.dataset.label}: ${formatCLP(ctx.parsed.y)}`,
                    afterBody: (items) => {
                        const idx = items?.[0]?.dataIndex;
                        const row = idx !== undefined ? ventas_por_dia[idx] : null;
                        return row ? [`Boletas emitidas: ${row.cantidad}`] : [];
                    },
                },
            },
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: (value) => formatCLP(value),
                    font: { size: 11 },
                },
                grid: { color: '#f1f5f9' },
            },
            x: {
                ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 12, font: { size: 11 } },
                grid: { display: false },
            },
        },
    }), [ventas_por_dia]);

    // Mix de medios de pago
    const paymentChartData = useMemo(() => {
        const colors = {
            Efectivo: '#10b981',
            'Débito': '#3b82f6',
            'Crédito': '#6366f1',
            Transferencia: '#a855f7',
        };
        return {
            labels: desglose_pagos.map((p) => p.metodo),
            datasets: [
                {
                    data: desglose_pagos.map((p) => p.total),
                    backgroundColor: desglose_pagos.map((p) => colors[p.metodo] || '#64748b'),
                    borderWidth: 2,
                    borderColor: '#ffffff',
                },
            ],
        };
    }, [desglose_pagos]);

    const paymentChartOptions = useMemo(() => ({
        responsive: true,
        maintainAspectRatio: false,
        cutout: '64%',
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (ctx) => {
                        const row = desglose_pagos[ctx.dataIndex];
                        return `${row.metodo}: ${formatCLP(row.total)} (${row.porcentaje}%)`;
                    },
                },
            },
        },
    }), [desglose_pagos]);

    // Top 5 Productos (RF-13)
    const topItems = modoTop5 === 'unidades' ? top_productos : top_productos_ingresos;
    const top5ChartData = useMemo(() => ({
        labels: topItems.map((p) => (p.nombre.length > 28 ? p.nombre.slice(0, 26) + '...' : p.nombre)),
        datasets: [
            {
                label: modoTop5 === 'unidades' ? 'Unidades vendidas' : 'Ingresos ($ CLP)',
                data: topItems.map((p) => (modoTop5 === 'unidades' ? p.unidades_vendidas : p.ingresos_totales)),
                backgroundColor: ['#4f46e5', '#6366f1', '#818cf8', '#0ea5e9', '#14b8a6'],
                borderRadius: 6,
                maxBarThickness: 26,
            },
        ],
    }), [topItems, modoTop5]);

    const top5ChartOptions = useMemo(() => ({
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    title: (items) => {
                        const idx = items?.[0]?.dataIndex;
                        return idx !== undefined && topItems[idx] ? topItems[idx].nombre : '';
                    },
                    label: (ctx) => {
                        const item = topItems[ctx.dataIndex];
                        if (!item) return '';
                        return [
                            `Unidades: ${item.unidades_vendidas} un.`,
                            `Ingresos: ${formatCLP(item.ingresos_totales)} (${item.porcentaje_ingresos}% del total)`,
                        ];
                    },
                },
            },
        },
        scales: {
            x: {
                beginAtZero: true,
                ticks: {
                    precision: 0,
                    callback: (v) => (modoTop5 === 'ingresos' ? formatCLP(v) : v),
                    font: { size: 11 },
                },
                grid: { color: '#f1f5f9' },
            },
            y: {
                ticks: { font: { size: 11, weight: '600' } },
                grid: { display: false },
            },
        },
    }), [topItems, modoTop5]);

    // Patrones horarios
    const porHoraData = useMemo(() => ({
        labels: (patrones_horarios.por_hora || []).map((h) => h.hora),
        datasets: [
            {
                label: 'Ventas ($ CLP)',
                data: (patrones_horarios.por_hora || []).map((h) => h.total),
                backgroundColor: (patrones_horarios.por_hora || []).map((h) =>
                    patrones_horarios.hora_punta && h.hora === patrones_horarios.hora_punta.hora
                        ? '#f59e0b'
                        : 'rgba(18, 55, 100, 0.78)'
                ),
                borderRadius: 5,
            },
        ],
    }), [patrones_horarios]);

    const porDiaSemanaData = useMemo(() => ({
        labels: (patrones_horarios.por_dia_semana || []).map((d) => d.dia),
        datasets: [
            {
                label: 'Ventas ($ CLP)',
                data: (patrones_horarios.por_dia_semana || []).map((d) => d.total),
                backgroundColor: (patrones_horarios.por_dia_semana || []).map((d) =>
                    patrones_horarios.mejor_dia_semana && d.nombre === patrones_horarios.mejor_dia_semana.dia
                        ? '#10b981'
                        : 'rgba(79, 70, 229, 0.75)'
                ),
                borderRadius: 6,
            },
        ],
    }), [patrones_horarios]);

    const miniBarOptions = useMemo(() => ({
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (ctx) => `Ingresos: ${formatCLP(ctx.parsed.y)}`,
                },
            },
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { callback: (v) => formatCLP(v), font: { size: 10 } },
                grid: { color: '#f1f5f9' },
            },
            x: { ticks: { font: { size: 11 } }, grid: { display: false } },
        },
    }), []);

    // Filtrado interactivo de tabla ABC + Pronóstico
    const productosAbcFiltrados = useMemo(() => {
        const list = analisis_abc.productos || [];
        if (filtroAbc === 'urgentes') {
            return list.filter((p) => p.estado_stock === 'agotado' || p.estado_stock === 'critico' || p.sugerencia_compra_15d > 0);
        }
        if (filtroAbc === 'clase_a') {
            return list.filter((p) => p.clase === 'A');
        }
        if (filtroAbc === 'estancados') {
            return list.filter((p) => p.estado_stock === 'estancado' || (p.clase === 'C' && p.stock > 0));
        }
        return list;
    }, [analisis_abc, filtroAbc]);

    const abcResumen = analisis_abc.resumen || {};
    const saludCajas = kpis.salud_cajas || {};

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold leading-tight text-gray-900">
                            Dashboard Estadístico y Analítica Comercial
                        </h2>
                        <p className="text-xs text-gray-500 mt-0.5">
                            {negocio.nombre} · Indicadores claros para decidir en qué inventario invertir y cómo crece tu local
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <span className="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Analítica en Tiempo Real
                        </span>
                    </div>
                </div>
            }
        >
            <Head title="Dashboard Estadístico" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">

                    {/* Banner Hero + Barra de Filtros Temporales */}
                    <div className="bg-[#123764] text-white rounded-2xl p-5 sm:p-6 shadow-sm border border-[#0d2747]">
                        <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div className="flex items-start gap-3.5">
                                <div className="w-11 h-11 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center shrink-0">
                                    <svg className="w-6 h-6 text-sky-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                    </svg>
                                </div>
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="text-xs font-bold uppercase tracking-wider text-sky-200">
                                            Periodo Analizado: {filtros.etiqueta_periodo}
                                        </span>
                                        <span className="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-white/15 border border-white/20 text-white">
                                            {filtros.dias_periodo} {filtros.dias_periodo === 1 ? 'día' : 'días'}
                                        </span>
                                    </div>
                                    <p className="text-sm text-blue-100 mt-1">
                                        {tiene_datos
                                            ? `Se registraron ${kpis.cantidad_ventas} boletas por un total de ${formatCLP(kpis.ingresos_periodo)} (Neto ${formatCLP(kpis.neto_periodo)} + IVA ${formatCLP(kpis.iva_periodo)}).`
                                            : 'Selecciona un rango de fechas o comienza a vender en el Punto de Venta para generar métricas.'}
                                    </p>
                                </div>
                            </div>

                            {/* Selector Rápido de Periodo */}
                            <div className="flex flex-wrap items-center gap-1.5 bg-black/25 p-1.5 rounded-xl border border-white/10 self-start lg:self-auto">
                                {[
                                    { id: '7d', label: 'Últimos 7 días' },
                                    { id: 'mes', label: 'Este Mes' },
                                    { id: '30d', label: 'Últimos 30 días' },
                                    { id: '90d', label: 'Últimos 90 días' },
                                    { id: 'personalizado', label: 'Fechas Específicas' },
                                ].map((btn) => {
                                    const active = btn.id === 'personalizado'
                                        ? modoPersonalizado || filtros.periodo === 'personalizado'
                                        : !modoPersonalizado && filtros.periodo === btn.id;
                                    return (
                                        <button
                                            key={btn.id}
                                            type="button"
                                            onClick={() => seleccionarPeriodo(btn.id)}
                                            className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition-all ${
                                                active
                                                    ? 'bg-white text-[#123764] shadow-xs'
                                                    : 'text-white/85 hover:text-white hover:bg-white/10'
                                            }`}
                                        >
                                            {btn.label}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        {/* Formulario de Fechas Específicas (RF-12) */}
                        {modoPersonalizado && (
                            <form
                                onSubmit={aplicarFechasPersonalizadas}
                                className="mt-4 pt-4 border-t border-white/15 flex flex-wrap items-end gap-3"
                            >
                                <div>
                                    <label htmlFor="fecha_inicio" className="block text-[11px] font-semibold text-sky-200 mb-1">
                                        Fecha de Inicio
                                    </label>
                                    <input
                                        id="fecha_inicio"
                                        type="date"
                                        value={fechaInicio}
                                        onChange={(e) => setFechaInicio(e.target.value)}
                                        className="rounded-xl border-0 text-sm text-gray-900 px-3 py-1.5 shadow-xs focus:ring-2 focus:ring-sky-300"
                                        required
                                    />
                                </div>
                                <div>
                                    <label htmlFor="fecha_fin" className="block text-[11px] font-semibold text-sky-200 mb-1">
                                        Fecha de Término
                                    </label>
                                    <input
                                        id="fecha_fin"
                                        type="date"
                                        value={fechaFin}
                                        onChange={(e) => setFechaFin(e.target.value)}
                                        className="rounded-xl border-0 text-sm text-gray-900 px-3 py-1.5 shadow-xs focus:ring-2 focus:ring-sky-300"
                                        required
                                    />
                                </div>
                                <button
                                    type="submit"
                                    className="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white text-xs font-bold shadow-xs transition-colors"
                                >
                                    Aplicar Rango
                                </button>
                            </form>
                        )}

                        {(errors.fecha_inicio || errors.fecha_fin || errors.periodo) && (
                            <div className="mt-3 rounded-xl bg-rose-500/20 border border-rose-300/40 px-3.5 py-2 text-xs text-rose-100">
                                {errors.fecha_inicio || errors.fecha_fin || errors.periodo}
                            </div>
                        )}
                    </div>

                    {/* Estado Vacío / Sin Datos (AC-11): Oculta los gráficos y evita interpretaciones erróneas */}
                    {!tiene_datos ? (
                        <div className="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-10 text-center">
                            <div className="mx-auto w-14 h-14 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center mb-4">
                                <svg className="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.8" d="M3 3v18h18M9 17V9m4 8V5m4 12v-4" />
                                </svg>
                            </div>
                            <h3 className="text-xl font-extrabold text-gray-900">
                                No hay datos suficientes
                            </h3>
                            <p className="mt-2 text-sm text-gray-600 max-w-xl mx-auto leading-relaxed">
                                Todavía no existen ventas confirmadas en <span className="font-semibold text-gray-800">{filtros.etiqueta_periodo}</span> para construir gráficos ni promedios confiables. Apenas registres tu primera venta en el mostrador, este panel calculará automáticamente tus productos estrella, horarios punta y alertas de reposición.
                            </p>

                            <div className="mt-6 flex flex-wrap justify-center gap-3">
                                <Link
                                    href={route('pos.index')}
                                    className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 shadow-xs transition-colors"
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <span>Ir al Punto de Venta (POS)</span>
                                </Link>
                                {tiene_datos_historicos && (
                                    <button
                                        type="button"
                                        onClick={() => seleccionarPeriodo('90d')}
                                        className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-gray-300 text-gray-700 text-sm font-semibold hover:bg-gray-50 transition-colors"
                                    >
                                        Ver últimos 90 días
                                    </button>
                                )}
                            </div>
                        </div>
                    ) : (
                        <>
                            {/* Fila 1: 4 Tarjetas KPI Ejecutivas */}
                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div className="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs">
                                    <div className="flex items-center justify-between">
                                        <p className="text-xs font-bold uppercase tracking-wider text-gray-500">
                                            Ingresos del Periodo
                                        </p>
                                        <span className="p-1.5 rounded-lg bg-indigo-50 text-indigo-600">
                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </span>
                                    </div>
                                    <p className="mt-2 text-2xl font-black text-gray-900 tabular-nums">
                                        {formatCLP(kpis.ingresos_periodo)}
                                    </p>
                                    <div className="mt-2 flex items-center justify-between gap-2">
                                        <VariationBadge
                                            pct={kpis.variacion_ingresos_pct}
                                            label={filtros.etiqueta_periodo_anterior ? `vs. ${filtros.etiqueta_periodo_anterior}` : 'vs. periodo anterior'}
                                            title={`Comparado contra los ${filtros.dias_periodo} días inmediatamente anteriores (${filtros.etiqueta_periodo_anterior || ''})`}
                                        />
                                        <span className="text-[11px] font-semibold text-gray-500 tabular-nums">
                                            {kpis.cantidad_ventas} boletas
                                        </span>
                                    </div>
                                </div>

                                <div className="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs">
                                    <div className="flex items-center justify-between">
                                        <p className="text-xs font-bold uppercase tracking-wider text-gray-500">
                                            Últimos 7 Días
                                        </p>
                                        <span className="p-1.5 rounded-lg bg-emerald-50 text-emerald-600">
                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                            </svg>
                                        </span>
                                    </div>
                                    <p className="mt-2 text-2xl font-black text-gray-900 tabular-nums">
                                        {formatCLP(kpis.ingresos_ultimos_7_dias)}
                                    </p>
                                    <div className="mt-2 flex items-center justify-between gap-2">
                                        <VariationBadge
                                            pct={kpis.variacion_7d_pct}
                                            label={filtros.etiqueta_7d_previos ? `vs. ${filtros.etiqueta_7d_previos}` : 'vs. 7d previos'}
                                            title={`Comparado contra la semana inmediatamente anterior (${filtros.etiqueta_7d_previos || ''})`}
                                        />
                                        <span className="text-[11px] font-semibold text-gray-500 tabular-nums">
                                            {kpis.ventas_ultimos_7_dias} ventas
                                        </span>
                                    </div>
                                </div>

                                <div className="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs">
                                    <div className="flex items-center justify-between">
                                        <p className="text-xs font-bold uppercase tracking-wider text-gray-500">
                                            Ticket Promedio
                                        </p>
                                        <span className="p-1.5 rounded-lg bg-sky-50 text-sky-600">
                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                            </svg>
                                        </span>
                                    </div>
                                    <p className="mt-2 text-2xl font-black text-gray-900 tabular-nums">
                                        {formatCLP(kpis.ticket_promedio)}
                                    </p>
                                    <div className="mt-2 flex items-center justify-between gap-2">
                                        <VariationBadge
                                            pct={kpis.variacion_ticket_pct}
                                            label={filtros.etiqueta_periodo_anterior ? `vs. ${filtros.etiqueta_periodo_anterior}` : 'vs. periodo anterior'}
                                            title={`Comparado contra los ${filtros.dias_periodo} días inmediatamente anteriores (${filtros.etiqueta_periodo_anterior || ''})`}
                                        />
                                        <span className="text-[11px] font-semibold text-gray-500 tabular-nums">
                                            {kpis.promedio_items_boleta} un./boleta
                                        </span>
                                    </div>
                                </div>

                                <div className="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs">
                                    <div className="flex items-center justify-between">
                                        <p className="text-xs font-bold uppercase tracking-wider text-gray-500">
                                            Stock y Salud de Cajas
                                        </p>
                                        <span className="p-1.5 rounded-lg bg-amber-50 text-amber-600">
                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                            </svg>
                                        </span>
                                    </div>
                                    <div className="mt-2 flex items-baseline gap-2">
                                        <span className="text-2xl font-black text-gray-900 tabular-nums">
                                            {kpis.productos_agotados + kpis.productos_bajo_stock}
                                        </span>
                                        <span className="text-xs font-semibold text-gray-500">
                                            alertas ({kpis.productos_agotados} agotados)
                                        </span>
                                    </div>
                                    <div className="mt-2 flex items-center justify-between gap-2 text-[11px]">
                                        <span className="inline-flex items-center px-2 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            {saludCajas.tasa_cuadratura_pct ?? 100}% cajas cuadradas
                                        </span>
                                        <span className="text-gray-500 font-medium tabular-nums">
                                            {saludCajas.turnos_cerrados ?? 0} turnos
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {/* Bloque 1: Tendencia Diaria (RF-12) + Mix de Medios de Pago */}
                            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                                <div className="lg:col-span-2 bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs flex flex-col">
                                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                                        <div>
                                            <h3 className="text-base font-bold text-gray-900">
                                                Evolución de Ventas Diarias y Tendencia
                                            </h3>
                                            <p className="text-xs text-gray-500">
                                                Ingresos diarios comparados con su promedio móvil de los últimos 7 días
                                            </p>
                                        </div>
                                        {mejor_dia && (
                                            <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-800 self-start sm:self-auto">
                                                <span>Mejor día: {mejor_dia.etiqueta}</span>
                                                <span className="font-extrabold tabular-nums">({formatCLP(mejor_dia.total)})</span>
                                            </div>
                                        )}
                                    </div>

                                    <div className="h-72 w-full">
                                        <Chart
                                            type="bar"
                                            data={dailyChartData}
                                            options={dailyChartOptions}
                                            role="img"
                                            aria-label="Gráfico de evolución diaria de ventas y media móvil de 7 días"
                                        />
                                    </div>

                                    <OwnerTip text="Las barras muestran cuánto vendiste cada día. Cada punto de la línea naranja promedia ese día junto a los 6 días anteriores (media móvil de 7 días), suavizando picos o caídas aisladas para mostrar si tu tendencia real sube o baja." />
                                </div>

                                <div className="bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs flex flex-col justify-between">
                                    <div>
                                        <h3 className="text-base font-bold text-gray-900">
                                            Mix de Medios de Pago
                                        </h3>
                                        <p className="text-xs text-gray-500">
                                            Efectivo en gaveta vs. pagos electrónicos recibidos
                                        </p>

                                        <div className="h-44 mt-4">
                                            <Doughnut
                                                data={paymentChartData}
                                                options={paymentChartOptions}
                                                role="img"
                                                aria-label="Gráfico de distribución de ingresos por medio de pago"
                                            />
                                        </div>

                                        <div className="mt-4 space-y-2">
                                            {desglose_pagos.map((pago) => (
                                                <div key={pago.metodo} className="flex items-center justify-between text-xs py-1 border-b border-gray-100 last:border-0">
                                                    <div className="flex items-center gap-2">
                                                        <span
                                                            className={`w-2.5 h-2.5 rounded-full ${
                                                                pago.metodo === 'Efectivo'
                                                                    ? 'bg-emerald-500'
                                                                    : pago.metodo === 'Débito'
                                                                    ? 'bg-blue-500'
                                                                    : pago.metodo === 'Crédito'
                                                                    ? 'bg-indigo-500'
                                                                    : 'bg-purple-500'
                                                            }`}
                                                        />
                                                        <span className="font-semibold text-gray-700">{pago.metodo}</span>
                                                        <span className="text-gray-600">({pago.cantidad})</span>
                                                    </div>
                                                    <div className="text-right tabular-nums">
                                                        <span className="font-bold text-gray-900">{formatCLP(pago.total)}</span>
                                                        <span className="ml-1.5 text-gray-500">{pago.porcentaje}%</span>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    </div>

                                    <OwnerTip text="Te ayuda a saber qué porcentaje de tu caja entra como efectivo físico y cuánto va directo al banco por tarjetas o transferencias." />
                                </div>
                            </div>

                            {/* Bloque 2: Top 5 Productos (RF-13 / AC-10) + Combos que se Venden Juntos */}
                            <div className="grid grid-cols-1 lg:grid-cols-5 gap-6">
                                <div className="lg:col-span-3 bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs flex flex-col">
                                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                                        <div>
                                            <h3 className="text-base font-bold text-gray-900">
                                                Top 5 Productos Más Vendidos
                                            </h3>
                                            <p className="text-xs text-gray-500">
                                                Ranking del periodo por rotación física o por facturación total
                                            </p>
                                        </div>
                                        <div className="inline-flex rounded-xl bg-gray-100 p-1 self-start sm:self-auto">
                                            <button
                                                type="button"
                                                onClick={() => setModoTop5('unidades')}
                                                className={`px-3 py-1 rounded-lg text-xs font-semibold transition-all ${
                                                    modoTop5 === 'unidades'
                                                        ? 'bg-white text-indigo-700 shadow-xs'
                                                        : 'text-gray-600 hover:text-gray-900'
                                                }`}
                                            >
                                                Por Unidades
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => setModoTop5('ingresos')}
                                                className={`px-3 py-1 rounded-lg text-xs font-semibold transition-all ${
                                                    modoTop5 === 'ingresos'
                                                        ? 'bg-white text-indigo-700 shadow-xs'
                                                        : 'text-gray-600 hover:text-gray-900'
                                                }`}
                                            >
                                                Por Ingresos ($)
                                            </button>
                                        </div>
                                    </div>

                                    <div className="h-64 w-full">
                                        <Bar
                                            data={top5ChartData}
                                            options={top5ChartOptions}
                                            role="img"
                                            aria-label="Gráfico del Top 5 de productos más vendidos"
                                        />
                                    </div>

                                    <OwnerTip text="Un producto barato puede ser #1 en unidades, pero otro más caro puede dejarte más dinero. Usa el selector para ver ambos ángulos antes de hacer pedidos." />
                                </div>

                                <div className="lg:col-span-2 bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs flex flex-col justify-between">
                                    <div>
                                        <div className="flex items-center justify-between mb-1">
                                            <h3 className="text-base font-bold text-gray-900">
                                                Combos que se Venden Juntos
                                            </h3>
                                            <span className="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                Análisis de Canasta
                                            </span>
                                        </div>
                                        <p className="text-xs text-gray-500 mb-4">
                                            Pares de productos que tus clientes llevan juntos en la misma boleta
                                        </p>

                                        {combos_frecuentes.length > 0 ? (
                                            <div className="space-y-3">
                                                {combos_frecuentes.map((combo, idx) => (
                                                    <div
                                                        key={`${combo.producto_a}-${combo.producto_b}`}
                                                        className="rounded-xl border border-gray-200/90 bg-gray-50/60 p-3.5"
                                                    >
                                                        <div className="flex items-center justify-between gap-2 mb-1.5">
                                                            <span className="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-600 text-white">
                                                                Combo #{idx + 1}
                                                            </span>
                                                            <span className="text-xs font-bold text-indigo-700 tabular-nums">
                                                                {combo.frecuencia} veces ({combo.porcentaje_boletas}% de boletas)
                                                            </span>
                                                        </div>
                                                        <p className="text-xs font-semibold text-gray-900 leading-snug">
                                                            {combo.producto_a} <span className="text-indigo-600 font-bold">+</span> {combo.producto_b}
                                                        </p>
                                                    </div>
                                                ))}
                                            </div>
                                        ) : (
                                            <div className="rounded-xl border border-dashed border-gray-200 p-6 text-center text-xs text-gray-500">
                                                Aún no hay suficientes boletas con múltiples productos distintos para detectar combos repetidos.
                                            </div>
                                        )}
                                    </div>

                                    <OwnerTip text="Coloca estos productos cerca en tu mostrador u ofrece una promoción en pareja para aumentar el monto promedio de cada boleta." />
                                </div>
                            </div>

                            {/* Bloque 3: Inteligencia de Inventario (ABC Pareto + Autonomía y Reposición 15 días) */}
                            <div className="bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs space-y-5">
                                <div className="flex flex-col md:flex-row md:items-center justify-between gap-3">
                                    <div>
                                        <h3 className="text-base font-bold text-gray-900">
                                            Inteligencia de Inventario: ¿En qué invertir tu dinero?
                                        </h3>
                                        <p className="text-xs text-gray-500">
                                            Clasificación automática ABC (Pareto) y cálculo de cuántos días dura tu stock al ritmo de los últimos 30 días
                                        </p>
                                    </div>

                                    <div className="flex flex-wrap gap-1.5">
                                        {[
                                            { id: 'todos', label: 'Todo el Catálogo' },
                                            { id: 'urgentes', label: 'Urgentes / Reponer' },
                                            { id: 'clase_a', label: 'Clase A (Vitales)' },
                                            { id: 'estancados', label: 'Estancados (Liquidar)' },
                                        ].map((tab) => (
                                            <button
                                                key={tab.id}
                                                type="button"
                                                onClick={() => setFiltroAbc(tab.id)}
                                                className={`px-3 py-1.5 rounded-xl text-xs font-semibold transition-colors ${
                                                    filtroAbc === tab.id
                                                        ? 'bg-indigo-600 text-white shadow-xs'
                                                        : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                                                }`}
                                            >
                                                {tab.label}
                                            </button>
                                        ))}
                                    </div>
                                </div>

                                {/* 3 Tarjetas Resumen Pareto ABC */}
                                <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div className="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4">
                                        <div className="flex items-center justify-between">
                                            <span className="text-xs font-bold uppercase tracking-wider text-emerald-800">
                                                Clase A · Productos Vitales
                                            </span>
                                            <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-700 text-white">
                                                {abcResumen.clase_a?.porcentaje ?? 0}% ingresos
                                            </span>
                                        </div>
                                        <p className="mt-2 text-lg font-extrabold text-gray-900 tabular-nums">
                                            {abcResumen.clase_a?.cantidad ?? 0} productos · {formatCLP(abcResumen.clase_a?.ingresos ?? 0)}
                                        </p>
                                        <p className="mt-1 text-[11px] text-emerald-900/80">
                                            Son el motor de tu tienda. Prioriza siempre tu presupuesto en que nunca falten.
                                        </p>
                                    </div>

                                    <div className="rounded-xl border border-blue-200 bg-blue-50/50 p-4">
                                        <div className="flex items-center justify-between">
                                            <span className="text-xs font-bold uppercase tracking-wider text-blue-800">
                                                Clase B · Complementarios
                                            </span>
                                            <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-700 text-white">
                                                {abcResumen.clase_b?.porcentaje ?? 0}% ingresos
                                            </span>
                                        </div>
                                        <p className="mt-2 text-lg font-extrabold text-gray-900 tabular-nums">
                                            {abcResumen.clase_b?.cantidad ?? 0} productos · {formatCLP(abcResumen.clase_b?.ingresos ?? 0)}
                                        </p>
                                        <p className="mt-1 text-[11px] text-blue-900/80">
                                            Mantienen variedad en tu local; repón solo cuando bajen de su punto de seguridad.
                                        </p>
                                    </div>

                                    <div className="rounded-xl border border-amber-200 bg-amber-50/60 p-4">
                                        <div className="flex items-center justify-between">
                                            <span className="text-xs font-bold uppercase tracking-wider text-amber-900">
                                                Clase C · Capital Estancado
                                            </span>
                                            <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-700 text-white">
                                                {abcResumen.clase_c?.porcentaje ?? 0}% ingresos
                                            </span>
                                        </div>
                                        <p className="mt-2 text-lg font-extrabold text-gray-900 tabular-nums">
                                            {formatCLP(abcResumen.clase_c?.capital_inmovilizado ?? 0)} sin rotar
                                        </p>
                                        <p className="mt-1 text-[11px] text-amber-900/80">
                                            Dinero detenido en bodega (0 ventas en 30 días). Haz ofertas para convertirlo en efectivo.
                                        </p>
                                    </div>
                                </div>

                                {/* Tabla Operativa de Reposición */}
                                <div className="overflow-x-auto rounded-xl border border-gray-100">
                                    <table className="min-w-full divide-y divide-gray-100 text-sm">
                                        <thead className="bg-gray-50/80">
                                            <tr>
                                                <th className="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Producto</th>
                                                <th className="px-4 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Clase ABC</th>
                                                <th className="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Ventas Periodo</th>
                                                <th className="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Stock Actual</th>
                                                <th className="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Ritmo (30d)</th>
                                                <th className="px-4 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Autonomía</th>
                                                <th className="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Sugerido (15d)</th>
                                                <th className="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody className="bg-white divide-y divide-gray-100">
                                            {productosAbcFiltrados.length > 0 ? (
                                                productosAbcFiltrados.map((prod) => (
                                                    <tr key={prod.id} className="hover:bg-slate-50/70 transition-colors">
                                                        <td className="px-4 py-3">
                                                            <div className="font-semibold text-gray-900">{prod.nombre}</div>
                                                            <div className="text-[11px] font-mono text-gray-600">
                                                                {prod.sku} · {formatCLP(prod.precio)}
                                                            </div>
                                                        </td>
                                                        <td className="px-4 py-3 text-center">
                                                            <span
                                                                className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold ${
                                                                    prod.clase === 'A'
                                                                        ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                                        : prod.clase === 'B'
                                                                        ? 'bg-blue-50 text-blue-700 border border-blue-200'
                                                                        : 'bg-gray-100 text-gray-600 border border-gray-200'
                                                                }`}
                                                            >
                                                                Clase {prod.clase}
                                                            </span>
                                                        </td>
                                                        <td className="px-4 py-3 text-right tabular-nums">
                                                            <div className="font-bold text-gray-900">{formatCLP(prod.ingresos_periodo)}</div>
                                                            <div className="text-[11px] text-gray-500">{prod.unidades_periodo} un. ({prod.porcentaje_ingresos}%)</div>
                                                        </td>
                                                        <td className="px-4 py-3 text-right tabular-nums">
                                                            <span
                                                                className={`inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold ${
                                                                    prod.stock === 0
                                                                        ? 'bg-red-50 text-red-700 border border-red-200'
                                                                        : prod.stock <= 5
                                                                        ? 'bg-amber-50 text-amber-800 border border-amber-200'
                                                                        : 'bg-gray-100 text-gray-800'
                                                                }`}
                                                            >
                                                                {prod.stock === 0 ? 'Agotado (0)' : `${prod.stock} un.`}
                                                            </span>
                                                        </td>
                                                        <td className="px-4 py-3 text-right tabular-nums text-xs text-gray-700">
                                                            {prod.velocidad_diaria_30d} un./día
                                                        </td>
                                                        <td className="px-4 py-3 text-center">
                                                            {prod.stock === 0 ? (
                                                                <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-800">
                                                                    Quiebre hoy
                                                                </span>
                                                            ) : prod.dias_restantes === null ? (
                                                                <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                                    Sin rotación 30d
                                                                </span>
                                                            ) : (
                                                                <span
                                                                    className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold tabular-nums ${
                                                                        prod.dias_restantes <= 7
                                                                            ? 'bg-rose-50 text-rose-700 border border-rose-200'
                                                                            : 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                                    }`}
                                                                >
                                                                    {prod.dias_restantes} días
                                                                </span>
                                                            )}
                                                        </td>
                                                        <td className="px-4 py-3 text-right tabular-nums font-bold">
                                                            {prod.sugerencia_compra_15d > 0 ? (
                                                                <span className="text-indigo-700">+{prod.sugerencia_compra_15d} un.</span>
                                                            ) : (
                                                                <span className="text-gray-600 font-normal">Cubierto</span>
                                                            )}
                                                        </td>
                                                        <td className="px-4 py-3 text-right">
                                                            <Link
                                                                href={route('inventory.edit', prod.id)}
                                                                className="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 transition-colors"
                                                            >
                                                                Ajustar
                                                            </Link>
                                                        </td>
                                                    </tr>
                                                ))
                                            ) : (
                                                <tr>
                                                    <td colSpan="8" className="px-4 py-8 text-center text-xs text-gray-500">
                                                        No hay productos que coincidan con el filtro seleccionado.
                                                    </td>
                                                </tr>
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {/* Bloque 4: Ritmo del Mostrador (Horarios Punta y Días Fuertes) */}
                            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                <div className="bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs flex flex-col">
                                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                                        <div>
                                            <h3 className="text-base font-bold text-gray-900">
                                                Horarios Punta del Local
                                            </h3>
                                            <p className="text-xs text-gray-500">
                                                Distribución de ingresos por hora del día
                                            </p>
                                        </div>
                                        {patrones_horarios.hora_punta && (
                                            <span className="inline-flex items-center px-3 py-1 rounded-xl bg-amber-50 border border-amber-200 text-xs font-bold text-amber-800 self-start sm:self-auto">
                                                Hora punta: {patrones_horarios.hora_punta.hora} ({patrones_horarios.hora_punta.cantidad} ventas)
                                            </span>
                                        )}
                                    </div>
                                    <div className="h-56 w-full">
                                        <Bar
                                            data={porHoraData}
                                            options={miniBarOptions}
                                            role="img"
                                            aria-label="Gráfico de ventas por hora del día"
                                        />
                                    </div>
                                    <OwnerTip text="Identifica las horas con mayor fila en caja para reforzar turnos o preparar mercadería con anticipación." />
                                </div>

                                <div className="bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs flex flex-col">
                                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                                        <div>
                                            <h3 className="text-base font-bold text-gray-900">
                                                Rendimiento por Día de la Semana
                                            </h3>
                                            <p className="text-xs text-gray-500">
                                                Acumulado de lunes a domingo en el periodo
                                            </p>
                                        </div>
                                        {patrones_horarios.mejor_dia_semana && (
                                            <span className="inline-flex items-center px-3 py-1 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-800 self-start sm:self-auto">
                                                Día más fuerte: {patrones_horarios.mejor_dia_semana.dia}
                                            </span>
                                        )}
                                    </div>
                                    <div className="h-56 w-full">
                                        <Bar
                                            data={porDiaSemanaData}
                                            options={miniBarOptions}
                                            role="img"
                                            aria-label="Gráfico de ventas por día de la semana"
                                        />
                                    </div>
                                    <OwnerTip text="Programa tus reposiciones un día antes de tus días más fuertes y lanza promociones en tus días más lentos." />
                                </div>
                            </div>
                        </>
                    )}

                    {/* Barra Inferior de Accesos Rápidos */}
                    <div className="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-4">
                        <p className="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            Accesos directos operativos
                        </p>
                        <div className="flex flex-wrap justify-center gap-3">
                            <Link
                                href={route('pos.index')}
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 shadow-xs transition-colors"
                            >
                                Ir a Punto de Venta (POS)
                            </Link>
                            <Link
                                href={route('cajas.index')}
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-gray-300 text-gray-700 text-xs font-semibold hover:bg-gray-50 transition-colors"
                            >
                                Auditoría de Cajas
                            </Link>
                            <Link
                                href={route('inventory.index')}
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-gray-300 text-gray-700 text-xs font-semibold hover:bg-gray-50 transition-colors"
                            >
                                Catálogo e Inventario
                            </Link>
                        </div>
                    </div>

                </div>
            </div>
        </AuthenticatedLayout>
    );
}
