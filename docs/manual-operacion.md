# Runbook Operativo — GestiSoft (`v1.0.0-rc1`)

Guía para detectar fallas, interpretar señales observables, revisar logs y mantener operativo el servicio en el entorno de demostración o transferencia.

---

## 1. Verificación de Salud del Servicio (`Healthcheck`)
* **Endpoint de salud:** `GET /up` (definido en [`gestisoft-app/bootstrap/app.php`](../gestisoft-app/bootstrap/app.php)).
* **Respuesta esperada:** Código HTTP `200 OK` indicando arranque saludable del kernel Laravel.
* **Comprobación rápida desde terminal (PowerShell):**
  ```powershell
  Invoke-WebRequest -Uri http://127.0.0.1:8000/up -UseBasicParsing | Select-Object StatusCode
  ```
* **Comprobación rápida de base de datos y migraciones:**
  ```powershell
  cd gestisoft-app
  php artisan migrate:status
  ```

---

## 2. Ubicación y Revisión de Logs Operativos
* **Log principal de aplicación:** `gestisoft-app/storage/logs/laravel.log`
* **Consultar las últimas 50 líneas (PowerShell):**
  ```powershell
  Get-Content gestisoft-app\storage\logs\laravel.log -Tail 50
  ```
* **Política de privacidad en logs:** Los datos sensibles de usuario (`password`, `remember_token`) nunca se comparten en props de Inertia (`HandleInertiaRequests.php`), y en entornos de demostración se debe mantener `APP_DEBUG=false` en `.env` para que los errores HTTP nunca expongan trazas ni variables de entorno al navegador.

---

## 3. Matriz de Incidentes Conocidos y Respuesta

| Situación | Señal Observable | Causa Probable | Acción de Intervención |
| :--- | :--- | :--- | :--- |
| **Aplicación web no responde** | `GET /up` falla o error de conexión en `127.0.0.1:8000`. | Proceso `php artisan serve` detenido. | Reiniciar en `gestisoft-app/`: `php artisan serve`. |
| **Pantalla en blanco o error de manifiesto Vite** | Error `Vite manifest not found` en navegador o log. | No se compiló el frontend tras clonar o actualizar. | Ejecutar en `gestisoft-app/`: `npm install --legacy-peer-deps; npm run build`. |
| **Error de conexión MySQL (`SQLSTATE[HY000]`)** | Error 500 al autenticar o consultar datos; entrada en `laravel.log`. | Servicio MySQL detenido o credenciales incorrectas en `.env`. | Verificar servicio MySQL en puerto `3306`, validar `DB_*` en `.env` y ejecutar `php artisan config:clear`. |
| **Sesión o token CSRF expirado (`419`)** | Formulario devuelve `419 Page Expired`. | Cambio de `APP_KEY` o sesión caducada tras largo reposo. | Recargar página `/login`; si persiste limpiar caché de sesión (`php artisan config:clear; php artisan cache:clear`). |
| **Datos demo desactualizados o turno abierto bloqueante** | Cajero bloqueado o métricas de prueba alteradas durante ensayos. | Turno dejado abierto o ventas de prueba manuales. | Cerrar turno con `F9` o restaurar dataset limpio siguiendo [`docs/recuperacion.md`](recuperacion.md). |
| **Desfase horario en boletas o Dashboard** | Horarios de venta desplazados respecto a hora local chilena. | `APP_TIMEZONE` modificado en `.env`. | Asegurar `APP_TIMEZONE=America/Santiago` en `.env` y ejecutar `php artisan config:clear`. |

---

## 4. Evidencia de Escenario de Falla, Observabilidad y Recuperación (Verificado)
1. **Observabilidad de aplicación y logs:**
   * `GET http://127.0.0.1:8000/up` respondió **`HTTP 200 OK`** validando arranque del kernel HTTP.
   * Existencia y trazado en `gestisoft-app/storage/logs/laravel.log` verificado, con `APP_DEBUG=false` documentado para demostración.
2. **Simulación controlada de caída de base de datos (escenario de falla):**
   * Con el servicio MySQL en puerto `3306` detenido, `php artisan migrate:status` registró la excepción diagnóstica `Illuminate\Database\QueryException: SQLSTATE[HY000] [2002]` (`ExitCode = 1`), exactamente la señal prevista en la tabla de incidentes.
3. **Recuperación del servicio e integridad tras restauración:**
   * Al reactivar MySQL (`127.0.0.1:3306`), `php artisan migrate:status` confirmó las `19` migraciones en estado `Ran` (`ExitCode = 0`).
   * Adicionalmente, la restauración de respaldo `mysqldump` (`246.607` bytes) en una base temporal verificó `16` tablas y **`0` desfases** de Kardex (`docs/recuperacion.md`, Sección 5).
