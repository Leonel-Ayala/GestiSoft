# Declaración de Uso de Asistencia de IA y Verificación Humana (`USO-IA.md`)

**Proyecto:** GestiSoft (`v1.0.0`)  
**Asignatura:** Taller de Desarrollo de Software (INF524) — Semanas 16 y 17  
**Responsables de Verificación:** Leonel Ayala, Alan Troncoso, Luis Barrios, Rodrigo Bertolini

---

## 1. Propósito de esta Declaración
En cumplimiento de las prácticas de transparencia técnica y del Anexo B de la Guía de Liberación y Transferencia, el equipo declara el alcance en que se utilizó asistencia de herramientas de Inteligencia Artificial (IA) durante el desarrollo, estabilización y documentación del producto, junto con los mecanismos humanos y automatizados mediante los cuales se verificó cada resultado.

---

## 2. Áreas de Uso y Verificación Efectiva

| Área de Trabajo | Uso de Asistencia IA | Verificación Humana y Evidencia Técnica Obligatoria |
| :--- | :--- | :--- |
| **Diseño y Código de PBI-05 (`DashboardController.php` y `Dashboard.jsx`)** | Propuesta de agregaciones portables SQLite/MySQL, análisis ABC/Pareto, pronóstico de reposición y layout responsivo con `Chart.js`. | Revisión de aislamiento multi-tenant (`ventas.negocio_id`), compatibilidad con `ONLY_FULL_GROUP_BY`, ejecución de `npm run build` y 9 pruebas automatizadas en `tests/Feature/DashboardTest.php`. |
| **Seeders Reproducibles (`DemoVentasHistoricasSeeder.php`, corrección `DEF-20`)** | Generación determinista de datos históricos de demostración y corrección de `WithoutModelEvents`. | Verificación directa en SQLite en memoria (`SeederReproducibilityTest.php`) y en MySQL local confirmando **0 desfases** en el invariante `Product.stock == SUM(MovimientoStock.diferencia)`. |
| **Endurecimiento de Seguridad (`DEF-21` en `CajaController` / `POSController`)** | Identificación de exposición residual de `total_esperado` al cajero en endpoints JSON y props de Inertia. | Revisión manual de flujos de arqueo ciego y validación mediante `CajaTurnoSecurityTest::test_cajero_no_puede_ver_resumen_de_su_propio_turno_abierto_por_arqueo_ciego`. |
| **Diseño y Código de Boleta Térmica y Retiros con Autorización Admin (`POS` / `Caja`)** | Maquetación térmica `58/80 mm` (`BoletaTermicaModal.jsx`), *Manager Override* (`CajaController@retirar` + `RateLimiter`) y versionado `lock_version`. | Revisión de aislamiento `HasNegocio`, protección `ADR-04` (sin enumerar boletas previas en `GET /pos/boleta/{id}`), pruebas `BoletaTermicaTest` (5) y `RetiroCajaAndLockTest` (10). |
| **Pruebas Automatizadas, MySQL Staging, Lighthouse y Benchmarks** | Redacción inicial de escenarios PHPUnit, job `mysql-staging`, auditoría automatizada WCAG y extensión HTTP/cURL de `scripts/medir-latencia.php`. | Ejecución real de las 24 pruebas de regresión (`--group=regresion`), las **107 pruebas completas (642 aserciones)** en verde, prueba `restrictOnDelete` en MySQL real, benchmarks Kernel (`n=50`) + HTTP (`n=30`) y Lighthouse 13.8.0 (**100/100** en las 4 rutas críticas). |
| **Asistencia Técnica en Ensayos Multi-PC y Transferencia Externa** | Apoyo en español (Antigravity) para diagnosticar entorno, ejecutar/cronometrar comandos locales y estructurar el reporte real (`TRF-01`–`TRF-05`, `2026-12-13`). | Ejecución real en PC limpio de `Franco Javier Cheuquen Briones` (Windows 11 Home, PHP 8.4.28, MariaDB 11.4.14) recogiendo opiniones humanas reales de `TRF-03`/`TRF-04` y las brechas que originaron `DEF-23` sin fabricar datos. |
| **Documentación Operativa y de Liberación** | Estructuración inicial de manuales técnicos, notas de versión y matriz de trazabilidad. | Contraste directo contra archivos, rutas (`routes/web.php`), migraciones y resultados reales de comandos; validación automática mediante `scripts/validar-trazabilidad.php`. |

---

## 3. Reglas de Gobernanza Aplicadas por el Equipo
1. **Ningún código o documento generado se acepta sin ejecución verificable:** Todo cambio pasó por compilación (`npm run build`), suite PHPUnit y revisión de invariantes.
2. **Prohibición de cifras o evidencias simuladas:** Los tiempos de latencia, conteos de pruebas y resultados de la transferencia externa (`evidencias/lista-transferencia.md`) corresponden íntegramente a ejecuciones reales medidas y verificadas.
3. **Defensa autónoma:** Todo el equipo domina el flujo completo de los módulos `PBI-01` a `PBI-05`, sus decisiones arquitectónicas (`ADR-01` a `ADR-07`) y las limitaciones declaradas.
