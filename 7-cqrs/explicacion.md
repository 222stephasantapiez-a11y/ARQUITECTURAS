# Ejercicio 7 — CQRS: Explicación

## ¿Qué hice en el código?

Implementé un `CommandBus` genérico y agregué `UpdateProductCommand` como segundo comando, además del `CreateProductCommand` del ejemplo base.

### El CommandBus
Es el corazón del patrón. Funciona como un mapa de `clase de comando → handler`:

```php
$bus->register(CreateProductCommand::class, fn($cmd) => $handler->handle($cmd));
$bus->register(UpdateProductCommand::class, fn($cmd) => $handler->handle($cmd));
```

Cuando se llama a `dispatch($command)`, el bus:
1. Obtiene la clase del objeto con `get_class($command)`.
2. Busca en el mapa si hay un handler registrado.
3. Si no hay, lanza `NoHandlerException` (para no fallar silenciosamente).
4. Si hay, ejecuta el handler y retorna el resultado.

### CreateProductCommand
Encapsula la intención de **crear** un producto. Lleva los datos necesarios: `name` y `price`. Su handler valida y persiste en el Write DB.

### UpdateProductCommand (nuevo)
Encapsula la intención de **actualizar** un producto. Lleva el `id` obligatorio y `name`/`price` opcionales (nullable). Su handler:
1. Busca el producto por ID.
2. Si no existe, lanza una excepción.
3. Actualiza solo los campos que vengan con valor (no null).

### GetProductsQuery
Es una Query, no un Command. No modifica datos. Solo lee del Read DB (en este ejemplo, del mismo array en memoria, pero en producción sería una vista o réplica separada).

---

## ¿Por qué Commands y Queries en clases separadas?

Cada clase representa una **intención explícita**. Si mañana hay un bug y se creó un producto con precio negativo, puedo buscar en el log todos los `CreateProductCommand` con `price < 0` y saber exactamente cuándo y qué se intentó hacer.

Con un CRUD tradicional (`update($id, $data)`), un solo método maneja cualquier cambio y es difícil distinguir las intenciones.

---

## Respuesta: ¿Qué es la consistencia eventual en CQRS?

En CQRS con base de datos separada para lectura y escritura:
1. Se ejecuta un `CreateProductCommand` → se guarda en el Write DB.
2. Un proceso de sincronización (puede ser asíncrono) copia el dato al Read DB.
3. Durante ese breve período, si alguien hace una Query, puede no ver el producto recién creado.

Esto se llama **consistencia eventual**: los datos eventualmente estarán sincronizados, pero no necesariamente de forma instantánea. Es un trade-off aceptable cuando la separación de cargas (escalar lecturas independientemente) es más importante que la consistencia inmediata.

---

## Ventaja del CommandBus para agregar nuevas operaciones

Para agregar `DeleteProductCommand` en el futuro, solo necesito:
1. Crear la clase `DeleteProductCommand` con `id`.
2. Crear `DeleteProductHandler` con su método `handle()`.
3. Registrar en el bus: `$bus->register(DeleteProductCommand::class, ...)`.

No se toca ningún código existente. Eso es el principio Open/Closed: abierto para extensión, cerrado para modificación.