# Release Notes — GestiSoft `v1.0.0-rc1`

**Producto:** GestiSoft — Sistema SaaS Multi-Tenant de Punto de Venta (POS), Inventario y Analítica Comercial  
**Versión Candidata:** `v1.0.0-rc1` (sucesora de `v0.2.0-rc3`)  
**Fecha de Emisión:** 2026-12-08  
**Equipo Autor:** Grupo 6 — Rodrigo Bertolini (PO / Backend), Alan Troncoso (SM / QA & Seguridad), Luis Barrios (Frontend / UI-UX), Leonel Ayala (Fullstack / DB & Release)  
**Estado de Liberación:** **Release Candidate (`RC1`)** — Pendiente únicamente de la prueba independiente de transferencia por terceros (`TRF-01` a `TRF-05`) en Semana 17 para emitir el tag final `v1.0.0`.

---

## 1. Novedades Principales en `v1.0.0-rc1`

### 1.1 Implementación Completa de PBI-05: Dashboard Estadístico y Analítica Comercial
Se reemplaza la vista en construcción de `/dashboard` por un panel analítico gerencial en React 18 + `Chart.js` (`react-chartjs-2`) alimentado por [`DashboardController`](gestisoft-app/app/Http/Controllers/DashboardController.php):
* **Filtros Temporales (`RF-12`):** Últimos 7 días, Este Mes, Últimos 30 días, Últimos 90 días y Rango de Fechas Específicas (`fecha_inicio` / `fecha_fin`) con validación estricta en servidor.
* **Tarjetas KPI Ejecutivas:** Ingresos del Periodo (con desglose Neto e IVA), Pulso fijo de Últimos 7 Días (`RF-12`), Ticket Promedio y Tamaño de Canasta, más Alertas de Stock y Salud de Cuadratura de Cajas, comparando porcentualmente contra la ventana anterior equivalente.
* **Evolución Diaria y Media Móvil de 7 Días:** Gráfico combinado de barras diarias y curva de tendencia para distinguir la dirección real del negocio sin ruido diario.
* **Top 5 Productos Más Vendidos (`RF-13` / `AC-10`):** Gráfico horizontal con selector instantáneo entre **Unidades (Rotación)** e **Ingresos ($ CLP)**, preservando ventas históricas de productos eliminados con *SoftDeletes* (`ADR-05`).
* **Mix de Medios de Pago:** Distribución porcentual y monetaria entre Efectivo (gaveta) y canales digitales (Débito, Crédito, Transferencia).
* **Inteligencia de Inventario — Análisis ABC (Pareto 80/15/5) y Pronóstico 15 Días (`HU-06`):** Clasificación automática de productos en Clase A (vitales), Clase B (estables) y Clase C (baja rotación / capital estancado), ritmo diario de venta en 30 días, autonomía estimada en días y sugerencia de reposición a 15 días.
* **Análisis de Canasta (Combos Frecuentes):** Detección de los 3 pares de productos comprados juntos con mayor frecuencia en la misma boleta.
* **Ritmo del Mostrador:** Distribución de ventas por hora del día (detección de hora punta) y por día de la semana.
* **Manejo Estricto de Estado Vacío (`AC-11`):** Cuando no existen ventas en el periodo consultado, los gráficos se ocultan y se despliega el aviso `"No hay datos suficientes"` con acceso directo al POS.

### 1.2 Correcciones de Estabilización, Seguridad y Despliegue (`DEF-20` y `DEF-21`)
* **DEF-20 (Crítico de Despliegue):** Eliminación de `WithoutModelEvents` en [`DatabaseSeeder.php`](gestisoft-app/database/seeders/DatabaseSeeder.php) (que impedía ejecutar `php artisan migrate --seed` en instalaciones limpias al desactivar `HasNegocio`), protección contra sobreescritura de stock al re-ejecutar [`NegociosYProductosSeeder.php`](gestisoft-app/database/seeders/NegociosYProductosSeeder.php), e incorporación del seeder determinista e idempotente [`DemoVentasHistoricasSeeder.php`](gestisoft-app/database/seeders/DemoVentasHistoricasSeeder.php) con 105 días de historial hasta el día actual para `Completos Hugo` y `PokéStore TCG & Coleccionables` (respetando al 100% el invariante `Product.stock == SUM(MovimientoStock.diferencia)`), manteniendo `Heladería Dulce Crema` y `Boutique Urbana` sin ventas para demostración de `AC-11`.
* **DEF-21 (Seguridad Arqueo Ciego `ADR-04`):** Bloqueo `HTTP 403` en `GET /caja/resumen/{id}` si un cajero consulta su propio turno mientras permanece `abierto`, omisión de `ventas_efectivo` y `total_esperado` en `GET /caja/estado` y props de `POSController@index` para rol `cajero`, y refuerzo explícito de `negocio_id` en el filtro de cajeros de `CajaController@index`.

### 1.3 Paquete de Liberación, Operación y Transferencia (Semana 16–17)
Incorporación de la documentación operativa completa exigida para la entrega final:
* [`docs/guia-semana16.md`](docs/guia-semana16.md)
* [`docs/manual-usuario.md`](docs/manual-usuario.md)
* [`docs/despliegue.md`](docs/despliegue.md)
* [`docs/manual-operacion.md`](docs/manual-operacion.md) y [`docs/recuperacion.md`](docs/recuperacion.md)
* [`docs/arquitectura.md`](docs/arquitectura.md)
* [`evidencias/reporte-calidad-latencia.md`](evidencias/reporte-calidad-latencia.md) y [`evidencias/lista-transferencia.md`](evidencias/lista-transferencia.md)
* [`USO-IA.md`](USO-IA.md)

---

## 2. Alcance Vigente, Exclusiones y Limitaciones Conocidas

### Incluido (`PBI-01` a `PBI-05`)
* Inventario multi-tenant y Kardex inmutable con `SoftDeletes` (`PBI-01`).
* Punto de venta operado 100% por teclado y cálculo tributario exclusivo en servidor (`PBI-02`).
* Control de turnos de caja, arqueo ciego, auditoría histórica y acta imprimible (`PBI-03`).
* Gestión de usuarios bajo mínimo privilegio y RBAC estricto (`PBI-04`).
* Dashboard estadístico y analítica comercial (`PBI-05`).

### Excluciones Explícitas
* Facturación electrónica o integración directa con el Servicio de Impuestos Internos (SII).
* Integración con pasarelas de pago físicas/online (Transbank, MercadoPago) o gavetas USB.
* Exportación de reportes del Dashboard a PDF/Excel y gestión de costos de compra/COGS por SKU.
* Operación multi-sucursal y múltiples cajas concurrentes por tienda. *(Nota: los retiros parciales de efectivo durante el turno se planifican en el corte de estabilización inmediato del Incremento 3).*

### Limitaciones Declaradas
1. **Entorno de Entrega:** Validado para demostración en entorno local controlado (PHP 8.4/8.5 + MySQL 8/MariaDB + Vite/Node 22); no constituye un entorno productivo público con SLA ni TLS gestionado.
2. **Suite de Pruebas CI vs. Motor MySQL (`DEF-18`):** Las 87 pruebas automatizadas en CI corren sobre SQLite en memoria por portabilidad; el comportamiento de `restrictOnDelete()` en MySQL se verifica adicionalmente en el entorno local MySQL.
3. **Concurrencia de Caja (`DEF-14` / `DEF-17`):** Protegida mediante `lockForUpdate()` y reintentos transaccionales en backend; la concurrencia simultánea de dos cajeros sobre una misma caja física queda mitigada operacionalmente por turno exclusivo por usuario.
4. **Transferencia Externa (`TRF-01`–`TRF-05`):** La ejecución independiente por un tercero se completará y registrará en Semana 17 antes de promover `v1.0.0-rc1` a `v1.0.0`.
