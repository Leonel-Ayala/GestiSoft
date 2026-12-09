# Procedimiento de Respaldo y Recuperación (`docs/recuperacion.md`)

Guía para respaldar y restaurar la base de datos de GestiSoft (`v1.0.0-rc1`) y reconocer los límites técnicos de reversión (rollback).

---

## 1. Respaldo de Base de Datos (MySQL / MariaDB)
Antes de aplicar actualizaciones, migraciones o ensayos de demostración destructivos, generar un respaldo completo con `mysqldump`:

```powershell
# Ajustar usuario y nombre de base de datos según .env (por defecto gestisoft)
mysqldump -u root -p --single-transaction --routines --triggers gestisoft > backup_gestisoft_$(Get-Date -Format 'yyyyMMdd_HHmm').sql
```

* **Nota de seguridad:** No almacenar archivos `.sql` con datos de sesión dentro del repositorio Git.

---

## 2. Restauración desde Respaldo
Si una operación administrativa o ensayo de falla corrompe los datos de demostración:

1. Detener temporalmente la atención en `php artisan serve` (`Ctrl + C`).
2. Restaurar el snapshot MySQL:
   ```powershell
   mysql -u root -p gestisoft < backup_gestisoft_YYYYMMDD_HHMM.sql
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

---

## 4. Límites Declarados de Rollback (Código vs. Datos)
* **Rollback de código ≠ rollback automático de datos:** Volver a un tag anterior (`git checkout v0.2.0-rc3`) revierte controladores y vistas React, pero **no deshace** filas ya insertadas ni alteraciones de esquema si existieran migraciones nuevas. En `v1.0.0-rc1` no se agregaron nuevas migraciones respecto a `v0.2.0-rc3`, lo que minimiza el riesgo de incompatibilidad de esquema.
* **Inmutabilidad financiera (`ADR-04` / `ADR-05`):** Por diseño de auditoría, un `TurnoCaja` cerrado no puede reabrirse ni recalcularse, y los productos eliminados mediante `SoftDeletes` conservan su historial en `movimiento_stocks` y `venta_detalles`.
