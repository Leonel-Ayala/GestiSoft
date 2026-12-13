# Acta y Lista de Verificación de Transferencia Independiente (`evidencias/lista-transferencia.md`)

**Producto y Versión Candidata:** GestiSoft `v1.0.0-rc1`  
**Propósito:** Validar en Semana 17 que una persona o equipo externo ajeno al desarrollo puede clonar, configurar, desplegar, operar y ubicar las evidencias del producto siguiendo exclusivamente la documentación escrita, sin asistencia verbal de los autores.

> **Nota de honestidad técnica:** Este instrumento está verificado en su reproducibilidad interna por el equipo autor en **Sección 0** (`2026-12-12`); las columnas de ejecución independiente por terceros (`TRF-01` a `TRF-05`, **Sección 2**) permanecerán **Pendiente** hasta que un revisor externo ejecute la prueba cruzada sin asistencia verbal y firme este documento.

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
* **Importante:** Este ensayo valida reproducibilidad multi-entorno por un miembro del equipo autor, pero **no reemplaza la transferencia independiente por terceros (`TRF-01`–`TRF-05`)**, cuyas secciones 1 y 2 permanecen pendientes de un revisor externo.

| Verificación Ejecutada | Comando / Acción | Resultado Observado |
| :--- | :--- | :--- |
| **Instalación y compilación** | `composer install`, `npm install --legacy-peer-deps`, `npm run build` | **Exitoso** (tras configurar PHP 8.4 portable y certificado raíz CA ante Avast). |
| **Migraciones y seeders** | `php artisan migrate --seed` | **19 migraciones `Ran`** · `4` comercios · `7` usuarios · `412` ventas. |
| **Regresión y suite completa** | `php artisan test --group=regresion` y `php artisan test` | **`24 passed (92 assertions)`** · **`107 passed (640 assertions)`**. |
| **Trazabilidad y salud** | `validar-trazabilidad.php`, `GET /up`, `laravel.log` | **ÉXITO (`58` filas, `69` refs)** · `HTTP 200` · log operativo. |
| **Falla simulada de MySQL** | Detener `mysqld` → `php artisan migrate:status` → reiniciar | `SQLSTATE[HY000] [2002]` (`exit 1`); tras reiniciar: `19 Ran` (`exit 0`). |
| **Respaldo y restauración** | `mysqldump --single-transaction --result-file` → `gestisoft_recovery_drill` | **`227.020 bytes`** · `16` tablas · `412/412` ventas · **`0` desfases Kardex**. |

---

## 1. Datos de la Sesión de Transferencia Externa (Completar al Ejecutar por Tercero)
* **Revisor / Equipo Receptor:** `[COMPLETAR EN S17]`
* **Fecha y Hora de Inicio / Término:** `[COMPLETAR EN S17]`
* **Sistema Operativo y Entorno:** `[COMPLETAR EN S17]`
* **Documentos entregados al receptor:** `README.md`, `docs/despliegue.md`, `docs/manual-usuario.md`, `docs/manual-operacion.md`, `docs/recuperacion.md`, `NOTAS-VERSION.md`.

---

## 2. Tareas de Validación Independiente (`TRF-01` a `TRF-05`)

| ID | Tarea del Receptor | Criterio de Aceptación | Resultado | Tiempo / Observaciones del Receptor |
| :---: | :--- | :--- | :---: | :--- |
| **TRF-01** | **Instalación en limpio:** Clonar tag `v1.0.0-rc1`, instalar dependencias Composer/NPM, configurar `.env`, ejecutar `php artisan migrate --seed` y `npm run build` siguiendo `docs/despliegue.md`. | Instalación finaliza sin asistencia verbal; `GET /up` responde `HTTP 200`. | **Pendiente (S17)** | `[Registrar duración y brechas si las hubo]` |
| **TRF-02** | **Ejecución de pruebas:** Ejecutar `php artisan test --group=regresion`, `php artisan test` y `php scripts/validar-trazabilidad.php producto/semana-16/trazabilidad.csv`. | 100% de pruebas en verde y 0 errores de trazabilidad. | **Pendiente (S17)** | `[Registrar salida]` |
| **TRF-03** | **Recorrido de Cajero (POS, Boleta Térmica y Arqueo Ciego):** Iniciar sesión con `lb@gestisoft.cl` (`cajero1234`), abrir turno (`F2`), cobrar con teclado (`F4`, `Enter`, `F8`), verificar boleta térmica `58/80 mm` (`F6`) y cerrar turno con arqueo ciego (`F9`) siguiendo `docs/manual-usuario.md`. | Venta descontada en stock/Kardex, boleta térmica legible y cierre exacto sin mostrar saldo previo. | **Pendiente (S17)** | `[Registrar observaciones de UX o manual]` |
| **TRF-04** | **Recorrido de Administrador (Dashboard + Estado Vacío + Cajas):** Ingresar con `hugo@gmail.com` (`admin1234`) para revisar Dashboard `PBI-05` (`AC-10`) y Auditoría `/cajas`; luego ingresar con `helados@gestisoft.cl` (`admin1234`) para comprobar `"No hay datos suficientes"` (`AC-11`). | Receptor interpreta sin ayuda Top 5, ABC y horarios punta; comprueba estado vacío. | **Pendiente (S17)** | `[Registrar observaciones]` |
| **TRF-05** | **Operación y recuperación:** Consultar `gestisoft-app/storage/logs/laravel.log`, verificar `/up` y ejecutar el procedimiento de restauración/reset limpio descrito en `docs/manual-operacion.md` y `docs/recuperacion.md`. | Receptor localiza logs y recupera estado limpio sin intervención del equipo autor. | **Pendiente (S17)** | `[Registrar observaciones]` |

---

## 3. Registro de Brechas Detectadas y Correcciones Post-Ensayo
*(Brechas reales detectadas durante el ensayo en segundo equipo de Luis Barrios el `2026-12-12`; las filas de transferencia externa en Semana 17 se completarán tras la ejecución de `TRF-01`–`TRF-05` antes del tag `v1.0.0`.)*

| # | Brecha en Manual / Despliegue / Script | Acción Correctiva Aplicada | Rama / Estado |
| :---: | :--- | :--- | :--- |
| **1** | En Windows, XAMPP incluye PHP 8.2 y muchos equipos traen 8.3; faltaba indicar cómo instalar PHP `^8.4` y sus extensiones mínimas. | Agregada subsección Windows en [`docs/despliegue.md`](../docs/despliegue.md) indicando PHP 8.4 NTS portable y las 8 extensiones mínimas en `php.ini`. | `fix/brechas-ensayo-pc2-luis` (**Resuelta**) |
| **2** | Antivirus con inspección HTTPS (Avast) generó `curl error 60` en Composer y el *fallback* a `git clone` falló en Windows por ruta reservada `nul.env`. | Documentada configuración de `curl.cainfo` / `openssl.cafile` con `cacert.pem` + CA raíz del antivirus (o pausa temporal del escudo HTTPS en `composer install`) en [`docs/despliegue.md`](../docs/despliegue.md). | `fix/brechas-ensayo-pc2-luis` (**Resuelta**) |
| **3** | Al detener `mysqld` durante `migrate`, quedó un `.ibd` huérfano (`Error 1813: Tablespace exists`) bloqueando el reintento. | Documentada en [`docs/recuperacion.md`](../docs/recuperacion.md) la limpieza de carpeta residual en `data/` antes de recrear la BD y ejecutar `migrate --seed`. | `fix/brechas-ensayo-pc2-luis` (**Resuelta**) |
| **4** | `scripts/validar-trazabilidad.php` emitía `Deprecated: fgetcsv() $escape` en PHP 8.4/8.5. | Pasado el parámetro explícito `$escape` (`'\\'`) en `fgetcsv()` ([`validar-trazabilidad.php`](../scripts/validar-trazabilidad.php)) y `fputcsv()` ([`medir-latencia.php`](../scripts/medir-latencia.php)). | `fix/brechas-ensayo-pc2-luis` (**Resuelta**) |
| **5** | En el segundo PC (`APP_DEBUG=true`, Avast activo), la búsqueda HTTP marcó `p95 = 252,76 ms` por primera petición en frío (`10.662 ms`). | Repetida medición HTTP oficial (`2026-12-13`, `APP_DEBUG=false` + `php artisan optimize`, `MySQL 8.4.3`): `busqueda p95 = 86,71 ms` ($\le 150\text{ ms}$), `estado_caja p95 = 35,49 ms` y `dashboard p95 = 86,70 ms` ([`reporte-calidad-latencia.md`](reporte-calidad-latencia.md)). | `fix/brechas-ensayo-pc2-luis` (**Verificada**) |
