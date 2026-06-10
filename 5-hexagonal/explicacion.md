# Ejercicio 5 — Arquitectura Hexagonal: Explicación

## ¿Qué hice en el código?

Implementé el patrón Ports & Adapters para el sistema de notificaciones.

### El Puerto (`NotificationPort`)
Es una interfaz PHP con un solo método:
```php
interface NotificationPort {
    public function send(string $to, string $message): void;
}
```
Esto es el "contrato" que el dominio exige. El dominio no sabe nada de emails, SMS ni nada concreto. Solo sabe que existe algo que puede `send()`.

### Adaptador 1: `EmailNotification`
Implementa el puerto simulando un envío de correo con `echo`. En producción conectaría con SendGrid o SMTP.

### Adaptador 2: `SmsNotification`
Implementa el puerto simulando un envío de SMS. Incluye lógica adicional específica del canal: trunca el mensaje a 160 caracteres (límite real de un SMS).

### Adaptador 3: `NullNotification`
No hace nada externamente (sin `echo`, sin llamadas externas). Pero guarda internamente un log de lo que "se habría enviado" en el array `$sent`. Esto permite que un test verifique que el use case llamó a `send()` sin necesitar un servidor de correo real.

### El Use Case: `SendWelcomeUseCase`
Solo conoce `NotificationPort`. No sabe si es email, SMS o nada. Recibe la implementación concreta mediante **inyección de dependencias** en el constructor.

---

## ¿Qué ventaja tiene el adaptador Null en tests?

En un test unitario normal, si el código envía emails, el test necesitaría un servidor SMTP configurado para verificar que el envío ocurrió. Con `NullNotification`:

```php
$null = new NullNotification();
(new SendWelcomeUseCase($null))->execute($user);

// Verifico sin infraestructura real:
assert(count($null->sent) === 1);
assert($null->sent[0]['to'] === 'ana@example.com');
```

El test corre en milisegundos y sin ninguna dependencia externa.

---

## ¿Qué pasaría si quisiera agregar WhatsApp?

Solo crearía un nuevo adaptador:
```php
class WhatsAppNotification implements NotificationPort {
    public function send(string $to, string $message): void {
        // llamada a la API de WhatsApp Business
    }
}
```

El `SendWelcomeUseCase` y el `NotificationPort` no se tocan. Esto es la arquitectura hexagonal en acción: el dominio (el hexágono del centro) permanece estable mientras los adaptadores cambian alrededor de él.

---

## Diferencia con la arquitectura en Capas

En Capas, la dependencia fluye hacia abajo (Presentación → Aplicación → Infraestructura). En Hexagonal, el dominio está en el centro y tanto los "drivers" (quien llama al dominio) como los "driven" (a quien llama el dominio) son adaptadores externos. El dominio nunca depende de nadie.