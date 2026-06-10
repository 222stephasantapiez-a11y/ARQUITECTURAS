<?php
// ============================================================
// EJERCICIO 6 — MVC (Model · View · Controller)
// CRUD completo de tareas con validación y vistas separadas
// ============================================================

// ── MODEL ────────────────────────────────────────────────────

class Task {
    public function __construct(
        public int    $id,
        public string $title,
        public bool   $done = false
    ) {}
}

class TaskModel {
    private array $tasks  = [];
    private int   $nextId = 1;

    public function all(): array {
        return array_values($this->tasks);
    }

    public function find(int $id): ?Task {
        return $this->tasks[$id] ?? null;
    }

    public function create(string $title): Task {
        $task = new Task($this->nextId++, $title, false);
        $this->tasks[$task->id] = $task;
        return $task;
    }

    public function update(int $id, array $data): ?Task {
        if (!isset($this->tasks[$id])) return null;
        if (isset($data['title'])) $this->tasks[$id]->title = $data['title'];
        if (isset($data['done']))  $this->tasks[$id]->done  = (bool)$data['done'];
        return $this->tasks[$id];
    }

    public function delete(int $id): bool {
        if (!isset($this->tasks[$id])) return false;
        unset($this->tasks[$id]);
        return true;
    }
}

// ── VIEW ─────────────────────────────────────────────────────

class TaskView {
    /** Lista todas las tareas con ✓ / ✗ */
    public function renderList(array $tasks): string {
        if (empty($tasks)) {
            return "<p>No hay tareas registradas.</p>\n";
        }
        $html = "<h2>Lista de Tareas</h2>\n<ul>\n";
        foreach ($tasks as $task) {
            $status = $task->done ? '✓' : '✗';
            $style  = $task->done ? 'style="color:green"' : 'style="color:red"';
            $html  .= "  <li {$style}>[{$status}] [{$task->id}] {$task->title}</li>\n";
        }
        return $html . "</ul>\n";
    }

    /** Formulario de creación de nueva tarea */
    public function renderCreateForm(): string {
        return <<<HTML
        <h2>Nueva Tarea</h2>
        <form method="POST" action="/tasks">
            <label>Título:
                <input type="text" name="title" placeholder="Escribe la tarea..." required>
            </label>
            <button type="submit">Crear tarea</button>
        </form>
        HTML;
    }

    /** Mensaje de resultado de una operación */
    public function renderMessage(bool $success, string $message): string {
        $icon = $success ? '✅' : '❌';
        return "<p>{$icon} {$message}</p>\n";
    }
}

// ── CONTROLLER ───────────────────────────────────────────────

class TaskController {
    private TaskModel $model;
    private TaskView  $view;

    public function __construct() {
        $this->model = new TaskModel();
        $this->view  = new TaskView();
    }

    /** GET /tasks — lista todas las tareas */
    public function index(): string {
        $tasks = $this->model->all();
        return $this->view->renderList($tasks);
    }

    /** POST /tasks — crea una nueva tarea */
    public function store(array $data): string {
        // Validación en el controlador antes de llamar al modelo
        $title = trim($data['title'] ?? '');
        if (empty($title)) {
            return $this->view->renderMessage(false, 'El título no puede estar vacío.');
        }
        $task = $this->model->create($title);
        return $this->view->renderMessage(true, "Tarea #{$task->id} '{$task->title}' creada.");
    }

    /** PUT /tasks/{id} — actualiza una tarea */
    public function update(int $id, array $data): string {
        if (isset($data['title']) && empty(trim($data['title']))) {
            return $this->view->renderMessage(false, 'El título no puede estar vacío.');
        }
        $task = $this->model->update($id, $data);
        if (!$task) {
            return $this->view->renderMessage(false, "Tarea #{$id} no encontrada.");
        }
        $status = $task->done ? 'completada' : 'pendiente';
        return $this->view->renderMessage(true, "Tarea #{$id} actualizada — estado: {$status}.");
    }

    /** DELETE /tasks/{id} — elimina una tarea */
    public function destroy(int $id): string {
        $deleted = $this->model->delete($id);
        return $deleted
            ? $this->view->renderMessage(true,  "Tarea #{$id} eliminada.")
            : $this->view->renderMessage(false, "Tarea #{$id} no encontrada.");
    }

    /** GET /tasks/create — muestra el formulario */
    public function create(): string {
        return $this->view->renderCreateForm();
    }
}

// ── EJECUCIÓN ─────────────────────────────────────────────────
$ctrl = new TaskController();

echo "=== Formulario de creación ===\n";
echo $ctrl->create();

echo "\n=== Creando tareas ===\n";
echo $ctrl->store(['title' => 'Estudiar arquitectura de software']);
echo $ctrl->store(['title' => 'Hacer ejercicio']);
echo $ctrl->store(['title' => 'Leer documentación de PHP']);
echo $ctrl->store(['title' => '']); // debe fallar

echo "\n=== Lista de tareas ===\n";
echo $ctrl->index();

echo "\n=== Completando tarea #1 y editando #2 ===\n";
echo $ctrl->update(1, ['done' => true]);
echo $ctrl->update(2, ['title' => 'Correr 5km', 'done' => true]);

echo "\n=== Intentando actualizar con título vacío ===\n";
echo $ctrl->update(3, ['title' => '  ']);

echo "\n=== Lista actualizada ===\n";
echo $ctrl->index();

echo "\n=== Eliminando tarea #2 ===\n";
echo $ctrl->destroy(2);
echo $ctrl->destroy(99); // ID inexistente

echo "\n=== Lista final ===\n";
echo $ctrl->index();

/*
 * REFLEXIÓN — Controladores gordos
 *
 * Una desventaja del MVC es que los controladores tienden a crecer con lógica
 * de negocio. En este ejemplo la validación está en el controlador, pero si
 * las reglas son complejas deberían moverse al modelo (o a una capa de servicio).
 * El controlador debe solo: recibir, validar formato, delegar y devolver.
 */