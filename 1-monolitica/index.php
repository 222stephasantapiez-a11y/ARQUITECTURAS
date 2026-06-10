<?php
// ============================================================
// EJERCICIO 1 — Arquitectura Monolítica
// Extender el monolito con createPost, deletePost y validación
// ============================================================

class BlogApp {
    private PDO $db;

    public function __construct() {
        // Simulamos la conexión (en producción usar credenciales reales)
        // $this->db = new PDO('mysql:host=localhost;dbname=blog', 'user', 'pass');
        // Para demostración usamos SQLite en memoria
        $this->db = new PDO('sqlite::memory:');
        $this->db->exec("
            CREATE TABLE posts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                body TEXT NOT NULL,
                status TEXT DEFAULT 'published'
            )
        ");
        // Datos de prueba
        $this->db->exec("INSERT INTO posts (title, body, status) VALUES
            ('Primer post', 'Contenido del primer post', 'published'),
            ('Borrador', 'Este es un borrador', 'draft'),
            ('Tercer post', 'Contenido del tercer post', 'published')
        ");
    }

    // ── UI: renderiza HTML ────────────────────────────────────
    public function render(array $posts): void {
        echo "<h1>Blog Monolítico</h1>\n";
        if (empty($posts)) {
            echo "<p>No hay posts publicados.</p>\n";
            return;
        }
        foreach ($posts as $post) {
            echo "<h2>[ID: {$post['id']}] {$post['title']}</h2>\n";
            echo "<p>{$post['body']}</p>\n";
        }
    }

    // ── Lógica de negocio ─────────────────────────────────────
    public function getPublishedPosts(): array {
        $posts = $this->fetchFromDb();
        return array_filter($posts, fn($p) => $p['status'] === 'published');
    }

    // ── NUEVO: Crear post con validación ─────────────────────
    public function createPost(string $title, string $body): bool {
        // Validación: título no vacío y menos de 100 caracteres
        if (empty(trim($title))) {
            echo "❌ Error: El título no puede estar vacío.\n";
            return false;
        }
        if (strlen($title) >= 100) {
            echo "❌ Error: El título debe tener menos de 100 caracteres (tiene " . strlen($title) . ").\n";
            return false;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO posts (title, body, status) VALUES (:title, :body, 'published')"
        );
        $stmt->execute([':title' => $title, ':body' => $body]);
        echo "✅ Post '{$title}' creado correctamente.\n";
        return true;
    }

    // ── NUEVO: Eliminar post por ID ───────────────────────────
    public function deletePost(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM posts WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if ($stmt->rowCount() === 0) {
            echo "❌ Error: No se encontró el post con ID {$id}.\n";
            return false;
        }
        echo "✅ Post con ID {$id} eliminado correctamente.\n";
        return true;
    }

    // ── Acceso a datos ────────────────────────────────────────
    private function fetchFromDb(): array {
        return $this->db->query('SELECT * FROM posts')->fetchAll(PDO::FETCH_ASSOC);
    }
}

// ── EJECUCIÓN ─────────────────────────────────────────────────
$app = new BlogApp();

echo "=== Posts publicados inicialmente ===\n";
$app->render($app->getPublishedPosts());

echo "\n=== Creando posts ===\n";
$app->createPost('Nuevo Post Válido', 'Contenido del nuevo post.');
$app->createPost('', 'Sin título — debe fallar.');
$app->createPost(str_repeat('A', 101), 'Título muy largo — debe fallar.');

echo "\n=== Posts después de crear ===\n";
$app->render($app->getPublishedPosts());

echo "\n=== Eliminando posts ===\n";
$app->deletePost(1);
$app->deletePost(99); // ID inexistente

echo "\n=== Posts finales ===\n";
$app->render($app->getPublishedPosts());

/*
 * REFLEXIÓN — ¿Qué pasa si necesitas la misma validación en otro módulo?
 *
 * En la arquitectura monolítica, la validación (título no vacío, < 100 chars)
 * está HARDCODEADA dentro del método createPost(). Si otro módulo —por ejemplo
 * un importador de posts desde CSV— necesita la misma regla, tienes dos opciones:
 *
 *  1. COPIAR el código → duplicación, riesgo de que las reglas diverjan.
 *  2. LLAMAR a createPost() desde el otro módulo → acoplamiento fuerte.
 *
 * Esto es una de las limitaciones del monolito: la lógica de negocio mezclada
 * con el acceso a datos hace difícil reutilizarla limpiamente.
 * La arquitectura en Capas o Hexagonal resuelve esto extrayendo las reglas
 * al dominio, donde cualquier módulo puede usarlas sin duplicar código.
 */