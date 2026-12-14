# Guion — Defensa Final GestiSoft (Incremento 3 · `v1.0.0`)

Basado en la presentación **"Proyecto GestiSoft - Incremento 3.pdf"** (25 diapositivas) y en las bitácoras de `bitacoras/semana-16/`.



## RODRIGO — Diapositivas 1 a 7

### 1 · Portada (~20 s)
> "Buenos días. Somos el Grupo 6 y presentamos **GestiSoft v1.0.0**: un sistema de inventario, punto de venta, caja y analítica para PYMEs retail, multi-comercio sobre una sola base de datos. Soy Rodrigo Bertolini, Product Owner. Me acompañan Leonel Ayala, en full stack, base de datos y release; Luis Barrios, en frontend y experiencia de usuario; y Alan Troncoso, en QA, seguridad y automatización. La pregunta que guía esta entrega es: **¿puede un tercero desplegar, usar y continuar el producto sin depender de nosotros?**"

### 2 · Problema comercial PYME (~45 s)
> "Partimos de tres entrevistas. El **minimarket** tardaba 40 a 50 minutos en cerrar caja y tenía descuadres sin trazabilidad; hoy tiene **arqueo ciego con F9**, retiros auditados con autorización del administrador en **F7** y acta impresa. La **tienda de vestuario** temía delegar la caja y no sabía qué productos dejaban dinero; le respondemos con roles estrictos, donde el cajero solo entra al POS, precios calculados en el servidor y un **Dashboard ABC**. La **tienda de cartas** perdía el carrito y necesitaba tickets claros y búsqueda rápida; hoy tiene el carrito guardado en el navegador, **boleta térmica de 58 u 80 mm** y búsqueda con **p95 de 56 ms**."

### 3 · Separador Fase 1 (~30 s)
> "En la Fase 1 mostramos qué cerramos desde la tercera defensa. Al preparar esta entrega aún no recibíamos la rúbrica oficial de la Semana 15, así que no inventamos observaciones. Trabajamos sobre los **compromisos que nosotros mismos declaramos en la Defensa 3**: completar el Dashboard, implementar retiros parciales y concurrencia de caja, comprobar la integridad referencial en un MySQL real y medir latencia por HTTP real. Los cuatro están cumplidos, y además cerramos tres hallazgos de una auditoría interna: **DEF-20, DEF-21 y DEF-22**."

### 4 · Objetivo, audiencia, entorno y límites (~40 s)
> "El objetivo final es entregar el ciclo completo de una PYME retail, de PBI-01 a PBI-05, operable sin nuestra ayuda. Una decisión que defiendo como PO: **excluimos a propósito** la facturación electrónica ante el SII, las pasarelas Transbank y MercadoPago, la exportación PDF/Excel, los costos de compra y la operación multi-sucursal. Integrar SII o Transbank sin certificación tributaria era un riesgo legal y técnico inaceptable para esta entrega. En cambio, priorizamos la boleta interna y los retiros con autorización, porque dan valor inmediato en el mostrador. La señal de liberación fue objetiva: **seis gates cumplidos y una transferencia externa ejecutada**."

### 5 · Backlog final y aceptación BDD (~40 s)
> "Los cinco PBI están completados, cada uno con criterios normales, de borde y de error. Algunos ejemplos: en el **inventario** no se puede ajustar stock sin motivo; en el **POS** se ignoran los precios que manda el cliente y se rechaza el stock insuficiente; la **caja** responde 422 si no hay turno, 403 al cajero que pide el total esperado, 429 ante fuerza bruta del Override y 409 si hay conflicto de concurrencia; en **usuarios**, un admin no puede crear otro admin; y el **Dashboard** tiene filtros y estado vacío. DEF-20 y DEF-21, que eran bloqueantes antes de liberar, quedaron cerrados."

### 6 · Matriz de trazabilidad (~40 s)
> "Cada necesidad está enlazada con su decisión, su requisito, su criterio y la **prueba automatizada exacta** que la demuestra. Alan consolidó el archivo `trazabilidad.csv` con 58 filas, y el script `validar-trazabilidad.php` confirma **58 de 58, sin referencias rotas**. Somos transparentes con una fila, la **FILA-39**, la validación de H-01 en una tienda real: está **pendiente**, sin test, y tiene un protocolo de terreno listo. No la marcamos verde porque no lo está."

### 7 · Producto final y flujos end-to-end (~45 s)
> "Así queda el producto integrado. El **Dashboard**, que diseñó Luis, muestra KPIs, la evolución diaria con media móvil de 7 días, el Top 5, combos, horarios punta y un análisis ABC con **pronóstico de reposición a 15 días y un botón Ajustar** que lleva directo al inventario. No tiene jerga interna como RF-12: cada gráfico explica para qué sirve. En el **POS**, el cajero hace todo por teclado, desde la apertura con F2 hasta el arqueo ciego con F9, con boleta térmica y reimpresión en F6, y el admin autoriza retiros con F7 sin sacar al cajero de su pantalla. **Inventario, cajas y usuarios** son solo para el administrador: el cajero recibe 403."

---

## LEONEL — Diapositivas 8 y 9

### 8 · Separador Fase 2 (~15 s)
> "En la Fase 2 mostramos cómo está construido el sistema, qué invariantes protegen el dinero y el inventario, y cómo cualquier tercero lo despliega y lo recupera."

### 9 · Arquitectura y ADRs 01–07 (~40 s)
> "Es un monolito modular en Laravel 13 con Inertia y React, con todos los comercios en una sola base de datos. El **ADR-01** usa un Global Scope, `HasNegocio`, que filtra automáticamente por comercio; el **ADR-02** define dos roles, admin y cajero. El **ADR-03 y 04** recalculan precios e IVA en el servidor y hacen el arqueo ciego dentro de una transacción. El **ADR-05 y 07** hacen inmutable el Kardex: borrar un producto es lógico, la base de datos impide borrar su historial y cada venta deja su movimiento. El **ADR-06** limita la creación de usuarios desde la interfaz al rol cajero. Luis les mostrará ahora cómo esto se traduce en invariantes y despliegue."

---

## LUIS — Diapositivas 10 y 11

### 10 · Integridad y concurrencia (~50 s)
> "El sistema garantiza seis invariantes, cada uno con su prueba. El primero: **el stock de cada producto es igual a la suma de sus movimientos en el Kardex**, con cero desfases. El segundo: cada venta bloquea el turno y cada producto con `lockForUpdate` dentro de una transacción. En el Incremento 3, Leonel agregó el **control optimista con `lock_version`**: si dos operaciones chocan sobre el mismo turno, la segunda recibe **HTTP 409** en lugar de cerrar sobre datos viejos. Desde la interfaz, ese 409 se muestra como un aviso para que el usuario verifique y confirme de nuevo. El *Manager Override* verifica la contraseña del admin y limita los intentos, y el arqueo ciego calcula el total esperado como monto inicial más efectivo menos retiros, sin mostrárselo al cajero."

### 11 · Despliegue reproducible (~40 s)
> "Desde cero son ocho pasos, documentados en `docs/despliegue.md`, que escribió Leonel: clonar y fijar la versión, instalar Composer y npm, compilar, configurar `.env`, migrar y sembrar, correr los tests y levantar el servidor. El resultado esperado es **19 migraciones aplicadas, 4 comercios demo** y `/up` respondiendo 200. De mi lado, el `npm run build` de producción compila **1005 módulos sin errores**. Un defecto bloqueante que se corrigió aquí fue **DEF-20**: el seeder fallaba en una base limpia, y hoy lo protege `SeederReproducibilityTest`."

---

## LEONEL — Diapositiva 12

### 12 · Operación y recuperación (~45 s)
> "Probamos la falla de verdad: detuvimos MySQL, `migrate:status` devolvió `SQLSTATE 2002` y al levantarlo volvieron las 19 migraciones. Respaldé con `mysqldump` y restauramos **16 tablas con cero desfases de Kardex**. Dos lecciones reales: en PowerShell, redirigir `mysqldump` con `>` genera un archivo UTF-16 corrupto, así que exigimos `--result-file`; y **volver el código a una versión anterior no deshace la migración de retiros**, por lo que el rollback necesita un respaldo previo. Todo eso está en `recuperacion.md`."

---

## LUIS — Diapositivas 13 y 14

### 13 · Paquete documental y USO-IA (~30 s)
> "Toda la documentación está en español y pensada para quien la va a usar. El README y las notas de versión son la puerta de entrada; yo redacté el **manual de usuario**, que coincide con las etiquetas reales de la interfaz; después vienen el despliegue, la arquitectura, la operación y la recuperación. `USO-IA.md` declara con transparencia en qué nos ayudó la IA y qué verificamos nosotros: no hay ninguna cifra ni test simulado."

### 14 · Identidad de release (~30 s)
> "La versión avanzó de `v0.2.0-rc3` a `v1.0.0-rc1` y luego a `v1.0.0`. Trabajamos con una rama por PBI. Yo trabajé en la del Dashboard y en la de la boleta térmica. El PR #26 cerró las brechas que aparecieron al instalar en mi segundo PC, y la rama `release/v1.0.0` incluyó la corrección de **DEF-23**, el recorte de la vista previa de la boleta que corregí. El build sale limpio y las dependencias están fijadas en `composer.lock` y `package-lock.json`."

---

## LEONEL — Diapositiva 15 (demo en vivo, 8 min)
### 15 · Separador demo (~10 s de introducción)


## ALAN — Diapositivas 16 a 21

### 16 · Separador Fase 4 (~15 s)
> "En la Fase 4 presentamos la evidencia cuantitativa: regresión, pruebas, latencias, accesibilidad, seguridad, riesgos y gates."

### 17 · Regresión y CI dual (~45 s)
> "Extendí la suite de **76 a 107 pruebas**: el Dashboard con 9, retiros y lock con 10, boleta térmica con 5, accesibilidad con 3 y MySQL real con 2. La regresión de los incrementos 1 y 2 sigue **24 de 24 en verde**. Una decisión que defiendo: mantuve una **CI dual**. Un job rápido en SQLite da respuesta inmediata en cada commit, y otro, `mysql-staging`, corre sobre **MySQL 8 real** para comprobar físicamente que la base de datos bloquea el borrado de productos con historial. Así resolvimos la limitación DEF-18 de la Defensa 3 sin sacrificar velocidad."

### 18 · Calidad medible (~45 s)
> "Medimos por HTTP real con sesión y CSRF, 30 muestras. Los p95 fueron: búsqueda **56 ms**, estado de caja **53 ms**, checkout **85 ms** y Dashboard **156 ms**; todos bajo su umbral. Un aprendizaje: en PHP 8.5 el manejo de cookies de cURL nos dio falsos 419 en las primeras corridas, y lo corregimos validando estrictamente las respuestas 200 y 302. En accesibilidad, automaticé Lighthouse 13.8, que dio **100 de 100 en las cuatro rutas críticas** después de que Luis corrigiera DEF-22: faltaba registrar los gráficos en el build, y había problemas de contraste y etiquetas."

### 19 · Seguridad y privacidad (~45 s)
> "Lideré la auditoría previa a la liberación y encontré **DEF-21**: un cajero con el turno abierto podía ver el total esperado consultando la API, aunque la pantalla lo ocultara. Ahora recibe 403 y el dato no viaja. También revisé el código de Leonel: el cajero **no puede recorrer boletas anteriores** para reconstruir el saldo, y el Override **rechaza las credenciales de un admin de otro negocio**. Además, la fuerza bruta se corta en 5 intentos por minuto con 429, el precio enviado por el cliente se ignora, el frontend recibe solo 5 campos del usuario y el `.env` queda fuera de Git."

### 20 · Defectos y riesgos residuales (~40 s)
> "Todos los defectos están cerrados, del DEF-01 al DEF-23. El último lo encontró el revisor externo: la vista previa de la boleta se recortaba al hacer scroll, y Luis lo corrigió. El riesgo residual más importante es **RSK-17**: H-01 y H-03 se validaron en laboratorio, con role-playing y el modelo de tiempos KLM, **pero no en una tienda real**. Queda abierto, con el protocolo de piloto que preparó Rodrigo. El riesgo de volumen sobre 100 mil boletas está controlado por ahora, con un p95 de 156 ms."

### 21 · Gates Go/No-Go (~40 s)
> "Rodrigo fijó seis criterios bloqueantes antes de liberar, y desde QA verificamos cada uno. **GATE-01**: cero defectos críticos. **GATE-02**: todos los flujos aprobados por pruebas, 107 en verde. **GATE-03**: la regresión y la CI en verde, en SQLite y en MySQL. **GATE-04**: los controles de seguridad. **GATE-05**: el despliegue, las métricas y la recuperación. **GATE-06**: la documentación alineada y una prueba por un tercero, que Leonel les presenta ahora. Los seis están cumplidos: **GO para v1.0.0**."

---

## LEONEL — Diapositiva 22

### 22 · Transferencia independiente TRF-01..05 (~50 s)
> "El 13 de diciembre, **Franco Cheuquen**, ajeno al grupo, siguió solo nuestros documentos en Windows 11 con MariaDB, sin ninguna guía oral, con el protocolo que preparó Rodrigo. En **TRF-01** instaló todo en 3 minutos; tuvo observaciones de PowerShell que corregimos en `despliegue.md`. En **TRF-02** corrió la suite en 14 segundos: 24 de regresión, 107 pruebas, entonces con 640 aserciones, y 58 de trazabilidad. En **TRF-03** operó el POS solo con el teclado. En **TRF-04** revisó el Dashboard y el estado vacío, y **encontró DEF-23**. En **TRF-05** revisó el log y reconstruyó la base con cero desfases. Los ajustes de Windows en `mysqldump` y recuperación los documenté yo."

---

## LOS 4 — Diapositiva 23

### 23 · Evidencia individual (~15 s c/u)
> **Leonel:** "Mi aporte fue el backend del Dashboard con agregaciones que funcionan igual en SQLite y MySQL, el arreglo de DEF-20, el seeder histórico, los retiros con Override y `lock_version`, y la documentación de despliegue y recuperación. Revisé el cierre de DEF-21 de Alan y los componentes de Luis."
> **Alan:** "Mi aporte fue la auditoría de DEF-21, la CI con `mysql-staging`, las mediciones HTTP y de Lighthouse, 31 pruebas nuevas y la trazabilidad. Revisé el endpoint de boleta y el de retiro de Leonel."
> **Luis:** "Mi aporte fue el Dashboard sin jerga, la boleta térmica 58/80, el flujo F7 en el POS y el manual de usuario. Revisé el formato de la boleta de Leonel: folio, SKU incluso de productos borrados, y neto e IVA."
> **Rodrigo:** "Mi aporte fue el alcance de PBI-05, las notas de versión, el plan de transferencia, el protocolo de piloto y los gates. Revisé la documentación de recuperación y encontré un error: decía que no había migraciones nuevas, y sí estaba la de retiros. Se corrigió."

---

## ALAN — Diapositiva 24

### 24 · Balance final y limitaciones (~30 s)
> "En balance: el alcance PBI-01 a 05 está completo, con boleta y retiros, cero defectos abiertos, 107 pruebas con 642 aserciones, latencias bajo umbral, accesibilidad 100 y una transferencia externa aprobada. Nuestras limitaciones, dichas honestamente: es un entorno académico controlado, no hay SII ni pasarelas, el rollback de datos es limitado, el piloto en tienda real está pendiente y la rúbrica de la Semana 15 aún no la recibimos."

---

## RODRIGO — Diapositiva 25

### 25 · Cierre (~10 s)
> "Eso es GestiSoft v1.0.0. Muchas gracias; quedamos atentos a sus preguntas."

