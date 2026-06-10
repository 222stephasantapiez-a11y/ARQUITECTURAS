# Ejercicio 6 — MVC: Explicación

## ¿Qué hice en el código?

Implementé un CRUD completo de tareas (`Task`) separado en los tres componentes del patrón MVC.

### Model (`TaskModel`)
Gestiona los datos. Usa un array en memoria como base de datos simulada.
- `all()` — devuelve todas las tareas.
- `find(int $id)` — busca una tarea por ID.
- `create(string $title)` — crea una nueva tarea con `done = false`.
- `update(int $id, array $data)` — actualiza título y/o estado.
- `delete(int $id)` — elimina por ID, retorna `true/false`.

El modelo no sabe nada de HTML ni de peticiones HTTP. Solo maneja datos.

### View (`TaskView`)
Se encarga de la presentación. Tiene tres métodos:
- `renderList(array $tasks)` — genera HTML con lista de tareas. Las completadas muestran **✓ en verde** y las pendientes **✗ en rojo**.
- `renderCreateForm()` — genera el HTML del formulario de creación.
- `renderMessage(bool $success, string $message)` — genera un párrafo de confirmación o error.

La vista recibe datos ya procesados del controlador. No consulta la base de datos directamente.

### Controller (`TaskController`)
Orquesta el flujo. Recibe la "petición" (en este caso como parámetros de método) y decide qué hacer:
- `index()` — pide los datos al modelo, los pasa a la vista.
- `store($data)` — **valida que el título no esté vacío** antes de llamar al modelo. Si falla, devuelve un mensaje de error sin tocar los datos.
- `update($id, $data)` — valida que si se actualiza el título, no quede vacío.
- `destroy($id)` — elimina y reporta resultado.
- `create()` — devuelve el formulario.

---

## ¿Por qué la validación está en el Controller y no en el Model?

La validación del formato (¿está vacío el título?) es responsabilidad del controlador porque es una validación de "entrada de usuario". El modelo asume que los datos que recibe ya son válidos.

Sin embargo, si hubiera una regla de negocio más profunda (por ejemplo "no pueden existir dos tareas con el mismo título"), esa sí iría en el Model, porque es una regla de datos, no de formato.

---

## Respuesta: ¿Qué es un "controlador gordo"?

Es un controlador que tiene demasiada lógica de negocio mezclada. Por ejemplo, si en el `store()` además de validar el título también calculara prioridades, enviara emails y actualizara estadísticas, todo ese código estaría en el controlador. Eso lo hace difícil de testear y mantener.

La solución es mover la lógica de negocio al Model o a una capa de servicios, y dejar el Controller solo con: recibir → validar formato → delegar → responder.

---

## Flujo completo de una petición en MVC

```
Usuario envía formulario
    ↓
Controller::store(['title' => 'Mi tarea'])
    ↓ valida que no esté vacío
    ↓ llama a Model::create('Mi tarea')
    ↓ Model retorna Task object
    ↓ Controller llama a View::renderMessage(true, '...')
    ↓
Respuesta HTML al usuario
```