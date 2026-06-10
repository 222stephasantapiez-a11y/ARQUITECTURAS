<?php
// ============================================================
// EJERCICIO 2 — Arquitectura en Capas (N-Tier)
// Entidad Product con Repository, UseCase y Controller
// ============================================================

// ── CAPA DE DOMINIO ──────────────────────────────────────────

class Product {
    public function __construct(
        public readonly int    $id,
        public readonly string $name,
        public readonly float  $price
    ) {}
}

class NotFoundException extends RuntimeException {}
class ValidationException extends RuntimeException {}

// ── CAPA DE INFRAESTRUCTURA ──────────────────────────────────

class ProductRepository {
    // Simulamos una "base de datos" en memoria para el ejemplo
    private array $storage = [];
    private int   $nextId  = 1;

    public function findAll(): array {
        return array_values($this->storage);
    }

    public function findById(int $id): ?Product {
        return $this->storage[$id] ?? null;
    }

    public function save(Product $product): Product {
        // Si el producto no tiene ID real (id=0), asignamos uno nuevo
        if ($product->id === 0) {
            $newProduct = new Product($this->nextId++, $product->name, $product->price);
            $this->storage[$newProduct->id] = $newProduct;
            return $newProduct;
        }
        $this->storage[$product->id] = $product;
        return $product;
    }
}

// ── CAPA DE APLICACIÓN ───────────────────────────────────────

class CreateProductUseCase {
    public function __construct(private ProductRepository $repo) {}

    public function execute(string $name, float $price): Product {
        // Validación de negocio: el precio debe ser mayor a 0
        if ($price <= 0) {
            throw new ValidationException("El precio debe ser mayor a 0. Recibido: {$price}");
        }
        if (empty(trim($name))) {
            throw new ValidationException("El nombre del producto no puede estar vacío.");
        }

        $product = new Product(0, trim($name), $price); // id=0 → el repo asigna ID
        return $this->repo->save($product);
    }
}

class ListProductsUseCase {
    public function __construct(private ProductRepository $repo) {}

    public function execute(): array {
        return $this->repo->findAll();
    }
}

// ── CAPA DE PRESENTACIÓN ─────────────────────────────────────

class ProductController {
    private ProductRepository   $repo;
    private CreateProductUseCase $createUseCase;
    private ListProductsUseCase  $listUseCase;

    public function __construct() {
        $this->repo          = new ProductRepository();
        $this->createUseCase = new CreateProductUseCase($this->repo);
        $this->listUseCase   = new ListProductsUseCase($this->repo);
    }

    /** Lista todos los productos */
    public function index(): array {
        $products = $this->listUseCase->execute();
        return array_map(fn($p) => [
            'id'    => $p->id,
            'name'  => $p->name,
            'price' => $p->price,
        ], $products);
    }

    /** Crea un producto a partir de datos del request */
    public function store(array $data): array {
        try {
            $product = $this->createUseCase->execute(
                $data['name']  ?? '',
                (float)($data['price'] ?? 0)
            );
            return [
                'success' => true,
                'product' => ['id' => $product->id, 'name' => $product->name, 'price' => $product->price],
            ];
        } catch (ValidationException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}

// ── EJECUCIÓN ─────────────────────────────────────────────────
$controller = new ProductController();

echo "=== Creando productos ===\n";
$r1 = $controller->store(['name' => 'Teclado Mecánico', 'price' => 149.99]);
echo $r1['success']
    ? "✅ Creado: {$r1['product']['name']} — \${$r1['product']['price']}\n"
    : "❌ {$r1['error']}\n";

$r2 = $controller->store(['name' => 'Mouse Gamer', 'price' => 89.50]);
echo $r2['success']
    ? "✅ Creado: {$r2['product']['name']} — \${$r2['product']['price']}\n"
    : "❌ {$r2['error']}\n";

$r3 = $controller->store(['name' => 'Producto gratis', 'price' => 0]); // debe fallar
echo $r3['success']
    ? "✅ Creado: {$r3['product']['name']}\n"
    : "❌ {$r3['error']}\n";

$r4 = $controller->store(['name' => '', 'price' => 10]); // debe fallar
echo $r4['success']
    ? "✅ Creado: {$r4['product']['name']}\n"
    : "❌ {$r4['error']}\n";

echo "\n=== Listando productos ===\n";
foreach ($controller->index() as $p) {
    echo "  [{$p['id']}] {$p['name']} — \${$p['price']}\n";
}

/*
 * REFLEXIÓN — ¿Qué cambiaría si necesitas guardar en un archivo en vez de una DB?
 *
 * En la arquitectura en Capas, SOLO habría que cambiar la capa de Infraestructura.
 * El ProductRepository actual usa un array en memoria; una versión con archivo
 * podría leer/escribir un JSON:
 *
 *   class FileProductRepository {
 *       private string $file = 'products.json';
 *       public function findAll(): array { return json_decode(file_get_contents($this->file), true); }
 *       public function save(Product $p): Product { ... file_put_contents(...) ... }
 *   }
 *
 * El use case (CreateProductUseCase) y el Controller NO se tocan porque
 * dependen de la abstracción (el tipo ProductRepository), no de la implementación.
 * Esto es la ventaja clave de separar las capas.
 */