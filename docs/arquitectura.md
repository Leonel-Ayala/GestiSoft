# Arquitectura Vigente del Sistema (`docs/arquitectura.md`)

**Producto:** GestiSoft (`v1.0.0-rc1`)  
**Pila Tecnológica:** Laravel 13 (PHP 8.4/8.5), Inertia.js, React 18, Tailwind CSS, Chart.js 4, Vite 8, MySQL 8 / MariaDB (SQLite `:memory:` en pruebas rápidas CI + job `mysql-staging` sobre `mysql:8.0`).

---

## 1. Estilo Arquitectónico y Justificación
GestiSoft adopta un **monolito modular MVC + SPA híbrida vía Inertia.js** sobre base de datos relacional única (*Single-Database Multi-Tenant*). Esta decisión evita la sobrecarga operacional y latencia de red de microservicios o APIs desacopladas con JWT, manteniendo transacciones ACID locales para cobro en mostrador, descuento de stock y arqueo de caja.

---

## 2. Corte Vertical Completo (Incrementos 1, 2 y 3 — `PBI-01` a `PBI-05`)

```mermaid
flowchart TD
    subgraph UI_React ["Capa Presentación: React 18 + Inertia.js + Tailwind + Chart.js"]
        U1["POS/Index.jsx + BoletaTermicaModal (F2, F4, F6, F7 Override Admin, F8, F9, Esc)"]
        U2["Caja/Index.jsx (Auditoría, Retiros Admin, Boletas 58/80mm y Acta Imprimible)"]
        U3["Inventory/* (CRUD + Motivo Ajuste)"]
        U4["Users/* (Alta Cajero Mínimo Privilegio)"]
        U5["Dashboard.jsx (KPIs, Media Móvil, Top 5, ABC, Combos, Horarios)"]
    end

    subgraph Laravel_App ["Capa Aplicación: Laravel 13 Middleware & Controllers"]
        M1["RoleMiddleware (alias role:admin)"]
        M2["HandleInertiaRequests (auth 5 campos + flash boleta/cierre)"]
        C1["POSController (checkout + boleta térmica + ADR-03 + lock_version)"]
        C2["CajaController (abrir/cerrar ciego + retirar con Override Admin + HTTP 409 + auditoría)"]
        C3["ProductController (stock + Kardex atómico)"]
        C4["UserController (ADR-06 solo cajero)"]
        C5["DashboardController (PBI-05 agregaciones portables)"]
    end

    subgraph DB_Layer ["Capa Persistencia: MySQL InnoDB / Eloquent + HasNegocio"]
        D1[("negocios & users")]
        D2[("products (SoftDeletes) & movimiento_stocks")]
        D3[("turnos_caja (lock_version) & retiros_caja")]
        D4[("ventas & venta_detalles")]
    end

    U1 --> C1
    U1 --> C2
    U2 --> C2
    U3 --> C3
    U4 --> C4
    U5 --> C5
    M1 -.-> C2
    M1 -.-> C3
    M1 -.-> C4
    C1 --> D2
    C1 --> D3
    C1 --> D4
    C2 --> D3
    C3 --> D2
    C4 --> D1
    C5 --> D2
    C5 --> D3
    C5 --> D4
```

---

## 3. Modelo de Datos y Aislamiento Multi-Tenant
* **Entidades con Trait [`HasNegocio`](../gestisoft-app/app/Traits/HasNegocio.php):** `Product`, `Venta`, `TurnoCaja`, `RetiroCaja`. Aplican automáticamente `GlobalScope('negocio')` en lecturas y asignan `negocio_id` en el evento `creating`.
* **Entidades Hijas o de Auditoría sin `HasNegocio` directo:**
  * `VentaDetalle` (`venta_id` -> `ventas.id`): toda consulta analítica (como [`DashboardController`](../gestisoft-app/app/Http/Controllers/DashboardController.php)) realiza `JOIN ventas` filtrando explícitamente `ventas.negocio_id = auth()->user()->negocio_id`.
  * `MovimientoStock` (`product_id` -> `products.id`): protegido por `SoftDeletes` en `Product` y `restrictOnDelete()` en MySQL.
* **Salud Operativa (`/up`):** Endpoint nativo configurado en [`bootstrap/app.php`](../gestisoft-app/bootstrap/app.php) que retorna `HTTP 200` verificando arranque del framework.

---

## 4. Invariantes Transaccionales Garantizados
1. **Invariante de Inventario (Kardex Completo):** $\text{Product.stock} = \sum \text{MovimientoStock.diferencia}$ en toda operación (creación, ajuste manual y venta POS).
2. **Invariante de Venta Segura (Caja Activa):** Ninguna venta se registra sin `turno_caja_id` abierto; validado con `lockForUpdate()`.
3. **Invariante de Arqueo Ciego e Inmutabilidad:** Un cajero no conoce `ventas_efectivo` ni `total_esperado` mientras el turno está abierto (`DEF-21`); en `GET /pos/boleta/{id}` un cajero solo puede consultar su última boleta del turno activo (`HTTP 403` si intenta enumerar boletas previas), mientras que al cerrar `monto_declarado` y `diferencia` quedan congelados (`ADR-04`).
4. **Invariante de Cuadratura Multicanal y Retiros Parciales:** `total_esperado = monto_inicial + ventas_efectivo - monto_retiros`, con cada retiro autorizado por el rol `admin` (directamente en `/cajas`/`/pos` o vía *Manager Override* validando credenciales con `Hash::check` y mismo `negocio_id` más `RateLimiter` -> `HTTP 403` sin credenciales válidas y `HTTP 422` sin turno abierto) y registrado en `retiros_caja` (`motivo` obligatorio); canales digitales (`Débito`, `Crédito`, `Transferencia`) se concilian en acumuladores independientes.
5. **Invariante de Concurrencia Optimista (`lock_version`):** `turnos_caja.lock_version` se incrementa en cada cobro en efectivo/tarjeta y cada retiro; `CajaController@retirar` y `CajaController@cerrar` validan la versión enviada por el cliente y rechazan operaciones sobre estado obsoleto con `HTTP 409 Conflict` (`DEF-14`).
6. **Invariante de Confianza Cero en Precios y Boleta Térmica (`ADR-03`):** Precios unitarios, neto, IVA (19%) y vuelto se calculan exclusivamente en servidor a partir del catálogo en base de datos; el comprobante térmico (`58 mm` / `80 mm`, `GET /pos/boleta/{id}`) restringe al `cajero` exclusivamente a la última boleta de su turno activo (`HTTP 403` si intenta enumerar anteriores, preservando `ADR-04`).

---

## 5. Registro de Decisiones Arquitectónicas (ADR) Vigentes
* [`ADR-01`](adr/ADR-01-multi-tenant-global-scope.md): Aislamiento multi-tenant mediante Global Scope (`HasNegocio`).
* [`ADR-02`](adr/ADR-02-rbac-con-campo-role.md): RBAC mediante columna `role` (`admin` / `cajero`) y middleware `RoleMiddleware` (`role:admin`).
* [`ADR-03`](adr/ADR-03-precios-calculados-en-servidor.md): Cálculo exclusivo de precios, IVA y vuelto en servidor.
* [`ADR-04`](adr/ADR-04-arqueo-ciego-transaccional.md): Arqueo ciego transaccional e inmutable (reforzado por `DEF-21`).
* [`ADR-05`](adr/ADR-05-kardex-inmutable-softdeletes.md): Kardex inmutable con `SoftDeletes` y `restrictOnDelete`.
* [`ADR-06`](adr/ADR-06-creacion-administradores.md): Creación de usuarios restringida al rol `cajero` por mínimo privilegio.
* [`ADR-07`](adr/ADR-07-kardex-en-ventas.md): Registro obligatorio de `MovimientoStock` en cada venta del POS.

---

## 6. Límites Técnicos Conocidos
* Las agregaciones del Dashboard agrupan series temporales en PHP con `Carbon` (`America/Santiago`) en lugar de funciones SQL específicas de MySQL, garantizando portabilidad entre MySQL en producción/local y SQLite en CI.
* Para volúmenes masivos (>100.000 boletas anuales por negocio) se recomienda incorporar índices compuestos en `ventas(negocio_id, created_at)` y caché por ventana temporal.
