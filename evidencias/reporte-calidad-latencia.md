# Reporte Consolidado de Calidad, Seguridad y Latencia (`evidencias/reporte-calidad-latencia.md`)

**Versión Evaluada:** `v1.0.0-rc1`  
**Fecha de Medición:** 2026-12-08  
**Entorno de Ejecución:** Windows 11 · PHP `8.5.12` (12 hilos) · Node `24.20.0` / Vite `8.2.2` · MySQL local (latencias) y SQLite `:memory:` (suite PHPUnit y CI GitHub Actions).

---

## 1. Suite de Pruebas Automatizadas y Regresión

| Tipo de Prueba | Comando Ejecutado | Resultado Observado | Alcance |
| :--- | :--- | :---: | :--- |
| **Regresión Incremento 1 y 2** | `php artisan test --group=regresion` | **24 passed (92 assertions)** | Aislamiento Multi-Tenant, RBAC (`HTTP 403`), Kardex inmutable (`SoftDeletes`), recálculo de precios POS en servidor (`ADR-03`). |
| **Suite Completa (Integración + Seguridad + PBI-05)** | `php artisan test` | **87 passed (504 assertions)** | Incluye los 24 de regresión + `TurnoCajaTest`, `CajaTurnoSecurityTest` (`DEF-21`), `H03TiemposCajaTest`, `DashboardTest` (9 tests PBI-05 + `/up`) y `SeederReproducibilityTest` (`DEF-20`). |
| **Compilación Frontend (Producción)** | `npm run build` | **Exitoso (0 errores)** | Empaquetado Vite 8 (`1004` módulos, incluyendo `Dashboard` + `Chart.js`) en `4.51 s`. |
| **Trazabilidad Bidireccional** | `php scripts/validar-trazabilidad.php producto/semana-16/trazabilidad.csv` | **ÉXITO (0 errores)** | **49 filas analizadas**, **49 referencias a métodos en `tests/` verificadas físicamente**. |

---

## 2. Escenarios de Calidad Medibles (Latencias — 50 Muestras por Operación)

Fuente cruda reproducible: [`producto/semana-16/mediciones/latencias-20261208-1900.csv`](../producto/semana-16/mediciones/latencias-20261208-1900.csv)  
Resumen generado por script: [`producto/semana-16/mediciones/latencias-20261208-1900-resumen.txt`](../producto/semana-16/mediciones/latencias-20261208-1900-resumen.txt)  
Método: *Laravel Kernel Request Dispatcher (In-Process Benchmark)* contra **MySQL** (`$n = 50$`, percentil *Nearest-Rank* $\lceil p/100 \times n \rceil$), con aislamiento transaccional (`rollBack`) para no contaminar datasets demo.

| Operación Evaluada | Muestras ($n$) | Mínimo | Promedio | Percentil 90 ($p90$) | Percentil 95 ($p95$) | Máximo | Umbral $p95$ | Cumplimiento |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Búsqueda POS (`/pos/search`)** | 50 | 3.35 ms | 5.73 ms | 6.10 ms | **6.91 ms** | 69.50 ms | $\le 150.00\text{ ms}$ | **CUMPLE** |
| **Estado de Caja (`/caja/estado`)** | 50 | 2.99 ms | 4.09 ms | 5.44 ms | **5.72 ms** | 7.68 ms | $\le 300.00\text{ ms}$ | **CUMPLE** |
| **Checkout POS (`/pos/checkout`)** | 50 | 16.46 ms | 20.62 ms | 22.21 ms | **27.20 ms** | 52.83 ms | $\le 500.00\text{ ms}$ | **CUMPLE** |
| **Dashboard Analítico (`/dashboard`)** | 50 | 33.71 ms | 40.09 ms | 42.30 ms | **45.46 ms** | 86.14 ms | $\le 300.00\text{ ms}$ | **CUMPLE** |

*Limitación declarada:* Estas mediciones representan la latencia interna de procesamiento PHP + consultas reales a MySQL sin latencia de red WAN ni renderizado del navegador cliente.

---

## 3. Verificación de Seguridad Pre-Liberación

| Control | Riesgo Cubierto | Verificación Ejecutada | Estado |
| :--- | :--- | :--- | :---: |
| **Aislamiento Multi-Tenant (`HasNegocio` + `JOIN ventas.negocio_id`)** | `RSK-01`, `RSK-10` | `MultiTenantSecurityTest`, `DashboardTest::test_dashboard_aislamiento_multitenant_estricto` | **Verde** |
| **RBAC y Redirección de Cajero (`CheckRole`)** | `RSK-04` | `RoleSecurityTest`, `DashboardTest::test_cajero_es_redirigido_desde_dashboard_a_pos` | **Verde** |
| **Confianza Cero en Precios POS (`ADR-03`)** | `RSK-11` | `POSTest::test_venta_ignora_precio_enviado_por_cliente` | **Verde** |
| **Arqueo Ciego API/Props (`DEF-21` / `ADR-04`)** | `RSK-08` | `CajaTurnoSecurityTest::test_cajero_no_puede_ver_resumen_de_su_propio_turno_abierto_por_arqueo_ciego` | **Verde** |
| **Privacidad Props Inertia (`SPIKE-02`)** | `RSK-14` | `RoleSecurityTest::test_inertia_no_comparte_campos_sensibles` | **Verde** |
| **Invariante Kardex en Seed Limpio (`DEF-20`)** | `RSK-12`, `RSK-18` | `SeederReproducibilityTest` y auditoría directa en MySQL (`0` desfases en 50 SKUs) | **Verde** |
| **Secretos y `.env`** | Exposición de claves | `.env` en `.gitignore`; `APP_DEBUG=false` documentado en `docs/despliegue.md`; datasets 100% ficticios | **Verificado** |
