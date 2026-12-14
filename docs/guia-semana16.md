# GUÍA DE TRABAJO EN EQUIPO — SEMANAS 16 Y 17
## Liberar y Transferir el Producto (`docs/guia-semana16.md`)

* **Asignatura:** Taller de Desarrollo de Software (INF524)
* **Docentes:** Héctor Tejo Uval y Jerman Espíndola Sandoval — Facultad de Ingeniería UCM
* **Equipo:** Grupo 6 — **GestiSoft**
* **Integrantes:** Leonel Ayala (Fullstack / DB & Release), Alan Troncoso (Scrum Master / QA & Seguridad), Luis Barrios (Frontend / UI-UX), Rodrigo Bertolini (Product Owner / Backend & Auditoría)
* **Versión Liberada:** `v1.0.0` (sucesora de `v1.0.0-rc1` y `v0.2.0-rc3`)
* **Instancia de Evaluación:** Cuarta Demostración y Defensa Final (Semana 18)

> **Pregunta rectora:** *¿Qué evidencias prueban que un tercero puede desplegar, usar y continuar el producto sin depender de sus autores?*

---

## 1. Propósito y Resultados Esperados

| Resultado | Definición de Trabajo | Evidencia Mínima |
| :--- | :--- | :--- |
| **Aprender** | Procesar observaciones de la 3.ª defensa y ejecutar auditoría técnica de pre-liberación. | Sección 2 (pendiente acta S15) + cierre de `DEF-20` y `DEF-21`. |
| **Enfocar** | Cerrar el Product Backlog (`PBI-05`) sin romper invariantes y fijar criterios bloqueantes **Go/No-Go**. | [`PBI-05.md`](../producto/backlog/PBI-05.md) + Sección 6 y 7 (`GATE-01`–`GATE-06`). |
| **Liberar** | Construir, probar en limpio, medir latencias y empaquetar una versión identificable (`GO`). | `v1.0.0` + [`NOTAS-VERSION.md`](../NOTAS-VERSION.md) + `107` tests verdes (`642` aserciones) + CI `mysql-staging`. |
| **Transferir** | Documentar instalación, uso, operación y recuperación para ejecución independiente por terceros. | [`despliegue.md`](despliegue.md), [`manual-usuario.md`](manual-usuario.md), [`manual-operacion.md`](manual-operacion.md), [`recuperacion.md`](recuperacion.md), [`lista-transferencia.md`](../evidencias/lista-transferencia.md). |

---

## 2. Retroalimentación de la Tercera Defensa (Semana 15)

> **Declaración explícita de estado:** Al cierre de esta preparación pre-defensa, el equipo aún no ha recibido la rúbrica oficial evaluada de la 3.ª defensa (Semana 15). Para no simular hechos ni inventar observaciones docentes ficticias, se deja trazado el pendiente formal junto al registro de los compromisos técnicos asumidos en la Defensa 3 (Slide 26) y los hallazgos detectados en auditoría interna previa a la liberación (`DEF-20`, `DEF-21` y `DEF-22`).

| ID | Observación / Compromiso Verificable | Severidad | Decisión / Acción | Evidencia |
| :---: | :--- | :---: | :--- | :--- |
| **OBS-S15-PEND** | Retroalimentación oficial docente de Semana 15 no emitida previo al cierre. | Informativa | Rúbrica oficial S15 no emitida por docentes previo al cierre; auditoría interna cerrada (`AUD-INT-01..02` / `PROM-DEF3-01..04`) y eventuales observaciones docentes se atenderán en `v1.0.1`. | Rúbrica S15 no emitida previo al cierre |
| **PROM-DEF3-01** | Compromiso Slide 26 Def. 3: completar Dashboard estadístico (`PBI-05`), manteniendo `/dashboard` sin códigos internos `RF` visibles al dueño. | Media / Valor | Implementación completa de `DashboardController.php` + `Dashboard.jsx` con micro-guías en español y `BarController`/`LineController`/`DoughnutController` (`DEF-22`). | `DashboardTest.php` (`9` tests) + `AccessibilityContractTest.php` |
| **PROM-DEF3-02** | Compromiso Slide 26 + Limitación #1 Def. 3: implementar retiros parciales de efectivo y concurrencia de caja (`DEF-14`). | Alta | Tabla `retiros_caja`, autorización *Manager Override* de Administrador en `F7`/`/cajas`, turno abierto obligatorio (`422`) y `lock_version` (`HTTP 409`). | `RetiroCajaAndLockTest.php` (`10` tests verdes) |
| **PROM-DEF3-03** | Limitación #2 Def. 3 (`DEF-18`): comprobar integridad referencial `restrictOnDelete()` sobre MySQL 8 real de staging. | Alta | Nuevo job `mysql-staging` (`mysql:8.0`) en `.github/workflows/tests.yml` + prueba física InnoDB. | `MysqlReferentialIntegrityTest.php` (`2` tests verdes) |
| **PROM-DEF3-04** | Limitación #3 Def. 3: medir latencias end-to-end vía HTTP real con sesión/CSRF y navegador (`Lighthouse`). | Media | Extensión HTTP/cURL de `scripts/medir-latencia.php` ($n=30$) y auditoría Lighthouse WCAG 2.1 AA en `scripts/auditar-accesibilidad.mjs`. | `latencias-20261208-2347-resumen.txt` + `accesibilidad-20261212-resumen.txt` |
| **AUD-INT-01** | Auditoría interna detectó que `DatabaseSeeder` desactivaba `HasNegocio` (`WithoutModelEvents`), fallando `migrate --seed` en limpio (`DEF-20`). | Bloqueante | Corregido en `DatabaseSeeder.php`, `NegociosYProductosSeeder.php` y creación de `DemoVentasHistoricasSeeder.php`. | `SeederReproducibilityTest.php` |
| **AUD-INT-02** | Auditoría interna detectó exposición residual de `total_esperado` al cajero en `/caja/resumen/{id}` abierto (`DEF-21`). | Alta | Bloqueo `403` para resumen abierto al cajero y omisión de saldo esperado en API/props y boletas previas (`F6`). | `CajaTurnoSecurityTest.php` + `BoletaTermicaTest.php` |

---

## 3. Retrospectiva y Acuerdos Finales

| Tipo | Práctica Observada | Acción Verificable | Responsable / Fecha |
| :--- | :--- | :--- | :--- |
| **Mantener** | Suite de regresión separada (`--group=regresion`) y CI verde antes de fusionar. | Exigir `24/24` regresión + `107/107` suite completa (`642` aserciones) + job `mysql-staging` en verde. | Alan Troncoso / S16–S17 |
| **Corregir** | Seeders no probados contra base de datos limpia en CI. | Incorporar `SeederReproducibilityTest` y `MysqlReferentialIntegrityTest` en GitHub Actions. | Leonel Ayala / S16 (Completado) |
| **Detener** | Dejar vistas con textos "En construcción" o postergar estabilización prometida en Defensa 3. | Completar `PBI-05`, boleta térmica (`F6`), retiros parciales con autorización Admin (`F7` / `/cajas`), `lock_version` (`HTTP 409`), medición HTTP y paquete documental en español (`NOTAS-VERSION.md`, `USO-IA.md`). | Luis Barrios / S16 (Completado) |
| **Comenzar** | Ensayo real de instalación, uso y recuperación por un revisor externo sin guía oral. | Protocolo `TRF-01` a `TRF-05` **ejecutado el `2026-12-13`** (Franco Javier Cheuquen Briones) y brechas (`DEF-23` y ajustes Windows/PowerShell) cerradas. | Rodrigo Bertolini y Equipo (`Completado`) |

---

## 4. Diagnóstico de Preparación del Producto

| Área | Estado Observado | Evidencia / Ubicación | Brecha / Acción |
| :--- | :--- | :--- | :--- |
| **Flujos principales (`PBI-01`–`PBI-05`)** | Operativos | `InventoryTest`, `POSTest`, `TurnoCajaTest`, `RoleSecurityTest`, `DashboardTest` | Mantener verde ante ajustes finales |
| **Regresión entre incrementos** | Verde | `php artisan test --group=regresion` (`24 passed, 92 assertions`) | Ejecutar en cada PR de S17 |
| **Seguridad y privacidad** | Verificada | `MultiTenantSecurityTest`, `RoleSecurityTest`, `CajaTurnoSecurityTest` (`DEF-21`) | Verificar `.env` sin secretos al entregar |
| **Despliegue reproducible** | Verificado en local (`SQLite`, `MySQL 8` y `MariaDB 11.4`) | [`docs/despliegue.md`](despliegue.md) + `SeederReproducibilityTest` + ensayo externo `TRF-01` | Validar además ajustes PowerShell 5.1 documentados (`Completado`) |
| **Operación y recuperación** | Documentado y verificado en 3 ensayos | Endpoint `/up`, [`docs/manual-operacion.md`](manual-operacion.md), [`docs/recuperacion.md`](recuperacion.md) | Restauración limpia probada en `TRF-05` (`0` desfases Kardex) |
| **Transferencia por terceros** | **Ejecutada (`2026-12-13`)** | [`evidencias/lista-transferencia.md`](../evidencias/lista-transferencia.md) | `TRF-01` a `TRF-05` completados por Franco Javier Cheuquen Briones |

---

## 5. Objetivo de Liberación, Audiencia y Límites

| Campo | Definición |
| :--- | :--- |
| **Audiencia / destinatario** | Equipo docente INF524, revisor externo de transferencia cruzada en aula y equipo mantenedor futuro. |
| **Objetivo final** | Entregar GestiSoft `v1.0.0` (liberada desde `v1.0.0-rc1`) con el ciclo completo operativo de PYME retail: Inventario + Kardex (`PBI-01`), POS por teclado (`PBI-02`), Turnos y Arqueo Ciego (`PBI-03`), RBAC (`PBI-04`) y Dashboard Analítico (`PBI-05`), desplegable desde cero y operable sin asistencia de los autores. |
| **Entorno de entrega** | Entorno académico controlado local (PHP 8.4/8.5 + MySQL 8/MariaDB + Node 22+ / Vite 8) y repositorio Git versionado con CI en GitHub Actions. |
| **Incluye** | Flujos completos `PBI-01` a `PBI-05`, correcciones `DEF-01` a `DEF-23`, seeders reproducibles multi-mes, manuales de usuario/despliegue/operación/recuperación y transferencia externa verificada (`2026-12-13`). |
| **Excluye** | Facturación electrónica SII, pasarelas de pago reales, exportación PDF/Excel del Dashboard, datos personales/comerciales reales y SLA de producción pública 24/7. |
| **Señal de liberación** | Cumplimiento al 100% de `GATE-01` a `GATE-06` y ejecución del acta de transferencia `TRF-01`–`TRF-05` (`2026-12-13`). |

---

## 6. Backlog Final y Decisiones de Alcance

| Orden | ID | Trabajo / Resultado | Motivo / Decisión | Estado |
| :---: | :---: | :--- | :--- | :---: |
| **1** | **DEF-20** | Corregir `DatabaseSeeder` (`WithoutModelEvents`) y crear `DemoVentasHistoricasSeeder`. | Bloqueante de despliegue limpio y base de datos para analítica. | **Cerrado** |
| **2** | **DEF-21** | Ocultar `total_esperado` y resumen de turno abierto al cajero en API/Inertia. | Integridad del arqueo ciego (`ADR-04`). | **Cerrado** |
| **3** | **PBI-05** | Implementar Dashboard Estadístico (`RF-12`, `RF-13`, ABC Pareto, Pronóstico, Combos, Horarios). | Elimina pantalla "En construcción" y completa 100% del backlog de producto. | **Implementado** |
| **4** | **DOC-S16** | Paquete documental en español (`despliegue`, `manual-usuario`, `manual-operacion`, `recuperacion`, `arquitectura`, `NOTAS-VERSION`, `USO-IA`) + protocolo piloto en terreno. | Requisito esencial de transferencia, operación y validación futura `H-01`/`H-03`. | **Completado** |
| **5** | **TRF-S17** | Prueba independiente por tercero (`TRF-01`–`TRF-05`), correcciones (`DEF-23` y Windows/PowerShell) y tag final `v1.0.0`. | Validación obligatoria completada el `2026-12-13` para emitir `GO` final. | **Completado** |
| **6** | **STAB-INC3** | Retiros parciales (`F7`), `lock_version` (`HTTP 409`), CI `mysql-staging`, latencia HTTP y boleta térmica POS `58/80 mm` (`F6`). | Cumplimiento íntegro de Defensa 3 + mejora profesional de comprobante en mostrador. | **Implementado** |
| **No** | **FUT-01..03** | Exportación PDF/Excel del Dashboard, facturación electrónica SII y operación multi-sucursal / múltiples cajas. | Excluidos: fuera del alcance de `v1.0.0`. | **Fuera de alcance** |

---

## 7. Criterios Go / No-Go de la Liberación

| ID | Condición Bloqueante de Liberación | Prueba / Evidencia | Estado |
| :---: | :--- | :--- | :---: |
| **GATE-01** | Cero defectos bloqueantes o críticos abiertos. | Catálogo `DEF-01` a `DEF-23` cerrados (`BoletaTermicaModal` y despliegue Windows resueltos). | **Cumplido** |
| **GATE-02** | Flujos comprometidos (`PBI-01` a `PBI-05`, Retiros Admin/`Override` `F7` y Boleta Térmica `F6`) cumplen aceptación. | `107 passed (642 assertions)` incluyendo `BoletaTermicaTest`, `RetiroCajaAndLockTest`, `MysqlReferentialIntegrityTest`, `DashboardTest`, `SeederReproducibilityTest` y `AccessibilityContractTest`. | **Cumplido** |
| **GATE-03** | Regresión prioritaria e integración continua en verde (`sqlite` + `mysql:8.0`). | `php artisan test --group=regresion` (`24 passed`) + `.github/workflows/tests.yml` (`phpunit` + `mysql-staging`). | **Cumplido** |
| **GATE-04** | Controles de seguridad Multi-Tenant, RBAC, precios y secretos verificados. | `MultiTenantSecurityTest`, `RoleSecurityTest`, `CajaTurnoSecurityTest`, `RetiroCajaAndLockTest` + `.gitignore` `.env`. | **Cumplido** |
| **GATE-05** | Despliegue limpio reproducible y métricas de calidad bajo umbral (Kernel y HTTP). | `docs/despliegue.md` + `medir-latencia.php` HTTP (`n=30`, incl. re-verificación `2026-12-13` `APP_DEBUG=false`: búsqueda `86.71 ms`) + Lighthouse `100/100`. | **Cumplido** |
| **GATE-06** | Documentación alineada a la versión y prueba independiente por tercero ejecutada. | Paquete documental actualizado a `v1.0.0` + acta [`evidencias/lista-transferencia.md`](../evidencias/lista-transferencia.md) ejecutada el `2026-12-13`. | **Cumplido (`2026-12-13`)** |

---

## 8. Gestión y Clasificación Final de Defectos (Cierre Semana 16)

| ID | Reproducción y Resultado Observado | Severidad | Corrección / Prueba de Cierre |
| :---: | :--- | :---: | :--- |
| **DEF-20** | `php artisan migrate --seed` en base limpia fallaba con `NOT NULL constraint failed: products.negocio_id` por `WithoutModelEvents` en `DatabaseSeeder.php`. | **Bloqueante (P0)** | Eliminado `WithoutModelEvents`, protegido stock en re-seed y creado `DemoVentasHistoricasSeeder.php`. Verificado por `SeederReproducibilityTest`. |
| **DEF-21** | Cajero autenticado con turno abierto podía consultar `GET /caja/resumen/{id}` o inspeccionar `ventas_efectivo`/`total_esperado` en `GET /caja/estado`. | **Alta (P1)** | `403` mientras el turno está abierto y omisión de saldo esperado al rol `cajero`. Verificado por `CajaTurnoSecurityTest`. |
| **DEF-22** | Auditoría Lighthouse sobre el build de producción Vite 8 detectó que faltaba registrar `BarController`, `LineController` y `DoughnutController` en `Dashboard.jsx` (`ChartJS.register`), impidiendo montar `/dashboard` en bundle compilado, junto a brechas de contraste/etiquetas en `/cajas` y `/pos`. | **Alta (P1)** | Registrados los 3 controladores en `Dashboard.jsx`, corregido contraste WCAG AA y etiquetas `<label htmlFor>` + landmarks; validado con **`100/100`** Lighthouse en `/login`, `/pos`, `/cajas` y `/dashboard` + `AccessibilityContractTest`. |
| **DEF-23** | Durante la transferencia externa `TRF-04` (`2026-12-13`, boleta `#000420` `80 mm`), el contenedor Flexbox de vista previa de [`BoletaTermicaModal.jsx`](../gestisoft-app/resources/js/Components/BoletaTermicaModal.jsx) estiraba/comprimía la tarjeta blanca por debajo del contenido al haber scroll, recortando la cabecera superior y dejando sobresalir el código de barras y pie. | **Media (P2)** | Corregido el layout del modal (`flex-1 min-h-0`, `items-start justify-center`, `h-fit shrink-0`), blindado en `AccessibilityContractTest.php` (`642` aserciones) y compilado con `npm run build`. |
| **DEF-01..19** | Defectos históricos de Incrementos 1 y 2 (precios cliente, Kardex cascada, props Inertia, concurrencia caja). | **Cerrados** | Trazados en [`docs/guia-semana14.md`](guia-semana14.md) y verificados por la suite de regresión. |

---

## 9. Responsables y Plan de Liberación (Semanas 16–17)

| Momento | Resultado Verificable | Responsable | Revisor | Evidencia |
| :--- | :--- | :--- | :--- | :--- |
| **S16 Inicio** | Diagnóstico, cierre de `DEF-20`/`DEF-21` y plan de `PBI-05`. | Leonel Ayala | Alan Troncoso | Commits / `PBI-05.md` |
| **S16 Mitad** | Implementación backend/frontend de `PBI-05`, seeders y tests. | Leonel Ayala & Luis Barrios | Rodrigo Bertolini | `DashboardTest.php` + `npm run build` |
| **S16 Cierre** | Paquete documental Anexo B, benchmark de latencia, trazabilidad y `v1.0.0-rc1`. | Todo el equipo | Alan Troncoso | `evidencias/reporte-calidad-latencia.md` |
| **S17 Inicio** | Ensayo multi-PC (`2026-12-12`), re-medición HTTP (`2026-12-13`) y cierre de brechas Windows. | Luis Barrios & Leonel Ayala | Alan Troncoso | PR `#26` (`78fbdc3`) |
| **S17 Transferencia** | Ejecución externa independiente `TRF-01`–`TRF-05` y corrección `DEF-23` + ajustes PowerShell 5.1. | Equipo completo | Franco Javier Cheuquen Briones | `evidencias/lista-transferencia.md` |
| **S17 Cierre (`GO`)** | Acta Go/No-Go cerrada (`GATE-06`), promoción a tag final `v1.0.0` y preparación defensa S18. | Alan Troncoso & Leonel Ayala | Todo el equipo | Tag `v1.0.0` + `NOTAS-VERSION.md` |

---

## 10. Matriz de Aceptación Final (`PBI-01` a `PBI-05`)

| ID | Escenario / Criterio | Método | Evidencia / Resultado |
| :---: | :--- | :--- | :--- |
| **AC-10** | Top 5 productos más vendidos y totales del periodo en Dashboard (`RF-12`, `RF-13`). | Integración Inertia + DB | `DashboardTest::test_admin_ve_top_5_productos_y_totales_consolidados` — **Aprobado** |
| **AC-11** | Estado vacío `"No hay datos suficientes"` sin renderizar gráficos (`RF-13`). | Integración Inertia | `DashboardTest::test_admin_ve_estado_vacio_sin_ventas` — **Aprobado** |
| **AC-SEC-01** | Aislamiento estricto multi-tenant en inventario, caja y Dashboard (`RSK-01`). | Integración multi-tenant | `MultiTenantSecurityTest` + `DashboardTest::test_dashboard_aislamiento_multitenant_estricto` — **Aprobado** |
| **AC-CAJA-01..11** | Apertura, bloqueo POS sin caja, retiros con autorización Admin (`F7` / `/cajas`), `lock_version` (`409`), arqueo ciego y descuadres (`PBI-03`). | Integración + DB Lock + Manager Override | `TurnoCajaTest` + `CajaTurnoSecurityTest` + `RetiroCajaAndLockTest` — **Aprobado** |
| **AC-03..09 / KARDEX** | Venta POS con precios de servidor, boleta térmica `58/80 mm` (`F6`), stock suficiente y Kardex inmutable (`FK MySQL 8`). | Integración transaccional + `mysql-staging` | `POSTest` + `BoletaTermicaTest` + `InventoryTest` + `MysqlReferentialIntegrityTest` + `RoleSecurityTest` — **Aprobado** |

---

## 11. Regresión y Compatibilidad entre Incrementos

| Flujo Protegido | Riesgo | Suite / Escenario | Resultado / Ubicación |
| :--- | :--- | :--- | :--- |
| **Aislamiento Multi-Tenant** | Fuga entre comercios | `MultiTenantSecurityTest` | **Verde** (`--group=regresion`) |
| **Control RBAC y Redirección Cajero** | Acceso de cajero a `/dashboard` o `/users` | `RoleSecurityTest` + `DashboardTest` | **Verde** (`24 passed` + `DashboardTest`) |
| **Integridad Precios y Stock POS** | Manipulación de precios o sobreventa | `POSTest` (`ADR-03`, `DEF-12`, `DEF-13`) | **Verde** (`--group=regresion`) |
| **Inmutabilidad Kardex y SoftDeletes** | Pérdida de historial al borrar productos o vender | `InventoryTest` + `MysqlReferentialIntegrityTest` + `DashboardTest` (`ADR-05`, `ADR-07`) | **Verde** (`--group=regresion` + `mysql:8.0`) |
| **Arqueo Ciego y Boletas API/Props** | Exposición de saldo esperado al cajero | `CajaTurnoSecurityTest` + `RetiroCajaAndLockTest` + `BoletaTermicaTest` (`DEF-21`, `ADR-04`) | **Verde** (`HTTP 403` protegido) |

---

## 12. CI, Construcción y Control de Cambios

> **Política verificable de revisión por pares ([`acuerdo-equipo.md`](acuerdo-equipo.md) §3):** Todo cambio pasa primero por revisión colectiva previa del equipo antes del merge técnico ejecutado por **Leonel Ayala**, respaldado por los checks automáticos de [GitHub Actions (`tests.yml`)](https://github.com/Leonel-Ayala/GestiSoft/actions/workflows/tests.yml) y formalizado mediante Pull Requests integrados con CI verde en GitHub (`PR #25`, `PR #26`, `PR #27` y cierre documental en `main`).

| Control | Cuándo | Criterio Esperado | Evidencia |
| :--- | :--- | :--- | :--- |
| **Compilación Frontend** | Antes de cada release | `npm run build` sin errores Vite/React. | `public/build/manifest.json` (`1005` módulos, `0` errores) |
| **Suite de Regresión** | Cada PR/push y release | `24/24` pruebas del grupo `regresion` en verde. | [`.github/workflows/tests.yml`](https://github.com/Leonel-Ayala/GestiSoft/actions/workflows/tests.yml) |
| **Suite Completa y MySQL Staging** | Cada PR/push y release | `107/107` pruebas (`642` aserciones) en verde + job `mysql-staging` (`mysql:8.0`). | Salida PHPUnit local y CI |
| **Trazabilidad Bidireccional** | Pre-release | `0` referencias rotas en CSV (`58` filas). | `scripts/validar-trazabilidad.php` (`58` filas) |
| **Identidad Versionada** | En RC y Release | Tag Git coincide con `NOTAS-VERSION.md`. | `v1.0.0` (`GO`, promovida desde `v1.0.0-rc1`) |

---

## 13. Escenarios de Calidad Medibles

Detalle completo en [`evidencias/reporte-calidad-latencia.md`](../evidencias/reporte-calidad-latencia.md) (mediciones HTTP reales $n=30$ sobre `127.0.0.1:8000`, referencia Kernel $n=50$ y auditoría Lighthouse 13.8.0):

| ID | Atributo y Condición | Medida / Umbral | Método / Evidencia |
| :---: | :--- | :---: | :--- |
| **RNF-PERF-01** | Búsqueda POS (`/pos/search`) en MySQL. | $p95 \le 150\text{ ms}$ | HTTP $n=30$: **$p95 = 56.23\text{ ms}$** (Kernel: `6.91 ms`) — **CUMPLE** |
| **RNF-PERF-02** | Checkout POS (`/pos/checkout`) con transacción y Kardex. | $p95 \le 500\text{ ms}$ | HTTP $n=30$: **$p95 = 84.80\text{ ms}$** (Kernel: `27.20 ms`) — **CUMPLE** |
| **RNF-PERF-03** | Carga de Dashboard Analítico (`/dashboard`) sobre historial multi-mes. | $p95 \le 300\text{ ms}$ | HTTP $n=30$: **$p95 = 155.96\text{ ms}$** (Kernel: `45.46 ms`) — **CUMPLE** |
| **RNF-EFI-01** | Apertura y cierre de caja (`H-03`, KLM + sistema). | $\le 60\text{ s}$ | `H03TiemposCajaTest`: **3.41 s – 4.67 s (CUMPLE)** |
| **RNF-ACC-01** | Accesibilidad WCAG 2.1 AA, contraste $\ge 4.5:1$, landmarks, etiquetas y operación 100% por teclado en `/login`, `/pos`, `/cajas` y `/dashboard`. | Lighthouse $\ge 90/100$ | **Lighthouse 13.8.0: `100/100` en las 4 rutas críticas** ([`accesibilidad-20261212-resumen.txt`](../producto/semana-16/mediciones/accesibilidad-20261212-resumen.txt)) + [`AccessibilityContractTest.php`](../gestisoft-app/tests/Feature/AccessibilityContractTest.php) |

---

## 14. Seguridad y Privacidad antes de Liberar

| Control | Riesgo | Verificación | Estado |
| :--- | :--- | :--- | :---: |
| **Validación de Entradas y Errores** | Inyección, montos manipulados, rangos invertidos | `POSTest`, `InventoryTest`, `DashboardTest` | **Verde** |
| **Aislamiento y RBAC** | Acceso cruzado entre negocios o roles | `MultiTenantSecurityTest`, `RoleSecurityTest`, `CajaTurnoSecurityTest` (`DEF-21`) | **Verde** |
| **Datos Ficticios Mínimos** | Exposición de datos personales o reales | Seeders usan comercios y personas ficticias; `HandleInertiaRequests` expone solo 5 campos | **Verificado** |
| **Gestión de Secretos** | Credenciales en repositorio | `.env` ignorado por `.gitignore`; `.env.example` sin contraseñas y con `APP_DEBUG=false` por defecto | **Verificado** |
| **Dependencias Fijadas** | Deriva de versiones | `composer.json` exige `php: ^8.4` alineado a `composer.lock` y `package-lock.json` | **Verificado** |

---

## 15. Entorno, Dependencias y Configuración

| Elemento | Especificación Verificable | Ubicación / Evidencia |
| :--- | :--- | :--- |
| **Entorno objetivo** | Entorno local/académico controlado (Windows/Linux), PHP >= 8.4 (`^8.4`), MySQL 8/MariaDB, Node >= 22. | [`docs/despliegue.md`](despliegue.md) |
| **Dependencias fijadas** | Laravel 13, Inertia 2, React 18, Chart.js 4, Vite 8. | `gestisoft-app/composer.lock` & `package-lock.json` |
| **Variables de entorno** | Plantilla pública sin secretos (`APP_NAME=GestiSoft`, `APP_TIMEZONE=America/Santiago`, `APP_LOCALE=es`, `APP_DEBUG=false`). | [`gestisoft-app/.env.example`](../gestisoft-app/.env.example) |
| **Persistencia y datos demo** | Esquema vía migraciones + datasets deterministas reproducibles. | `gestisoft-app/database/migrations/` & `seeders/` |
| **Puertos y salud** | App web HTTP puerto `8000`, MySQL puerto `3306`, healthcheck `GET /up`. | [`docs/manual-operacion.md`](manual-operacion.md) |
| **Secretos** | `APP_KEY` y `DB_PASSWORD` inyectados únicamente en `.env` local. | [`docs/despliegue.md`](despliegue.md) |

---

## 16. Procedimiento Reproducible de Despliegue

Detalle completo en [`docs/despliegue.md`](despliegue.md):
1. Clonar repositorio y hacer `git checkout v1.0.0`.
2. `cd gestisoft-app` y ejecutar `composer install --no-interaction --prefer-dist`.
3. `npm install --legacy-peer-deps && npm run build` *(en Windows PowerShell usar `npm.cmd`)*.
4. Copiar `.env.example` a `.env`, descomentar y configurar `DB_*`, `APP_TIMEZONE=America/Santiago`, `APP_DEBUG=false` y ejecutar `php artisan key:generate`.
5. Ejecutar `php artisan migrate --seed` (crea esquema + 4 comercios + historial `Completos Hugo` y `PokéStore`).
6. Ejecutar `php artisan test` (`107 passed`, `642 assertions`).
7. Iniciar `php artisan serve` y comprobar `GET http://127.0.0.1:8000/up` (`HTTP 200`).
8. Verificar login en `/login` con `hugo@gmail.com` (`AC-10`) y `helados@gestisoft.cl` (`AC-11`).

---

## 17. Operación, Salud y Recuperación

| Situación | Señal Observable | Acción / Recuperación | Evidencia |
| :--- | :--- | :--- | :--- |
| **Servicio web caído** | `/up` sin respuesta | Reiniciar `php artisan serve` y revisar `storage/logs/laravel.log`. | [`docs/manual-operacion.md`](manual-operacion.md) |
| **MySQL no disponible** | Error `SQLSTATE[HY000]` en log | Iniciar servicio MySQL (puerto `3306`) y ejecutar `php artisan config:clear`. | [`docs/manual-operacion.md`](manual-operacion.md) |
| **Bundle Vite faltante** | Excepción `Vite manifest not found` | Ejecutar `npm run build` en `gestisoft-app/`. | [`docs/manual-operacion.md`](manual-operacion.md) |
| **Datos demo alterados** | Métricas alteradas o turno bloqueado | Restaurar `mysqldump` o ejecutar `php artisan migrate:fresh --seed`. | [`docs/recuperacion.md`](recuperacion.md) |
| **Falla tras actualizar código** | Regresión o error post-checkout | Revertir tag Git; considerar límite de rollback de datos si hubo migraciones. | [`docs/recuperacion.md`](recuperacion.md) |

---

## 18. Identidad de Release y Notas de Versión

| Elemento | Valor / Acción | Comprobación |
| :--- | :--- | :--- |
| **Identificador Liberado** | `v1.0.0` (sucesora de `v1.0.0-rc1`, tras cierre de `TRF` el `2026-12-13`) | `NOTAS-VERSION.md` |
| **Alcance** | `PBI-01` (Inventario), `PBI-02` (POS + Boleta Térmica), `PBI-03` (Cajas + Retiros Admin `F7`), `PBI-04` (Usuarios), `PBI-05` (Dashboard) | `producto/backlog/` |
| **Correcciones de cierre** | `DEF-14` (`lock_version`), `DEF-18` (FK MySQL 8), `DEF-20` (Seed limpio), `DEF-21` (Arqueo ciego API), `DEF-22` (ChartJS + WCAG `100/100`), `DEF-23` (Modal boleta) | `RetiroCajaAndLockTest`, `MysqlReferentialIntegrityTest`, `SeederReproducibilityTest`, `CajaTurnoSecurityTest`, `AccessibilityContractTest` |
| **Limitaciones** | Entorno académico controlado, sin SII/pasarelas, rollback de datos limitado (`H-01`/`H-03` en terreno pendiente) | [`NOTAS-VERSION.md`](../NOTAS-VERSION.md) |
| **Estado actual** | **Liberada (`GO` — `GATE-01` a `GATE-06` cumplidos el `2026-12-13`)** | Sección 7 (`GATE-06`) y Sección 22 |

---

## 19. Manual de Usuario

Ver [`docs/manual-usuario.md`](manual-usuario.md): cubre acceso por rol, atajos del POS (`F2`, `F4`, `F6`, `F7`, `Enter`, `F8`, `F9`, `Esc`), boleta térmica `58/80 mm`, retiros parciales, arqueo ciego, guía en lenguaje cotidiano de todas las herramientas del Dashboard (`PBI-05`), inventario/Kardex, usuarios y resolución de errores comunes.

---

## 20. Manual Técnico y de Operación

| Contenido | Requisito Comprobable | Ubicación |
| :--- | :--- | :--- |
| **Arquitectura vigente** | Capas, corte vertical, invariantes y ADRs `01`–`07`. | [`docs/arquitectura.md`](arquitectura.md) |
| **Requisitos e instalación** | Versiones fijas (`composer.lock`, `package-lock.json`) y despliegue desde cero. | [`README.md`](../README.md), [`docs/despliegue.md`](despliegue.md) |
| **Configuración y secretos** | `.env.example` vs `.env`, `APP_DEBUG=false`. | [`gestisoft-app/.env.example`](../gestisoft-app/.env.example), [`docs/despliegue.md`](despliegue.md) |
| **Operación y salud** | Endpoint `/up`, ubicación de logs, incidencias. | [`docs/manual-operacion.md`](manual-operacion.md) |
| **Recuperación y respaldo** | `mysqldump`, restauración, `migrate:fresh --seed` y límites. | [`docs/recuperacion.md`](recuperacion.md) |

---

## 21. Prueba Independiente de Transferencia (Ejecutada `2026-12-13`)

Acta completa en [`evidencias/lista-transferencia.md`](../evidencias/lista-transferencia.md) ejecutada por **Franco Javier Cheuquen Briones** *(familiar ajeno al Grupo 6)* en `Windows 11 Home` + `PHP 8.4.28` + `MariaDB 11.4.14` (`main` commit `78fbdc3`, `22:56`–`23:55` hrs):

| ID | Tarea del Receptor | Criterio de Aceptación | Resultado Real (`2026-12-13`) |
| :---: | :--- | :--- | :---: |
| **TRF-01** | Clonar, configurar `.env`, migrar, sembrar y compilar siguiendo `docs/despliegue.md`. | Sin asistencia verbal; `/up` responde `200` (`19` migraciones `Ran`, `419` ventas). | **Aprobado (3 min, con obs. PowerShell/Win)** |
| **TRF-02** | Ejecutar suite de regresión, suite completa y script de trazabilidad. | `24/24` regresión, `107/107` suite completa y `58/58` trazabilidad (`0` `Deprecated`). | **Aprobado (14 s)** |
| **TRF-03** | Abrir turno (`F2`), vender con teclado (`F4`, `F8`), reimprimir (`F6`) y cerrar con arqueo ciego (`F9`). | `100%` sin ayuda verbal; atajos, vuelto, boleta legible y cierre exacto. | **Aprobado (1–1,5 min op. efectiva)** |
| **TRF-04** | Revisar Dashboard `PBI-05` (`hugo@gmail.com`) y Estado Vacío (`helados@gestisoft.cl`). | Receptor comprende gráficos/acta y valida `AC-11`; reporta `DEF-23` en vista previa boleta. | **Aprobado (27 min, `DEF-23` cerrado)** |
| **TRF-05** | Revisar `laravel.log` (`102 bytes`), `/up` y reconstruir limpio según `recuperacion.md`. | `migrate:fresh --seed` reconstruye `16` tablas / `419` ventas con `0` desfases Kardex. | **Aprobado (25 s, con obs. `mysqldump` Win11)** |

---

## 22. Aceptación, Decisión de Liberación y Constancia

| Campo | Registro de Decisión Final (`2026-12-13`) |
| :--- | :--- |
| **Producto y versión** | GestiSoft `v1.0.0` |
| **Criterios aplicables** | `GATE-01` a `GATE-06` |
| **Estado observado** | `GATE-01` a `GATE-06` **cumplidos al 100%** con evidencia automatizada, ensayos multi-PC (`2026-12-12`) y transferencia externa (`2026-12-13`), más cierre de brechas (`DEF-23` y PowerShell/Windows). |
| **Excepciones aceptadas** | Entorno académico controlado; exclusiones declaradas (sin SII, pasarelas reales ni exportación PDF/Excel en Dashboard); piloto presencial `H-01`/`H-03` documentado en limitaciones. |
| **Receptor / evaluador** | **Franco Javier Cheuquen Briones** *(usuario externo ajeno al Grupo 6, sesión `2026-12-13`, `22:56`–`23:55` hrs)* |
| **Decisión vigente** | **`GO` — Aprobar y liberar GestiSoft `v1.0.0` (cerrado `GATE-06` mediante transferencia independiente `TRF-01`–`TRF-05`).** |

---

## 23. Riesgos Residuales, Limitaciones y Continuidad

| ID | Limitación / Riesgo | Impacto | Tratamiento / Responsable |
| :---: | :--- | :---: | :--- |
| **RSK-17** | Validación de `H-01` y `H-03` realizada con *role-playing* de laboratorio y KLM, aún sin sesiones presenciales en tienda real. | Alto en adopción real | Protocolo listo en [`investigacion/protocolo-piloto-terreno.md`](../investigacion/protocolo-piloto-terreno.md) para piloto de campo con locatarios reales (Rodrigo Bertolini). |
| **RSK-19** | Consultas analíticas del Dashboard sobre catálogos/boletas masivas (>100k registros). | Bajo en PYMEs; medio a escala | Agregaciones en servidor y latencia HTTP $p95 = 155.96\text{ ms}$ (Kernel `45.46 ms`); índices compuestos propuestos para v1.1 (Leonel Ayala). |
| **RSK-20** | Dependencia de conocimiento tácito al desplegar por un tercero en entorno limpio. | Bloqueante si no se prueba | Mitigado con `DEF-20`, `docs/despliegue.md` y prueba externa `TRF-01`–`TRF-05` ejecutada el `2026-12-13` (Alan Troncoso). |
| **FUT-01..03** | Exportación PDF/Excel del Dashboard, múltiples cajas / facturación SII. | Fuera del corte `v1.0.0` | Registrados como backlog futuro (retiros parciales `F7` y `lock_version` completados en Incremento 3). |

---

## 24. Trazabilidad Final de Producto a Prueba

Matriz completa validada automáticamente con `php scripts/validar-trazabilidad.php producto/semana-16/trazabilidad.csv` (**58 filas, referencias verificadas, 0 errores; `FILA-39` declarada `Pendiente` con protocolo de terreno listo**). Extracto representativo del cierre:

| Necesidad / Evidencia | Requisito / PBI | Aceptación | Prueba / Estado | Release |
| :--- | :--- | :--- | :--- | :---: |
| N-07 / P01 (Ceguera comercial) | RF-12 / PBI-05 | AC-10 (Filtros y evolución) | `DashboardTest::test_dashboard_filtra_por_ultimos_7_dias_y_fechas_especificas` / **Verde** | `v1.0.0` |
| N-07 / P01 (Top 5 y compras) | RF-13 / PBI-05 | AC-10 (Top 5 + ABC) | `DashboardTest::test_admin_ve_top_5_productos_y_totales_consolidados` / **Verde** | `v1.0.0` |
| N-07 / P01 (Negocio nuevo) | RF-13 / PBI-05 | AC-11 (Estado vacío) | `DashboardTest::test_admin_ve_estado_vacio_sin_ventas` / **Verde** | `v1.0.0` |
| DEF-20 (Seed limpio) | RNF-OPE-01 | AC-REL-01 | `SeederReproducibilityTest::test_database_seeder_ejecuta_en_limpio_y_respeta_invariante_kardex` / **Verde** | `v1.0.0` |
| DEF-21 (Arqueo ciego API) | RF-07 / ADR-04 | AC-CAJA-03 | `CajaTurnoSecurityTest::test_cajero_no_puede_ver_resumen_de_su_propio_turno_abierto_por_arqueo_ciego` / **Verde** | `v1.0.0` |

---

## 25. Evidencia Grupal e Individual

Bitácoras individuales verificables de las Semanas 16–17 disponibles en [`bitacoras/semana-16/`](../bitacoras/semana-16/): [`leonel-ayala.md`](../bitacoras/semana-16/leonel-ayala.md), [`alan-troncoso.md`](../bitacoras/semana-16/alan-troncoso.md), [`luis-barrios.md`](../bitacoras/semana-16/luis-barrios.md) y [`rodrigo-bertolini.md`](../bitacoras/semana-16/rodrigo-bertolini.md).

| Integrante | Aporte Significativo / Revisión | Efecto | Evidencia | Aprendizaje |
| :--- | :--- | :--- | :--- | :--- |
| **Leonel Ayala** | Backend `DashboardController`, corrección `DEF-20`, seeder multi-mes, `despliegue.md`, `recuperacion.md`. | Analítica portable SQLite/MySQL y despliegue limpio reproducible con Kardex íntegro. | `DashboardController.php`, `DemoVentasHistoricasSeeder.php`, `SeederReproducibilityTest.php` | Diferencias de portabilidad SQL, invariantes en seeders y límites de rollback. |
| **Alan Troncoso** | Auditoría `DEF-21`, `DashboardTest`, `RetiroCajaAndLockTest`, `BoletaTermicaTest`, `MysqlReferentialIntegrityTest`, `AccessibilityContractTest`, benchmarks HTTP/Kernel/Lighthouse y trazabilidad S16. | Endurecimiento del arqueo ciego, `107/107` tests verdes (`642` aserciones), CI `mysql-staging`, Lighthouse `100/100` y `0` brechas de trazabilidad. | `DashboardTest.php`, `RetiroCajaAndLockTest.php`, `AccessibilityContractTest.php`, `trazabilidad.csv` | Criterios objetivos Go/No-Go y validación de seguridad/accesibilidad más allá de la UI. |
| **Luis Barrios** | Diseño e implementación de `Dashboard.jsx` con `Chart.js`, visualizaciones comprensibles y `manual-usuario.md`. | Conversión de métricas complejas (ABC, media móvil, combos) en decisiones claras para PYMEs. | `Dashboard.jsx`, `manual-usuario.md` | Diseño centrado en el dueño de negocio y consistencia de accesibilidad/estado vacío. |
| **Rodrigo Bertolini** | Definición funcional `PBI-05` (`HU-06`), reglas comerciales (ABC 15d, combos), `NOTAS-VERSION.md` y plan `TRF`. | Alineación entre valor comercial retail, exclusiones explícitas y transferencia verificable. | `PBI-05.md`, `NOTAS-VERSION.md`, `lista-transferencia.md` | Priorización realista de cierre y protección de alcance frente a funcionalidades accesorias. |

---

## 26. Plan Operativo de la Semana 17

| Momento | Resultado Comprometido | Criterio | Responsable | Evidencia |
| :--- | :--- | :--- | :--- | :--- |
| **Inicio S17** | Ensayo multi-PC (`2026-12-12`), re-medición HTTP (`2026-12-13`) y cierre brechas Windows. | CI verde (`107/107` + `mysql-staging`) y regresión `24/24`. | Leonel Ayala & Luis Barrios | PR `#26` (`78fbdc3`) |
| **Transferencia** | Ejecución cruzada `TRF-01`–`TRF-05` por tercero externo sin ayuda oral. | Completa 5 tareas y registra observaciones. | Franco Javier Cheuquen Briones (Receptor) | `evidencias/lista-transferencia.md` |
| **Post-TRF** | Corrección integral de brechas detectadas (`DEF-23` Boleta Modal y manuales PowerShell 5.1). | Incidencias cerradas y re-testeadas (`642` aserciones). | Equipo completo | `PR #27 (v1.0.0)` |
| **Cierre (`GO`)** | Aprobación `GATE-06`, emisión de tag final `v1.0.0` y notas de versión liberada. | `6/6` Gates en verde. | Rodrigo Bertolini & Leonel Ayala | Tag `v1.0.0` + Anexo D |
| **Cierre S17** | Ensayo general cronometrado de demostración en vivo (Semana 18). | Todos defienden arquitectura, riesgos y flujos. | Todo el equipo | Guion Sección 27 |

---

## 27. Guion de Demostración y Defensa de la Semana 18

| Orden | Qué Demostrar | Evidencia Visible | Responsable |
| :---: | :--- | :--- | :--- |
| **1** | Problema, valor transferible, feedback S15 y decisiones de alcance final (`v1.0.0`). | `NOTAS-VERSION.md` y [`docs/guia-semana16.md`](guia-semana16.md) | Rodrigo Bertolini |
| **2** | Identidad exacta de versión, entorno desplegado limpio y salud operativa (`/up`). | Tag `v1.0.0`, `git describe --tags`, `/up` (`200`) y `docs/despliegue.md` | Leonel Ayala |
| **3** | Recorrido completo en vivo: apertura caja (`F2`), venta POS por teclado (`F4`, `F8`), boleta térmica `58/80 mm` (`F6`), retiro con *Manager Override* (`F7`), arqueo ciego (`F9`) y acta. | Operación en vivo `/pos` y `/cajas` | Luis Barrios |
| **4** | Demostración en vivo de `PBI-05`: Dashboard (`hugo@gmail.com` — Top 5, ABC, Combos, Horarios) + Estado Vacío (`helados@gestisoft.cl`). | `/dashboard` (`AC-10` y `AC-11`) | Luis Barrios & Rodrigo Bertolini |
| **5** | Casos borde y seguridad: intento de acceso de cajero a `/dashboard`/`/cajas`, `DEF-21` arqueo ciego API y precios manipulados. | `HTTP 403` / redirección y tests | Alan Troncoso |
| **6** | Pruebas automatizadas, regresión, CI y atributos medibles ($p95$ bajo umbral). | `php artisan test`, `validar-trazabilidad.php` y `reporte-calidad-latencia.md` | Alan Troncoso |
| **7** | Transferencia independiente (`TRF-01`–`TRF-05`), escenario de falla/observabilidad (`/up`, `laravel.log`, `recuperacion.md`), riesgos residuales y decisión `Go`. | `lista-transferencia.md` + Anexo D | Leonel Ayala & Rodrigo Bertolini |
| **8** | Defensa técnica individual autónoma sobre el producto completo. | Preguntas directas del equipo docente | Cada integrante |

---

## Anexo A. Lista de Comprobación Final de Liberación

| Estado | Condición Final | Evidencia / Ubicación |
| :---: | :--- | :--- |
| **✓ (`v1.0.0`)** | Versión liberada y commit identificables (tag final `v1.0.0` emitido tras cierre `GATE-06`). | `v1.0.0` / `NOTAS-VERSION.md` |
| **✓** | Alcance y backlog coinciden exactamente con la versión. | `PBI-01`–`PBI-05` / Sección 6 |
| **Pendiente S15** | Observaciones de la Semana 15 con acciones trazables. | Sección 2 (rúbrica oficial S15 no emitida por docentes) |
| **✓** | No existen defectos bloqueantes ni riesgos críticos sin respuesta. | `DEF-20` a `DEF-23` cerrados / `riesgos/registro-riesgos-v1.md` |
| **✓** | Aceptación y regresión prioritarias aprobadas (`24/24` regresión, `107/107` total / `642` aserciones + MySQL staging). | `evidencias/reporte-calidad-latencia.md` |
| **✓** | Build (`npm run build`) y CI final verificables. | `.github/workflows/tests.yml` |
| **✓** | Seguridad y privacidad revisadas según riesgo (`DEF-21`, `HasNegocio`, `.env`). | `evidencias/reporte-calidad-latencia.md` |
| **✓** | Atributos de calidad y accesibilidad con pruebas y resultados reproducibles (`HTTP n=30`, `Kernel n=50`, `Lighthouse 100/100`). | [`reporte-calidad-latencia.md`](../evidencias/reporte-calidad-latencia.md) + `accesibilidad-20261212-resumen.txt` |
| **✓** | Instalación / despliegue reproducido en limpio (`SQLite`, `MySQL 8` y `MariaDB 11.4` externo). | `docs/despliegue.md` + `SeederReproducibilityTest` + `TRF-01` |
| **✓** | Operación, salud y recuperación documentadas y probadas en 3 ensayos. | `docs/manual-operacion.md` + `docs/recuperacion.md` + `TRF-05` |
| **✓** | Manual de usuario actualizado con pantallas y etiquetas de `v1.0.0`. | `docs/manual-usuario.md` |
| **✓ (`2026-12-13`)** | Prueba de transferencia externa registrada (`TRF-01`–`TRF-05`, Franco Javier Cheuquen Briones). | `evidencias/lista-transferencia.md` |
| **✓ (`GO`)** | Acta Go/No-Go final tras completar `GATE-06`. | Anexo D / Sección 22 |
| **✓** | Contribución y plan de defensa individual preparados. | Secciones 25 y 27 |

---

## Anexo B. Mapa del Paquete de Entrega Final

* `README.md` — Visión, instalación rápida, cuentas demo y acceso a documentación
* `NOTAS-VERSION.md` — Notas de versión `v1.0.0`, cambios desde `v1.0.0-rc1`, exclusiones y limitaciones
* `USO-IA.md` — Declaración transparente de asistencia IA y verificación humana
* `docs/guia-semana16.md` — Guía completa de liberación y transferencia (27 secciones + Anexos)
* `docs/manual-usuario.md` — Manual de usuario (POS, Caja, Inventario, Usuarios, Dashboard)
* `docs/despliegue.md` — Procedimiento reproducible de despliegue desde cero
* `docs/manual-operacion.md` y `docs/recuperacion.md` — Operación, `/up`, logs, respaldo y recuperación
* `docs/arquitectura.md` — Arquitectura vigente, invariantes y ADRs `01`–`07`
* `evidencias/reporte-calidad-latencia.md` y `evidencias/lista-transferencia.md` — Evidencias de pruebas, latencia y transferencia
* `producto/semana-16/trazabilidad.csv` y `riesgos/registro-riesgos-v1.md` — Trazabilidad bidireccional y matriz de riesgos final

---

## Anexo D. Acta Breve de Transferencia y Liberación (Versión Liberada `v1.0.0` — Decisión `GO`)

| Dato | Registro |
| :--- | :--- |
| **Versión y destinatario** | `v1.0.0` (promovida desde `v1.0.0-rc1`) · Docentes INF524 y revisor externo independiente |
| **Estado actual de Gates** | **`GATE-01` a `GATE-06` cumplidos al 100%** |
| **Despliegue / entorno** | Reproducible en entorno limpio multi-equipo (`docs/despliegue.md`, `SeederReproducibilityTest`, `TRF-01`) |
| **Correcciones de cierre** | `PBI-05`, boleta térmica POS (`F6`), retiros parciales con autorización Admin (`F7` / `/cajas`), `lock_version` (`HTTP 409`), `mysql-staging`, `DEF-20`, `DEF-21`, `DEF-22` (ChartJS + Lighthouse `100/100` + PHP `^8.4`) y `DEF-23` (`BoletaTermicaModal.jsx`) cerrados en suite de 107 pruebas (`642` aserciones) |
| **Limitaciones aceptadas** | Sin SII, pasarelas reales, exportación PDF/Excel en Dashboard ni SLA productivo público; piloto presencial `H-01`/`H-03` con instrumento listo |
| **Evidencia de prueba independiente** | Ejecutada íntegramente el `2026-12-13` (`22:56`–`23:55` hrs) por **Franco Javier Cheuquen Briones** sobre `main` (`78fbdc3`), `Windows 11 Home` + `PHP 8.4.28` + `MariaDB 11.4.14` ([`evidencias/lista-transferencia.md`](../evidencias/lista-transferencia.md), `TRF-01`–`TRF-05` aprobados y 5 brechas corregidas) |
| **Decisión vigente** | **`GO` — Aprobada y liberada versión final `GestiSoft v1.0.0`** |
| **Responsables y fecha** | Grupo 6 GestiSoft (Leonel Ayala, Alan Troncoso, Luis Barrios, Rodrigo Bertolini) · 2026-12-13 |
