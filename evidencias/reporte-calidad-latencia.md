# Reporte Consolidado de Calidad, Seguridad y Latencia (`evidencias/reporte-calidad-latencia.md`)

**Versión Evaluada:** `v1.0.0` *(evaluada desde `v1.0.0-rc1` + cierre de transferencia externa `2026-12-13` y `DEF-23`)*  
**Fecha de Medición:** 2026-12-08 (latencias HTTP/Kernel) · 2026-12-12 (auditoría Lighthouse WCAG 2.1 AA y ensayo segundo PC) · 2026-12-13 (re-verificación HTTP post-PR #25 con `APP_DEBUG=false` + `php artisan optimize`)  
**Entorno de Ejecución:** Windows 11 · PHP `8.5.12` (12 hilos) · Node `24.20.0` / Vite `8.2.2` · Microsoft Edge headless (Lighthouse `13.8.0`) · MySQL local y CI GitHub Actions (`sqlite` + `mysql:8.0` en `mysql-staging`).

---

## 1. Suite de Pruebas Automatizadas y Regresión

| Tipo de Prueba | Comando Ejecutado | Resultado Observado | Alcance |
| :--- | :--- | :---: | :--- |
| **Regresión Incremento 1 y 2** | `php artisan test --group=regresion` | **24 passed (92 assertions)** | Aislamiento Multi-Tenant, RBAC (`HTTP 403`), Kardex inmutable (`SoftDeletes`), recálculo de precios POS en servidor (`ADR-03`). |
| **Suite Completa (Integración + Seguridad + PBI-05 + Retiros + Boleta + Accesibilidad)** | `php artisan test` | **107 passed (642 assertions)** | Incluye los 24 de regresión + `TurnoCajaTest`, `CajaTurnoSecurityTest` (`DEF-21`), `RetiroCajaAndLockTest` (10 tests: *Manager Override* Admin, turno abierto y `lock_version`), `BoletaTermicaTest` (5 tests boleta `58/80 mm` y resguardo `ADR-04`), `MysqlReferentialIntegrityTest` (`DEF-18`), `H03TiemposCajaTest`, `DashboardTest` (9 tests PBI-05 + `/up`), `SeederReproducibilityTest` (`DEF-20`) y `AccessibilityContractTest` (3 tests WCAG/contratos incl. `DEF-23`). |
| **Integridad Referencial en MySQL 8 Real (`DEF-18`)** | `php vendor/phpunit/phpunit/phpunit tests/Feature/MysqlReferentialIntegrityTest.php` *(con `DB_CONNECTION=mysql`)* | **2 passed (8 assertions)** | Comprueba en motor InnoDB real la preservación de `SoftDeletes` y el bloqueo físico (`QueryException` / FK `restrictOnDelete`) al intentar borrar `products` con Kardex; automatizado además en CI (`mysql-staging`). |
| **Compilación Frontend (Producción)** | `npm run build` | **Exitoso (0 errores)** | Empaquetado Vite 8 (`1005` módulos, incluyendo `POS`, `BoletaTermicaModal`, `Caja` y `Dashboard` + controladores `Chart.js` registrados) sin errores en `public/build/`. |
| **Trazabilidad Bidireccional** | `php scripts/validar-trazabilidad.php producto/semana-16/trazabilidad.csv` | **ÉXITO (0 errores)** | **58 filas analizadas**, referencias a métodos en `tests/` verificadas físicamente (`FILA-39` declarada honestamente `Pendiente` / protocolo en terreno). |

---

## 2. Escenarios de Calidad Medibles (Latencias)

### 2.1 Medición End-to-End HTTP / cURL (`http://127.0.0.1:8000` + MySQL Real, $n = 30$)

Fuente cruda reproducible: [`producto/semana-16/mediciones/latencias-20261208-2347.csv`](../producto/semana-16/mediciones/latencias-20261208-2347.csv)  
Resumen generado por script: [`producto/semana-16/mediciones/latencias-20261208-2347-resumen.txt`](../producto/semana-16/mediciones/latencias-20261208-2347-resumen.txt)  
Método: Peticiones HTTP reales vía `cURL` (sesión + cookie + `X-XSRF-TOKEN`) contra `php artisan serve` y **MySQL local** ($n = 30$ muestras por operación, percentil *Nearest-Rank* $\lceil p/100 \times n \rceil$), incluyendo sobrecarga completa de red loopback TCP, sesión en BD, CSRF y serialización de respuesta (`HTTP 200`/`302`).

| Operación Evaluada (HTTP Real) | Muestras ($n$) | Mínimo | Promedio | Percentil 90 ($p90$) | Percentil 95 ($p95$) | Máximo | Umbral $p95$ | Cumplimiento |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Búsqueda POS (`/pos/search`)** | 30 | 33.68 ms | 45.63 ms | 51.83 ms | **56.23 ms** | 59.99 ms | $\le 150.00\text{ ms}$ | **CUMPLE** |
| **Estado de Caja (`/caja/estado`)** | 30 | 31.54 ms | 44.61 ms | 52.34 ms | **53.07 ms** | 84.28 ms | $\le 300.00\text{ ms}$ | **CUMPLE** |
| **Checkout POS (`/pos/checkout`)** | 30 | 58.21 ms | 73.12 ms | 83.83 ms | **84.80 ms** | 139.89 ms | $\le 500.00\text{ ms}$ | **CUMPLE** |
| **Dashboard Analítico (`/dashboard`)** | 30 | 69.37 ms | 95.46 ms | 113.76 ms | **155.96 ms** | 193.54 ms | $\le 300.00\text{ ms}$ | **CUMPLE** |

### 2.1.1 Re-verificación HTTP Post-PR #25 (`APP_DEBUG=false` + `php artisan optimize`, `2026-12-13`, $n = 30$)

Fuente cruda reproducible: [`producto/semana-16/mediciones/latencias-20261213-1133.csv`](../producto/semana-16/mediciones/latencias-20261213-1133.csv)  
Resumen generado por script: [`producto/semana-16/mediciones/latencias-20261213-1133-resumen.txt`](../producto/semana-16/mediciones/latencias-20261213-1133-resumen.txt)  
Motivo: Tras detectar en el ensayo de segundo PC de Luis Barrios (`Windows 11 Pro`, `PHP 8.4.28`, `MariaDB 10.4.32`, `APP_DEBUG=true`, antivirus Avast con inspección HTTPS activa) una latencia inicial en frío de `10.662 ms` que elevó `busqueda` a $p95 = 252.76\text{ ms}$ (mientras `estado_caja` marcó $248.95\text{ ms}$ y `dashboard` $296.62\text{ ms}$, ambos `CUMPLE`), se repitió la medición HTTP oficial bajo configuración de entrega (`APP_DEBUG=false`, `php artisan optimize`, sin proxy HTTPS local, `MySQL 8.4.3`), verificando cumplimiento amplio de los umbrales:

| Operación Evaluada (HTTP con `optimize`) | Muestras ($n$) | Mínimo | Promedio | Percentil 90 ($p90$) | Percentil 95 ($p95$) | Máximo | Umbral $p95$ | Cumplimiento |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Búsqueda POS (`/pos/search`)** | 30 | 16.44 ms | 30.95 ms | 34.68 ms | **86.71 ms** | 89.29 ms | $\le 150.00\text{ ms}$ | **CUMPLE** |
| **Estado de Caja (`/caja/estado`)** | 30 | 15.75 ms | 22.73 ms | 33.50 ms | **35.49 ms** | 38.12 ms | $\le 300.00\text{ ms}$ | **CUMPLE** |
| **Dashboard Analítico (`/dashboard`)** | 30 | 49.61 ms | 62.04 ms | 75.08 ms | **86.70 ms** | 108.92 ms | $\le 300.00\text{ ms}$ | **CUMPLE** |

*(Nota: La medición anterior del 2026-12-08 conserva la muestra de `Checkout POS` con turno abierto `p95 = 84.80 ms`. Con `APP_DEBUG=false` y cachés optimizadas, las tres rutas consultadas mantienen holgura sobre los umbrales fijados.)*

### 2.2 Medición Interna Laravel Kernel (`$n = 50$`, Referencia Histórica)

Fuente cruda reproducible: [`producto/semana-16/mediciones/latencias-20261208-1900.csv`](../producto/semana-16/mediciones/latencias-20261208-1900.csv)  
Resumen generado por script: [`producto/semana-16/mediciones/latencias-20261208-1900-resumen.txt`](../producto/semana-16/mediciones/latencias-20261208-1900-resumen.txt)  
Método: *Laravel Kernel Request Dispatcher (In-Process Benchmark)* contra **MySQL** ($n = 50$, percentil *Nearest-Rank* $\lceil p/100 \times n \rceil$), con aislamiento transaccional (`rollBack`).

| Operación Evaluada (Kernel) | Muestras ($n$) | Mínimo | Promedio | Percentil 90 ($p90$) | Percentil 95 ($p95$) | Máximo | Umbral $p95$ | Cumplimiento |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Búsqueda POS (`/pos/search`)** | 50 | 3.35 ms | 5.73 ms | 6.10 ms | **6.91 ms** | 69.50 ms | $\le 150.00\text{ ms}$ | **CUMPLE** |
| **Estado de Caja (`/caja/estado`)** | 50 | 2.99 ms | 4.09 ms | 5.44 ms | **5.72 ms** | 7.68 ms | $\le 300.00\text{ ms}$ | **CUMPLE** |
| **Checkout POS (`/pos/checkout`)** | 50 | 16.46 ms | 20.62 ms | 22.21 ms | **27.20 ms** | 52.83 ms | $\le 500.00\text{ ms}$ | **CUMPLE** |
| **Dashboard Analítico (`/dashboard`)** | 50 | 33.71 ms | 40.09 ms | 42.30 ms | **45.46 ms** | 86.14 ms | $\le 300.00\text{ ms}$ | **CUMPLE** |

*Limitación declarada:* La medición HTTP loopback complementa la medición interna de Kernel con el costo real del servidor HTTP, sesiones y CSRF, aunque sigue ejecutándose en localhost sin latencia de red WAN ni renderizado del navegador cliente.

### 2.3 Auditoría de Accesibilidad WCAG 2.1 AA con Lighthouse (`RNF-ACC-01`)

* **Método y entorno:** Ejecución automatizada reproducible con [`scripts/auditar-accesibilidad.mjs`](../scripts/auditar-accesibilidad.mjs) (`Lighthouse 13.8.0` sobre Microsoft Edge headless en `http://127.0.0.1:8000` + MySQL local autenticado como `pokemon@gestisoft.cl`, `2026-12-12`).
* **Evidencia cruda:** [`producto/semana-16/mediciones/accesibilidad-20261212-resumen.txt`](../producto/semana-16/mediciones/accesibilidad-20261212-resumen.txt) y pruebas de contrato [`AccessibilityContractTest.php`](../gestisoft-app/tests/Feature/AccessibilityContractTest.php).
* **Umbral objetivo:** Puntaje Lighthouse Accessibility $\ge 90/100$, contraste WCAG AA ($\ge 4.5:1$), `<html lang="es">`, landmarks (`<main>`, `skip-link`), `<label htmlFor>` asociado y `aria-label` descriptivos en gráficos `Chart.js`.

| Ruta Evaluada | Puntaje Lighthouse | Contraste WCAG AA | Etiquetas (`label` / `select-name`) | Botones / Enlaces / Lang / ARIA / Headings | Estado |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **`/login`** *(Público)* | **100 / 100** | `PASS` | `PASS` | `PASS` *(landmarks, `<h1 class="sr-only">`)* | **CUMPLE** |
| **`/pos`** *(Mostrador)* | **100 / 100** | `PASS` | `PASS` | `PASS` *(100% teclado `F2`–`F9`, `role="alert"`, `aria-live`)* | **CUMPLE** |
| **`/cajas`** *(Auditoría)* | **100 / 100** | `PASS` | `PASS` | `PASS` *(filtros `<label htmlFor>` y `role="dialog"`)* | **CUMPLE** |
| **`/dashboard`** *(PBI-05)* | **100 / 100** | `PASS` | `N/A` *(sin inputs)* | `PASS` *(5 gráficos con `role="img"` + `aria-label`, `ChartJS` controllers `DEF-22` corregido)* | **CUMPLE** |

**Cobertura ergonómica complementaria verificada en `gestisoft-app/resources/js/`:**
* Operación completa del POS por teclado mediante `14` indicadores `<kbd>` (`F2`, `F4`, `Enter`, `F6`, `F7`, `F8`, `F9`, `P`, `Esc`), `39` etiquetas `<label htmlFor>` en código, `2` regiones `aria-live`, `5` alertas `role="alert"`, `79` formatos `tabular-nums` y estados acompañados de icono y texto descriptivo (sin depender solo del color).

---

## 3. Verificación de Seguridad Pre-Liberación

| Control | Riesgo Cubierto | Verificación Ejecutada | Estado |
| :--- | :--- | :--- | :---: |
| **Aislamiento Multi-Tenant (`HasNegocio` + `JOIN ventas.negocio_id`)** | `RSK-01`, `RSK-10` | `MultiTenantSecurityTest`, `DashboardTest::test_dashboard_aislamiento_multitenant_estricto`, `BoletaTermicaTest` | **Verde** |
| **RBAC y Autorización Manager Override (`CheckRole` + `RateLimiter`)** | `RSK-04`, `RSK-16` | `RoleSecurityTest`, `RetiroCajaAndLockTest` (`403` sin autorización Admin / `429` fuerza bruta) | **Verde** |
| **Confianza Cero en Precios POS (`ADR-03`)** | `RSK-11` | `POSTest::test_venta_ignora_precio_enviado_por_cliente` | **Verde** |
| **Arqueo Ciego API/Props (`DEF-21` / `ADR-04`)** | `RSK-08` | `CajaTurnoSecurityTest::test_cajero_no_puede_ver_resumen_de_su_propio_turno_abierto_por_arqueo_ciego` | **Verde** |
| **Privacidad Props Inertia (`SPIKE-02`)** | `RSK-14` | `RoleSecurityTest::test_inertia_no_comparte_campos_sensibles` | **Verde** |
| **Invariante Kardex en Seed Limpio (`DEF-20`)** | `RSK-12`, `RSK-18` | `SeederReproducibilityTest` y auditoría directa en MySQL (`0` desfases en 50 SKUs) | **Verde** |
| **Secretos y `.env`** | Exposición de claves / trazas | `.env` en `.gitignore`; `.env.example` predefinido con `APP_DEBUG=false`, `APP_LOCALE=es`, `LOG_LEVEL=info`; verificado en `AccessibilityContractTest`; datasets 100% ficticios | **Verificado** |
