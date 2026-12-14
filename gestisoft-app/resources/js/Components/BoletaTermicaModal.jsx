import { useEffect, useState, useMemo } from 'react';

const FORMATO_KEY = 'gestisoft_formato_boleta';

const formatClp = (amount) => `$${Number(amount || 0).toLocaleString('es-CL')}`;

// Genera barras deterministas desde el código de verificación para lectura visual estilo ticket retail
function buildBarcodeBars(code = 'GS-00-000000') {
    const clean = String(code || 'GS-00-000000');
    const bars = [];
    // Marcadores de inicio
    bars.push({ w: 2, gap: 1 }, { w: 1, gap: 2 });
    let x = 6;
    for (let i = 0; i < clean.length; i++) {
        const charCode = clean.charCodeAt(i);
        const bits = [
            ((charCode >> 6) & 1) + 1,
            ((charCode >> 4) & 1) + 1,
            ((charCode >> 2) & 1) + 1,
            (charCode & 1) + 1,
        ];
        bits.forEach((bw, idx) => {
            if (idx % 2 === 0) {
                bars.push({ x, w: bw });
            }
            x += bw + (idx % 2 === 1 ? 1.3 : 1);
        });
    }
    bars.push({ x: x + 1, w: 2 });
    bars.push({ x: x + 4, w: 1 });
    return { bars: bars.filter((b) => b.x !== undefined), width: Math.ceil(x + 8) };
}

export default function BoletaTermicaModal({
    show,
    onClose,
    boleta,
    autoMostrar = true,
    onToggleAutoMostrar = null,
}) {
    const [formato, setFormato] = useState(() => {
        try {
            const saved = localStorage.getItem(FORMATO_KEY);
            return saved === '58mm' ? '58mm' : '80mm';
        } catch {
            return '80mm';
        }
    });

    useEffect(() => {
        try {
            localStorage.setItem(FORMATO_KEY, formato);
        } catch {
            // Ignorar si localStorage no está disponible
        }
    }, [formato]);

    useEffect(() => {
        if (!show || !boleta) return undefined;

        const handleKey = (e) => {
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                onClose();
            } else if (e.key === 'Enter' || e.key === 'p' || e.key === 'P') {
                const tag = document.activeElement?.tagName?.toLowerCase();
                if (tag === 'input' && document.activeElement?.type === 'checkbox') return;
                e.preventDefault();
                e.stopPropagation();
                window.print();
            }
        };

        window.addEventListener('keydown', handleKey, true);
        return () => window.removeEventListener('keydown', handleKey, true);
    }, [show, boleta, onClose]);

    const barcode = useMemo(
        () => buildBarcodeBars(boleta?.codigo_verificacion),
        [boleta?.codigo_verificacion]
    );

    if (!show || !boleta) return null;

    const esCompacto58 = formato === '58mm';
    const items = Array.isArray(boleta.items) ? boleta.items : [];
    const totalArticulos =
        boleta.total_articulos ??
        items.reduce((acc, it) => acc + Number(it.quantity || 0), 0);

    return (
        <div
            className="fixed inset-0 z-[110] overflow-y-auto bg-slate-900/65 backdrop-blur-xs flex items-center justify-center p-3 sm:p-6 print:p-0 print:bg-white print:fixed print:inset-0"
            role="dialog"
            aria-modal="true"
            aria-label="Comprobante de venta térmico"
        >
            <style
                dangerouslySetInnerHTML={{
                    __html: `
                @media print {
                    @page {
                        size: ${esCompacto58 ? '58mm' : '80mm'} auto;
                        margin: 0;
                    }
                    html, body {
                        margin: 0 !important;
                        padding: 0 !important;
                        background: #ffffff !important;
                    }
                    body * {
                        visibility: hidden !important;
                    }
                    #documento-boleta-termica,
                    #documento-boleta-termica * {
                        visibility: visible !important;
                    }
                    #documento-boleta-termica {
                        position: absolute !important;
                        left: 0 !important;
                        top: 0 !important;
                        width: ${esCompacto58 ? '48mm' : '72mm'} !important;
                        max-width: ${esCompacto58 ? '48mm' : '72mm'} !important;
                        margin: 0 auto !important;
                        padding: 3mm 2mm !important;
                        background: #ffffff !important;
                        color: #000000 !important;
                        box-shadow: none !important;
                        border: none !important;
                        font-size: ${esCompacto58 ? '10px' : '11px'} !important;
                        line-height: 1.3 !important;
                    }
                    .no-imprimir {
                        display: none !important;
                    }
                }
            `,
                }}
            />

            <div className="bg-slate-100 rounded-3xl max-w-xl w-full shadow-2xl border border-slate-200 flex flex-col max-h-[94vh] overflow-hidden print:max-h-none print:shadow-none print:border-none print:rounded-none print:bg-white">
                {/* Barra superior de acciones y selector de rollo */}
                <div className="no-imprimir px-5 py-3.5 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 className="text-sm font-bold text-slate-900">
                            Boleta de Venta #{boleta.folio}
                        </h3>
                        <p className="text-[11px] text-slate-500">
                            Vista previa lista para impresora térmica ({formato})
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {/* Selector 80mm vs 58mm */}
                        <div className="inline-flex rounded-lg bg-slate-100 p-0.5 border border-slate-200 text-xs font-bold">
                            <button
                                type="button"
                                onClick={() => setFormato('80mm')}
                                className={`px-2.5 py-1 rounded-md transition-colors ${
                                    !esCompacto58
                                        ? 'bg-white text-indigo-700 shadow-2xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                80 mm
                            </button>
                            <button
                                type="button"
                                onClick={() => setFormato('58mm')}
                                className={`px-2.5 py-1 rounded-md transition-colors ${
                                    esCompacto58
                                        ? 'bg-white text-indigo-700 shadow-2xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                58 mm
                            </button>
                        </div>

                        {onToggleAutoMostrar && (
                            <label className="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 bg-slate-50 px-2.5 py-1.5 rounded-lg border border-slate-200 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={Boolean(autoMostrar)}
                                    onChange={(e) => onToggleAutoMostrar(e.target.checked)}
                                    className="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                <span>Mostrar al cobrar</span>
                            </label>
                        )}
                    </div>
                </div>

                {/* Contenedor de papel térmico centrado */}
                <div className="flex-1 min-h-0 p-5 overflow-y-auto flex items-start justify-center bg-slate-100/90 print:p-0 print:bg-white print:overflow-visible">
                    <div
                        id="documento-boleta-termica"
                        className={`bg-white text-slate-950 font-mono shadow-md border border-slate-200 px-4 py-5 h-fit shrink-0 transition-all ${
                            esCompacto58
                                ? 'w-[240px] text-[11px] leading-snug'
                                : 'w-[320px] text-xs leading-relaxed'
                        }`}
                    >
                        {/* Borde perforado decorativo en pantalla */}
                        <div
                            className="no-imprimir border-b border-dotted border-slate-300 -mx-4 -mt-5 mb-3 h-2 bg-gradient-to-r from-slate-100 via-white to-slate-100"
                            aria-hidden="true"
                        />

                        {/* Encabezado del Comercio */}
                        <div className="text-center border-b border-dashed border-slate-400 pb-3 mb-3">
                            <p className="font-black text-sm uppercase tracking-wider text-black">
                                {boleta.negocio_nombre || 'GestiSoft'}
                            </p>
                            <p className="text-[11px] font-bold uppercase tracking-wide text-slate-800 mt-0.5">
                                COMPROBANTE DE VENTA
                            </p>
                            <p className="text-[10px] text-slate-600">
                                Control comercial interno · IVA incluido
                            </p>
                        </div>

                        {/* Metadatos del Documento */}
                        <div className="space-y-0.5 border-b border-dashed border-slate-400 pb-2.5 mb-2.5 text-[11px]">
                            <div className="flex justify-between gap-2">
                                <span className="text-slate-600">Folio:</span>
                                <span className="font-bold text-black">#{boleta.folio}</span>
                            </div>
                            <div className="flex justify-between gap-2">
                                <span className="text-slate-600">Fecha:</span>
                                <span className="text-black tabular-nums">{boleta.fecha} {boleta.hora}</span>
                            </div>
                            <div className="flex justify-between gap-2">
                                <span className="text-slate-600">Turno:</span>
                                <span className="text-black">#{boleta.turno_caja_id}</span>
                            </div>
                            <div className="flex justify-between gap-2">
                                <span className="text-slate-600">Cajero:</span>
                                <span className="text-black text-right truncate max-w-[160px]">{boleta.cajero}</span>
                            </div>
                        </div>

                        {/* Encabezado de Ítems */}
                        <div className="flex justify-between text-[10px] font-bold uppercase text-slate-700 border-b border-slate-300 pb-1 mb-1.5">
                            <span>Artículo / Cant.</span>
                            <span>Subtotal</span>
                        </div>

                        {/* Lista de Artículos */}
                        <div className="space-y-2 border-b border-dashed border-slate-400 pb-2.5 mb-2.5">
                            {items.map((item, idx) => (
                                <div key={item.id || `${item.sku}-${idx}`}>
                                    <p className="font-bold text-black break-words">
                                        {item.name}
                                    </p>
                                    <div className="flex justify-between items-baseline text-[11px] text-slate-700 tabular-nums">
                                        <span>
                                            {item.sku ? `[${item.sku}] ` : ''}
                                            {item.quantity} × {formatClp(item.price)}
                                        </span>
                                        <span className="font-bold text-black">
                                            {formatClp(item.subtotal)}
                                        </span>
                                    </div>
                                </div>
                            ))}
                        </div>

                        {/* Totales Tributarios */}
                        <div className="space-y-1 border-b border-dashed border-slate-400 pb-2.5 mb-2.5 tabular-nums">
                            <div className="flex justify-between text-[11px] text-slate-700">
                                <span>Artículos ({totalArticulos} un.)</span>
                                <span>Subtotal {formatClp(boleta.total)}</span>
                            </div>
                            <div className="flex justify-between text-[11px] text-slate-700">
                                <span>Monto Neto:</span>
                                <span>{formatClp(boleta.neto)}</span>
                            </div>
                            <div className="flex justify-between text-[11px] text-slate-700">
                                <span>IVA (19%):</span>
                                <span>{formatClp(boleta.iva)}</span>
                            </div>
                            <div className="flex justify-between items-baseline pt-1 border-t border-slate-300 text-sm font-black text-black">
                                <span>TOTAL A PAGAR</span>
                                <span>{formatClp(boleta.total)}</span>
                            </div>
                        </div>

                        {/* Medio de Pago y Vuelto */}
                        <div className="space-y-0.5 border-b border-dashed border-slate-400 pb-2.5 mb-3 text-[11px] tabular-nums">
                            <div className="flex justify-between">
                                <span className="text-slate-600">Medio de Pago:</span>
                                <span className="font-bold text-black">{boleta.payment_method}</span>
                            </div>
                            {boleta.payment_method === 'Efectivo' && boleta.amount_received !== null && (
                                <>
                                    <div className="flex justify-between">
                                        <span className="text-slate-600">Efectivo Recibido:</span>
                                        <span className="text-black">{formatClp(boleta.amount_received)}</span>
                                    </div>
                                    <div className="flex justify-between font-bold text-black">
                                        <span>Vuelto Entregado:</span>
                                        <span>{formatClp(boleta.change ?? 0)}</span>
                                    </div>
                                </>
                            )}
                        </div>

                        {/* Código de Verificación tipo Barcode SVG */}
                        <div className="flex flex-col items-center text-center pt-1">
                            <svg
                                width={Math.min(barcode.width * 1.4, esCompacto58 ? 170 : 230)}
                                height="30"
                                viewBox={`0 0 ${barcode.width} 30`}
                                className="mb-1"
                                aria-label={`Código de comprobante ${boleta.codigo_verificacion}`}
                            >
                                {barcode.bars.map((bar, i) => (
                                    <rect
                                        key={i}
                                        x={bar.x}
                                        y="0"
                                        width={bar.w}
                                        height="28"
                                        fill="#000000"
                                    />
                                ))}
                            </svg>
                            <p className="text-[10px] font-bold tracking-widest text-black">
                                {boleta.codigo_verificacion}
                            </p>
                            <p className="text-[10px] text-slate-700 mt-2 font-semibold">
                                ¡Gracias por su compra!
                            </p>
                            <p className="text-[9px] text-slate-500 mt-0.5">
                                Conserve este ticket para cambios o consultas en mostrador.
                            </p>
                        </div>

                        <div
                            className="no-imprimir border-t border-dotted border-slate-300 -mx-4 -mb-5 mt-4 h-2 bg-gradient-to-r from-slate-100 via-white to-slate-100"
                            aria-hidden="true"
                        />
                    </div>
                </div>

                {/* Pie de acciones */}
                <div className="no-imprimir px-5 py-3.5 bg-white border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <span className="text-[11px] text-slate-500">
                        Atajos: <kbd className="px-1.5 py-0.5 bg-slate-100 border border-slate-200 rounded font-mono font-bold text-slate-700">Enter</kbd> o <kbd className="px-1.5 py-0.5 bg-slate-100 border border-slate-200 rounded font-mono font-bold text-slate-700">P</kbd> imprimir · <kbd className="px-1.5 py-0.5 bg-slate-100 border border-slate-200 rounded font-mono font-bold text-slate-700">Esc</kbd> cerrar
                    </span>

                    <div className="flex items-center gap-2 ml-auto">
                        <button
                            type="button"
                            onClick={onClose}
                            className="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors"
                        >
                            Cerrar (Esc)
                        </button>
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors"
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            <span>Imprimir Boleta</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
