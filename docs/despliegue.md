# Guía de Despliegue Reproducible (`docs/despliegue.md`)

**Versión Objetivo:** `v1.0.0`  
**Entorno Objetivo de Referencia:** Entorno académico/local controlado (Windows PowerShell / Linux Bash) con PHP >= 8.4, Composer 2, Node.js 22+, MySQL 8 / MariaDB (puerto `3306`).

---

## 1. Variables Públicas vs. Secretos
* **Plantilla versionada sin secretos:** [`gestisoft-app/.env.example`](../gestisoft-app/.env.example) define las claves públicas esperadas (`APP_NAME=GestiSoft`, `APP_TIMEZONE=America/Santiago`, `APP_LOCALE=es`, `APP_DEBUG=false`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`).
* **Archivo local `.env` (excluido de Git):** Debe crearse localmente durante el despliegue; **nunca debe subirse al repositorio**.
* **Secretos sensibles:** `APP_KEY` (generada con `php artisan key:generate`) y `DB_PASSWORD` se inyectan exclusivamente en `.env` o en las variables del entorno anfitrión.
* **Modo seguro para demostración:** [`gestisoft-app/.env.example`](../gestisoft-app/.env.example) ya predefine `APP_DEBUG=false` para evitar divulgar trazas internas o variables de configuración; utilizar `true` solo durante depuración local controlada.

### 1.1 Requisitos Específicos en Windows y Solución de Problemas Comunes
* **PHP `^8.4` en Windows (XAMPP / equipos con PHP 8.2 o 8.3):** Los instaladores clásicos de XAMPP suelen incluir PHP 8.2 y algunos equipos mantienen PHP 8.3, lo cual bloquea `composer install` al exigir [`composer.json`](../gestisoft-app/composer.json) `"php": "^8.4"`. Descargar **PHP 8.4 NTS portable** desde `https://windows.php.net/download/`, agregarlo al `PATH` del sistema (o invocar su binario completo), copiar `php.ini-development` a `php.ini`, **descomentar `;extension_dir = "ext"`** y habilitar las 8 extensiones mínimas requeridas: `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `intl`, `zip`, `fileinfo` y `curl`.
* **Política de ejecución en Windows PowerShell (`Restricted`):** En instalaciones limpias de Windows 11, ejecutar `npm install --legacy-peer-deps` en PowerShell puede fallar por política de ejecución sobre `npm.ps1` (`UnauthorizedAccess`). Solución directa sin cambiar la política global: invocar `npm.cmd install --legacy-peer-deps` y `npm.cmd run build` (o bien habilitar `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned`).
* **Antivirus con inspección HTTPS (ej. Avast) y `curl error 60`:** Si un antivirus local intercepta certificados TLS durante `composer install`, Composer falla con `curl error 60` e intenta un *fallback* a `git clone` que en Windows puede abortar por rutas reservadas (`invalid path tests/fixtures/env/nul.env`). Solución: descargar `cacert.pem`, anexarle el certificado raíz del antivirus, configurar `curl.cainfo` y `openssl.cafile` en `php.ini` apuntando a ese archivo, o pausar temporalmente el escudo HTTPS del antivirus solo durante `composer install`.

---

## 2. Procedimiento Reproducible desde Cero

| Paso | Acción / Comando Exacto | Resultado Esperado | Señal de Comprobación |
| :---: | :--- | :--- | :--- |
| **1** | Clonar repositorio y fijar versión:<br>`git clone https://github.com/Leonel-Ayala/GestiSoft.git`<br>`cd GestiSoft`<br>`git checkout v1.0.0` | Código fuente alineado exactamente con la versión liberada. | `git describe --tags` muestra `v1.0.0` |
| **2** | Entrar a la app e instalar dependencias PHP:<br>`cd gestisoft-app`<br>`composer install --no-interaction --prefer-dist` | Carpeta `vendor/` instalada con versiones fijadas por `composer.lock`. | Salida sin errores de Composer |
| **3** | Instalar dependencias frontend y compilar bundle *(usar `npm.cmd` si PowerShell bloquea `npm.ps1`)*:<br>`npm install --legacy-peer-deps`<br>`npm run build` | Bundle React + Chart.js compilado en `public/build/`. | Existe `public/build/manifest.json` |
| **4** | Configurar entorno local:<br>PowerShell: `copy .env.example .env`<br>Linux/macOS: `cp .env.example .env`<br>**Descomentar** `# DB_HOST=127.0.0.1`, `# DB_PORT=3306`, `# DB_DATABASE=`, `# DB_USERNAME=`, `# DB_PASSWORD=` en `.env` y completar credenciales MySQL (`DB_DATABASE=gestisoft`), manteniendo `APP_TIMEZONE=America/Santiago` y `APP_DEBUG=false`. | Archivo `.env` válido apuntando a base de datos vacía creada previamente en MySQL. | `php artisan key:generate` genera `APP_KEY` |
| **5** | Ejecutar migraciones y poblar datasets ficticios:<br>`php artisan migrate --seed` | Esquema completo (19 migraciones, incl. `retiros_caja` y `lock_version`) y 4 comercios temáticos sembrados (historial multi-mes en `Completos Hugo` y `PokéStore`, 0 ventas en `Heladería Dulce Crema`). | `php artisan migrate:status` todo en `Ran` |
| **6** | Ejecutar suite completa de pruebas:<br>`php artisan test --group=regresion`<br>`php artisan test` | Regresión (24 pruebas) y suite completa (`107` pruebas / `642` aserciones) pasan sin errores. | Salida `PASS` al 100% |
| **7** | Levantar servidor HTTP local:<br>`php artisan serve` | Aplicación escuchando en `http://127.0.0.1:8000`. | `GET http://127.0.0.1:8000/up` responde `HTTP 200` |
| **8** | Prueba de humo funcional en navegador:<br>Iniciar sesión en `http://127.0.0.1:8000/login` como `hugo@gmail.com` / `admin1234` (`AC-10`), `helados@gestisoft.cl` (`AC-11`) y `lb@gestisoft.cl` (`/pos`). | `hugo@gmail.com` visualiza gráficos de `PBI-05`; `helados@gestisoft.cl` visualiza `"No hay datos suficientes"`; `/pos` permite cobrar (`F8`), imprimir boleta térmica `58/80 mm` (`F6`) y retirar con autorización Admin (`F7`). | Verificación visual sin errores en consola |

---

## 3. Credenciales Ficticias de Demostración (Datasets Simulados)

| Rol | Comercio | Correo Electrónico | Contraseña | Propósito en Pruebas / Demo |
| :--- | :--- | :--- | :--- | :--- |
| **Administrador** | Completos Hugo | `hugo@gmail.com` | `admin1234` | Demo principal de Dashboard `PBI-05` con >3 meses de historial y alertas de stock (`HUG-002` agotado, `HUG-007` crítico). |
| **Cajero** | Completos Hugo | `lb@gestisoft.cl` | `cajero1234` | Operación de mostrador POS, apertura de caja y arqueo ciego en `Completos Hugo`. |
| **Administrador** | PokéStore TCG & Coleccionables | `pokemon@gestisoft.cl` | `admin1234` | Segundo comercio con historial analítico independiente (validación Multi-Tenant y Pareto ABC). |
| **Cajero** | PokéStore TCG & Coleccionables | `brock.cajero@gestisoft.cl` | `cajero1234` | Cajero de prueba aislado en `PokéStore`. |
| **Administrador** | Heladería Dulce Crema | `helados@gestisoft.cl` | `admin1234` | Demostración de Estado Vacío (`AC-11`: `"No hay datos suficientes"`). |
| **Administrador** | Boutique Urbana | `ropa@gestisoft.cl` | `admin1234` | Catálogo listo para pruebas limpias desde cero. |
| **Cajero** | Boutique Urbana | `cajero@gestisoft.cl` | `cajero1234` | Cajero estándar en `Boutique Urbana`. |
