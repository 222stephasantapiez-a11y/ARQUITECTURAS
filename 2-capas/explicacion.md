# Ejercicio 2 — Arquitectura en Capas: Explicación

## ¿Qué hice en el código?

Implementé cuatro capas para gestionar Productos, siguiendo el mismo patrón del ejemplo de Usuarios.

### Capa de Dominio
`class Product` — entidad con tres campos: `id`, `name`, `price`.
No depende de ninguna otra clase ni librería externa. Es puro PHP.

### Capa de Infraestructura
`class ProductRepository` — simula una base de datos con un array en memoria.
- `findAll()` devuelve todos los productos.
- `save(Product $product)` guarda o actualiza. Si el id es 0, asigna un ID nuevo (simula AUTO_INCREMENT).

### Capa de Aplicación
`class CreateProductUseCase` — contiene la **lógica de negocio**:
- Valida que el nombre no esté vacío.
- Valida que el precio sea mayor a 0.
- Si pasa las validaciones, crea el producto y lo guarda mediante el repositorio.

`class ListProductsUseCase` — delega directamente al repositorio para obtener todos los productos.

### Capa de Presentación
`class ProductController` — recibe datos "del request" (un array), llama al use case correspondiente y devuelve un array con `success` y el resultado o el error.

---

## ¿Cómo se comunican las capas?

```
ProductController (Presentación)
    ↓ llama a
CreateProductUseCase (Aplicación)
    ↓ usa
ProductRepository (Infraestructura)
    ↓ trabaja con
Product (Dominio)
```

Cada capa solo conoce a la capa inmediatamente inferior. El Controller no sabe nada de PDO ni de SQL.

---

## Respuesta: ¿Qué cambiaría si necesitas guardar en un archivo en vez de una DB?

**Solo cambiaría la capa de Infraestructura.** Crearía una nueva clase, por ejemplo `FileProductRepository`, que lea y escriba un archivo JSON:

```php
class FileProductRepository {
    private string $file = 'products.json';

    public function findAll(): array {
        $data = json_decode(file_get_contents($this->file), true);
        return array_map(fn($r) => new Product($r['id'], $r['name'], $r['price']), $data);
    }

    public function save(Product $product): Product {
        $all   = $this->findAll();
        $all[] = $product;
        file_put_contents($this->file, json_encode($all));
        return $product;
    }
}
```

Y luego en el controller cambiaría:
```php
// Antes:
$this->repo = new ProductRepository();   // memoria

// Después:
$this->repo = new FileProductRepository(); // archivo
```

El `CreateProductUseCase` **no se toca** porque recibe el repositorio como dependencia inyectada. Esto es la ventaja clave: el use case no sabe ni le importa si los datos van a MySQL, un archivo JSON o una API remota.