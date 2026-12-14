# Procedimiento de Respaldo y Recuperación (`docs/recuperacion.md`)

Guía para respaldar y restaurar la base de datos de GestiSoft (`v1.0.0`) y reconocer los límites técnicos de reversión (rollback).

---

## 1. Respaldo de Base de Datos (MySQL / MariaDB)
Antes de aplicar actualizaciones, migraciones o ensayos de demostración destructivos, generar un respaldo completo con `mysqldump`:

```powershell
# Ajustar usuario y nombre de base de datos según .env (por defecto gestisoft)
# En Windows PowerShell usar --result-file para evitar archivos UTF-16 corruptos al restaurar con '>'
mysqldump -h 127.0.0.1 -u root -p --single-transaction --routines --triggers --result-file="backup_gestisoft_$(Get-Date -Format 'yyyyMMdd_HHmm').sql" gestisoft
```

* **Nota de seguridad:** No almacenar archivos `.sql` con datos de sesión dentro del repositorio Git.
* **Nota Windows 11 (Control de Aplicaciones / binarios portables):** Si el sistema operativo bloquea la ejecución de binarios ZIP portables no firmados (`mysqldump.exe` o `mariadb-dump.exe`), utilizar la reconstrucción determinista limpia descrita en la Sección 3 (`php artisan migrate:fresh --seed`).

---

## 2. Restauración desde Respaldo
Si una operación administrativa o ensayo de falla corrompe los datos de demostración:

1. Detener temporalmente la atención en `php artisan serve` (`Ctrl + C`).
2. Restaurar el snapshot MySQL *(en Windows PowerShell 5.1 `<` está reservado; usar `cmd /c` o tubería `Get-Content`)*:
   ```powershell
   # Windows PowerShell 5.1:
   Get-Content backup_gestisoft_YYYYMMDD_HHMM.sql | mysql -u root -p gestisoft
   # Bash / CMD tradicional:
   # mysql -u root -p gestisoft < backup_gestisoft_YYYYMMDD_HHMM.sql
   ```
3. Verificar estado de migraciones y salud:
   ```powershell
   cd gestisoft-app
   php artisan migrate:status
   php artisan config:clear
   ```
4. Reiniciar `php artisan serve` y comprobar `GET /up` (`HTTP 200`).

---

## 3. Reconstrucción Limpia del Entorno Demostrativo (Sin Respaldo Previo)
Dado que el entorno oficial de entrega utiliza datasets ficticios reproducibles (`DEF-20`), es posible reconstruir la base de datos exacta de demostración desde cero en segundos:

```powershell
cd gestisoft-app
php artisan migrate:fresh --seed
```

Esto recrea todas las tablas, los 4 comercios base (`Completos Hugo`, `Boutique Urbana`, `PokéStore TCG & Coleccionables`, `Heladería Dulce Crema`), sus usuarios y el historial determinista de ventas respetando el invariante `Product.stock == SUM(MovimientoStock.diferencia)`.

### 3.1 Recuperación ante Error `1813` (`Tablespace exists` / `.ibd` huérfano)
Si el servicio `mysqld` se detiene abruptamente a mitad de `php artisan migrate`, InnoDB puede dejar un archivo `.ibd` huérfano en disco que provoca `Error 1813: Tablespace exists` al reintentar crear las tablas. Para recuperar el entorno limpio:
1. Detener por completo el servicio MySQL / MariaDB (`mysqld`).
2. Respaldar o eliminar la carpeta residual de la base afectada (por ejemplo `mysql/data/gestisoft/`) dentro del directorio de datos del motor.
3. Iniciar nuevamente `mysqld`, crear la base vacía (`CREATE DATABASE gestisoft CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`) y ejecutar `php artisan migrate --seed`.

---

## 4. Límites Declarados de Rollback (Código vs. Datos)
* **Rollback de código ≠ rollback automático de datos:** Volver a un tag anterior (`git checkout v0.2.0-rc3`) revierte controladores y vistas React, pero **no deshace** cambios de esquema ni filas insertadas por migraciones posteriores. Respecto a `v0.2.0-rc3`, la liberación `v1.0.0` (desde su candidata `v1.0.0-rc1`) incorporó la migración [`2026_12_08_203000_create_retiros_caja_and_add_lock_version_to_turnos_caja.php`](../gestisoft-app/database/migrations/2026_12_08_203000_create_retiros_caja_and_add_lock_version_to_turnos_caja.php) (tabla `retiros_caja` y columnas `monto_retiros` / `lock_version` en `turnos_caja`). En consecuencia, antes de revertir a `v0.2.0-rc3` se debe restaurar el `mysqldump` previo o ejecutar `php artisan migrate:rollback --step=1` asumiendo la pérdida irreversible de la tabla `retiros_caja` y de los campos `monto_retiros` y `lock_version`.
* **Inmutabilidad financiera (`ADR-04` / `ADR-05`):** Por diseño de auditoría, un `TurnoCaja` cerrado no puede reabrirse ni recalcularse, y los productos eliminados mediante `SoftDeletes` conservan su historial en `movimiento_stocks` y `venta_detalles`.

---

## 5. Evidencia de Ensayo Real de Respaldo y Recuperación (Verificado)
### Ensayo 1 — Entorno Principal (`MySQL 8.4.3`, PHP `8.5.12`, previo al cierre Semana 16)
1. **Generación de snapshot UTF-8:** `mysqldump --single-transaction --routines --triggers --result-file=drill_backup.sql gestisoft` generó un respaldo consistente de `246.607` bytes (`0` errores).
2. **Restauración y validación en base temporal (`gestisoft_recovery_drill`):** Se restauraron `16` tablas (`5` negocios, `11` usuarios, `50` productos, `757` movimientos de Kardex, `203` turnos de caja, `6` retiros, `453` ventas y `732` detalles de venta), comprobando **`0` desfases** en el invariante `Product.stock == SUM(MovimientoStock.diferencia)`.
3. **Limpieza:** La base temporal y el archivo `.sql` fueron eliminados tras confirmar la integridad contable.

### Ensayo 2 — Segundo Equipo Independiente del Entorno de Desarrollo (Luis Barrios, `2026-12-12`)
* **Entorno:** Windows 11 Pro · PHP `8.4.28` NTS (portable) · `MariaDB 10.4.32` (XAMPP).
1. **Escenario de caída y recuperación de BD:** Al detener `mysqld`, `php artisan migrate:status` arrojó `SQLSTATE[HY000] [2002]` (`exit 1`); tras reiniciar el servicio, `php artisan migrate:status` recuperó las `19` migraciones en `Ran` (`exit 0`).
2. **Respaldo y restauración limpia:** `mysqldump --single-transaction --result-file` generó `227.020` bytes restaurados en `gestisoft_recovery_drill` (`16` tablas, `412/412` ventas y **`0` desfases** en el invariante de Kardex).

### Ensayo 3 — Transferencia Externa Independiente (Franco Javier Cheuquen Briones, `2026-12-13`, `TRF-05`)
* **Entorno:** Windows 11 Home Single Language (`10.0.26300`) · PHP `8.4.28` NTS (portable) · `MariaDB 11.4.14`.
1. **Salud y logs operativos:** `GET http://127.0.0.1:8000/up` respondió `HTTP 200` antes y después de la recuperación; `gestisoft-app/storage/logs/laravel.log` escribió eventos correctamente (`102` bytes, zona horaria `-03:00`).
2. **Reconstrucción determinista limpia:** Con Control de Aplicaciones bloqueando `mysqldump.exe`/`mariadb-dump.exe` del ZIP portable, se validó la Sección 3 mediante `php artisan migrate:fresh --seed`, obteniendo `19` migraciones `Ran`, `16` tablas, `4` negocios, `7` usuarios, `40` productos, `419` ventas, `720` movimientos de Kardex y **`0` desfases** (`Product.stock == SUM(MovimientoStock.diferencia)`).
