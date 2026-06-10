<?php
// ============================================================
// EJERCICIO 7 — CQRS (Command Query Responsibility Segregation)
// CommandBus genérico con CreateProductCommand y UpdateProductCommand
// ============================================================

// ── ENTIDAD ──────────────────────────────────────────────────

class Product {
    public function __construct(
        public string $id,
        public string $name,
        public float  $price
    ) {}
}

// ── EXCEPCIONES ───────────────────────────────────────────────

class NoHandlerException   extends RuntimeException {}
class ValidationException  extends RuntimeException {}

// ── COMMAND BUS GENÉRICO ──────────────────────────────────────

class CommandBus {
    /** @var array<string, callable> */
    private array $handlers = [];

    /** Registra un handler para una clase de comando */
    public function register(string $commandClass, callable $handler): void {
        $this->handlers[$commandClass] = $handler;
    }

    /** Despacha un comando al handler correspondiente */
    public function dispatch(object $command): mixed {
        $class = get_class($command);

        if (!isset($this->handlers[$class])) {
            throw new NoHandlerException(
                "No hay handler registrado para el comando '{$class}'."
            );
        }

        return ($this->handlers[$class])($command);
    }
}

// ── COMMAND SIDE: Commands & Handlers ────────────────────────

// --- Comando: Crear producto
class CreateProductCommand {
    public function __construct(
        public readonly string $name,
        public readonly float  $price
    ) {}
}

// --- Comando: Actualizar producto (NUEVO)
class UpdateProductCommand {
    public function __construct(
        public readonly string  $id,
        public readonly ?string $name  = null,
        public readonly ?float  $price = null
    ) {}
}

// --- Simulación de Write DB (en memoria)
class WriteProductDb {
    private array $products = [];

    public function save(Product $product): void {
        $this->products[$product->id] = $product;
    }

    public function find(string $id): ?Product {
        return $this->products[$id] ?? null;
    }

    public function all(): array {
        return array_values($this->products);
    }
}

// Handler para CreateProductCommand
class CreateProductHandler {
    public function __construct(private WriteProductDb $db) {}

    public function handle(CreateProductCommand $cmd): Product {
        if (empty(trim($cmd->name))) {
            throw new ValidationException("El nombre del producto no puede estar vacío.");
        }
        if ($cmd->price <= 0) {
            throw new ValidationException("El precio debe ser mayor a 0.");
        }
        $product = new Product(uniqid('prod_'), $cmd->name, $cmd->price);
        $this->db->save($product);
        echo "  ✅ [CREATE] Producto '{$product->name}' creado con ID={$product->id}\n";
        return $product;
    }
}

// Handler para UpdateProductCommand (NUEVO)
class UpdateProductHandler {
    public function __construct(private WriteProductDb $db) {}

    public function handle(UpdateProductCommand $cmd): Product {
        $product = $this->db->find($cmd->id);
        if (!$product) {
            throw new \RuntimeException("Producto ID={$cmd->id} no encontrado.");
        }
        if ($cmd->name  !== null) $product->name  = $cmd->name;
        if ($cmd->price !== null) {
            if ($cmd->price <= 0) throw new ValidationException("El precio debe ser mayor a 0.");
            $product->price = $cmd->price;
        }
        $this->db->save($product);
        echo "  ✅ [UPDATE] Producto ID={$product->id} actualizado: '{$product->name}' → \${$product->price}\n";
        return $product;
    }
}

// ── QUERY SIDE ────────────────────────────────────────────────

class GetProductsQuery {
    public function __construct(public readonly int $limit = 20) {}
}

class GetProductsHandler {
    public function __construct(private WriteProductDb $db) {}

    // En CQRS real, leería de una Read DB optimizada (vista desnormalizada)
    public function handle(GetProductsQuery $query): array {
        $all = $this->db->all();
        return array_slice($all, 0, $query->limit);
    }
}

// ── CONFIGURACIÓN DEL BUS ─────────────────────────────────────
$db             = new WriteProductDb();
$createHandler  = new CreateProductHandler($db);
$updateHandler  = new UpdateProductHandler($db);
$queryHandler   = new GetProductsHandler($db);

$bus = new CommandBus();

// Registramos handlers usando arrow functions que llaman al método handle
$bus->register(CreateProductCommand::class, fn($cmd) => $createHandler->handle($cmd));
$bus->register(UpdateProductCommand::class, fn($cmd) => $updateHandler->handle($cmd));
$bus->register(GetProductsQuery::class,     fn($cmd) => $queryHandler->handle($cmd));

// ── EJECUCIÓN ─────────────────────────────────────────────────
echo "=== Creando productos ===\n";
$p1 = $bus->dispatch(new CreateProductCommand('Teclado Mecánico', 149.99));
$p2 = $bus->dispatch(new CreateProductCommand('Mouse Gamer', 89.50));
$bus->dispatch(new CreateProductCommand('Monitor 4K', 599.00));

echo "\n=== Actualizando productos ===\n";
$bus->dispatch(new UpdateProductCommand($p1->id, 'Teclado Mecánico RGB', 159.99));
$bus->dispatch(new UpdateProductCommand($p2->id, price: 79.99)); // solo precio

echo "\n=== Consultando productos (Query) ===\n";
$products = $bus->dispatch(new GetProductsQuery(10));
foreach ($products as $p) {
    echo "  [{$p->id}] {$p->name} — \${$p->price}\n";
}

echo "\n=== Intentando despachar comando sin handler ===\n";
try {
    $bus->dispatch(new \stdClass()); // no tiene handler registrado
} catch (NoHandlerException $e) {
    echo "  ❌ Excepción capturada: {$e->getMessage()}\n";
}

echo "\n=== Validación: precio inválido ===\n";
try {
    $bus->dispatch(new CreateProductCommand('Producto gratis', -5));
} catch (ValidationException $e) {
    echo "  ❌ Validación: {$e->getMessage()}\n";
}

/*
 * REFLEXIÓN — ¿Por qué separar Commands de Queries?
 *
 * En sistemas con alta carga, las LECTURAS son mucho más frecuentes que
 * las ESCRITURAS (ratio típico 10:1 o mayor). CQRS permite:
 *
 * 1. ESCALAR INDEPENDIENTE: más réplicas del Read DB sin tocar el Write DB.
 * 2. MODELOS OPTIMIZADOS: el Read DB puede ser una vista desnormalizada o
 *    incluso un store diferente (Redis, Elasticsearch) para consultas rápidas.
 * 3. AUDITORÍA: cada Command es un registro de intención explícita
 *    (qué se quiso hacer y cuándo), útil para Event Sourcing.
 *
 * La desventaja es la consistencia eventual: hay un breve lapso entre que
 * se escribe y que el Read DB se sincroniza.
 */