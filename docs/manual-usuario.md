# Manual de Usuario — GestiSoft (`v1.0.0-rc1`)

Guía práctica para **Administradores (Dueños de Local)** y **Cajeros de Mostrador**. Todas las pantallas descritas corresponden exactamente a la versión `v1.0.0-rc1`.

---

## 1. Acceso al Sistema y Perfiles de Rol
1. Ingrese a `/login` con su correo electrónico y contraseña.
2. **Administrador:** Accede al menú superior completo: **Dashboard**, **Inventario**, **Usuarios**, **Cajas** y **Punto de Venta**.
3. **Cajero:** Al iniciar sesión es redirigido automáticamente a **Punto de Venta (`/pos`)**. Si intenta ingresar a `/inventory`, `/users` o `/cajas`, el sistema responde `HTTP 403` (Acceso Denegado); si intenta visitar `/dashboard`, es redirigido de regreso a `/pos`.

---

## 2. Operación de Mostrador: Punto de Venta (`Punto de Venta` / `/pos`)

### 2.1 Apertura de Turno de Caja (Obligatorio)
* Mientras no exista un turno abierto, el buscador de productos aparece bloqueado.
* Presione **`F2`** o haga clic en **Abrir Turno de Caja** / **Iniciar Turno de Caja (F2)**.
* Ingrese el **monto inicial** de efectivo físico en gaveta (por ejemplo, `30000`) y confirme.

### 2.2 Venta Rápida 100% por Teclado
| Atajo | Acción |
| :---: | :--- |
| **`F2`** | Abrir modal de Apertura de Turno de Caja (cuando la caja está cerrada). |
| **`F4`** | Enfocar inmediatamente el buscador de SKU o nombre del producto. |
| **`Enter`** | Agregar producto por SKU exacto o confirmar selección del listado. |
| **`F6`** | Abrir vista previa e impresión de la **Última Boleta Térmica** emitida en el turno activo. |
| **`F7`** | Abrir modal **Retiro Parcial de Efectivo** con motivo obligatorio cuando el turno está abierto (exige credenciales de Administrador si opera un cajero). |
| **`F8`** | Abrir modal **Cobrar e Imprimir Ticket** (con productos en el carro). |
| **`F9`** | Abrir modal **Cerrar Caja / Arqueo** ciego (cuando el turno está abierto). |
| **`Esc`** | Cerrar el modal o menú desplegable activo sin perder el foco. |

* **Medios de Pago Admitidos:** `Efectivo` (ingresar monto recibido para cálculo exacto de vuelto en servidor), `Débito`, `Crédito` y `Transferencia`.
* **Validación de Stock:** El sistema impide agregar o cobrar unidades por encima del stock disponible.

### 2.3 Boleta Térmica de Venta (`58 mm` / `80 mm`) y Reimpresión (`F6`)
1. Al confirmar el cobro en **`F8`**, se abre automáticamente el comprobante de venta térmico en formato **`80 mm`** o **`58 mm`** (el ancho seleccionado y la preferencia *Mostrar al cobrar* quedan guardados por equipo).
2. Desde el comprobante puede presionar **`Enter`** o **`P`** para enviarlo a impresora térmica / PDF vía diálogo del sistema, o **`Esc`** para continuar vendiendo.
3. Si necesita reimprimir el último comprobante entregado al cliente en el turno abierto, presione **`F6`** o el botón **Última Boleta (F6)**. *Por política de arqueo ciego, el cajero solo accede al último ticket de su turno; los administradores pueden reimprimir cualquier boleta histórica desde **Cajas** → **Ver Boletas** → **Imprimir Boleta**.*

### 2.4 Retiros Parciales de Efectivo (`F7` o desde `/cajas` — Autorización de Administrador)
1. Siempre debe existir un **turno de caja abierto**.
2. **En el POS (`F7`):** presione **`F7`** o haga clic en **Retiro Efectivo (F7)**, ingrese el **monto retirado** (CLP) y el **motivo obligatorio** (ej. *Pago proveedor menor*, *Retiro a caja fuerte*).
   * Si la sesión abierta es de un **Administrador**, se registra directamente.
   * Si la sesión abierta es de un **Cajero**, el modal solicita en ese instante el **Correo y Contraseña de un Administrador del mismo comercio** para autorizar la salida sin cerrar el turno ni perder el carrito. La auditoría deja registrado al Administrador como responsable.
3. **Desde Cajas (`/cajas`):** el Administrador también puede retirar en todo momento desde la fila de cualquier turno abierto (**Retirar** / **Registrar Retiro de Gaveta**). El sistema impide retirar sin fondos suficientes sin revelar el saldo esperado al cajero (`ADR-04`).

### 2.5 Cierre de Caja mediante Arqueo Ciego (`F9`)
1. Presione **`F9`** o haga clic en **Cerrar Caja / Arqueo**.
2. Cuente el dinero físico en gaveta e ingrese el total en **Efectivo Físico Declarado**. *Por seguridad (`ADR-04`), el sistema no muestra el saldo teórico antes de confirmar el cierre; los retiros parciales registrados ya se descuentan automáticamente del efectivo esperado.*
3. Opcionalmente agregue observaciones y confirme el cierre.
4. En pantalla aparecerá el resumen oficial de cierre (cuadrado, faltante o sobrante), desglosando fondo inicial, ventas en efectivo y retiros parciales.

---

## 3. Guía del Dashboard Estadístico para Dueños (`Dashboard` / `/dashboard`)

El panel está diseñado para responder en segundos **cómo va el negocio y en qué inventario conviene invertir**:

### 3.1 Filtros de Periodo
Use los botones superiores del banner azul: **Últimos 7 días**, **Este Mes**, **Últimos 30 días**, **Últimos 90 días** o **Fechas Específicas** (seleccione `Fecha de Inicio` y `Fecha de Término` y presione **Aplicar Rango**).

### 3.2 ¿Qué significa y para qué sirve cada herramienta del Dashboard?
1. **4 Tarjetas KPI Superiores:**
   * **Ingresos del Periodo:** Total facturado (con detalle de Neto + IVA 19%) y porcentaje de variación respecto al periodo anterior equivalente.
   * **Últimos 7 Días:** Pulso semanal permanente comparado contra los 7 días previos.
   * **Ticket Promedio:** Cuánto gasta en promedio cada cliente por boleta y cuántos artículos lleva.
   * **Stock y Salud de Cajas:** Suma de productos agotados o con stock bajo (`<= 5`), junto al porcentaje de turnos cerrados sin descuadres.
2. **Evolución de Ventas Diarias y Tendencia:**
   * *¿Para qué sirve?* Las barras muestran las ventas de cada día; la **línea naranja (Promedio 7 días)** suaviza los altos y bajos para mostrar claramente si el negocio está creciendo o bajando.
3. **Mix de Medios de Pago:**
   * *¿Para qué sirve?* Indica qué porcentaje entra en efectivo físico en gaveta y cuánto entra directo al banco (Débito, Crédito, Transferencia).
4. **Top 5 Productos Más Vendidos:**
   * *¿Para qué sirve?* Cambia entre **Por Unidades** (lo que más rotación tiene) y **Por Ingresos ($)** (lo que más dinero deja) para decidir qué mercadería destacar o reponer primero.
5. **Combos que se Venden Juntos (Análisis de Canasta):**
   * *¿Para qué sirve?* Muestra los pares de productos que los clientes llevan juntos en la misma boleta (ej. *Completo Italiano + Bebida*) para crear promociones o exhibirlos juntos.
6. **Inteligencia de Inventario (Análisis ABC Pareto + Autonomía y Reposición 15 Días):**
   * **Clase A (Vitales ~80% de ingresos):** El motor del local; **invierta aquí primero** y evite quiebres de stock.
   * **Clase B (Complementarios ~15%):** Reposición regular.
   * **Clase C (Capital Estancado):** Muestra el dinero detenido en bodega con 0 ventas en 30 días; ideal para hacer liquidaciones o combos.
   * **Autonomía y Sugerido (15d):** Calcula cuántos días durará el stock actual al ritmo de venta de los últimos 30 días y cuántas unidades conviene pedir para cubrir 15 días. Incluye el botón **Ajustar** para ir directo al producto.
7. **Horarios Punta y Rendimiento por Día de la Semana:**
   * *¿Para qué sirve?* Muestra a qué hora del día y qué días de la semana hay mayor demanda para reforzar personal, preparar mercadería o planificar compras a proveedores.

### 3.3 Estado Vacío (`No hay datos suficientes`)
En comercios recién creados o periodos sin ventas, el sistema oculta todos los gráficos y muestra el mensaje **"No hay datos suficientes"** junto a un acceso directo al **Punto de Venta (POS)** para evitar conclusiones engañosas.

---

## 4. Inventario, Usuarios y Auditoría de Cajas (Solo Administrador)
* **Inventario (`/inventory`):** Crear SKU (nombre, precio en CLP, stock inicial >= 0). Al modificar manualmente el stock en **Editar**, es **obligatorio indicar el motivo** para el registro inmutable del Kardex (`movimiento_stocks`). Al eliminar un producto se aplica *Soft Delete* conservando su historial.
* **Usuarios (`/users`):** Permite crear cuentas para cajeros (por seguridad `ADR-06`, el sistema asigna siempre el rol `cajero`) o desvincular empleados sin borrar su historial (no permite auto-eliminarse).
* **Cajas (`/cajas`):** Muestra el historial de turnos (por defecto **Este Mes**, con selector **Histórico Completo**), filtros por fecha/estado/cajero, total de **Retiros Parciales**, detalle boleta por boleta con botón **Imprimir Boleta** térmica (`58 mm` / `80 mm`) junto a la lista de retiros (**Ver Boletas**) y **Acta de Arqueo imprimible** con el registro de retiros del turno.

---

## 5. Errores Frecuentes y Solución Rápida
* **"Debe abrir un turno de caja antes de registrar ventas":** Presione `F2` e ingrese el fondo inicial de efectivo.
* **"Stock insuficiente para el producto":** Revise la disponibilidad real en `/inventory`; el POS bloquea ventas sin stock.
* **"La fecha de término debe ser igual o posterior a la fecha de inicio":** En el filtro personalizado del Dashboard, corrija las fechas para que `Fecha de Término >= Fecha de Inicio`.
* **"403 Forbidden":** El usuario actual tiene rol `cajero` e intentó acceder a un módulo exclusivo de `admin`.
