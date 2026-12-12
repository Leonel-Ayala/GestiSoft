# Reporte Consolidado de Calidad, Seguridad y Latencia (`evidencias/reporte-calidad-latencia.md`)

**Versión Evaluada:** `v1.0.0-rc1`  
**Fecha de Medición:** 2026-12-08  
**Entorno de Ejecución:** Windows 11 · PHP `8.5.12` (12 hilos) · Node `24.20.0` / Vite `8.2.2` · MySQL local (latencias HTTP, Kernel y prueba `MysqlReferentialIntegrityTest`), SQLite `:memory:` (suite rápida) y CI GitHub Actions (`sqlite` + `mysql:8.0` en `mysql-staging`).

---

## 1. Suite de Pruebas Automatizadas y Regresión

| Tipo de Prueba | Comando Ejecutado | Resultado Observado | Alcance |
| :--- | :--- | :---: | :--- |
| **Regresión Incremento 1 y 2** | `php artisan test --group=regresion` | **24 passed (92 assertions)** | Aislamiento Multi-Tenant, RBAC (`HTTP 403`), Kardex inmutable (`SoftDeletes`), recálculo de precios POS en servidor (`ADR-03`). |
| **Suite Completa (Integración + Seguridad + PBI-05 + Retiros + Boleta)** | `php artisan test` | **104 passed (610 assertions)** | Incluye los 24 de regresión + `TurnoCajaTest`, `CajaTurnoSecurityTest` (`DEF-21`), `RetiroCajaAndLockTest` (10 tests: *Manager Override* Admin, turno abierto y `lock_version`), `BoletaTermicaTest` (5 tests boleta `58/80 mm` y resguardo `ADR-04`), `MysqlReferentialIntegrityTest` (`DEF-18`), `H03TiemposCajaTest`, `DashboardTest` (9 tests PBI-05 + `/up`) y `SeederReproducibilityTest` (`DEF-20`). |
| **Integridad Referencial en MySQL 8 Real (`DEF-18`)** | `php vendor/phpunit/phpunit/phpunit tests/Feature/MysqlReferentialIntegrityTest.php` *(con `DB_CONNECTION=mysql`)* | **2 passed (8 assertions)** | Comprueba en motor InnoDB real la preservación de `SoftDeletes` y el bloqueo físico (`QueryException` / FK `restrictOnDelete`) al intentar borrar `products` con Kardex; automatizado además en CI (`mysql-staging`). |
| **Compilación Frontend (Producción)** | `npm run build` | **Exitoso (0 errores)** | Empaquetado Vite 8 (`1005` módulos, incluyendo `POS`, `BoletaTermicaModal`, `Caja` y `Dashboard` + `Chart.js`) en `4.94 s`. |
| **Trazabilidad Bidireccional** | `php scripts/validar-trazabilidad.php producto/semana-16/trazabilidad.csv` | **ÉXITO (0 errores)** | **57 filas analizadas**, referencias a métodos en `tests/` verificadas físicamente (`FILA-39` declarada honestamente `Pendiente` / protocolo en terreno). |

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

### 2.3 Comprobación Verificable de Accesibilidad y Ergonomía (`RNF-ACC-01`)
Inspección estática y funcional sobre `gestisoft-app/resources/js/`:
* **Operación 100% por teclado en mostrador:** El POS soporta el ciclo completo sin ratón mediante `14` indicadores `<kbd>` explícitos (`F2` abrir caja, `F4` buscar SKU, `Enter` agregar/confirmar, `F6` reimprimir última boleta, `F7` retiro con autorización Admin, `F8` cobrar, `F9` arqueo ciego, `P`/`Enter` imprimir boleta térmica y `Esc` cancelar/cerrar), conservando `autofocus` al cerrar modales.
* **Semántica ARIA y lectores de pantalla:** `39` etiquetas `<label htmlFor>` vinculadas, `7` atributos `aria-label`, `5` alertas con `role="alert"` (`2` regiones `aria-live`), diálogo modal accesible (`role="dialog"`, `aria-modal="true"`) y `79` formatos `tabular-nums` para lectura numérica alineada de montos.
* **Contraste y estado no dependiente solo del color:** Estados críticos (descuadre faltante/sobrante, alertas de stock en Dashboard, errores de autorización) acompañan el código cromático con iconografía y texto descriptivo explícito.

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
| **Secretos y `.env`** | Exposición de claves | `.env` en `.gitignore`; `APP_DEBUG=false` documentado en `docs/despliegue.md`; datasets 100% ficticios | **Verificado** |
