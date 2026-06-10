<?php
// ============================================================
// EJERCICIO 4 — Arquitectura Orientada a Eventos (EDA)
// EventBus extendido: user.registered, unsubscribe, subscribeOnce
// ============================================================

class EventBus {
    private array $listeners    = []; // event => [callable, ...]
    private array $onceListeners = []; // event => [callable, ...]

    // ── Suscribir un listener permanente ─────────────────────
    public function subscribe(string $event, callable $handler): void {
        $this->listeners[$event][] = $handler;
    }

    // ── Suscribir un listener que se ejecuta SOLO UNA VEZ ────
    public function subscribeOnce(string $event, callable $handler): void {
        $this->onceListeners[$event][] = $handler;
    }

    // ── Desuscribir un listener específico ───────────────────
    public function unsubscribe(string $event, callable $handler): bool {
        if (!isset($this->listeners[$event])) {
            return false;
        }
        $before = count($this->listeners[$event]);
        // Filtramos comparando la representación de la función
        $this->listeners[$event] = array_values(
            array_filter(
                $this->listeners[$event],
                fn($h) => $h !== $handler
            )
        );
        return count($this->listeners[$event]) < $before;
    }

    // ── Publicar un evento ────────────────────────────────────
    public function publish(string $event, array $payload): void {
        echo "\n🔔 Evento publicado: '{$event}'\n";

        // Ejecutar listeners permanentes
        foreach ($this->listeners[$event] ?? [] as $handler) {
            $handler($payload);
        }

        // Ejecutar listeners "once" y luego vaciarlos
        foreach ($this->onceListeners[$event] ?? [] as $handler) {
            $handler($payload);
        }
        unset($this->onceListeners[$event]); // se eliminan tras ejecutarse
    }
}

// ── EJECUCIÓN ─────────────────────────────────────────────────
$bus = new EventBus();

// ── 1. Listeners para 'order.created' (del ejemplo base) ─────
$bus->subscribe('order.created', function(array $order) {
    echo "  💳 Pagos: procesando orden {$order['id']} por \${$order['total']}\n";
});

$bus->subscribe('order.created', function(array $order) {
    echo "  📧 Email: enviando confirmación a {$order['user_email']}\n";
});

// ── 2. Listeners para 'user.registered' (nuevos) ─────────────

// Listener 1: enviar email de bienvenida
$welcomeEmailHandler = function(array $user) {
    echo "  📧 Email: bienvenido {$user['name']} ({$user['email']})\n";
};

// Listener 2: crear perfil en la DB
$createProfileHandler = function(array $user) {
    echo "  🗄️  DB: creando perfil para usuario ID={$user['id']}\n";
};

// Listener 3: registrar en analytics
$analyticsHandler = function(array $user) {
    echo "  📊 Analytics: nuevo usuario registrado — {$user['email']}\n";
};

$bus->subscribe('user.registered', $welcomeEmailHandler);
$bus->subscribe('user.registered', $createProfileHandler);
$bus->subscribe('user.registered', $analyticsHandler);

// ── 3. subscribeOnce: banner de "primer usuario del día" ──────
$bus->subscribeOnce('user.registered', function(array $user) {
    echo "  🎉 [ONCE] Primer registro del día: ¡bienvenido {$user['name']}!\n";
});

// ── Publicaciones ─────────────────────────────────────────────
echo "=== Publicando order.created ===";
$bus->publish('order.created', [
    'id'         => 'order_abc',
    'user_email' => 'user@example.com',
    'total'      => 99.90,
]);

echo "\n=== Publicando user.registered (primera vez) ===";
$bus->publish('user.registered', [
    'id'    => 1,
    'email' => 'ana@example.com',
    'name'  => 'Ana García',
]);

echo "\n=== Publicando user.registered (segunda vez — 'once' NO debe ejecutarse) ===";
$bus->publish('user.registered', [
    'id'    => 2,
    'email' => 'luis@example.com',
    'name'  => 'Luis Martínez',
]);

// ── Probar unsubscribe ────────────────────────────────────────
echo "\n=== Desuscribiendo el handler de analytics ===\n";
$removed = $bus->unsubscribe('user.registered', $analyticsHandler);
echo $removed ? "  ✅ Handler de analytics eliminado.\n" : "  ❌ No se encontró el handler.\n";

echo "\n=== Publicando user.registered (analytics NO debe aparecer) ===";
$bus->publish('user.registered', [
    'id'    => 3,
    'email' => 'sofia@example.com',
    'name'  => 'Sofía Reyes',
]);

/*
 * REFLEXIÓN — ¿Por qué subscribeOnce es útil?
 *
 * subscribeOnce permite reaccionar a un evento exactamente una vez sin tener
 * que recordar desuscribirse manualmente. Casos de uso reales:
 *  - Mostrar un banner de bienvenida solo al primer login del día
 *  - Enviar un correo de confirmación (no queremos duplicados)
 *  - Inicializar recursos que solo deben crearse una vez por sesión
 *
 * El desacoplamiento de EDA significa que el productor (quien llama a publish)
 * no sabe cuántos listeners hay ni qué hacen. Esto hace el sistema muy extensible:
 * agregar un nuevo comportamiento ante un evento no requiere tocar el productor.
 */