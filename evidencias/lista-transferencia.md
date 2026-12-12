# Acta y Lista de Verificación de Transferencia Independiente (`evidencias/lista-transferencia.md`)

**Producto y Versión Candidata:** GestiSoft `v1.0.0-rc1`  
**Propósito:** Validar en Semana 17 que una persona o equipo externo ajeno al desarrollo puede clonar, configurar, desplegar, operar y ubicar las evidencias del producto siguiendo exclusivamente la documentación escrita, sin asistencia verbal de los autores.

> **Nota de honestidad técnica:** Este instrumento está preparado y verificado en su reproducibilidad interna en Semana 16; las columnas de ejecución externa (`TRF-01` a `TRF-05`) permanecerán **Pendiente** hasta que el revisor independiente realice el ensayo en Semana 17.

---

## 1. Datos de la Sesión de Transferencia (Completar en Semana 17)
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
