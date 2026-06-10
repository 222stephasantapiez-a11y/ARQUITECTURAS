# Ejercicio 1 — Arquitectura Monolítica: Explicación

## ¿Qué hice en el código?

Partí del ejemplo base `BlogApp` y le agregué tres cosas:

**1. Método `createPost(string $title, string $body): bool`**
Inserta un nuevo post en la base de datos. Antes de insertar, aplica dos validaciones:
- El título no puede estar vacío (se usa `trim()` para ignorar espacios en blanco).
- El título debe tener menos de 100 caracteres.
Si alguna validación falla, imprime un mensaje de error y retorna `false` sin tocar la DB.

**2. Método `deletePost(int $id): bool`**
Ejecuta un `DELETE` en la tabla `posts` filtrando por `id`. Si `rowCount()` devuelve 0, significa que no existía ningún post con ese ID y se informa el error.

**3. Validación de título**
Se aplica directamente dentro del método `createPost()` con un `if` antes del `INSERT`.

---

## ¿Cómo funciona el flujo?

```
$app->createPost("Mi título", "Contenido")
    → valida título no vacío
    → valida longitud < 100
    → PDO prepare + execute INSERT
    → retorna true/false
```

---

## Respuesta a la reflexión: ¿Qué pasa si necesitas la misma validación en otro módulo?

Esta es la limitación principal del monolito. Si otro módulo necesita la misma regla ("título no vacío y < 100 chars"), tienes dos opciones malas:

**Opción 1 — Copiar el código:**
Pegas los mismos `if` en el otro módulo. Funciona, pero si mañana la regla cambia (por ejemplo, a 200 caracteres), debes buscar y cambiar en todos los lugares donde copiaste. Esto se llama **duplicación de lógica** y es una fuente de bugs.

**Opción 2 — Llamar a `createPost()` desde el otro módulo:**
El otro módulo depende de `BlogApp`. Eso genera **acoplamiento fuerte**: si cambias `BlogApp`, puedes romper el otro módulo sin darte cuenta.

**La solución real** (que aplica la arquitectura en Capas o Hexagonal) es extraer la validación a una clase de dominio independiente, por ejemplo `PostValidator`, que puede ser usada por cualquier módulo sin acoplamiento.

---

## ¿Por qué el monolito tiene estas limitaciones?

Porque mezcla en el mismo archivo/clase tres responsabilidades distintas:
- La UI (método `render`)
- La lógica de negocio (método `getPublishedPosts`, validaciones)
- El acceso a datos (método `fetchFromDb`, `createPost`, `deletePost`)

Cuando todo está junto, cualquier cambio obliga a revisar toda la clase y es difícil reutilizar partes sin arrastrar el resto.