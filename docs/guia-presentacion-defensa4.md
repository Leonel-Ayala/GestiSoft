# GUÍA ESTRATÉGICA Y GUIÓN DE PRESENTACIÓN — CUARTA DEMOSTRACIÓN Y DEFENSA FINAL
## GestiSoft: Liberación y Transferencia del Producto (`v1.0.0` — Decisión `GO`)

* **Asignatura:** Taller de Desarrollo de Software (INF524) – Facultad de Ingeniería UCM
* **Docentes Evaluadores:** Héctor Tejo Uval y Jerman Espíndola Sandoval
* **Presentación Oficial (PPTX):** [`Presentacion-Defensa4-GestiSoft.pptx`](Presentacion-Defensa4-GestiSoft.pptx) (`26` diapositivas: portada, `24` láminas de contenido/separadores + contraportada, con notas del orador)
* **Rúbrica Oficial de Referencia:** `docs/referencias/Semana 16 - INF524 - Rúbrica Cuarta Demostración y Defensa.docx` (`140 puntos = 7.0`: **80% Grupal = 112 pts / 16 criterios** + **20% Individual = 28 pts / 4 criterios**)
* **Equipo Evaluado:** Grupo 6 — **GestiSoft**
* **Distribución Oficial de Roles para la Presentación:**
  * **Rodrigo Bertolini (Product Owner / Auditoría de Negocio):** Portada, Dolor PYME, **FASE 1** (Retroalimentación 3ª Defensa + Promesas Slide 26, Objetivo/Límites, Backlog Final `PBI-01`–`PBI-05`), Riesgos Residuales, Criterios Go/No-Go, Transferencia `TRF`, Balance Final y Apertura de Demostración en Vivo.
  * **Luis Barrios (Frontend Lead / UI-UX):** Diseño del **Dashboard Estadístico (`PBI-05`)** sin jerga interna con micro-guías comprensibles para dueños, **Boleta Térmica Profesional (`58/80 mm`, `F6`)**, **Autorización de Administrador inline (*Manager Override* `F7`)**, **Accesibilidad (`RNF-ACC-01`)** y Conducción en Vivo del POS + Dashboard (`AC-10` / `AC-11`).
  * **Leonel Ayala (Full Stack / Base de Datos & Release Lead):** **FASE 2** completa: Arquitectura Vigente, Integridad Transaccional (`lockForUpdate`, `lock_version` `409`, Kardex `SoftDeletes` + FK MySQL 8), **Despliegue Reproducible desde Cero**, **Operación/Observabilidad/Recuperación + Escenario de Falla**, Identidad de Release (`NOTAS-VERSION.md`, Tag `v1.0.0`), Manuales Técnicos y Operación en Vivo de BD/Kardex/Recuperación.
  * **Alan Troncoso (Scrum Master / QA, Seguridad y Automatización Lead):** **Trazabilidad Bidireccional (`58` filas)** y **FASE 4** completa: Regresión (`24/24`), Suite Automatizada (`107/107`, `642` aserciones), CI Dual (`SQLite` + `mysql:8.0`), Latencias HTTP `n=30` (incl. re-verificación `APP_DEBUG=false` + `optimize`: búsqueda `86.71 ms`) & Kernel `n=50`, Lighthouse `100/100`, Seguridad Pre-Liberación (`HasNegocio`, `DEF-21`, `DEF-22`, `DEF-23`, `Manager Override` + `RateLimiter`), Evidencia Individual (`bitacoras/semana-16/`) y Verificación en Vivo en Consola/Seguridad.
* **Tiempo Total Sugerido:** 20 minutos (12 min diapositivas + 8 min demostración en vivo) + Ronda de defensa técnica individual (`C17`–`C20`).

> [!IMPORTANT]
> **Estado Final de Liberación (`v1.0.0` — Decisión `GO`):**
> 1. **Rúbrica S15:** No emitida por los docentes para ese incremento (declarado con honestidad en Slide 04, junto al cierre del 100% de los compromisos de la Slide 26).
> 2. **Transferencia Externa (`TRF-01`–`TRF-05`):** Ejecutada íntegramente el **`2026-12-13`** por **Franco Javier Cheuquen Briones** *(externo al Grupo 6)* en `Windows 11 Home` + `PHP 8.4.28` + `MariaDB 11.4.14`, logrando **`GATE-06` Cumplido**.
> 3. **Cierre de Brechas Post-Transferencia (`release/v1.0.0`):** Corregido **`DEF-23`** en `BoletaTermicaModal.jsx` + `AccessibilityContractTest` (`642` aserciones) y las 4 aclaraciones de PowerShell 5.1 / Windows en `docs/despliegue.md` y `docs/recuperacion.md`, listos para etiquetar **`v1.0.0`**.

---

## 1. Matriz de Slides (25 Slides) y Mapeo 1-a-1 con los 20 Criterios de la Rúbrica Final

| Slide # | Título en la Presentación | Criterio Rúbrica (`C1`–`C20`) | Expositor | Tabla o Elemento Exacto a Proyectar | Documento Fuente Oficial |
| :---: | :--- | :---: | :--- | :--- | :--- |
| **01** | Portada Institucional e Identidad de Release | **C12** | **Rodrigo Bertolini** | Ficha Oficial de Liberación (`v1.0.0` `GO`) | [`README.md`](../README.md), [`NOTAS-VERSION.md`](../NOTAS-VERSION.md) |
| **02** | Problema Comercial PYME y Evolución del Producto | **C2** | **Rodrigo Bertolini** | Matriz Entrevistas `ENT-01..03` → Necesidades `N-01..N-07` | `investigacion/registros-anonimizados/`, [`PBI-05.md`](../producto/backlog/PBI-05.md) |
| **03** | Separador FASE 1: Retroalimentación, Alcance, Backlog y Flujos | **C1–C5** | **Rodrigo Bertolini** | Hoja de Ruta FASE 1 (`C1` a `C5` de la Rúbrica Final) | [`guia-semana16.md`](guia-semana16.md) Secciones 1–10 |
| **04** | Retroalimentación 3ª Defensa y Compromisos Cumplidos (Slide 26) | **C1** | **Rodrigo Bertolini** | Tabla Cierre de Promesas Def. 3 + Hallazgos `DEF-20`–`DEF-23` | [`guia-semana16.md`](guia-semana16.md) Sec. 2 y 8 |
| **05** | Objetivo Final, Audiencia, Entorno y Límites Explícitos | **C2** | **Rodrigo Bertolini** | Tabla Objetivo / Incluye / Excluye / Señal de Liberación | [`guia-semana16.md`](guia-semana16.md) Sec. 5, [`NOTAS-VERSION.md`](../NOTAS-VERSION.md) |
| **06** | Backlog Final (`PBI-01`–`PBI-05` + `STAB-INC3`) y Aceptación BDD | **C3 y C5** | **Rodrigo Bertolini** | Tabla Backlog Consolidado + Matriz de Aceptación Normal/Borde | [`guia-semana16.md`](guia-semana16.md) Sec. 6 y 10 |
| **07** | Matriz de Trazabilidad Bidireccional Completa (`58` Filas) | **C3** | **Alan Troncoso** | Extracto de [`trazabilidad.csv`](../producto/semana-16/trazabilidad.csv) + Salida `validar-trazabilidad.php` (`58/58`) | [`trazabilidad.csv`](../producto/semana-16/trazabilidad.csv) |
| **08** | Producto Final: Flujos Integrados (`PBI-05`, Boleta `58/80 mm`, `F7`) | **C4** | **Luis Barrios** | Capturas limpias POS/Boleta/Dashboard + Tabla de Flujos E2E | [`manual-usuario.md`](manual-usuario.md), `Dashboard.jsx` |
| **09** | Separador FASE 2: Arquitectura, Integridad, Despliegue y Operación | **C6, C12–C15** | **Leonel Ayala** | Hoja de Ruta FASE 2 (`C6`, `C12`–`C15`) | [`guia-semana16.md`](guia-semana16.md) Secciones 15–20 |
| **10** | Arquitectura Vigente, Corte Vertical y ADRs `01`–`07` | **C15 y C18** | **Leonel Ayala** | Diagrama Mermaid Corte Vertical + Resumen `HasNegocio` & ADRs | [`arquitectura.md`](arquitectura.md) |
| **11** | Integridad, Concurrencia y Consistencia (`lockForUpdate`, `lock_version`, MySQL FK) | **C6** | **Leonel Ayala** | Tabla de 6 Invariantes Transaccionales Verificados | [`arquitectura.md`](arquitectura.md) Sec. 4 |
| **12** | Entorno Objetivo, Dependencias Fijadas y Despliegue desde Cero | **C13** | **Leonel Ayala** | Tabla Reproducible 8 Pasos (`docs/despliegue.md`) + Secretos `.env` | [`despliegue.md`](despliegue.md), [`guia-semana16.md`](guia-semana16.md) Sec. 15–16 |
| **13** | Operación (`/up`, Logs), Recuperación y Escenario de Falla Verificado | **C14** | **Leonel Ayala** | Tabla Incidentes + Evidencia Drill `SQLSTATE[HY000]` & `mysqldump` | [`manual-operacion.md`](manual-operacion.md), [`recuperacion.md`](recuperacion.md) |
| **14** | Paquete de Documentación Técnica/Usuario y Transparencia `USO-IA.md` | **C15** | **Luis Barrios** | Mapa Completo del Paquete Anexo B en Español + Resumen `USO-IA.md` | [`guia-semana16.md`](guia-semana16.md) Anexo B, [`USO-IA.md`](../USO-IA.md) |
| **15** | Release Identificable y Controlada (`v1.0.0` `GO`) | **C12** | **Leonel Ayala** | Ficha de Trazabilidad Git/Release + Notas de Versión | [`NOTAS-VERSION.md`](../NOTAS-VERSION.md), `.github/workflows/tests.yml` |
| **16** | Separador FASE 3: Demostración en Vivo End-to-End (8 min) | **C4, C5, C14, C16** | **Los 4 Integrantes** | Pauta Cronometrada en 4 Bloques + Diagrama Secuencia | Sección 3 de esta guía |
| **17** | Separador FASE 4: QA, Calidad, Seguridad, Riesgos y Transferencia | **C7–C11, C16–C20** | **Alan Troncoso** | Hoja de Ruta FASE 4 (`C7`–`C11`, `C16`–`C20`) | [`reporte-calidad-latencia.md`](../evidencias/reporte-calidad-latencia.md) |
| **18** | Regresión (`24/24`), Suite Completa (`107/107`) y CI Dual (`SQLite` + `MySQL 8`) | **C7 y C8** | **Alan Troncoso** | Tabla Suite PHPUnit (`642` aserciones) + Jobs GitHub Actions | [`reporte-calidad-latencia.md`](../evidencias/reporte-calidad-latencia.md) Sec. 1 |
| **19** | Atributos de Calidad Medibles (`HTTP n=30`, `Kernel n=50`) y Lighthouse WCAG AA | **C9** | **Alan Troncoso & Luis Barrios** | Tabla Latencias HTTP `n=30` vs $p95$ + Puntajes Lighthouse (`100/100`) | [`reporte-calidad-latencia.md`](../evidencias/reporte-calidad-latencia.md) Sec. 2 |
| **20** | Controles de Seguridad y Privacidad Pre-Liberación | **C10** | **Alan Troncoso** | Matriz de Controles (`HasNegocio`, `DEF-21`, `.env.example APP_DEBUG=false`) | [`reporte-calidad-latencia.md`](../evidencias/reporte-calidad-latencia.md) Sec. 3 |
| **21** | Defectos Cerrados (`DEF-01`–`DEF-23`) y Riesgos Residuales (`RSK-01`–`RSK-20`) | **C11** | **Rodrigo Bertolini** | Tabla Cierre Defectos `DEF-14..23` + Riesgos Residuales | [`registro-riesgos-v1.md`](../riesgos/registro-riesgos-v1.md), [`protocolo-piloto-terreno.md`](../investigacion/protocolo-piloto-terreno.md) |
| **22** | Criterios Bloqueantes Go / No-Go (`GATE-01` a `GATE-06`) y Veredicto | **C11 y C12** | **Rodrigo Bertolini** | Tabla Literal `GATE-01` a `GATE-06` y Veredicto Final (`GO` `v1.0.0`) | [`guia-semana16.md`](guia-semana16.md) Sec. 7 y 22 |
| **23** | Prueba Independiente de Transferencia (`TRF-01`–`TRF-05`) y Acta Breve | **C16** | **Rodrigo Bertolini** | Resultados Reales `TRF-01`–`TRF-05` (`2026-12-13`) + Acta Breve Anexo D | [`lista-transferencia.md`](../evidencias/lista-transferencia.md), [`guia-semana16.md`](guia-semana16.md) Anexo D |
| **24** | Evidencia Grupal e Individual Verificable (`bitacoras/semana-16/`) | **C17** | **Alan Troncoso** | Matriz de Aportes Significativos, Revisiones y Bitácoras Individuales | [`bitacoras/semana-16/`](../bitacoras/semana-16/), [`guia-semana16.md`](guia-semana16.md) Sec. 25 |
| **25** | Balance Final, Limitaciones Honestas y Cierre / Preguntas | **C16 y C20** | **Rodrigo Bertolini** | Lista de Comprobación Final Anexo A + Invitación a Preguntas | [`guia-semana16.md`](guia-semana16.md) Anexo A |

---

## 2. Guión Detallado por Slide (Contenido Exacto, Fuentes y Speech Técnico)

---

### SLIDE 01: Portada Institucional e Identidad de Release
* **Expositor:** Rodrigo Bertolini (Product Owner)
* **Criterio Rúbrica:** **Criterio 12** (Release identificable y controlada).
* **Documento Fuente Oficial:** [`README.md`](../README.md) y [`NOTAS-VERSION.md`](../NOTAS-VERSION.md).
* **Elementos Visuales:** Logo GestiSoft, versión destacada **`v1.0.0` (Liberada — Decisión `GO`)**, datos UCM y nombres de los 4 integrantes con rol.

#### Tabla Exacta para la Diapositiva:
| Parámetro del Entregable | Valor Verificado en el Repositorio |
| :--- | :--- |
| **Producto** | **GestiSoft** — Plataforma SaaS Multi-Tenant de POS, Inventario y Analítica Comercial |
| **Versión Evaluada** | **`v1.0.0`** (Promovida desde `v1.0.0-rc1` tras cierre de `TRF-01`–`TRF-05` el `2026-12-13`) |
| **Asignatura / Docentes** | Taller de Desarrollo de Software (INF524) · Prof. Héctor Tejo Uval y Prof. Jerman Espíndola Sandoval |
| **Equipo (Grupo 6)** | Rodrigo Bertolini (PO) · Luis Barrios (Frontend/UX) · Leonel Ayala (Fullstack/BD) · Alan Troncoso (SM/QA) |
| **Ramas Incremento 3** | `feat/PBI-05` (`24006b5`) · `feat/PBI-03` (`27430b4`) · `feat/PBI-02` · `PR #25` · `PR #26` · `release/v1.0.0` |
| **Verificación CI & Tests** | **`107/107`** pruebas (`642` aserciones) · **`24/24`** regresión · `mysql-staging` · Lighthouse `100/100` |

* **Puntos Clave:** Destacar que no se presenta un código informal, sino una liberación final `v1.0.0` con trazabilidad (`58` filas), transferencia externa ejecutada por tercero, auditoría Lighthouse WCAG AA y CI dual (`SQLite` + `MySQL 8`).
* **Speech (Rodrigo):**
  > *"Estimados profesores Héctor Tejo y Jerman Espíndola. Como Grupo 6 presentamos la Cuarta Demostración y Defensa Final de GestiSoft con nuestra versión liberada `v1.0.0`. Hoy acreditamos el cierre integral del backlog comprometido (`PBI-01` a `PBI-05`), la ejecución completa de los compromisos técnicos asumidos en la tercera defensa, 107 pruebas automatizadas en verde sobre SQLite y MySQL 8 real, puntaje 100/100 en Lighthouse y la transferencia independiente ejecutada por un tercero externo sin ayuda verbal."*

---

### SLIDE 02: Problema Comercial PYME y Evolución del Producto
* **Expositor:** Rodrigo Bertolini (Product Owner)
* **Criterio Rúbrica:** **Criterio 2** (Objetivo final, valor y alcance).
* **Documento Fuente Oficial:** `investigacion/registros-anonimizados/` y [`PBI-05.md`](../producto/backlog/PBI-05.md).
* **Elementos Visuales:** Línea de evolución Incremento 1 (Inventario/POS) → Incremento 2 (Caja Ciego/RBAC) → Incremento 3 (Dashboard Analítico/Boleta Térmica/Retiros Admin/Transferencia).

#### Tabla Exacta para la Diapositiva:
| Evidencia Descubrimiento | Rubro / Comercio | Dolor Original (`P01` / `OBS`) | Valor Entregado en `v1.0.0` |
| :---: | :--- | :--- | :--- |
| **ENT-01** | Minimarket y almacén (Maule) | Cierres lentos (`40–50 min`) y descuadres diarios sin trazabilidad. | Arqueo ciego (`F9`), retiros auditables con *Override Admin* (`F7`) y acta impresa. |
| **ENT-02** | Tienda vestuario (Viña del Mar) | Miedo a delegar caja y ceguera respecto a qué productos dejan dinero real. | RBAC estricto (`Cajero` solo `/pos`), precios en servidor (`ADR-03`) y Dashboard ABC (`PBI-05`). |
| **ENT-03** | Tienda cartas TCG (Quilpué) | Pérdida de carrito y necesidad de tickets claros + búsqueda instantánea. | Carrito aislado en `localStorage`, boleta térmica `58/80 mm` (`F6`) y búsqueda `p95 = 56.23 ms` HTTP. |

* **Puntos Clave:** Conectar el descubrimiento inicial con el ciclo completo: primero aseguramos la caja y el stock (Inc. 1–2), y sobre esa base confiable construimos la inteligencia comercial (`PBI-05`) y los comprobantes térmicos del mostrador.
* **Speech (Rodrigo):**
  > *"Todo el producto nace de entrevistas reales a pequeños comercios de Maule y Valparaíso. Primero resolvimos la pérdida de inventario y la desconfianza al delegar efectivo mediante arqueo ciego, Kardex inmutable y recálculo en servidor. Sobre datos contables ya confiables, hoy cerramos el valor comercial para el dueño: un Dashboard gerencial comprensible sin jerga técnica y un punto de venta completo con boleta térmica y retiros autorizados."*

---

### SLIDE 03: Separador FASE 1 — Evolución, Alcance, Backlog y Trazabilidad
* **Expositor:** Rodrigo Bertolini (Product Owner)
* **Criterio Rúbrica:** **Criterios 1 al 5** de la Rúbrica Final.
* **Documento Fuente Oficial:** [`guia-semana16.md`](guia-semana16.md) Secciones 1 a 10.
* **Elementos Visuales:** Banner *FASE 1: Retroalimentación 3ª Defensa, Objetivo/Alcance, Backlog Final y Flujos (`C1`–`C5`)*.

#### Tabla Exacta para la Diapositiva:
| Slide | Contenido | Criterio Rúbrica |
| :---: | :--- | :---: |
| **04** | Retroalimentación 3ª Defensa + Promesas Slide 26 + Auditoría `DEF-20`/`DEF-21` | **C1** |
| **05** | Objetivo Final, Audiencia, Entorno y Límites (`Incluye / Excluye`) | **C2** |
| **06** | Backlog Final (`PBI-01`–`PBI-05` + `STAB-INC3`) y Aceptación Normal/Alternativa | **C3 y C5** |
| **07** | Trazabilidad Bidireccional CSV (`58` filas / `69` referencias en `tests/`) | **C3** |
| **08** | Producto Final y Recorridos End-to-End (`POS`, Boleta, `Override` y `Dashboard`) | **C4** |

* **Speech (Rodrigo):**
  > *"En esta primera fase respondemos directamente a los cinco primeros criterios de evaluación: cómo cerramos las brechas de la defensa anterior, qué incluye y excluye nuestra entrega final, cómo se traza todo el backlog hasta las pruebas y qué flujos completos opera el sistema."*

---

### SLIDE 04: Retroalimentación 3ª Defensa y Compromisos Cumplidos (Slide 26)
* **Expositor:** Rodrigo Bertolini (Product Owner)
* **Criterio Rúbrica:** **Criterio 1** (Retroalimentación de tercera defensa).
* **Documento Fuente Oficial:** [`guia-semana16.md`](guia-semana16.md) Secciones 2 y 8; `docs/referencias/Semana 16 - INF524 - Guía de Trabajo en Equipo - Liberación y Transferencia.docx`.
* **Elementos Visuales:** Semáforo verde de cierre de compromisos de la Defensa 3 + nota transparente de estado de rúbrica S15.

#### Tabla Exacta para la Diapositiva:
| Compromiso / Hallazgo | Origen | Acción Verificable Aplicada | Evidencia / Cierre |
| :--- | :--- | :--- | :--- |
| **Dashboard `PBI-05`** | Slide 26 Def. 3 (`Pendiente`) | `DashboardController.php` + `Dashboard.jsx` (`Chart.js`, ABC, Combos, `AC-11`). | `DashboardTest.php` (9 tests) |
| **Retiros parciales + `lock_version`** | Slide 26 + Limitación #1 (`DEF-14`) | Tabla `retiros_caja`, `Manager Override` Admin (`F7`/`/cajas`) y `HTTP 409`. | `RetiroCajaAndLockTest.php` (10 tests) |
| **Integridad FK en MySQL 8 real** | Limitación #2 Def. 3 (`DEF-18`) | Job `mysql-staging` (`mysql:8.0`) en CI + prueba física InnoDB. | `MysqlReferentialIntegrityTest.php` |
| **Medición HTTP end-to-end** | Limitación #3 Def. 3 | `scripts/medir-latencia.php` ampliado a HTTP/cURL sobre `127.0.0.1:8000`. | `latencias-20261208-2347-resumen.txt` |
| **Auditoría `DEF-20` a `DEF-23`** | Auditoría + Lighthouse + `TRF-04` | Sin `WithoutModelEvents`, `403` saldo cajero, controladores `ChartJS` y arreglo vista boleta (`BoletaTermicaModal`). | `Seeder` + `CajaSec` + `AccessibilityContractTest` |
| **Piloto real `H-01`/`H-03` y Rúbrica S15** | Limitaciones #4–5 / Acta S15 | Protocolo instrumentado listo ([`protocolo-piloto-terreno.md`](../investigacion/protocolo-piloto-terreno.md)); observaciones S15 pendientes de publicación *(actualizar al recibir)*. | Estado honesto (`FILA-39` Pendiente) |

* **Puntos Clave:** Demostrar responsabilidad total: todo compromiso técnico prometido en la diapositiva 26 de la 3ª defensa fue implementado y probado; y lo que requiere terceros externos (piloto comercial presencial o rúbrica S15 no emitida aún) se declara sin inventar resultados.
* **Speech (Rodrigo):**
  > *"En nuestra tercera defensa declaramos honestamente cinco limitaciones técnicas y dos ítems pendientes en caja y analítica. Para esta defensa cumplimos el 100% de los compromisos de ingeniería: implementamos el Dashboard PBI-05, los retiros parciales con autorización de Administrador y lock optimista, el job de MySQL 8 real en CI, las mediciones HTTP reales, y cerramos los defectos bloqueantes DEF-20 y DEF-21 descubiertos en nuestra auditoría previa. Respecto a las sesiones en terreno con locatarios, dejamos el protocolo instrumentado listo sin fabricar encuestas ficticias."*

---

### SLIDE 05: Objetivo Final, Audiencia, Entorno y Límites Explícitos
* **Expositor:** Rodrigo Bertolini (Product Owner)
* **Criterio Rúbrica:** **Criterio 2** (Objetivo final, valor y alcance).
* **Documento Fuente Oficial:** [`guia-semana16.md`](guia-semana16.md) Sección 5 y [`NOTAS-VERSION.md`](../NOTAS-VERSION.md).
* **Elementos Visuales:** Tarjetas comparativas *Qué Entrega `v1.0.0`* vs *Qué Excluye por Alcance y Riesgo*.

#### Tabla Exacta para la Diapositiva:
| Dimensión | Definición Vigente en `v1.0.0` |
| :--- | :--- |
| **Audiencia / Destinatario** | Dueños y cajeros de PYMEs retail (validación académica), docentes INF524, revisor externo (`TRF`) y equipo mantenedor futuro. |
| **Entorno Objetivo** | Entorno local/académico controlado: PHP >= 8.4, Laravel 13, MySQL 8/MariaDB, React 18, Vite 8 y CI GitHub Actions. |
| **Incluye (`100%` operativo)** | `PBI-01` (Inventario + Kardex), `PBI-02` (POS teclado + Boleta térmica `58/80 mm`), `PBI-03` (Turnos, Arqueo ciego y Retiros `Override`), `PBI-04` (RBAC), `PBI-05` (Dashboard analítico). |
| **Excluye Explícitamente** | Emisión fiscal DTE ante SII, pasarelas físicas/online (Transbank/MercadoPago), exportación PDF/Excel en Dashboard, COGS/costos de compra y operación multi-sucursal. |
| **Señal de Liberación (`GO`)** | Gates `GATE-01` a `GATE-06` cumplidos al 100% + transferencia independiente `TRF-01`–`TRF-05` ejecutada el `2026-12-13`. |

* **Puntos Clave:** Explicar con claridad por qué excluir DTE ante el SII o Transbank protege el alcance frente a certificaciones externas sin impedir entregar un sistema comercial completo con boleta térmica de control interno.
* **Speech (Rodrigo):**
  > *"Nuestro objetivo final es entregar una aplicación retail completa y operable sin autores. Declaramos con total claridad qué queda incluido y qué excluimos: no integramos timbraje electrónico DTE con el SII ni terminales Transbank físicos, porque requieren certificaciones tributarias externas fuera del curso. En cambio, entregamos el ciclo completo de inventario, ventas por teclado, comprobante térmico de control interno, arqueo ciego y analítica gerencial."*

---

### SLIDE 06: Backlog Final (`PBI-01`–`PBI-05` + `STAB-INC3`) y Aceptación BDD
* **Expositor:** Rodrigo Bertolini (Product Owner)
* **Criterio Rúbrica:** **Criterio 3** (Backlog final y trazabilidad) y **Criterio 5** (Aceptación normal y alternativa).
* **Documento Fuente Oficial:** `producto/backlog/` y [`guia-semana16.md`](guia-semana16.md) Secciones 6 y 10.
* **Elementos Visuales:** Dos tablas lado a lado: *Cierre de Backlog* y *Casos de Aceptación Normal / Alternativo / Borde*.

#### Tabla Exacta para la Diapositiva:
| ID | Ítem / Alcance Final | Criterios BDD Verificados (Normal / Borde / Error) | Estado |
| :---: | :--- | :--- | :---: |
| **PBI-01** | Inventario y Kardex Inmutable | Alta/ajuste con motivo (`Rule::requiredIf`), bloqueo borrado físico MySQL (`DEF-18`). | **Completado** |
| **PBI-02** | POS por Teclado y Boleta Térmica | Stock insuficiente, precios cliente ignorados (`ADR-03`), boleta `58/80 mm` y resguardo `F6`. | **Completado** |
| **PBI-03** | Arqueo Ciego, Cajas y Retiros | Bloqueo sin turno (`422`), descuadre, `403` `DEF-21`, `Override Admin` (`F7`/`429`) y `409` lock. | **Completado** |
| **PBI-04** | Usuarios y Roles (RBAC) | `403` cajero en admin, redirección desde `/dashboard`, bloqueo crear otro `admin` (`ADR-06`). | **Completado** |
| **PBI-05** | Dashboard Estadístico Gerencial | Filtros `7d`/mes/rango (`AC-10`), Top 5, ABC, Combos y Estado Vacío (`AC-11`: `"No hay datos suficientes"`). | **Completado** |
| **DEF-20..21** | Estabilización Pre-Liberación | Seed limpio (`WithoutModelEvents`) y cierre fuga `total_esperado` en API/props. | **Cerrado** |

* **Puntos Clave:** Recalcar que `AC-11` (estado vacío sin ventas en `Heladería Dulce Crema`) y `AC-CAJA` (`403`, `409`, `422`) prueban no solo el camino feliz, sino todos los bordes críticos.
* **Speech (Rodrigo):**
  > *"Todo el Product Backlog `PBI-01` a `PBI-05` quedó completado en esta versión candidata. Más allá del recorrido normal, verificamos los recorridos alternativos y de error: estado vacío cuando un local aún no tiene ventas, rechazo de retiros sin autorización de administrador, bloqueo de enumeración de boletas para cuidar el arqueo ciego y conflictos de versión concurrente con HTTP 409."*

---

### SLIDE 07: Matriz de Trazabilidad Bidireccional Completa (`58` Filas)
* **Expositor:** Alan Troncoso (Scrum Master / QA Lead)
* **Criterio Rúbrica:** **Criterio 3** (Backlog final y trazabilidad verificable).
* **Documento Fuente Oficial:** [`producto/semana-16/trazabilidad.csv`](../producto/semana-16/trazabilidad.csv) y [`scripts/validar-trazabilidad.php`](../scripts/validar-trazabilidad.php).
* **Elementos Visuales:** Muestra tabular de filas recientes (`FILA-42` a `FILA-58`) + captura de consola con la salida exitosa de `validar-trazabilidad.php`.

#### Tabla Exacta para la Diapositiva (Extracto de `trazabilidad.csv`):
| Fila | Necesidad / Hallazgo | Decisión / Requisito | Criterio | Prueba Automatizada Exacta | Estado |
| :---: | :--- | :--- | :---: | :--- | :---: |
| **FILA-42..44** | Ceguera comercial / local nuevo | `PBI-05` (`RF-12`, `RF-13`) | `AC-10`, `AC-11` | `DashboardTest::test_dashboard_filtra_por_ultimos_7_dias...` + `estado_vacio` | **Verificado** |
| **FILA-47..48** | `DEF-20` Seed / `DEF-21` API ciego | `DEC-05` / `ADR-04` | `AC-REL-01`, `AC-CAJA-03` | `SeederReproducibilityTest` + `CajaTurnoSecurityTest` | **Verificado** |
| **FILA-50..53** | Promesa Def. 3 Retiros & Lock | `Manager Override` + `lock_version` | `AC-CAJA-09..11` | `RetiroCajaAndLockTest` (`403`, `422`, `409`, `HasNegocio`) | **Verificado** |
| **FILA-54** | `DEF-18` `restrictOnDelete` MySQL | `ADR-05` (FK real InnoDB) | `AC-SEC-KARDEX-01` | `MysqlReferentialIntegrityTest` (job `mysql-staging`) | **Verificado** |
| **FILA-55..58** | Boleta 58/80 mm + `DEF-22/23` | `ADR-03/04` + Lighthouse `100/100` | `AC-03`, `AC-ACC-01` | `BoletaTermicaTest` (`5`) + `AccessibilityContractTest` (`3`) | **Verificado** |
| **FILA-39** | Hipótesis `H-01` en terreno real | `ADR-04` (`RSK-17`) | `AC-CAJA-01..06` | `SIN TEST` — Protocolo en `investigacion/protocolo-piloto-terreno.md` | **Pendiente** |

* **Puntos Clave:** Ejecutar `php scripts/validar-trazabilidad.php producto/semana-16/trazabilidad.csv` valida físicamente **58 filas** y **69 referencias a métodos PHPUnit** (`0` enlaces rotos; `2` filas declaradas honestamente informativas/sin test).
* **Speech (Alan):**
  > *"Esta trazabilidad no es una planilla estática: es verificable mediante nuestro script `validar-trazabilidad.php`. Cada fila conecta la necesidad original del comerciante con su decisión arquitectónica, criterio de aceptación, riesgo y método exacto en PHPUnit. De las 58 filas actuales, 69 referencias a tests existen físicamente en `tests/` con cero inconsistencias, dejando la fila 39 marcada honestamente como pendiente de sesiones presenciales."*

---

### SLIDE 08: Producto Final y Flujos Integrados End-to-End
* **Expositor:** Luis Barrios (Frontend Lead / UI-UX)
* **Criterio Rúbrica:** **Criterio 4** (Producto final y flujos integrados).
* **Documento Fuente Oficial:** [`docs/manual-usuario.md`](manual-usuario.md), [`Dashboard.jsx`](../gestisoft-app/resources/js/Pages/Dashboard.jsx), [`BoletaTermicaModal.jsx`](../gestisoft-app/resources/js/Components/BoletaTermicaModal.jsx).
* **Elementos Visuales:** Mosaico limpio de 3 pantallas reales: (1) Dashboard `PBI-05` con guías en español sin códigos `RF`, (2) Modal de Boleta Térmica `80/58 mm` con código SVG, (3) Modal de Retiro con Autorización de Administrador (`F7`).

#### Tabla Exacta para la Diapositiva:
| Módulo / Pantalla | Capacidades Integradas al Flujo Retail | Usuario Destinatario |
| :--- | :--- | :--- |
| **Dashboard (`/dashboard`)** | KPIs (`Periodo`, `7 días`, `Ticket Promedio`, `Stock y Salud Cajas`), Serie diaria + Media móvil 7d, Top 5 (`Unidades`/`$`), Combos en boleta, ABC Pareto + Reposición 15d (botón **Ajustar**) y Horarios punta. | Solo Administrador (`Cajero` redirigido a `/pos`) |
| **POS (`/pos`) y Boleta Térmica** | Apertura (`F2`), búsqueda (`F4`), cobro multicanal (`F8`), **boleta térmica `80/58 mm`** automática + reimpresión **`F6`**, retiro con **Autorización Admin (`F7`)** y arqueo ciego (`F9`). | Cajero y Administrador |
| **Inventario y Kardex (`/inventory`)** | CRUD SKUs, ajuste con motivo obligatorio (`movimiento_stocks`) y borrado lógico (`SoftDeletes`) accesible directo desde alertas del Dashboard. | Solo Administrador (`403` cajero) |
| **Cajas (`/cajas`) y Usuarios (`/users`)** | Auditoría mensual/histórica, **Imprimir Boleta** histórica, **Retirar** sobre turno abierto, Acta `@media print` y alta de cajeros (`ADR-06`). | Solo Administrador (`403` cajero) |

* **Puntos Clave:** Destacar dos decisiones clave de UX solicitadas para un producto comercial serio: (1) eliminar códigos internos (`RF-12`, `RF-13`) de la vista del dueño, reemplazándolos por explicaciones simples (*"¿Para qué sirve?"*), y (2) permitir que el dueño autorice retiros desde el mismo POS sin cerrar la sesión del cajero.
* **Speech (Luis):**
  > *"En el cierre de interfaz priorizamos que cualquier locatario entienda cada herramienta sin capacitación técnica. Eliminamos cualquier código interno del equipo en las vistas y agregamos guías breves explicando para qué sirve la media móvil, los combos o el análisis ABC. En mostrador, integramos la boleta térmica configurable en 80 y 58 milímetros tras cobrar con reimpresión mediante F6, y diseñamos el modal de retiro F7 para que el dueño pueda autorizar con sus credenciales sobre el mismo POS del cajero sin perder la venta en curso."*

---

### SLIDE 09: Separador FASE 2 — Arquitectura, Integridad, Despliegue y Operación
* **Expositor:** Leonel Ayala (Full Stack / Base de Datos & Release Lead)
* **Criterio Rúbrica:** **Criterios 6, 12, 13, 14 y 15** de la Rúbrica Final.
* **Documento Fuente Oficial:** [`guia-semana16.md`](guia-semana16.md) Secciones 15 a 20.
* **Elementos Visuales:** Banner *FASE 2: Arquitectura Vigente, Integridad Transaccional, Despliegue y Operación/Recuperación (`C6`, `C12`–`C15`)*.

#### Tabla Exacta para la Diapositiva:
| Slide | Eje Técnico de Liberación y Transferencia | Criterio Rúbrica |
| :---: | :--- | :---: |
| **10** | Arquitectura Vigente, Corte Vertical y ADRs `01`–`07` | **C15 y C18** |
| **11** | Integridad, Concurrencia y Transacciones (`lockForUpdate`, `lock_version`, MySQL FK) | **C6** |
| **12** | Entorno, Dependencias Fijadas y Despliegue Reproducible | **C13** |
| **13** | Observabilidad (`/up`, Logs), Escenario de Falla y Recuperación (`mysqldump`) | **C14** |
| **14** | Paquete Documental en Español y Transparencia `USO-IA.md` | **C15** |
| **15** | Identidad de Release Controlada (`v1.0.0` `GO`) | **C12** |

* **Speech (Leonel):**
  > *"En la Fase 2 demostramos cómo está construido el sistema liberado, qué invariantes protegen el dinero y el inventario bajo concurrencia, cómo cualquier tercero puede desplegarlo desde cero y cómo diagnosticar fallas y recuperar datos ante incidentes."*

---

### SLIDE 10: Arquitectura Vigente, Corte Vertical y ADRs `01`–`07`
* **Expositor:** Leonel Ayala (Full Stack / Base de Datos Lead)
* **Criterio Rúbrica:** **Criterio 15** (Documentación técnica vigente) y **Criterio 18** (Dominio técnico).
* **Documento Fuente Oficial:** [`docs/arquitectura.md`](arquitectura.md) y `docs/adr/`.
* **Elementos Visuales:** Diagrama Mermaid literal del corte vertical completo de [`docs/arquitectura.md`](arquitectura.md) + resumen compacto `ADR-01` a `ADR-07`.

#### Diagrama / Resumen Exacto para la Diapositiva (Fuente: `docs/arquitectura.md`):
```mermaid
flowchart LR
    UI["React 18 + Inertia + Chart.js (POS/Boleta, Caja, Inventory, Users, Dashboard)"] --> MW["Laravel Middleware (role:admin, Auth, Inertia flash)"]
    MW --> CTRL["Controllers (POS, Caja, Product, User, Dashboard)"]
    CTRL --> DB[("MySQL 8 InnoDB + Trait HasNegocio (negocios, users, products, movimiento_stocks, turnos_caja, retiros_caja, ventas)")]
```

| ADR | Decisión Arquitectónica Vigente | Impacto Verificable |
| :---: | :--- | :--- |
| **ADR-01 / 02** | Multi-Tenant en BD única (`HasNegocio` GlobalScope) + RBAC (`admin`/`cajero`). | Aislamiento automático + `HTTP 403` en rutas admin. |
| **ADR-03 / 04** | Precios/IVA recalculados en servidor + Arqueo ciego transaccional. | Cero manipulación cliente + retiros/cierre blindados. |
| **ADR-05 / 07** | Kardex inmutable (`SoftDeletes` + `restrictOnDelete`) + registro en cada venta. | Historial tributario y Dashboard preservados tras borrar SKU. |
| **ADR-06** | Alta de usuarios desde UI restringida al rol `cajero`. | Mínimo privilegio sin escalamiento desde formulario. |

* **Puntos Clave:** Explicar por qué elegimos monolito modular Laravel 13 + Inertia.js (transacciones ACID locales sin latencia extra ni desfase API/SPA) y portabilidad analítica en `DashboardController` (series con `Carbon` para funcionar idéntico en MySQL 8 y SQLite CI).
* **Speech (Leonel):**
  > *"Mantenemos una arquitectura de monolito modular con Laravel 13, Inertia.js y React 18 sobre MySQL InnoDB multi-tenant. Esta decisión permite envolver cobros, descuentos de stock, Kardex y retiros en transacciones ACID locales de baja latencia. El aislamiento descansa en el Trait HasNegocio y en joins explícitos en DashboardController, complementado con los siete registros de decisión arquitectónica ADR-01 a ADR-07 vigentes."*

---

### SLIDE 11: Integridad, Concurrencia y Transacciones (`lockForUpdate`, `lock_version`, MySQL FK)
* **Expositor:** Leonel Ayala (Full Stack / Base de Datos Lead)
* **Criterio Rúbrica:** **Criterio 6** (Integridad y consistencia).
* **Documento Fuente Oficial:** [`docs/arquitectura.md`](arquitectura.md) Sección 4, `POSController.php`, `CajaController.php`, `MysqlReferentialIntegrityTest.php`.
* **Elementos Visuales:** Tabla literal de los **6 Invariantes Transaccionales Garantizados**.

#### Tabla Exacta para la Diapositiva:
| # | Invariante de Integridad y Consistencia | Mecanismo Implementado | Prueba que lo Demuestra |
| :---: | :--- | :--- | :--- |
| **1** | **Inventario = Kardex Completo** | `Product.stock == SUM(MovimientoStock.diferencia)` atómico en alta, ajuste y venta (`DB::transaction`). | `POSTest` + `SeederReproducibilityTest` (`0` desfases) |
| **2** | **Venta Segura bajo Concurrencia** | `lockForUpdate()` en `TurnoCaja` y en cada `Product` dentro de `DB::transaction()`. | `POSTest` + `CajaTurnoSecurityTest` |
| **3** | **Apertura Sin Deadlock** | Reintentos automáticos (`DB::transaction(..., 3)`) + validación de turno único activo. | `CajaTurnoSecurityTest::test_no_se_puede_abrir...` |
| **4** | **Concurrencia Optimista (`lock_version`)** | `turnos_caja.lock_version` incrementado en cobros/retiros; rechazo `HTTP 409 Conflict` si está obsoleto. | `RetiroCajaAndLockTest::test_lock_optimista...` |
| **5** | **Arqueo Ciego y Retiros Auditados** | `total_esperado = inicial + efectivo - retiros`; cajero no accede a esperado ni a boletas previas (`403`). | `CajaTurnoSecurityTest` + `BoletaTermicaTest` |
| **6** | **Integridad Referencial InnoDB (`DEF-18`)** | `SoftDeletes` + `restrictOnDelete()` comprobado físicamente en motor MySQL 8 real (`QueryException`). | `MysqlReferentialIntegrityTest` (`mysql-staging`) |

* **Puntos Clave:** Resaltar cómo `lockForUpdate()` (bloqueo pesimista en servidor) + `lock_version` (`HTTP 409` optimista frente a pantallas abiertas simultáneamente) + pruebas reales en MySQL 8 cierran todas las dudas de consistencia planteadas en Defensa 3.
* **Speech (Leonel):**
  > *"La consistencia del sistema descansa en seis invariantes garantizados por base de datos y aplicación. A nivel transaccional usamos bloqueo pesimista lockForUpdate sobre producto y turno para evitar sobreventa o cobros con caja cerrada; agregamos control optimista mediante `lock_version` para devolver HTTP 409 si alguien intenta retirar o cerrar caja con una vista desactualizada; y comprobamos físicamente en MySQL 8 que la clave foránea restrictOnDelete bloquea borrados directos sobre el Kardex."*

---

### SLIDE 12: Entorno Objetivo, Dependencias Fijadas y Despliegue Reproducible
* **Expositor:** Leonel Ayala (Full Stack / Base de Datos & Release Lead)
* **Criterio Rúbrica:** **Criterio 13** (Despliegue reproducible).
* **Documento Fuente Oficial:** [`docs/despliegue.md`](despliegue.md) y [`guia-semana16.md`](guia-semana16.md) Secciones 15–16.
* **Elementos Visuales:** Flujo de 8 pasos exactos + cuadro de separación `.env.example` (público) vs `.env` (secretos locales excluidos en `.gitignore`).

#### Tabla Exacta para la Diapositiva (Fuente: `docs/despliegue.md`):
| Paso | Comando Exacto desde Cero | Señal Observable de Verificación |
| :---: | :--- | :--- |
| **1** | `git clone ...` / `cd GestiSoft` / `git checkout v1.0.0` | `git describe --tags` coincide con `v1.0.0` |
| **2–3** | `composer install --no-interaction --prefer-dist` (`php: ^8.4`) y `npm install --legacy-peer-deps && npm run build` *(en PowerShell usar `npm.cmd`)* | Versiones fijadas (`composer.lock`, `package-lock.json`); `public/build/manifest.json` |
| **4** | `copy .env.example .env` (`APP_DEBUG=false`, `APP_LOCALE=es`, `APP_TIMEZONE=America/Santiago`), descomentar/configurar `DB_*`, `php artisan key:generate` | Secretos `APP_KEY` y `DB_PASSWORD` fuera de Git (`.gitignore`) |
| **5** | `php artisan migrate --seed` | `19` migraciones `Ran` + 4 comercios demo (`Completos Hugo`, `PokéStore`, `Heladería`, `Boutique`) |
| **6** | `php artisan test --group=regresion` y `php artisan test` | `24/24` regresión + `107/107` suite completa (`642` aserciones) en verde |
| **7–8** | `php artisan serve` y validar `/up` + login (`hugo@gmail.com` / `helados@gestisoft.cl`) | `GET /up` responde `HTTP 200` · Dashboard `AC-10` y Estado Vacío `AC-11` |

* **Puntos Clave:** Mencionar la corrección crítica `DEF-20` (`WithoutModelEvents` bloqueaba `migrate --seed` en limpio y hoy está protegido en CI mediante `SeederReproducibilityTest`).
* **Speech (Leonel):**
  > *"Un tercero puede levantar GestiSoft desde cero en pocos minutos siguiendo `docs/despliegue.md` sin pasos ocultos ni ayuda nuestra. Todas las dependencias quedan fijadas en `composer.lock` y `package-lock.json`, el archivo `.env.example` no expone secretos, y corregimos el defecto `DEF-20` para que `php artisan migrate --seed` funcione en base de datos vacía poblando los cuatro comercios demostrativos con cero desfases de Kardex."*

---

### SLIDE 13: Operación (`/up`, Logs), Recuperación y Escenario de Falla Verificado
* **Expositor:** Leonel Ayala (Full Stack / Base de Datos & Release Lead)
* **Criterio Rúbrica:** **Criterio 14** (Operación, recuperación y observabilidad — exige demostrar al menos un escenario de falla).
* **Documento Fuente Oficial:** [`docs/manual-operacion.md`](manual-operacion.md) y [`docs/recuperacion.md`](recuperacion.md).
* **Elementos Visuales:** Matriz de incidentes + caja de evidencia verificada de falla simulada y restauración `mysqldump`.

#### Tabla Exacta para la Diapositiva:
| Aspecto Operativo | Procedimiento / Herramienta Documentada | Evidencia Real Verificada (Pre-Defensa) |
| :--- | :--- | :--- |
| **Salud y Logs (`/up`)** | `GET /up` + `gestisoft-app/storage/logs/laravel.log` + `APP_DEBUG=false`. | `GET http://127.0.0.1:8000/up` → **`HTTP 200 OK`** · `laravel.log` verificado. |
| **Escenario de Falla Simulado** | Detención controlada del motor MySQL (`puerto 3306`) según [`manual-operacion.md`](manual-operacion.md). | `php artisan migrate:status` arrojó **`SQLSTATE[HY000] [2002]`** (`ExitCode=1`). Al levantar MySQL → `19` migraciones `Ran`. |
| **Respaldo y Restauración** | `mysqldump --single-transaction --result-file` / `migrate:fresh --seed` *(PowerShell `Get-Content ... \| mysql`)* | 3 ensayos (`246.607 B` · `227.020 B` PC2 · `419` ventas `TRF-05`), **`0` desfases Kardex**. |
| **Límite Real de Rollback** | Volver a `v0.2.0-rc3` revierte código pero **no deshace** migración `2026_12_08_203000` (`retiros_caja`, `lock_version`). | Documentado en `docs/recuperacion.md` Sec. 4: exige snapshot previo o `migrate:rollback --step=1` con pérdida explícita de retiros. |

* **Puntos Clave:** Este punto suele diferenciar una entrega normal de puntaje perfecto en Criterio 14: no solo tenemos los manuales, ejecutamos realmente la caída controlada, detectamos una trampa real de Windows PowerShell (`>` UTF-16 vs `--result-file`), documentamos el límite honesto de rollback por migraciones nuevas y validamos `0` errores contables al restaurar.
* **Speech (Leonel):**
  > *"Para cumplir con el Criterio 14 no nos limitamos a escribir manuales: ejecutamos un escenario real de falla deteniendo MySQL para comprobar la señal SQLSTATE[HY000] [2002] en diagnóstico, verificamos `/up` devolviendo HTTP 200 y la existencia de `laravel.log`, y probamos un respaldo y restauración real en una base temporal. En ese ensayo descubrimos incluso que redirigir `mysqldump` con `>` en PowerShell corrompe el SQL a UTF-16, por lo que estandarizamos `--result-file` en `recuperacion.md` y declaramos el límite real de rollback frente a la nueva migración de `retiros_caja`."*

---

### SLIDE 14: Paquete de Documentación en Español y Transparencia `USO-IA.md`
* **Expositor:** Luis Barrios (Frontend Lead / UI-UX)
* **Criterio Rúbrica:** **Criterio 15** (Documentación de usuario y técnica).
* **Documento Fuente Oficial:** [`guia-semana16.md`](guia-semana16.md) Anexo B, [`docs/manual-usuario.md`](manual-usuario.md), [`USO-IA.md`](../USO-IA.md).
* **Elementos Visuales:** Mapa visual del paquete entregable + resumen de reglas de verificación humana de `USO-IA.md`.

#### Tabla Exacta para la Diapositiva:
| Documento en Repositorio | Audiencia / Propósito en Transferencia | Coherencia Verificada (`v1.0.0`) |
| :--- | :--- | :--- |
| [`README.md`](../README.md) y [`NOTAS-VERSION.md`](../NOTAS-VERSION.md) | Puerta de entrada, cuentas demo, cambios, exclusiones y límites. | `0` enlaces rotos · métricas `107/642` |
| [`docs/manual-usuario.md`](manual-usuario.md) | Guía práctica POS (`F2`–`F9`), boleta térmica `58/80 mm`, retiros `Override` y guía de gráficos Dashboard. | Coincide 100% con etiquetas UI |
| [`docs/despliegue.md`](despliegue.md) y [`docs/arquitectura.md`](arquitectura.md) | Instalación desde cero, secretos `.env`, capas, 6 invariantes y ADRs `01`–`07`. | Pasos probados en limpio (`^8.4`) |
| [`docs/manual-operacion.md`](manual-operacion.md) y [`docs/recuperacion.md`](recuperacion.md) | Salud `/up`, logs, incidentes, `mysqldump` UTF-8 y límites de rollback. | Ensayo de falla y restore verificado |
| [`evidencias/reporte-calidad-latencia.md`](../evidencias/reporte-calidad-latencia.md) y [`lista-transferencia.md`](../evidencias/lista-transferencia.md) | Pruebas, latencias HTTP/Kernel, Lighthouse WCAG AA, seguridad y protocolo `TRF-01..05`. | `trazabilidad.csv` (`58/58` verde) |
| [`USO-IA.md`](../USO-IA.md) | Declaración transparente de asistencia IA y verificación humana/automatizada obligatoria. | Ninguna cifra o test simulado |

* **Puntos Clave:** Destacar que toda la documentación de la Fase 4 usa nombres claros en español y pasó validación automática de enlaces relativos (`Broken relative links: 0`), manteniendo actualizada hasta la guía Word oficial `.docx` en `docs/referencias/`.
* **Speech (Luis):**
  > *"Todo el paquete de entrega fue unificado en español con enlaces cruzados verificados automáticamente y cero enlaces rotos. El manual de usuario refleja exactamente las pantallas y atajos actuales, incluidos la boleta térmica y el retiro con autorización de Administrador, mientras que `USO-IA.md` transparenta dónde usamos asistencia de IA y qué pruebas reales ejecutamos para verificar cada línea."*

---

### SLIDE 15: Identidad de Release Controlada (`v1.0.0` — Decisión `GO`)
* **Expositor:** Leonel Ayala (Full Stack / Release Lead)
* **Criterio Rúbrica:** **Criterio 12** (Release identificable y controlada).
* **Documento Fuente Oficial:** [`NOTAS-VERSION.md`](../NOTAS-VERSION.md), [`.github/workflows/tests.yml`](../.github/workflows/tests.yml) y Git history.
* **Elementos Visuales:** Diagrama lineal de ramas/releases (`v0.2.0-rc3` → `feat/PBI-05..02` → `PR #25 / #26` → `v1.0.0-rc1` → `release/v1.0.0` / Tag `v1.0.0`).

#### Tabla Exacta para la Diapositiva:
| Control de Versión y Entrega | Valor / Mecanismo Aplicado | Estado |
| :--- | :--- | :---: |
| **Versión Predecesora → Actual** | `v0.2.0-rc3` → `v1.0.0-rc1` → **`v1.0.0`** (Release Final tras `TRF`) | **Trazado** |
| **Ramas por PBI y Hardening** | `feat/PBI-05..02` · `PR #25` · `PR #26` (`78fbdc3`) · `release/v1.0.0` (`DEF-23`) | **Integrado / Release** |
| **Build de Artefactos** | `npm run build` Vite 8 (`1005` módulos, `0` errores) + `composer.lock` / `package-lock.json` | **Verificado** |
| **Promoción a `v1.0.0` Final** | `GATE-06` cumplido el `2026-12-13` (`Franco Javier Cheuquen Briones`) → Tag `v1.0.0` | **Liberado (`GO`)** |

* **Puntos Clave:** Recalcar la disciplina de release engineering: `v1.0.0-rc1` no se promovió a `v1.0.0` hasta completar el ensayo multi-PC (PR #26) y la transferencia externa `TRF-01`–`TRF-05` (`GATE-06`) junto al cierre de `DEF-23`.
* **Speech (Leonel):**
  > *"Cada funcionalidad y corrección evolucionó en su rama dedicada por PBI y quedó respaldada en `NOTAS-VERSION.md` y CI. Mantuvimos el producto como `v1.0.0-rc1` hasta completar la prueba independiente externa `TRF-01` a `TRF-05` y corregir las cinco brechas detectadas, emitiendo recién entonces la versión liberada `v1.0.0`."*

---

### SLIDE 16: Separador FASE 3 — Demostración en Vivo del Producto Completo
* **Expositor:** Rodrigo Bertolini (Intro) / Los 4 Integrantes (en vivo)
* **Criterio Rúbrica:** **Criterios 4, 5, 14 y 16**.
* **Documento Fuente Oficial:** Sección 3 de esta guía y [`guia-semana16.md`](guia-semana16.md) Sección 27.
* **Elementos Visuales:** Cronómetro visual de 4 bloques × 2 minutos (`0:00–8:00`) detallando quién muestra qué en vivo.

#### Tabla Exacta para la Diapositiva:
| Bloque (8 min) | Expositor | Recorrido Exacto en Vivo | Criterio Validado |
| :---: | :--- | :--- | :---: |
| **0:00 – 2:00** | **Luis Barrios** | Login `lb@gestisoft.cl` → POS teclado (`F2`, `F4`, `Enter`, `F8`), **Boleta Térmica `80/58 mm` (`F6`)** y **Retiro con *Override Admin* (`F7`)** + Arqueo Ciego (`F9`). | **C4, C5, C9** |
| **2:00 – 4:00** | **Rodrigo Bertolini** | Login `hugo@gmail.com` → **Dashboard `PBI-05`** (`AC-10`: KPIs, Media Móvil, Top 5, ABC, Combos) + **`helados@gestisoft.cl` (`AC-11` Estado Vacío)** + `/cajas` (`Imprimir Boleta` y `Acta`). | **C4, C5, C16** |
| **4:00 – 6:00** | **Leonel Ayala** | Consola / BD: Kardex (`movimiento_stocks`), `retiros_caja` (`user_id` Admin), salud **`GET /up` (`HTTP 200`)**, `laravel.log` y escenario falla/recuperación. | **C6, C13, C14** |
| **6:00 – 8:00** | **Alan Troncoso** | Seguridad en vivo (`403` cajero en `/inventory` o retiro sin autorización) + Consola: `--group=regresion` (`24`), `phpunit` (`107/642`), `validar-trazabilidad.php` (`58`). | **C7, C8, C10** |

* **Speech (Rodrigo):**
  > *"Pasamos ahora a la demostración en vivo de ocho minutos sobre la aplicación real corriendo con MySQL 8: primero la operación completa de mostrador por teclado, boleta térmica y retiro autorizado; luego el Dashboard estadístico y su estado vacío; después la integridad de base de datos, observabilidad y recuperación; y cerramos verificando seguridad y todas las baterías automatizadas en terminal."*

---

### SLIDE 17: Separador FASE 4 — QA, Calidad, Seguridad, Riesgos y Transferencia
* **Expositor:** Alan Troncoso (Scrum Master / QA Lead)
* **Criterio Rúbrica:** **Criterios 7 al 11, 16 y 17 al 20**.
* **Documento Fuente Oficial:** [`evidencias/reporte-calidad-latencia.md`](../evidencias/reporte-calidad-latencia.md).
* **Elementos Visuales:** Banner *FASE 4: Regresión, Pruebas/CI, Calidad/Accesibilidad, Seguridad, Riesgos, Transferencia y Evidencia Individual (`C7`–`C11`, `C16`–`C20`)*.

#### Tabla Exacta para la Diapositiva:
| Slide | Eje de Calidad, Seguridad y Cierre | Criterio Rúbrica |
| :---: | :--- | :---: |
| **18** | Regresión (`24/24`), Suite Automatizada (`107/107`, `642` aserciones) y CI Dual | **C7 y C8** |
| **19** | Latencias Reales HTTP `n=30` & Kernel `n=50` + Lighthouse WCAG AA (`100/100`) | **C9** |
| **20** | Controles de Seguridad y Privacidad Pre-Liberación | **C10** |
| **21** | Defectos Cerrados (`DEF-01`–`DEF-23`), Riesgos Residuales y Protocolo Piloto | **C11** |
| **22** | Criterios Bloqueantes Go / No-Go (`GATE-01` a `GATE-06`) | **C11 y C12** |
| **23** | Prueba Independiente de Transferencia (`TRF-01`–`TRF-05`) y Acta Breve | **C16** |
| **24** | Evidencia Grupal e Individual (`bitacoras/semana-16/`) | **C17** |
| **25** | Balance Final, Limitaciones Honestas y Preguntas | **C16 y C20** |

* **Speech (Alan):**
  > *"En la Fase 4 presentamos la evidencia cuantitativa que respalda nuestra versión candidata: regresión entre incrementos, cobertura sobre MySQL 8 real en CI, latencias HTTP bajo umbral, accesibilidad, seguridad, riesgos residuales, transferencia y trazabilidad individual."*

---

### SLIDE 18: Regresión (`24/24`), Suite Completa (`107/107`) y CI Dual (`SQLite` + `MySQL 8`)
* **Expositor:** Alan Troncoso (Scrum Master / QA Lead)
* **Criterio Rúbrica:** **Criterio 7** (Regresión entre incrementos) y **Criterio 8** (Pruebas automatizadas y CI).
* **Documento Fuente Oficial:** [`evidencias/reporte-calidad-latencia.md`](../evidencias/reporte-calidad-latencia.md) Sección 1 y [`.github/workflows/tests.yml`](../.github/workflows/tests.yml).
* **Elementos Visuales:** Captura real del workflow de GitHub Actions con los 2 jobs en verde (`phpunit` + `mysql-staging`) + tabla resumen de suites.

#### Tabla Exacta para la Diapositiva:
| Tipo de Verificación | Comando / Job CI | Resultado Verificado | Cobertura Protegida |
| :--- | :--- | :---: | :--- |
| **Regresión Incrementos 1 y 2** | `php artisan test --group=regresion` | **`24 passed` (`92` aserciones)** | Multi-tenant, RBAC `403`, Kardex `SoftDeletes`, recálculo `ADR-03`. |
| **Suite Completa del Producto** | `php artisan test` (Job `phpunit`) | **`107 passed` (`642` aserciones)** | Todo lo anterior + `DashboardTest` (`9`), `RetiroCajaAndLockTest` (`10`), `BoletaTermicaTest` (`5`), `AccessibilityContractTest` (`3`), `DEF-20..23`, `H03`. |
| **Staging Real MySQL 8 (`DEF-18`)** | Job `mysql-staging` (`mysql:8.0`) | **`2 passed` (`8` aserciones)** | Bloqueo físico FK `restrictOnDelete()` en motor MySQL InnoDB real. |
| **Compilación Producción** | `npm run build` (Vite 8) | **`1005` módulos (`0` errores)** | Bundle React + `Chart.js` (`DEF-22`) + `BoletaTermicaModal` (`DEF-23` resuelto). |

* **Puntos Clave:** Subrayar que pasamos de `76` tests (`306` aserciones) en la 3ª defensa a **`107` tests (`642` aserciones)**, resolviendo además la brecha SQLite vs MySQL mediante el job `mysql-staging` en CI y formalizando revisión por pares previa al PR + PRs de cierre en GitHub.
* **Speech (Alan):**
  > *"Protegemos todas las capacidades previas con un grupo dedicado de regresión de 24 tests ejecutado antes de cada cambio. La suite total creció de 76 a 107 pruebas con 642 aserciones al 100% en verde. Adicionalmente, cerramos una limitación de la tercera defensa incorporando en GitHub Actions un segundo job `mysql-staging` sobre MySQL 8.0 real para validar físicamente las restricciones de clave foránea del Kardex."*

---

### SLIDE 19: Atributos de Calidad Medibles (HTTP `n=30`, Kernel `n=50`) y Lighthouse WCAG AA
* **Expositor:** Alan Troncoso & Luis Barrios
* **Criterio Rúbrica:** **Criterio 9** (Atributos de calidad y accesibilidad).
* **Documento Fuente Oficial:** [`evidencias/reporte-calidad-latencia.md`](../evidencias/reporte-calidad-latencia.md) Sección 2, [`scripts/medir-latencia.php`](../scripts/medir-latencia.php) y [`scripts/auditar-accesibilidad.mjs`](../scripts/auditar-accesibilidad.mjs).
* **Elementos Visuales:** Gráfico comparativo *Umbral RNF vs p95 HTTP Real (`n=30`)* + tabla de auditoría Lighthouse `13.8.0`.

#### Tabla Exacta para la Diapositiva (Fuente: `latencias-20261208-2347-resumen.txt` y `accesibilidad-20261212-resumen.txt`):
| Operación Evaluada (MySQL Local) | HTTP `n=30` (Prom) | **HTTP `n=30` ($p95$)** | Kernel `n=50` ($p95$) | Umbral $p95$ | Estado |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Búsqueda POS (`/pos/search`)** | `45.63 ms` | **`56.23 ms`** | `6.91 ms` | $\le 150.00\text{ ms}$ | **CUMPLE** |
| **Estado de Caja (`/caja/estado`)** | `44.61 ms` | **`53.07 ms`** | `5.72 ms` | $\le 300.00\text{ ms}$ | **CUMPLE** |
| **Checkout POS (`/pos/checkout`)** | `73.12 ms` | **`84.80 ms`** | `27.20 ms` | $\le 500.00\text{ ms}$ | **CUMPLE** |
| **Dashboard Analítico (`/dashboard`)** | `95.46 ms` | **`155.96 ms`** | `45.46 ms` | $\le 300.00\text{ ms}$ | **CUMPLE** |

**Auditoría Real Lighthouse 13.8.0 (`WCAG 2.1 AA`, Edge Headless) + Ergonomía (`RNF-ACC-01`):**
* Puntaje real ejecutado: **`/login` `100/100`**, **`/pos` `100/100`**, **`/cajas` `100/100`** y **`/dashboard` `100/100`** (contraste `>= 4.5:1`, `<html lang="es">`, landmarks `<main>`/`skip-link`, `<label htmlFor>` en filtros y `role="img"` en 5 gráficos `Chart.js`), respaldado por `AccessibilityContractTest.php`.
* Flujo de mostrador 100% por teclado (`14` badges `<kbd>`: `F2`, `F4`, `F6`, `F7`, `F8`, `F9`, `Enter`, `P`, `Esc`) + `H03TiemposCajaTest` (`3.41 s – 4.67 s <= 60 s`).

* **Puntos Clave:** Destacar tanto la re-verificación HTTP post-PR #25 con `APP_DEBUG=false` + `php artisan optimize` (`busqueda p95 = 86.71 ms <= 150 ms`, `estado_caja = 35.49 ms`, `dashboard = 86.70 ms`) como la auditoría Lighthouse 13.8.0 (`100/100` en las 4 rutas críticas tras resolver `DEF-22`).
* **Speech (Alan / Luis):**
  > *"Cumpliendo con el Criterio 9 con métricas reales, ampliamos `medir-latencia.php` para medir peticiones HTTP autenticadas contra MySQL local y automatizamos Lighthouse 13.8.0 sobre Edge headless en `/login`, `/pos`, `/cajas` y `/dashboard`. En la primera auditoría detectamos y cerramos brechas reales de contraste, etiquetas `<label htmlFor>` y registro de controladores `Chart.js` en producción, alcanzando `100/100` en las cuatro rutas junto con operación 100% por teclado."*

---

### SLIDE 20: Seguridad y Privacidad Pre-Liberación
* **Expositor:** Alan Troncoso (Scrum Master / QA & Seguridad Lead)
* **Criterio Rúbrica:** **Criterio 10** (Seguridad y privacidad).
* **Documento Fuente Oficial:** [`evidencias/reporte-calidad-latencia.md`](../evidencias/reporte-calidad-latencia.md) Sección 3 y [`guia-semana16.md`](guia-semana16.md) Sección 14.
* **Elementos Visuales:** Matriz de controles proporcionales al riesgo con nombre de test verde verificable.

#### Tabla Exacta para la Diapositiva:
| Control de Seguridad / Privacidad | Riesgo Mitigado | Prueba / Verificación Ejecutada | Estado |
| :--- | :--- | :--- | :---: |
| **Aislamiento Multi-Tenant (`HasNegocio` + `JOIN`)** | Fuga entre comercios (`RSK-01`, `RSK-10`) | `MultiTenantSecurityTest`, `DashboardTest`, `BoletaTermicaTest` (`404`) | **Verde** |
| **RBAC + Redirección + Mínimo Privilegio** | Acceso de cajero a admin o escalamiento (`RSK-04`) | `RoleSecurityTest` (`403` y solo rol `cajero` `ADR-06`), `DashboardTest` | **Verde** |
| **Arqueo Ciego API/Props/Boletas (`DEF-21`)** | Cajero ve efectivo esperado antes de cerrar (`RSK-08`) | `CajaTurnoSecurityTest` (`403` `/caja/resumen`) + `BoletaTermicaTest` (`403` boleta previa) | **Verde** |
| ***Manager Override* + `RateLimiter`** | Retiro no autorizado o fuerza bruta (`RSK-16`) | `RetiroCajaAndLockTest` (`403` sin/otro admin; `5/min` → `429`) | **Verde** |
| **Confianza Cero en Precios (`ADR-03`)** | Manipulación de precios en request (`RSK-11`) | `POSTest::test_venta_ignora_precio_enviado_por_cliente` | **Verde** |
| **Privacidad Props, Secretos y Datasets Ficticios** | Exposición de hashes, `.env` o PII (`RSK-14`) | `SPIKE-02` (`5` campos usuario), `.env` en `.gitignore`, `.env.example` con `APP_DEBUG=false`, datos ficticios | **Verificado** |

* **Puntos Clave:** Destacar que el resguardo del arqueo ciego se extendió de forma coherente hasta la boleta térmica (`GET /pos/boleta/{id}`): el cajero solo puede reimprimir la última boleta (`F6`), nunca enumerar ventas anteriores para calcular cuánto efectivo hay en gaveta.
* **Speech (Alan):**
  > *"La seguridad se valida directamente en servidor y en pruebas automatizadas. Además del aislamiento multi-tenant, el RBAC estricto y el recálculo de precios, cerramos `DEF-21` evitando que un cajero consulte el saldo esperado en la API antes del cierre, protegimos la reimpresión `F6` bloqueando el acceso a boletas anteriores, y añadimos autorización de Administrador con `RateLimiter` para los retiros parciales. Todas las cuentas demo y datasets son 100% ficticios y sin secretos en Git."*

---

### SLIDE 21: Defectos Cerrados (`DEF-01`–`DEF-23`) y Riesgos Residuales (`RSK-01`–`RSK-20`)
* **Expositor:** Rodrigo Bertolini (Product Owner)
* **Criterio Rúbrica:** **Criterio 11** (Defectos y riesgos residuales).
* **Documento Fuente Oficial:** [`riesgos/registro-riesgos-v1.md`](../riesgos/registro-riesgos-v1.md), [`guia-semana16.md`](guia-semana16.md) Sec. 8 y 23.
* **Elementos Visuales:** Resumen de cierre de defectos `DEF-14/17/18/20/21/22/23` + tabla de riesgos residuales aceptados con continuidad.

#### Tabla Exacta para la Diapositiva:
| ID | Tipo / Severidad | Situación / Riesgo | Estado / Tratamiento Vigente |
| :---: | :--- | :--- | :--- |
| **DEF-20 / 21** | Bloqueante / Seg. (`P0/P1`) | `WithoutModelEvents` en seed y exposición `total_esperado` en API. | **Cerrado** (`SeederTest` + `403` `CajaTurnoSecurityTest`) |
| **DEF-22** | Defecto Build/WCAG (`P1`) | Faltaban controladores `ChartJS` en `Dashboard.jsx` + contraste/labels. | **Cerrado** (Lighthouse `100/100` · `AccessibilityContractTest`) |
| **DEF-23** | Defecto UI Modal (`P2`) | Detectado en `TRF-04`: ticket `#000420` cortado en scroll (`BoletaTermicaModal`). | **Cerrado** (`items-start` + `h-fit` + `npm run build`) |
| **DEF-14/17/18** | Defectos Estab. (`P2`) | Concurrencia en retiro/cierre y verificación FK real en MySQL. | **Cerrado** (`lock_version` `409` + CI `mysql-staging`) |
| **RSK-17** | Riesgo Residual (**Alto**) | Validación `H-01`/`H-03` de laboratorio/KLM sin piloto comercial prolongado. | **Abierto (protocolo listo):** [`protocolo-piloto-terreno.md`](../investigacion/protocolo-piloto-terreno.md) |
| **RSK-19 / 20** | Riesgo (`Medio` / **Mitigado**) | >100k boletas anuales (`RSK-19`) y transferencia externa (`RSK-20`). | **Controlado:** `p95 <= 155.96 ms` + `TRF` ejecutado `2026-12-13` |

* **Puntos Clave:** Distinguir claramente entre defectos cerrados (`DEF-01` a `DEF-23`: cero bloqueantes abiertos, incluyendo `DEF-23` detectado y corregido tras la transferencia externa) y riesgos residuales documentados (`RSK-17`, `RSK-19`, con `RSK-20` ya mitigado).
* **Speech (Rodrigo):**
  > *"Cerramos la entrega sin defectos bloqueantes o críticos abiertos: tanto `DEF-20`, `DEF-21` y `DEF-22` como `DEF-23` —detectado durante nuestra prueba independiente externa en la vista previa de boleta— quedaron resueltos y probados. Respecto a los riesgos residuales, mitigamos `RSK-20` con la transferencia ejecutada y aceptamos con transparencia `RSK-17` con su protocolo presencial listo."*

---

### SLIDE 22: Criterios Bloqueantes Go / No-Go (`GATE-01` a `GATE-06`) y Veredicto
* **Expositor:** Rodrigo Bertolini (Product Owner)
* **Criterio Rúbrica:** **Criterios 11 y 12** (Decisión Go/No-Go sustentada por evidencia y versión controlada).
* **Documento Fuente Oficial:** [`guia-semana16.md`](guia-semana16.md) Secciones 7 y 22.
* **Elementos Visuales:** Checklist de los **6 Gates** con estado cumplido al 100% y cuadro destacado de veredicto (**`GO` — GestiSoft `v1.0.0`**).

#### Tabla Exacta para la Diapositiva:
| Gate | Condición Bloqueante de Liberación | Evidencia Verificable | Estado Final |
| :---: | :--- | :--- | :---: |
| **GATE-01** | Cero defectos bloqueantes o críticos abiertos. | `DEF-01` a `DEF-23` cerrados (`BoletaTermicaModal` + despliegue Windows). | **Cumplido** |
| **GATE-02** | Flujos comprometidos (`PBI-01`–`PBI-05`, Boleta `F6`, Retiros `F7`) aprobados. | `107 passed (642 assertions)` en PHPUnit. | **Cumplido** |
| **GATE-03** | Regresión prioritaria e integración continua en verde (`SQLite` + `MySQL 8`). | `24/24` `--group=regresion` + `.github/workflows/tests.yml`. | **Cumplido** |
| **GATE-04** | Controles de seguridad Multi-Tenant, RBAC, precios y secretos verificados. | Suites de seguridad en verde + `.env` excluido + `APP_DEBUG=false`. | **Cumplido** |
| **GATE-05** | Despliegue reproducible, métricas $p95$, falla/recuperación y Lighthouse WCAG AA. | `despliegue.md`, HTTP `n=30`, 3 ensayos `recuperacion.md`, `100/100`. | **Cumplido** |
| **GATE-06** | Documentación alineada a `v1.0.0` + prueba independiente por tercero (`TRF-01`–`TRF-05`). | Docs `v1.0.0` + acta `lista-transferencia.md` (`2026-12-13`). | **Cumplido** |

* **Puntos Clave:** Explicar el criterio profesional de Go/No-Go: tras ejecutar la transferencia independiente (`2026-12-13`) y resolver las 5 brechas detectadas, **`6 de 6` Gates están cumplidos** y emitimos la decisión **`GO` (`v1.0.0`)**.
* **Speech (Rodrigo):**
  > *"Aplicamos seis condiciones bloqueantes Go/No-Go para decidir la liberación. Con la prueba independiente ejecutada el 13 de diciembre y el cierre de las brechas detectadas, los seis gates están cumplidos al 100%, fundamentando nuestra decisión `GO` para liberar la versión `v1.0.0`."*

---

### SLIDE 23: Prueba Independiente de Transferencia (`TRF-01`–`TRF-05`) y Acta Breve
* **Expositor:** Rodrigo Bertolini (Product Owner)
* **Criterio Rúbrica:** **Criterio 16** (Transferencia, aceptación y demostración).
* **Documento Fuente Oficial:** [`evidencias/lista-transferencia.md`](../evidencias/lista-transferencia.md) y [`guia-semana16.md`](guia-semana16.md) Anexo D.
* **Elementos Visuales:** Tabla real `TRF-01` a `TRF-05` ejecutada por **Franco Javier Cheuquen Briones** (`2026-12-13`, `Windows 11 Home` + `PHP 8.4.28` + `MariaDB 11.4.14`).

#### Tabla Exacta para la Diapositiva (Fuente: `evidencias/lista-transferencia.md`):
| ID | Tarea Ejecutada por Revisor Externo (Sin Guía Oral) | Resultado Real (`2026-12-13`, Commit `78fbdc3`) | Estado |
| :---: | :--- | :--- | :---: |
| **TRF-01** | Clonar, configurar `.env`, `migrate --seed` y `npm run build`. | **3 min**: `19` migraciones `Ran`, `419` ventas, `/up` `200` (ajuste `npm.cmd`). | **Aprobado (c/ obs.)** |
| **TRF-02** | Ejecutar `--group=regresion`, suite y `validar-trazabilidad.php`. | **14 s**: `24/24` regresión, `107/107` (`640`), `58/58` CSV (`0` `Deprecated`). | **Aprobado** |
| **TRF-03** | POS teclado (`F2`, `F4`, `F8`), boleta `58/80 mm` (`F6`) y arqueo (`F9`). | **1–1,5 min ef.**: `100%` sin ayuda verbal; atajos, vuelto y arqueo ciego claros. | **Aprobado** |
| **TRF-04** | Revisar Dashboard (`hugo@gmail.com`) y Estado Vacío (`helados@gestisoft.cl`). | **27 min**: métricas/acta OK + `AC-11` OK; detectó **`DEF-23`** en modal boleta. | **Aprobado (c/ obs.)** |
| **TRF-05** | Revisar `laravel.log`, `/up` y reconstrucción `migrate:fresh --seed`. | **25 s**: `laravel.log` (`102 B`), `16` tablas, `419` ventas, `0` desfases Kardex. | **Aprobado (c/ obs.)** |

* **Puntos Clave:** Destacar que la transferencia fue **100% real** (`Franco Javier Cheuquen Briones`, familiar ajeno al Grupo 6) y demostró su utilidad práctica al detectar 5 mejoras concretas (`DEF-23` en `BoletaTermicaModal.jsx` + 4 ajustes de Windows/PowerShell 5.1 en `despliegue.md` y `recuperacion.md`), todas ya corregidas.
* **Speech (Rodrigo):**
  > *"Entendemos que la transferencia real no consiste en explicar el código oralmente, sino en que una persona ajena al equipo instale, pruebe, opere y recupere el sistema con solo nuestros manuales. El 13 de diciembre Franco Javier Cheuquen Briones ejecutó de punta a punta `TRF-01` a `TRF-05` en Windows 11 con MariaDB 11.4 sin ayuda verbal: operó el POS y comprendió el Dashboard, y sus observaciones permitieron detectar y corregir `DEF-23` en la vista previa de boleta térmica y cuatro ajustes de PowerShell 5.1 en los manuales."*

---

### SLIDE 24: Evidencia Grupal e Individual Verificable (`bitacoras/semana-16/`)
* **Expositor:** Alan Troncoso (Scrum Master / QA Lead)
* **Criterio Rúbrica:** **Criterio 17** (Contribución individual significativa — evidencia verificable y efecto real).
* **Documento Fuente Oficial:** [`bitacoras/semana-16/`](../bitacoras/semana-16/) y [`guia-semana16.md`](guia-semana16.md) Sección 25.
* **Elementos Visuales:** Matriz comparativa de aportes verificables, revisión cruzada y efecto sobre la liberación de cada integrante.

#### Tabla Exacta para la Diapositiva:
| Integrante | Aporte Significativo Propio (Ramas / Código / Docs) | Revisión Cruzada Realizada | Efecto Medible en `v1.0.0` | Bitácora |
| :--- | :--- | :--- | :--- | :--- |
| **Leonel Ayala** | `DashboardController`, `DEF-20`, `DemoVentasHistoricasSeeder`, `retiros_caja` + `Override` + `lock_version`, `despliegue.md`, `recuperacion.md`, cierre `v1.0.0`. | `DEF-21` en `Caja`/`POS`, `Dashboard.jsx`, `BoletaTermicaModal.jsx`. | Analítica portable, deploy limpio y respaldo/restore (`0` desfases). | [`leonel-ayala.md`](../bitacoras/semana-16/leonel-ayala.md) |
| **Alan Troncoso** | Auditoría `DEF-21`, CI `mysql-staging`, `medir-latencia.php` HTTP, `auditar-accesibilidad.mjs`, `RetiroCajaAndLockTest` (`10`), `BoletaTermicaTest` (`5`), `AccessibilityContractTest` (`3`), `trazabilidad.csv`. | `POSController@boleta` (`403` cajero) y `CajaController@retirar`. | `107/107` tests (`642` aserciones), `p95 <= 155.96 ms` HTTP, Lighthouse `100/100`, `58/58` trazabilidad. | [`alan-troncoso.md`](../bitacoras/semana-16/alan-troncoso.md) |
| **Luis Barrios** | `Dashboard.jsx` (`Chart.js`, sin jerga `RF`), `BoletaTermicaModal.jsx` (`DEF-23` cerrado), `POS/Index.jsx` (`F7` `Override`), `manual-usuario.md` y ensayo 2.º PC. | Payloads de boleta (`SKU` + Neto/IVA) en `POS` y `Cajas`. | UX comprensible para PYME, accesibilidad (`14` `<kbd>`) e impresión/vista previa sin recorte. | [`luis-barrios.md`](../bitacoras/semana-16/luis-barrios.md) |
| **Rodrigo Bertolini** | Alcance `PBI-05` / `STAB-INC3`, `NOTAS-VERSION.md`, `lista-transferencia.md`, `protocolo-piloto-terreno.md`, riesgos y guión S18. | Detección de error rollback en `docs/recuperacion.md` y coherencia comercial. | Cierre de alcance con `GATE-01..06` y paquete transferible íntegro. | [`rodrigo-bertolini.md`](../bitacoras/semana-16/rodrigo-bertolini.md) |

* **Puntos Clave:** Cada integrante cuenta con su bitácora individual actualizada en `bitacoras/semana-16/` demostrando qué construyó, qué revisó de otro compañero, qué aprendió y qué archivos exactos lo comprueban.
* **Speech (Alan):**
  > *"La contribución de todo el equipo quedó respaldada en `bitacoras/semana-16/`, combinando autoría directa de código, pruebas y documentación con revisión por pares cruzada entre backend, frontend, QA y producto, de manera que los cuatro dominamos el producto completo ante la defensa individual."*

---

### SLIDE 25: Balance Final, Limitaciones Honestas y Cierre / Preguntas
* **Expositor:** Rodrigo Bertolini (Product Owner — Apertura a Preguntas)
* **Criterio Rúbrica:** **Criterios 16 y 20** (Valor, límites y apertura a defensa autónoma).
* **Documento Fuente Oficial:** [`guia-semana16.md`](guia-semana16.md) Anexo A y Sección 22.
* **Elementos Visuales:** Lista de Comprobación Final (`✓` en todas las condiciones liberadas) + Cierre institucional UCM.

#### Tabla Exacta para la Diapositiva (Fuente: `guia-semana16.md` Anexo A):
| Estado | Condición Final de Liberación (`v1.0.0`) | Evidencia |
| :---: | :--- | :--- |
| **✓ (`v1.0.0`)** | Versión final e historial trazables (`PR #25`, `PR #26`, `release/v1.0.0`, Tag `v1.0.0`). | `NOTAS-VERSION.md` |
| **✓** | Alcance `PBI-01`–`PBI-05` + Boleta Térmica + Retiros `Override` + `0` defectos abiertos (`DEF-20`–`DEF-23`). | `PBI-01..05.md` / `trazabilidad.csv` |
| **✓** | Regresión `24/24`, Suite `107/107` (`642` aserciones), `mysql-staging` y `npm run build` (`0` errores). | `reporte-calidad-latencia.md` |
| **✓** | Latencias HTTP `n=30` y Kernel `n=50` bajo umbral + Lighthouse WCAG AA (`100/100`) + 3 ensayos recuperación. | `mediciones/` + `recuperacion.md` |
| **✓** | Paquete documental en español (`0` enlaces rotos) + `USO-IA.md` + `bitacoras/semana-16/`. | `guia-semana16.md` Anexo B |
| **✓ (`GO`)** | Transferencia externa ejecutada (`TRF-01`–`TRF-05`, Franco Cheuquen Briones, `2026-12-13`) y `GATE-06` cumplido. | `lista-transferencia.md` |

* **Speech (Rodrigo):**
  > *"En síntesis, entregamos un producto completo, seguro, medido, transferido a un tercero externo y documentado en su versión final `v1.0.0` (`GO`), reconociendo con total transparencia qué límites quedan fuera de alcance y el protocolo listo para piloto comercial futuro. Quedamos a plena disposición de los profesores para la ronda de preguntas técnicas."*

---

## 3. Pauta Cronometrada y Secuencia de la Demostración en Vivo (8 Minutos)

```mermaid
sequenceDiagram
    actor LB as Luis Barrios (UI/POS)
    actor RB as Rodrigo Bertolini (PO/Dashboard)
    actor LA as Leonel Ayala (BD/Operación)
    actor AT as Alan Troncoso (QA/Seguridad)
    participant App as GestiSoft Laravel + React
    participant DB as MySQL 8 (gestisoft)

    Note over LB,App: Bloque 1 (0:00 - 2:00): POS, Boleta Térmica y Manager Override
    LB->>App: Login lb@gestisoft.cl (Cajero) -> F4 busca SKU -> F8 cobra Efectivo
    App->>DB: lockForUpdate + Kardex + lock_version++ -> flash.ultimaBoleta
    App-->>LB: Boleta Térmica 80mm / 58mm (SVG + IVA) -> F6 reimpresión
    LB->>App: F7 Retiro Efectivo -> ingresa credenciales hugo@gmail.com (Admin)
    App->>DB: Hash::check + RateLimiter -> retiros_caja (user_id = Admin)
    LB->>App: F9 Arqueo Ciego (sin ver esperado) -> Acta de Cierre

    Note over RB,App: Bloque 2 (2:00 - 4:00): Dashboard Gerencial PBI-05 y Estado Vacío
    RB->>App: Login hugo@gmail.com -> /dashboard (AC-10)
    RB->>App: Muestra KPIs, Media Móvil 7d, Selector Top 5, ABC 15d, Combos y Horarios
    RB->>App: Login helados@gestisoft.cl -> /dashboard ("No hay datos suficientes" AC-11)
    RB->>App: Vuelve como Admin a /cajas -> Ver Boletas -> "Imprimir Boleta" histórica

    Note over LA,DB: Bloque 3 (4:00 - 6:00): Consistencia BD, Salud /up y Recuperación
    LA->>DB: Muestra retiros_caja y movimiento_stocks ("Venta #ID") en MySQL
    LA->>App: GET /up (HTTP 200) y revisión rápida storage/logs/laravel.log
    LA->>DB: Explica/muestra evidencia drill SQLSTATE[HY000] + mysqldump --result-file (0 desfases)

    Note over AT,App: Bloque 4 (6:00 - 8:00): Seguridad 403 y Suites en Consola
    AT->>App: Demuestra HTTP 403 de cajero en /inventory o retiro sin credenciales Admin
    AT->>App: Consola: php artisan test --group=regresion (24 passed)
    AT->>App: Consola: php artisan test (107 passed, 642 assertions) + validar-trazabilidad.php (58)
```

---

## 4. Guía de Respuestas para la Evaluación Individual (`28 Puntos` — Criterios `C17` a `C20`)

### A. Leonel Ayala (Full Stack / Base de Datos & Release Lead)
* **Pregunta probable:** *"¿Cómo aseguraron la consistencia entre ventas, inventario, retiros y cierres si dos usuarios operan concurrentemente? ¿Y qué ocurre si hoy hubiera que hacer rollback de `v1.0.0` a `v0.2.0-rc3`?"*
* **Respuesta modelo:**
  > *"Combinamos bloqueo pesimista y control optimista. En checkout, bloqueamos con `lockForUpdate()` el turno y cada producto dentro de `DB::transaction()` para calcular precios e IVA en el servidor y emitir el movimiento Kardex atómico; en apertura usamos `3` reintentos ante deadlock. Para evitar que un administrador o cajero ejecute un retiro o cierre con datos antiguos en pantalla, añadimos `turnos_caja.lock_version`, devolviendo `HTTP 409 Conflict` si cambió entre la carga de pantalla y el envío. Sobre el rollback: volver al tag `v0.2.0-rc3` revierte el código PHP/React, pero `v1.0.0` (desde `v1.0.0-rc1`) introdujo la migración `2026_12_08_203000` (`retiros_caja`, `monto_retiros` y `lock_version`), por lo que el rollback seguro documentado en `docs/recuperacion.md` exige restaurar un snapshot `mysqldump --result-file` previo (con `Get-Content ... | mysql` en PowerShell 5.1) o asumir la pérdida explícita de esa tabla al hacer `migrate:rollback --step=1`."*

### B. Alan Troncoso (Scrum Master / QA, Seguridad y Automatización Lead)
* **Pregunta probable:** *"En la 3ª defensa las pruebas corrían solo en SQLite y la latencia se medía sin pasar por red HTTP. ¿Cómo cerraron esas dos limitaciones y qué resguardos pusieron en las nuevas funcionalidades?"*
* **Respuesta modelo:**
  > *"Agregamos un segundo job `mysql-staging` en `.github/workflows/tests.yml` usando el servicio oficial `mysql:8.0` para ejecutar `MysqlReferentialIntegrityTest.php`, demostrando físicamente en InnoDB que `restrictOnDelete()` impide borrar productos con historial de Kardex. En latencias, extendimos `scripts/medir-latencia.php` para autenticar por HTTP/cURL manejando cookies y `X-XSRF-TOKEN` contra `php artisan serve` y MySQL real: con 30 muestras reales por flujo obtuvimos `p95 = 56.23 ms` en búsqueda, `53.07 ms` en caja, `84.80 ms` en checkout y `155.96 ms` en Dashboard, todos bajo umbral. Y en seguridad, protegimos `GET /pos/boleta/{id}` restringiendo al cajero únicamente a su última boleta (`HTTP 403` si enumera previas, cuidando el arqueo ciego `ADR-04`), y protegimos `POST /caja/retirar` con validación de credenciales de un Administrador del mismo `negocio_id` más `RateLimiter` de 5 intentos por minuto (`HTTP 429`)."*

### C. Luis Barrios (Frontend Lead / UI-UX)
* **Pregunta probable:** *"¿Por qué ocultaron los códigos `RF` del Dashboard, cómo evitaron conflictos al imprimir la boleta térmica respecto al Acta de Cierre, y cómo garantizan accesibilidad en mostrador?"*
* **Respuesta modelo:**
  > *"Un dueño de negocio necesita saber qué decisión tomar con su plata y su stock, no leer identificadores académicos como `RF-12`. Reemplazamos esa jerga por explicaciones directas debajo de cada gráfico y micro-guías de uso. Para la impresión térmica en `BoletaTermicaModal.jsx`, inyectamos dinámicamente el bloque `@media print` y `@page` (`80 mm` o `58 mm`) solo mientras ese modal está abierto, evitando cualquier colisión CSS con `#documento-acta-impresion` de `Caja/Index.jsx`. Y en accesibilidad verificada (`RNF-ACC-01`), todo el mostrador se opera por teclado (`F2`, `F4`, `F6`, `F7`, `F8`, `F9`, `Enter`, `P`, `Esc`), con 39 etiquetas `htmlFor`, regiones `aria-live`, `role="alert"` y tipografía tabular `tabular-nums`."*

### D. Rodrigo Bertolini (Product Owner / Auditoría de Negocio)
* **Pregunta probable:** *"¿Por qué implementaron la boleta térmica y los retiros con autorización de administrador fuera del plan original de `PBI-05`, manteniendo fuera el SII y el piloto presencial?"*
* **Respuesta modelo:**
  > *"Los retiros parciales estaban comprometidos explícitamente como pendientes en la diapositiva 26 de nuestra tercera defensa, y al probarlos detectamos que permitir a un cajero retirar sin supervisión ni validar turno abierto rompía el control financiero; por eso exigimos `Manager Override` de un administrador del mismo local. La boleta térmica de control interno (`58/80 mm`) cerró la brecha natural de un POS retail completo sin asumir riesgos legales ni dependencias de timbraje DTE con el SII. En cambio, mantuvimos el SII y pasarelas reales fuera de alcance, y declaramos con honestidad que el piloto presencial de `H-01`/`H-03` sigue pendiente con su instrumento listo, mientras que la prueba cruzada externa `TRF-01..05` ya fue ejecutada de verdad por Franco Javier Cheuquen Briones el 13 de diciembre."*

---

## 5. Checklist Pre-Defensa (Semana 18)

- [x] **Hito 1 (Git / `main` / PR #25 y #26 / `release/v1.0.0`):** Ramas integradas en `main`, cierre de `DEF-23` + ajustes Windows en `release/v1.0.0` y etiqueta final `v1.0.0` preparada.
- [x] **Hito 2 (Transferencia Externa):** Ejecutada íntegramente [`evidencias/lista-transferencia.md`](../evidencias/lista-transferencia.md) por Franco Javier Cheuquen Briones (`2026-12-13`) y `GATE-06` pasado a **Cumplido (`GO`)**.
- [ ] **Entorno Demo en Vivo Listo:**
  * Base limpia: `php artisan migrate:fresh --seed` en `gestisoft-app/` (y verificar `php artisan test --group=regresion` + `php artisan test`).
  * Cuentas exactas a mano:
    * `Completa Analítica (AC-10)`: `hugo@gmail.com` / `admin1234` (o verificar clave si se sembró en limpio con `migrate:fresh --seed` -> `admin1234`).
    * `Cajero POS (Completos Hugo)`: `lb@gestisoft.cl` / `cajero1234` (para *Manager Override* usar `hugo@gmail.com` / `admin1234`).
    * `Estado Vacío (AC-11)`: `helados@gestisoft.cl` / `admin1234`.
  * Pestañas listas: (1) `/login`, (2) GitHub Actions en verde (`phpunit` + `mysql-staging`), (3) Terminal en `gestisoft-app/`, (4) Presentación en pantalla completa.
