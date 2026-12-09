# PBI-05: Módulo Administrador - Dashboard Estadístico y Analítica Comercial

## 1. Definición del Ítem
- **ID:** PBI-05
- **Título:** Módulo Administrador: Dashboard Estadístico y Analítica Comercial
- **Historia de Usuario (Valor):** HU-06 - *Como administrador, quiero visualizar un panel con gráficos de mis ventas y productos más populares, para saber en qué inventario debo invertir más dinero.*
- **Evidencia y Necesidad:** Derivado de P01 (Ceguera comercial, uso de cuadernos) → Satisface N-07 (Visualizar rendimiento comercial gráficamente).
- **Responsable de Aclarar:** Rodrigo Bertolini
- **Estado:** **Implementado (Release Final v1.0.0 — Semanas 16–17).**
- **Contexto de Ejecución:** Postergado estratégicamente en el Incremento 2 mientras se consolidaba el flujo transaccional de ventas (`PBI-02`) y turnos de caja (`PBI-03`). Con la base transaccional estabilizada y datos multi-mes disponibles, se implementa para cerrar el 100% del Product Backlog previo a la liberación y transferencia final (`v1.0.0`).

## 2. Alcance Implementado (Release v1.0.0)
- **Incluye:**
  - Tarjetas KPI ejecutivas con comparación porcentual respecto al periodo anterior equivalente: Ingresos del Periodo (con desglose Neto e IVA), Pulso de Últimos 7 Días (`RF-12`), Ticket Promedio y Tamaño de Canasta, Alertas de Stock y Salud de Cuadratura de Cajas.
  - Barra de filtros temporales: `Últimos 7 días`, `Este Mes`, `Últimos 30 días`, `Últimos 90 días` y `Fechas Específicas` (`fecha_inicio` / `fecha_fin`) (`RF-12`).
  - Gráfico combinado (`Chart.js`) de **Ingresos Diarios + Media Móvil de 7 días** para detectar tendencia real sin ruido diario (`RF-12`).
  - Gráfico de **Top 5 Productos Más Vendidos** con selector instantáneo entre volumen de unidades (`RF-13` / `AC-10`) y monto recaudado (`$ CLP`).
  - **Mix de Medios de Pago** (Efectivo gaveta vs. canales digitales).
  - **Análisis ABC de Inventario (Pareto 80/15/5)** + **Pronóstico de Autonomía y Sugerencia de Compra (15 días)** + **Detección de Capital Estancado (Clase C)**, con explicaciones simples para dueños de local (*"¿Para qué sirve?"*).
  - **Análisis de Canasta (Combos Frecuentes):** Top 3 pares de productos comprados juntos en la misma boleta.
  - **Ritmo del Mostrador:** Gráficos de Ventas por Hora del Día (`08:00–22:00`) y por Día de la Semana (`Lunes–Domingo`).
  - **Tratamiento del "Estado Vacío" (`AC-11`):** Ocultamiento total de gráficos y mensaje explícito `"No hay datos suficientes"` cuando no existen ventas en el rango evaluado.
- **No Incluye (Fuera de Alcance Explícito):**
  - Exportación de reportes a PDF o Excel.
  - Edición de márgenes de costo/COGS por producto (requeriría migración de esquema no contemplada en el cierre).
  - Integración con SII o pasarelas externas.

## 3. Requisitos y Aceptación
- **Requisitos Satisfechos:** RF-12, RF-13, RF-11 (redirección segura de cajero)
- **Criterios de Aceptación:** AC-10 (Normal), AC-11 (Estado vacío/Límite)
- **Verificación Automatizada:** `tests/Feature/DashboardTest.php`
