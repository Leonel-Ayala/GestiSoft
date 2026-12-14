# Acta y Lista de Verificación de Transferencia Independiente (`evidencias/lista-transferencia.md`)

**Producto y Versión Liberada:** GestiSoft `v1.0.0` *(evaluación externa ejecutada sobre `main` commit `78fbdc3` tras PR #26, cerrando `v1.0.0-rc1` → `v1.0.0`)*  
**Propósito:** Validar que una persona externa ajena al desarrollo puede clonar, configurar, desplegar, operar y ubicar las evidencias del producto siguiendo exclusivamente la documentación escrita, sin asistencia verbal de los autores.

> **Estado verificado:** Además de los ensayos internos (**Secciones 0 y 0.1**, `2026-12-12`), la prueba independiente por tercero externo (`TRF-01` a `TRF-05`, **Secciones 1 y 2**) fue ejecutada en su totalidad el **`2026-12-13`** en un PC limpio distinto al de desarrollo, registrando sus resultados reales y cerrando en **Sección 3** las brechas detectadas (`DEF-23` y ajustes Windows/PowerShell).

---

## 0. Ensayo Interno de Pre-Transferencia (Equipo Autor — `2026-12-12`)

Antes de entregar el paquete al revisor independiente, el equipo verificó en limpio todos los prerrequisitos técnicos sobre la versión candidata `v1.0.0-rc1`:
* `composer validate --strict` + `composer update --lock` con PHP `^8.4` (`8.5.12`): **0 errores**.
* `npm run build` (Vite 8): **1005 módulos compilados sin errores** (`DEF-22` controladores `Chart.js` corregido).
* `php artisan test --group=regresion`: **24 passed (92 assertions)**.
* `php artisan test`: **107 passed (640 assertions)**.
* `php scripts/validar-trazabilidad.php producto/semana-16/trazabilidad.csv`: **ÉXITO (`58` filas, `0` errores)**.
* `node scripts/auditar-accesibilidad.mjs --email=pokemon@gestisoft.cl`: **100/100** en `/login`, `/pos`, `/cajas` y `/dashboard` (`accesibilidad-20261212-resumen.txt`).

### 0.1 Ensayo de Reproducibilidad en Segundo Equipo (Luis Barrios — `2026-12-12`)

Para verificar despliegue limpio en un computador distinto al entorno principal de desarrollo, un integrante del equipo ejecutó `git clone` desde cero sobre una carpeta vacía en Windows 11 Pro:
* **Entorno del ensayo:** Windows 11 Pro · PHP `8.4.28` NTS (portable) · Composer `2.8.2` · Node `24.22.0` / npm `11.19.1` · MariaDB `10.4.32` (XAMPP) · Antivirus Avast con inspección HTTPS activa.
* **Importante:** Este ensayo valida reproducibilidad multi-entorno por un miembro del equipo autor, pero **no reemplaza la transferencia independiente por terceros (`TRF-01`–`TRF-05`)**, ejecutada posteriormente por un revisor externo independiente en las Secciones 1 y 2.

| Verificación Ejecutada | Comando / Acción | Resultado Observado |
| :--- | :--- | :--- |
| **Instalación y compilación** | `composer install`, `npm install --legacy-peer-deps`, `npm run build` | **Exitoso** (tras configurar PHP 8.4 portable y certificado raíz CA ante Avast). |
| **Migraciones y seeders** | `php artisan migrate --seed` | **19 migraciones `Ran`** · `4` comercios · `7` usuarios · `412` ventas. |
| **Regresión y suite completa** | `php artisan test --group=regresion` y `php artisan test` | **`24 passed (92 assertions)`** · **`107 passed (640 assertions)`**. |
| **Trazabilidad y salud** | `validar-trazabilidad.php`, `GET /up`, `laravel.log` | **ÉXITO (`58` filas, `69` refs)** · `HTTP 200` · log operativo. |
| **Falla simulada de MySQL** | Detener `mysqld` → `php artisan migrate:status` → reiniciar | `SQLSTATE[HY000] [2002]` (`exit 1`); tras reiniciar: `19 Ran` (`exit 0`). |
| **Respaldo y restauración** | `mysqldump --single-transaction --result-file` → `gestisoft_recovery_drill` | **`227.020 bytes`** · `16` tablas · `412/412` ventas · **`0` desfases Kardex**. |

---

## 1. Datos de la Sesión de Transferencia Externa (Ejecutada por Tercero Independiente)
* **Revisor / Receptor Externo:** **Franco Javier Cheuquen Briones** *(familiar ajeno al Grupo 6; experiencia apoyando un emprendimiento)*
* **Commit probado en `main`:** `78fbdc3` (`Merge pull request #26 from Leonel-Ayala/fix/brechas-ensayo-pc2-luis`)
* **Fecha y Hora de Inicio / Término:** `2026-12-13`, de `22:56` a `23:55` hrs (`-03:00`)
* **Sistema Operativo y Entorno Real:** `Microsoft Windows 11 Home Single Language (10.0.26300, 64 bits)` · PHP `8.4.28` NTS (portable, 8 extensiones habilitadas) · Composer `2.11.4` · Node `v26.15.0` (`npm 11.21.3`) · `MariaDB 11.4.14` (`127.0.0.1:3306`) · Git `2.56.1.windows.2`
* **Documentos entregados al receptor:** `README.md`, `docs/despliegue.md`, `docs/manual-usuario.md`, `docs/manual-operacion.md`, `docs/recuperacion.md`, `NOTAS-VERSION.md`.
* **Declaración de asistencia IA durante la sesión:** Se utilizó Antigravity como asistente técnico en español para ejecutar/cronometrar comandos locales y estructurar el reporte final sin alterar ni fabricar resultados humanos ni opiniones del revisor.

---

## 2. Tareas de Validación Independiente (`TRF-01` a `TRF-05`)

| ID | Tarea del Receptor | Criterio de Aceptación | Resultado | Tiempo / Observaciones Reales del Receptor |
| :---: | :--- | :--- | :---: | :--- |
| **TRF-01** | **Instalación en limpio:** Clonar `main` (`78fbdc3`), instalar dependencias Composer/NPM, configurar `.env`, ejecutar `php artisan migrate --seed` y `npm run build` siguiendo `docs/despliegue.md`. | Instalación finaliza sin asistencia verbal; `GET /up` responde `HTTP 200`. | **Aprobado (con obs.)** | **3 min** (`23:07`–`23:09`, +2 min previos de setup portable): `composer install` (113 paquetes OK), `npm.cmd install` (227 paquetes) y `npm.cmd run build` (1005 módulos en `2,95 s`); **19 migraciones `Ran`** (4 comercios, 419 ventas) y `GET /up` = **`HTTP 200`**. Detectó fricciones menores PowerShell/Windows registradas en Sección 3. |
| **TRF-02** | **Ejecución de pruebas:** Ejecutar `php artisan test --group=regresion`, `php artisan test` y `php scripts/validar-trazabilidad.php producto/semana-16/trazabilidad.csv`. | 100% de pruebas en verde y 0 errores de trazabilidad. | **Aprobado** | **14 s** (`23:09:52`–`23:10:06`): regresión **`24 passed (92 assertions)`** (`2.029 ms`), suite completa **`107 passed (640 assertions)`** (`8.344 ms`) y trazabilidad **`ÉXITO`** (`58` filas, `69` refs, **`0` errores y `0` avisos `Deprecated`**). |
| **TRF-03** | **Recorrido de Cajero (POS, Boleta Térmica y Arqueo Ciego):** Iniciar sesión con `lb@gestisoft.cl` (`cajero1234`), abrir turno (`F2`), cobrar con teclado (`F4`, `Enter`, `F8`), verificar boleta térmica `58/80 mm` (`F6`) y cerrar turno con arqueo ciego (`F9`) siguiendo `docs/manual-usuario.md`. | Venta descontada en stock/Kardex, boleta térmica legible y cierre exacto sin mostrar saldo previo. | **Aprobado** | **1–1,5 min** de operación efectiva (sesión `23:10`–`23:18`), **100% sin ayuda verbal**: el revisor destacó los atajos (`F2`, `F4`, `Enter`, `F8`, `F6`, `F9`) para no depender del mouse, flujo claro de vuelto y arqueo ciego, y boleta térmica detallada y legible. |
| **TRF-04** | **Recorrido de Administrador (Dashboard + Estado Vacío + Cajas):** Ingresar con `hugo@gmail.com` (`admin1234`) para revisar Dashboard `PBI-05` (`AC-10`) y Auditoría `/cajas`; luego ingresar con `helados@gestisoft.cl` (`admin1234`) para comprobar `"No hay datos suficientes"` (`AC-11`). | Receptor interpreta sin ayuda Top 5, ABC y horarios punta; comprueba estado vacío. | **Aprobado (con obs.)** | **27 min** (`23:18`–`23:45`, revisión exhaustiva): comprendió gráficos y filtros gracias a las mini-ayudas, valoró el acta imprimible de `/cajas`, la creación de productos y el aviso `"No hay datos suficientes"` (`helados@gestisoft.cl`). Detectó **bug visual de scroll/alto en vista previa de boleta térmica (`#000420` `80 mm`, `DEF-23`)**, corregido en Sección 3. |
| **TRF-05** | **Operación y recuperación:** Consultar `gestisoft-app/storage/logs/laravel.log`, verificar `/up` y ejecutar el procedimiento de restauración/reset limpio descrito en `docs/manual-operacion.md` y `docs/recuperacion.md`. | Receptor localiza logs y recupera estado limpio sin intervención del equipo autor. | **Aprobado (con obs.)** | **25 s** (`23:47:04`–`23:47:29`): `/up` = `HTTP 200` antes y después; `laravel.log` escribió evento `Log::info` (`102 bytes`, `-03:00`). Control de Aplicaciones de Win11 bloqueó `mysqldump.exe` ZIP portable; se ejecutó reconstrucción limpia `php artisan migrate:fresh --seed`: **19 migraciones `Ran`**, 16 tablas, 419 ventas, 720 movimientos y **`0` desfases Kardex**. |

---

## 3. Registro de Brechas Detectadas y Correcciones Post-Ensayo
*(Filas 1–5: brechas detectadas en el segundo PC de Luis Barrios el `2026-12-12`, cerradas en PR #26; filas 6–10: brechas reales detectadas durante la transferencia externa de Franco Javier Cheuquen Briones el `2026-12-13`, cerradas en `release/v1.0.0` previo al tag final `v1.0.0`.)*

| # | Brecha en Manual / Despliegue / Script | Acción Correctiva Aplicada | Rama / Estado |
| :---: | :--- | :--- | :--- |
| **1** | En Windows, XAMPP incluye PHP 8.2 y muchos equipos traen 8.3; faltaba indicar cómo instalar PHP `^8.4` y sus extensiones mínimas. | Agregada subsección Windows en [`docs/despliegue.md`](../docs/despliegue.md) indicando PHP 8.4 NTS portable y las 8 extensiones mínimas en `php.ini`. | `fix/brechas-ensayo-pc2-luis` (**Resuelta**) |
| **2** | Antivirus con inspección HTTPS (Avast) generó `curl error 60` en Composer y el *fallback* a `git clone` falló en Windows por ruta reservada `nul.env`. | Documentada configuración de `curl.cainfo` / `openssl.cafile` con `cacert.pem` + CA raíz del antivirus (o pausa temporal del escudo HTTPS en `composer install`) en [`docs/despliegue.md`](../docs/despliegue.md). | `fix/brechas-ensayo-pc2-luis` (**Resuelta**) |
| **3** | Al detener `mysqld` durante `migrate`, quedó un `.ibd` huérfano (`Error 1813: Tablespace exists`) bloqueando el reintento. | Documentada en [`docs/recuperacion.md`](../docs/recuperacion.md) la limpieza de carpeta residual en `data/` antes de recrear la BD y ejecutar `migrate --seed`. | `fix/brechas-ensayo-pc2-luis` (**Resuelta**) |
| **4** | `scripts/validar-trazabilidad.php` emitía `Deprecated: fgetcsv() $escape` en PHP 8.4/8.5. | Pasado el parámetro explícito `$escape` (`'\\'`) en `fgetcsv()` ([`validar-trazabilidad.php`](../scripts/validar-trazabilidad.php)) y `fputcsv()` ([`medir-latencia.php`](../scripts/medir-latencia.php)). | `fix/brechas-ensayo-pc2-luis` (**Resuelta**) |
| **5** | En el segundo PC (`APP_DEBUG=true`, Avast activo), la búsqueda HTTP marcó `p95 = 252,76 ms` por primera petición en frío (`10.662 ms`). | Repetida medición HTTP oficial (`2026-12-13`, `APP_DEBUG=false` + `php artisan optimize`, `MySQL 8.4.3`): `busqueda p95 = 86,71 ms` ($\le 150\text{ ms}$), `estado_caja p95 = 35,49 ms` y `dashboard p95 = 86,70 ms` ([`reporte-calidad-latencia.md`](reporte-calidad-latencia.md)). | `fix/brechas-ensayo-pc2-luis` (**Verificada**) |
| **6** | **`DEF-23` (UI Modal Boleta Térmica):** En vista previa `80 mm` (`/pos` y `/cajas`, boleta `#000420`), el contenedor blanco del ticket quedaba más corto que su contenido por `align-items: stretch` en Flexbox, cortando arriba al hacer scroll y sobresaliendo el código de barras (`GS-01-000420`) y pie. | Ajustado [`BoletaTermicaModal.jsx`](../gestisoft-app/resources/js/Components/BoletaTermicaModal.jsx) (`flex-1 min-h-0` + `items-start justify-center` en el scroll y `h-fit shrink-0` en `#documento-boleta-termica`), blindado en [`AccessibilityContractTest.php`](../gestisoft-app/tests/Feature/AccessibilityContractTest.php) y recompilado con `npm run build`. | `release/v1.0.0` (**Resuelta**) |
| **7** | En Windows 11 con política PowerShell `Restricted`, `npm install` falla al intentar ejecutar `npm.ps1` (`UnauthorizedAccess`). | Documentado el uso directo de `npm.cmd install --legacy-peer-deps` / `npm.cmd run build` (o `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned`) en [`docs/despliegue.md`](../docs/despliegue.md). | `release/v1.0.0` (**Resuelta**) |
| **8** | En `php.ini-development` de PHP 8.4 portable Windows, faltaba recordar descomentar `;extension_dir = "ext"` antes de habilitar las 8 extensiones. | Añadida instrucción explícita de descomentar `;extension_dir = "ext"` en [`docs/despliegue.md`](../docs/despliegue.md) (Sección 1.1). | `release/v1.0.0` (**Resuelta**) |
| **9** | `docs/despliegue.md` usaba `&&` en Paso 1 (incompatible con PowerShell 5.1) y no advertía que `# DB_HOST`/`DB_PORT`/`DB_USERNAME`/`DB_PASSWORD` vienen comentados con `#` en `.env.example`. | Separados los comandos de Paso 1 en líneas independientes e indicada la descomentación de `# DB_*` en Paso 4 de [`docs/despliegue.md`](../docs/despliegue.md). | `release/v1.0.0` (**Resuelta**) |
| **10** | Control de Aplicaciones de Win11 bloqueó `mysqldump.exe` ZIP portable, y `docs/recuperacion.md` (Sección 2) usaba `<` reservado en PowerShell 5.1. | Documentada la alternativa `php artisan migrate:fresh --seed` ante bloqueos de binarios no firmados y reemplazada la redirección `<` por `Get-Content ... \| mysql` en [`docs/recuperacion.md`](../docs/recuperacion.md). | `release/v1.0.0` (**Resuelta**) |

---

## 4. Conclusión de Transferencia y Cumplimiento de `GATE-06`

* **Valoración general del receptor externo:** Los manuales escritos permitieron comprender, instalar, operar y recuperar el sistema **sin asistencia verbal del equipo autor**.
* **Decisión sobre `GATE-06`:** **Cumplido (`2026-12-13`)**. Con la ejecución verificada de `TRF-01` a `TRF-05` y la resolución integral de las brechas `#6`–`#10` (incluyendo `DEF-23`), se aprueba la promoción de `v1.0.0-rc1` a la liberación final **`v1.0.0` (`GO`)**.
