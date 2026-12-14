# Release Notes — GestiSoft `v1.0.0`

**Producto:** GestiSoft — Sistema SaaS Multi-Tenant de Punto de Venta (POS), Inventario y Analítica Comercial  
**Versión Liberada:** `v1.0.0` (sucesora de `v1.0.0-rc1` y `v0.2.0-rc3`)  
**Fecha de Emisión:** 2026-12-13  
**Equipo Autor:** Grupo 6 — Rodrigo Bertolini (PO / Backend), Alan Troncoso (SM / QA & Seguridad), Luis Barrios (Frontend / UI-UX), Leonel Ayala (Fullstack / DB & Release)  
**Estado de Liberación:** **Liberada (`GO` — `GATE-01` a `GATE-06` cumplidos al 100%)** — Transferencia independiente `TRF-01` a `TRF-05` ejecutada y verificada por tercero externo el `2026-12-13`.

---

## 0. Cambios desde `v1.0.0-rc1` hacia `v1.0.0`
* **Hardening Pre-Defensa (PR #25) y Brechas de Segundo PC (PR #26):** Registro de controladores `Chart.js` en `Dashboard.jsx` (`DEF-22`), PHP `^8.4` en `composer.json`/`composer.lock`, `APP_DEBUG=false` por defecto, Lighthouse `100/100` en `/login`, `/pos`, `/cajas` y `/dashboard`, solución a `curl error 60`/Avast y PHP 8.4 Windows en `docs/despliegue.md`, recuperación ante Error `1813` en `docs/recuperacion.md`, eliminación de avisos `Deprecated` en scripts CSV (`validar-trazabilidad.php` y `medir-latencia.php`) y re-verificación HTTP (`APP_DEBUG=false` + `php artisan optimize`, `busqueda p95 = 86.71 ms`).
* **Cierre de Transferencia Externa (`TRF-01`–`TRF-05`, `2026-12-13`):** Ejecución independiente completa por **Franco Javier Cheuquen Briones** sobre `Windows 11 Home` + `PHP 8.4.28` + `MariaDB 11.4.14` (`main` commit `78fbdc3`), verificando instalación limpia, `107/107` pruebas, flujo POS/boleta/arqueo ciego, Dashboard + estado vacío, logs y reconstrucción limpia (`0` desfases Kardex).
* **Corrección `DEF-23` y Ajustes PowerShell/Windows (`release/v1.0.0`):** Corregido el recorte vertical del papel blanco en la vista previa de [`BoletaTermicaModal.jsx`](gestisoft-app/resources/js/Components/BoletaTermicaModal.jsx) (`items-start justify-center` + `h-fit shrink-0`), blindado en [`AccessibilityContractTest.php`](gestisoft-app/tests/Feature/AccessibilityContractTest.php) (`642` aserciones), más aclaraciones para PowerShell 5.1 (`npm.cmd`, `;extension_dir = "ext"`, `# DB_*` y `Get-Content ... | mysql`) en `docs/despliegue.md` y `docs/recuperacion.md`.

---

## 1. Novedades Principales Incorporadas en el Corte `v1.0.0`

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

### 1.2 Boleta Térmica POS (`F6`), Retiros Parciales (`F7`), Concurrencia Optimista (`lock_version`) y Estabilización (`DEF-14`, `DEF-18`, `DEF-20`, `DEF-21`)
* **Boleta Térmica Profesional de Venta (`PBI-02`, formatos `80 mm` y `58 mm`):** Vista previa e impresión automática tras cobrar en POS o reimpresión rápida mediante **`F6`** ([`BoletaTermicaModal.jsx`](gestisoft-app/resources/js/Components/BoletaTermicaModal.jsx)) y endpoint `GET /pos/boleta/{id}`, más botón **Imprimir Boleta** en `Cajas` (`/cajas`). Incluye Folio, fecha/hora, SKU, desglose Neto + IVA 19%, vuelto y código SVG, restringiendo al rol `cajero` solo su última boleta del turno activo para proteger el arqueo ciego (`ADR-04`).
* **Retiros Parciales de Efectivo con Autorización de Administrador (`PBI-03`):** Flujo completo con tabla `retiros_caja`, modelo `RetiroCaja` (`HasNegocio`) y endpoint `POST /caja/retirar`: operable directamente por el Administrador en POS (`F7`) o sobre cualquier turno abierto en `Cajas` (`/cajas`), y por el cajero desde POS (`F7`) únicamente mediante *Manager Override* presencial (correo y contraseña de un Administrador del mismo `negocio_id` verificados en servidor con límite de intentos; `HTTP 403` sin autorización y `HTTP 422` sin turno abierto). Registra al Administrador autorizador como responsable, protege el arqueo ciego y descuenta automáticamente de `total_esperado = monto_inicial + ventas_efectivo - monto_retiros`.
* **Control de Concurrencia Optimista (`DEF-14`):** Columna `turnos_caja.lock_version` incrementada en ventas POS y retiros de caja; rechazo con `HTTP 409 Conflict` si el cliente intenta retirar o cerrar turno sobre un estado desactualizado.
* **CI Staging sobre MySQL 8.0 (`DEF-18`):** Nuevo job `mysql-staging` en [`.github/workflows/tests.yml`](.github/workflows/tests.yml) y prueba [`MysqlReferentialIntegrityTest.php`](gestisoft-app/tests/Feature/MysqlReferentialIntegrityTest.php) que verifican el bloqueo físico `restrictOnDelete()` directamente sobre motor MySQL real.
* **Medición HTTP/cURL End-to-End (`127.0.0.1:8000`):** [`scripts/medir-latencia.php`](scripts/medir-latencia.php) ahora mide latencias reales sobre servidor HTTP (incluyendo sesión, CSRF y MySQL), obteniendo $p95 \le 155.96\text{ ms}$ en los 4 flujos críticos (`reporte-calidad-latencia.md`).
* **DEF-20 (Crítico de Despliegue):** Eliminación de `WithoutModelEvents` en [`DatabaseSeeder.php`](gestisoft-app/database/seeders/DatabaseSeeder.php) (que impedía ejecutar `php artisan migrate --seed` en instalaciones limpias al desactivar `HasNegocio`), protección contra sobreescritura de stock al re-ejecutar [`NegociosYProductosSeeder.php`](gestisoft-app/database/seeders/NegociosYProductosSeeder.php), e incorporación del seeder determinista e idempotente [`DemoVentasHistoricasSeeder.php`](gestisoft-app/database/seeders/DemoVentasHistoricasSeeder.php) con 105 días de historial y retiros parciales de ejemplo para `Completos Hugo` y `PokéStore TCG & Coleccionables` (respetando al 100% el invariante `Product.stock == SUM(MovimientoStock.diferencia)`), manteniendo `Heladería Dulce Crema` y `Boutique Urbana` sin ventas para demostración de `AC-11`.
* **DEF-21 (Seguridad Arqueo Ciego `ADR-04`):** Bloqueo `HTTP 403` en `GET /caja/resumen/{id}` si un cajero consulta su propio turno mientras permanece `abierto`, omisión de `ventas_efectivo`, `monto_retiros` y `total_esperado` en `GET /caja/estado` y props de `POSController@index` para rol `cajero`, y refuerzo explícito de `negocio_id` en el filtro de cajeros de `CajaController@index`.
* **DEF-22 y Hardening Final Pre-Transferencia (`2026-12-12`):** Registro explícito de `BarController`, `LineController` y `DoughnutController` en `Dashboard.jsx` para evitar fallas en el bundle de producción Vite 8; actualización de [`composer.json`](gestisoft-app/composer.json) a `"php": "^8.4"` sincronizado en `composer.lock`; configuración segura por defecto en [`.env.example`](gestisoft-app/.env.example) (`APP_DEBUG=false`, `APP_LOCALE=es`, `LOG_LEVEL=info`); mejoras WCAG 2.1 AA (contraste, `<label htmlFor>`, landmarks `<main>` / `skip-link`, `role="img"` en gráficos) auditadas con Lighthouse 13.8.0 (**`100/100`** en `/login`, `/pos`, `/cajas` y `/dashboard`) y blindadas por [`AccessibilityContractTest.php`](gestisoft-app/tests/Feature/AccessibilityContractTest.php) (`107` pruebas / `642` aserciones en verde tras incorporar la verificación de `DEF-23`).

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
* Punto de venta operado 100% por teclado, cálculo tributario exclusivo en servidor y **boleta térmica `58 mm` / `80 mm` (`F6`)** (`PBI-02`).
* Control de turnos de caja, **retiros parciales con autorización de Administrador (`F7` / *Manager Override*)**, **lock optimista (`lock_version`)**, arqueo ciego, auditoría histórica y acta imprimible (`PBI-03`).
* Gestión de usuarios bajo mínimo privilegio y RBAC estricto (`PBI-04`).
* Dashboard estadístico y analítica comercial (`PBI-05`).

### Exclusiones Explícitas
* Facturación electrónica o integración directa con el Servicio de Impuestos Internos (SII).
* Integración con pasarelas de pago físicas/online (Transbank, MercadoPago) o gavetas USB.
* Exportación de reportes del Dashboard a PDF/Excel y gestión de costos de compra/COGS por SKU.
* Operación multi-sucursal y múltiples cajas concurrentes por tienda.

### Limitaciones Declaradas
1. **Entorno de Entrega:** Validado para demostración en entorno local controlado (PHP 8.4/8.5 + MySQL 8/MariaDB + Vite/Node 22); no constituye un entorno productivo público con SLA ni TLS gestionado.
2. **Validación Empírica en Terreno (`H-01` / `H-03`):** Protocolo estructurado listo en [`investigacion/protocolo-piloto-terreno.md`](investigacion/protocolo-piloto-terreno.md); las métricas registradas a la fecha corresponden a *role-playing* en laboratorio y estimación KLM, a la espera de sesiones presenciales con locatarios reales.
3. **Concurrencia de Caja (`DEF-14` / `DEF-17`):** Protegida mediante `lockForUpdate()`, reintentos transaccionales y `lock_version` (`HTTP 409 Conflict`) en backend; la operación paralela de dos cajeros físicos en una misma gaveta queda restringida al modelo de turno exclusivo por usuario.
4. **Transferencia Externa (`TRF-01`–`TRF-05`):** **Completada (`2026-12-13`)** por tercero externo ajeno al Grupo 6 (**Franco Javier Cheuquen Briones**) sin asistencia verbal ([`evidencias/lista-transferencia.md`](evidencias/lista-transferencia.md)), validando despliegue limpio, `107/107` pruebas, flujo POS/boleta/arqueo ciego, Dashboard/estado vacío y recuperación, y motivando el cierre final de `DEF-23` y las mejoras Windows/PowerShell en `v1.0.0`.
