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
*(Completar tras la ejecución real en Semana 17 antes de emitir el tag final `v1.0.0`.)*

| # | Brecha en Manual / Despliegue | Acción Correctiva Aplicada | Commit / PR de Cierre |
| :---: | :--- | :--- | :--- |
| 1 | `[Sin incidencias registradas aún — pendiente S17]` | — | — |
