<?php
// ============================================================
// EJERCICIO 5 — Arquitectura Hexagonal (Ports & Adapters)
// Puerto NotificationPort con adaptadores Email, SMS y Null
// ============================================================

// ── DOMINIO: entidad User ────────────────────────────────────
class User {
    public function __construct(
        public readonly int    $id,
        public readonly string $email,
        public readonly string $name
    ) {}
}

// ── PUERTO (interfaz — el dominio no sabe cómo se envía) ─────
interface NotificationPort {
    public function send(string $to, string $message): void;
}

// ── ADAPTADOR 1: Email ────────────────────────────────────────
class EmailNotification implements NotificationPort {
    public function send(string $to, string $message): void {
        echo "  📧 [EMAIL] Para: {$to}\n";
        echo "     Mensaje: {$message}\n";
    }
}

// ── ADAPTADOR 2: SMS ─────────────────────────────────────────
class SmsNotification implements NotificationPort {
    public function send(string $to, string $message): void {
        // Los SMS suelen tener límite de caracteres
        $truncated = strlen($message) > 160
            ? substr($message, 0, 157) . '...'
            : $message;
        echo "  📱 [SMS] Para: {$to}\n";
        echo "     Mensaje: {$truncated}\n";
    }
}

// ── ADAPTADOR 3: Null (para tests — no hace nada) ────────────
class NullNotification implements NotificationPort {
    public array $sent = []; // permite verificar en tests sin efectos reales

    public function send(string $to, string $message): void {
        $this->sent[] = ['to' => $to, 'message' => $message];
        // Silencio intencional — no imprime nada
    }
}

// ── USE CASE del dominio — solo conoce el PUERTO ─────────────
class SendWelcomeUseCase {
    public function __construct(private NotificationPort $notifier) {}

    public function execute(User $user): void {
        $message = "¡Hola {$user->name}! Bienvenido/a a nuestra plataforma. "
                 . "Tu cuenta ha sido creada con el correo {$user->email}.";

        $this->notifier->send($user->email, $message);
    }
}

// ── EJECUCIÓN ─────────────────────────────────────────────────
$user = new User(1, 'ana@example.com', 'Ana García');

echo "=== Usando adaptador EMAIL ===\n";
$emailNotifier = new EmailNotification();
(new SendWelcomeUseCase($emailNotifier))->execute($user);

echo "\n=== Usando adaptador SMS ===\n";
$smsNotifier = new SmsNotification();
(new SendWelcomeUseCase($smsNotifier))->execute($user);

echo "\n=== Usando adaptador NULL (para tests) ===\n";
$nullNotifier = new NullNotification();
(new SendWelcomeUseCase($nullNotifier))->execute($user);

// Verificamos sin que se haya impreso nada
$count = count($nullNotifier->sent);
echo "  🔍 Test: se registraron {$count} notificación(es) sin efectos reales.\n";
echo "  ✅ Test pasado: " . ($count === 1 ? "CORRECTO" : "FALLÓ") . "\n";

echo "\n=== El mismo use case, tres adaptadores distintos ===\n";
echo "SendWelcomeUseCase no fue modificado en ningún caso.\n";
echo "Solo se cambió qué implementación de NotificationPort se inyectó.\n";

/*
 * REFLEXIÓN — Ventaja clave de Hexagonal
 *
 * El dominio (SendWelcomeUseCase) no sabe si se envía un email, SMS o nada.
 * Solo conoce la interfaz NotificationPort::send($to, $message).
 *
 * Esto permite:
 *  - TESTS SIN INFRAESTRUCTURA: usar NullNotification no requiere servidor SMTP.
 *  - INTERCAMBIO EN PRODUCCIÓN: cambiar de SendGrid a Twilio sin tocar el use case.
 *  - MÚLTIPLES CANALES: crear MultiChannelNotification que envíe email + SMS.
 *
 * Si el día de mañana se necesita notificar por WhatsApp, solo se crea
 *   class WhatsAppNotification implements NotificationPort { ... }
 * y se inyecta. El dominio sigue intacto.
 */