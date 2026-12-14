# Protocolo de Piloto en Terreno con Comercios Reales (`H-01` y `H-03`)

**Producto:** GestiSoft (`v1.0.0`)  
**Objetivo:** Instrumento estructurado para ejecutar la validación empírica pendiente en terreno (`RSK-17`) con dueños y operadores reales de PYMEs minoristas durante Semana 17 o la etapa de transferencia comercial, sin simular ni fabricar métricas humanas.

> **Declaración de honestidad técnica:** Las sesiones observadas con comerciantes reales todavía **no han sido ejecutadas** en terreno. Hasta hoy, `H-01` cuenta con validación de laboratorio mediante *role-playing* ([`investigacion/validacion-h01.md`](validacion-h01.md)) y `H-03` con medición automatizada en servidor más estimación KLM ([`investigacion/ensayos-h03.md`](ensayos-h03.md)). Este protocolo deja el instrumento listo para registrar mediciones reales con cronómetro y rúbrica.

---

## 1. Validación Empírica de `H-01` (Confianza de Delegación al Cajero)

### Procedimiento de Sesión Presencial (15–20 minutos por comercio)
1. El dueño inicia sesión como Administrador en un comercio demo o piloto y verifica catálogo e inventario (`/inventory`) y Dashboard (`/dashboard`).
2. Se entrega al operador (cajero) una cuenta `cajero` sin explicarle qué botones están ocultos, y se le pide intentar:
   * Abrir turno con fondo inicial (`F2`), registrar 3 ventas rápidas (`F4`, `Enter`, `F8`), registrar un retiro parcial (`F7`, verificando que exige credenciales de Administrador mediante *Manager Override*) y cerrar caja a ciegas (`F9`).
   * Intentar acceder manualmente por URL a `/inventory`, `/users`, `/cajas` y `/dashboard`.
3. El dueño observa el bloqueo (`HTTP 403` / redirección a `/pos`), el ocultamiento del saldo teórico en arqueo ciego y la auditoría posterior en `/cajas` con Acta imprimible.

### Rúbrica de Percepción del Dueño (Completar en Terreno — Escala 1 a 5)

| Dimensión Evaluada | Pregunta al Comerciante | Puntaje (1–5) | Observación Literal |
| :--- | :--- | :---: | :--- |
| **Protección de Precios** | ¿Confía en que el cajero no puede alterar precios ni descuentos en mostrador? | `[ ]` | `[Pendiente]` |
| **Protección de Inventario** | ¿Se siente tranquilo delegando la caja sin que el cajero edite stock ni usuarios? | `[ ]` | `[Pendiente]` |
| **Transparencia de Arqueo** | ¿Considera útil que el cajero cuente el dinero sin ver el saldo del sistema (`F9`)? | `[ ]` | `[Pendiente]` |
| **Control de Retiros** | ¿El registro obligatorio de motivo en retiros (`F7`) le da trazabilidad suficiente? | `[ ]` | `[Pendiente]` |
| **Decisión de Delegación** | ¿Dejaría a un empleado nuevo operando solo la caja con GestiSoft? (Umbral $\ge 4/5$) | `[ ]` | `[Pendiente]` |

---

## 2. Validación Empírica de `H-03` (Tiempos Reales con Cronómetro en Mostrador)

Medir con cronómetro humano **3 ensayos por tarea** sobre un operador sin experiencia previa en el código, comparando contra el umbral comprometido ($\le 60\text{ s}$):

| Tarea en Mostrador | Atajos / Pasos Observados | Ensayo 1 (s) | Ensayo 2 (s) | Ensayo 3 (s) | Promedio (s) | Umbral | Estado |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **Apertura de turno** | `F2` → ingresar monto → `Enter` | `[ ]` | `[ ]` | `[ ]` | `[ ]` | $\le 60\text{ s}$ | **Pendiente terreno** |
| **Venta rápida de 3 ítems** | `F4` → SKU/nombre → `F8` → cobro | `[ ]` | `[ ]` | `[ ]` | `[ ]` | $\le 60\text{ s}$ | **Pendiente terreno** |
| **Retiro parcial de efectivo** | `F7` → monto + motivo (+ autorización Admin si es cajero) → `Enter` | `[ ]` | `[ ]` | `[ ]` | `[ ]` | $\le 60\text{ s}$ | **Pendiente terreno** |
| **Cierre con arqueo ciego** | `F9` → monto contado → `Enter` | `[ ]` | `[ ]` | `[ ]` | `[ ]` | $\le 60\text{ s}$ | **Pendiente terreno** |

---

## 3. Registro de Participantes (Anonimizado)
* **Comercio #1:** `[Nombre de rubro / fecha / evaluador]`
* **Comercio #2:** `[Nombre de rubro / fecha / evaluador]`
* **Comercio #3:** `[Nombre de rubro / fecha / evaluador]`
