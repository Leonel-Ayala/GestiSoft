# GestiSoft - Sistema SaaS de Punto de Venta (POS), Inventario y Analítica Comercial

GestiSoft es una plataforma SaaS (*Software as a Service*) multi-inquilino (*multi-tenant*) diseñada para agilizar la operación comercial de PYMEs y comercios del sector retail. Centraliza la gestión de inventario con Kardex inmutable, controla los roles de acceso, asegura la cuadratura financiera de cajas mediante arqueo ciego, acelera las ventas en mostrador con una interfaz operable 100% por teclado y entrega analítica ejecutiva accionable para decisiones de compra.

---

## Versión Oficial Liberada (`v1.0.0` — Decisión `GO`)

* **Etiqueta Oficial (Release):** `v1.0.0` (sucesora de `v1.0.0-rc1` y [`v0.2.0-rc3`](https://github.com/Leonel-Ayala/GestiSoft/releases/tag/v0.2.0-rc3))
* **Notas de Versión:** [`NOTAS-VERSION.md`](NOTAS-VERSION.md)
* **Paquete de Liberación, Operación y Transferencia:**
  * [`docs/guia-semana16.md`](docs/guia-semana16.md) — Guía completa de liberación y transferencia (`GO` `v1.0.0`)
  * [`docs/despliegue.md`](docs/despliegue.md) — Despliegue reproducible desde cero
  * [`docs/manual-usuario.md`](docs/manual-usuario.md) — Manual de usuario (POS, Caja, Inventario, Usuarios y Dashboard)
  * [`docs/manual-operacion.md`](docs/manual-operacion.md) y [`docs/recuperacion.md`](docs/recuperacion.md) — Salud (`/up`), logs, respaldo y recuperación
  * [`docs/arquitectura.md`](docs/arquitectura.md) — Arquitectura vigente, invariantes y ADRs `01`–`07`
  * [`evidencias/reporte-calidad-latencia.md`](evidencias/reporte-calidad-latencia.md) — Pruebas automatizadas y mediciones de latencia
  * [`evidencias/lista-transferencia.md`](evidencias/lista-transferencia.md) — Acta ejecutada de transferencia externa (`TRF-01`–`TRF-05`, `2026-12-13`)
  * [`USO-IA.md`](USO-IA.md) — Declaración de uso y verificación humana de IA
* **Pipeline de Integración Continua (CI):** Ejecutado en GitHub Actions (`.github/workflows/tests.yml`) con suite de regresión (`24` tests), suite completa (`107` tests / `642` aserciones) y job `mysql-staging` sobre `mysql:8.0`.

---

## Características del Sistema (PBI-01 a PBI-05 Completados)

* **Aislamiento Multi-Tenant Estricto:** Arquitectura segura (*Single-Database*) mediante *Global Scopes* en Eloquent (Trait `HasNegocio`) y filtrado explícito por `negocio_id` en agregaciones analíticas, garantizando privacidad absoluta entre comercios.
* **Control de Inventario y Kardex Inmutable (PBI-01):** CRUD de SKUs, precios y existencias con auditoría transaccional de movimientos. Los ajustes manuales exigen motivo obligatorio y el borrado mediante *Soft Deletes* + `restrictOnDelete()` en MySQL 8 preserva permanentemente el Kardex.
* **Punto de Venta (POS) por Teclado con Integridad en Servidor y Boleta Térmica (PBI-02):** Operación ágil (`F2` abrir caja, `F4` buscar SKU, `Enter` agregar, `F6` reimprimir última boleta, `F7` retiro parcial, `F8` cobrar, `F9` cerrar caja, `Esc` cancelar), cálculo automático de IVA (19%), vuelto en efectivo e impresión/reimpresión de **boleta térmica profesional (`80 mm` / `58 mm`)** también disponible por venta en `/cajas`. **Precios, subtotales, impuestos y vueltos se calculan y validan exclusivamente en el servidor** (`ADR-03`).
* **Control de Arqueo, Retiros Parciales y Cierre de Caja Ciego (PBI-03):** Apertura con fondo inicial, **retiros parciales con autorización de Administrador (`F7` en POS con *Manager Override* para cajeros o directo sobre turnos abiertos en `/cajas`) y motivo obligatorio** descontados del saldo esperado (`ADR-04`), control de concurrencia optimista (`lock_version` con respuesta `HTTP 409`), soporte multicanal (`Efectivo`, `Débito`, `Crédito`, `Transferencia`), cierre a ciegas sin exposición de saldo esperado (`DEF-21`), cálculo de descuadre inmutable, auditoría por boletas/retiros y acta oficial imprimible.
* **Gestión de Empleados y Roles (RBAC - PBI-04):** Separación estricta de perfiles (`Administrador` y `Cajero`) bajo mínimo privilegio (`ADR-06`). Los cajeros operan exclusivamente `/pos` y `/caja/*`, recibiendo `HTTP 403` o redirección ante módulos administrativos.
* **Dashboard Estadístico y Analítica Comercial (PBI-05):** Panel gerencial con `Chart.js` (`RF-12`, `RF-13`, `AC-10`, `AC-11`): KPIs con variación porcentual, evolución diaria + media móvil de 7 días, Top 5 productos (por unidades o ingresos), mix de medios de pago, análisis ABC (Pareto 80/15/5) con pronóstico de reposición a 15 días, combos frecuentes en boleta, horarios punta y estado vacío controlado (`"No hay datos suficientes"`).

---

## Pila Tecnológica

* **Backend:** Laravel 13 (PHP >= 8.4)
* **Frontend:** React 18 integrado con Inertia.js + `Chart.js` (`react-chartjs-2`)
* **Estilos y Diseño:** Tailwind CSS
* **Base de Datos:** MySQL / MariaDB (InnoDB) para desarrollo/demostración; SQLite `:memory:` para pruebas automatizadas
* **Empaquetador:** Vite 8
* **Integración Continua:** GitHub Actions (`.github/workflows/tests.yml`)

---

## Estructura del Repositorio

```text
GestiSoft/
├── .github/workflows/  # Pipeline de Integración Continua (CI)
├── bitacoras/          # Registros individuales de trabajo del equipo por semana
├── docs/               # Guías semanales, manuales operativos, arquitectura y ADRs
├── evidencias/           # Reportes de calidad, latencia y lista de transferencia
├── gestisoft-app/      # Código fuente de la aplicación web (Laravel + React)
├── investigacion/      # Descubrimiento, validación de hipótesis (H-01) y entrevistas
├── producto/           # Backlog (PBIs, SPIKEs), visión, planes y trazabilidad
├── riesgos/            # Matriz y registro formal de riesgos del proyecto (RSK-01 a RSK-20)
├── scripts/            # Scripts reproducibles (latencias, KLM y validación de trazabilidad)
├── USO-IA.md         # Declaración de uso y verificación de IA
└── NOTAS-VERSION.md    # Notas de versión de v1.0.0
```

---

## Instalación y Puesta en Marcha Local (Resumen)

*(Para instrucciones detalladas de entorno limpio y verificación paso a paso, consultar [`docs/despliegue.md`](docs/despliegue.md)).*

1. **Clonar el repositorio y ubicarse en la versión liberada:**
   ```bash
   git clone https://github.com/Leonel-Ayala/GestiSoft.git
   cd GestiSoft
   git checkout v1.0.0
   cd gestisoft-app
   ```

2. **Instalar dependencias y compilar frontend:**
   ```bash
   composer install --no-interaction --prefer-dist
   npm install --legacy-peer-deps
   npm run build
   ```

3. **Configurar entorno local:**
   * Windows (PowerShell / CMD): `copy .env.example .env`
   * Linux / macOS: `cp .env.example .env`
   * Configurar `DB_DATABASE=gestisoft`, credenciales MySQL locales, `APP_TIMEZONE=America/Santiago` y `APP_DEBUG=false` en entornos de demostración.
   * Generar clave de aplicación: `php artisan key:generate`

4. **Ejecutar migraciones y seeders reproducibles (`DEF-20`):**
   ```bash
   php artisan migrate --seed
   ```
   *(Carga automáticamente `Completos Hugo` y `PokéStore TCG & Coleccionables` con más de 3 meses de historial de ventas hasta la fecha actual, `Boutique Urbana` y `Heladería Dulce Crema` sin ventas para probar estado vacío `AC-11`, respetando al 100% el invariante de Kardex).*

5. **Ejecutar pruebas, trazabilidad y benchmark de latencias:**
   ```bash
   # En gestisoft-app/
   php artisan test --group=regresion   # 24 passed (92 assertions)
   php artisan test                     # 107 passed (642 assertions)

   # Desde la raíz GestiSoft/
   php scripts/validar-trazabilidad.php producto/semana-16/trazabilidad.csv
   php scripts/medir-latencia.php --base=http://127.0.0.1:8000 --n=30
   ```

6. **Levantar el servidor local y verificar salud:**
   ```bash
   cd gestisoft-app
   php artisan serve
   ```
   Abrir `http://127.0.0.1:8000` (y verificar healthcheck en `http://127.0.0.1:8000/up`).

---

## Cuentas de Acceso de Prueba (Datasets Ficticios)

| Rol | Correo Electrónico | Contraseña | Comercio Asociado | Alcance en Demo |
| :--- | :--- | :--- | :--- | :--- |
| **Administrador** | `hugo@gmail.com` | `admin1234` | Completos Hugo | Dashboard `PBI-05` con historial multi-mes (`AC-10`), alertas de stock y auditoría |
| **Cajero** | `lb@gestisoft.cl` | `cajero1234` | Completos Hugo | POS por teclado y arqueo ciego en Completos Hugo |
| **Administrador** | `pokemon@gestisoft.cl` | `admin1234` | PokéStore TCG & Coleccionables | Segundo comercio con historial analítico independiente |
| **Cajero** | `brock.cajero@gestisoft.cl` | `cajero1234` | PokéStore TCG & Coleccionables | Cajero de prueba aislado en PokéStore |
| **Administrador** | `helados@gestisoft.cl` | `admin1234` | Heladería Dulce Crema | Demostración de Estado Vacío (`AC-11`: `"No hay datos suficientes"`) |
| **Administrador** | `ropa@gestisoft.cl` | `admin1234` | Boutique Urbana | Comercio limpio listo para pruebas desde cero |
| **Cajero** | `cajero@gestisoft.cl` | `cajero1234` | Boutique Urbana | Cajero de prueba en Boutique Urbana |

---

## Equipo de Desarrollo

* **Rodrigo Bertolini** — *Product Owner & Auditoría de Negocio*
* **Alan Troncoso** — *Scrum Master, QA & Seguridad Lead*
* **Luis Barrios** — *Fullstack & UI/UX Lead*
* **Leonel Ayala** — *Fullstack, Backend/DB & Release Lead*
