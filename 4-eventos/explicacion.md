# Ejercicio 4 — Arquitectura Orientada a Eventos: Explicación

## ¿Qué hice en el código?

Tomé el `EventBus` del ejemplo base y le agregué tres funcionalidades nuevas.

### Evento `user.registered`
Definí tres listeners para este evento:
1. **`$welcomeEmailHandler`** — simula el envío de un email de bienvenida.
2. **`$createProfileHandler`** — simula la creación de un perfil en la DB.
3. **`$analyticsHandler`** — simula el registro del nuevo usuario en un sistema de analytics.

El productor solo llama a `$bus->publish('user.registered', $payload)` y los tres listeners se ejecutan automáticamente. El productor no sabe cuántos hay ni qué hacen.

### Método `unsubscribe($event, $handler)`
Permite eliminar un listener específico de un evento. Se implementa filtrando el array de listeners: se crea un nuevo array sin el handler indicado usando `array_filter` comparando con `!==`.

**Reto técnico:** en PHP, dos closures son iguales con `===` solo si son la misma variable. Por eso los listeners se guardan como variables (`$analyticsHandler`) en lugar de funciones anónimas inline, para poder pasarlos a `unsubscribe()` y que la comparación funcione.

### Método `subscribeOnce($event, $handler)`
Los listeners registrados con este método se guardan en un array separado (`$onceListeners`). Cuando se publica el evento, se ejecutan igual que los normales, pero al final se hace `unset($this->onceListeners[$event])` para que no vuelvan a ejecutarse en futuras publicaciones del mismo evento.

---

## ¿Por qué es útil `subscribeOnce`?

Hay acciones que solo deben ocurrir una vez por evento. Por ejemplo:
- Mostrar un banner de "primer registro del día"
- Enviar un correo de confirmación (no queremos duplicados si el evento se publica dos veces por algún bug)
- Inicializar datos de configuración que solo se crean la primera vez

Sin `subscribeOnce`, el desarrollador tendría que acordarse de llamar a `unsubscribe()` manualmente después de la primera ejecución, lo cual es propenso a errores.

---

## Ventaja del desacoplamiento

El productor (`$bus->publish('user.registered', ...)`) no cambió ni una sola línea aunque agregamos tres consumidores nuevos. Si mañana necesito agregar un cuarto comportamiento (por ejemplo, enviar una notificación push), solo agrego un listener nuevo. El código existente no se toca. Esto es el principio Open/Closed aplicado al flujo de eventos.