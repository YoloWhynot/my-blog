<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'blog');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

if (!function_exists('blog_strtolower')) {
    function blog_strtolower(string $value): string {
        return mb_strtolower($value, 'UTF-8');
    }
}

if (!function_exists('blog_strlen')) {
    function blog_strlen(string $value): int {
        return mb_strlen($value, 'UTF-8');
    }
}

if (!function_exists('blog_substr')) {
    function blog_substr(string $value, int $start, ?int $length = null): string {
        return $length === null 
            ? mb_substr($value, $start, null, 'UTF-8')
            : mb_substr($value, $start, $length, 'UTF-8');
    }
}

class Database {
    private PDO $pdo;
    private string $uploadsDir;

    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
        $this->uploadsDir = __DIR__ . '/../uploads/';
        
        if (!is_dir($this->uploadsDir)) {
            mkdir($this->uploadsDir, 0777, true);
        }
    }

    
    public function getUserById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function getUserByEmail(string $email): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(?)");
        $stmt->execute([trim($email)]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function getUserByName(string $name): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE LOWER(name) = LOWER(?)");
        $stmt->execute([trim($name)]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function getUserByLogin(string $login): ?array {
        $user = $this->getUserByEmail($login);
        if ($user) return $user;
        return $this->getUserByName($login);
    }

    public function addUser(array $user): int {
        $stmt = $this->pdo->prepare("
            INSERT INTO users (name, email, password, role, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $user['name'],
            $user['email'],
            $user['password'],
            $user['role'] ?? 'user'
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    
    public function getPosts(?int $limit = null, int $offset = 0): array {
        $sql = "SELECT p.*, u.name as author_name 
                FROM posts p 
                LEFT JOIN users u ON p.author_id = u.id 
                ORDER BY p.created_at DESC";
        
        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$limit, $offset]);
        } else {
            $stmt = $this->pdo->query($sql);
        }
        
        return $stmt->fetchAll();
    }

    public function countPosts(): int {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
    }

    public function getPostById(int $id): ?array {
        $stmt = $this->pdo->prepare("
            SELECT p.*, u.name as author_name 
            FROM posts p 
            LEFT JOIN users u ON p.author_id = u.id 
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function addPost(array $post): int {
        $stmt = $this->pdo->prepare("
            INSERT INTO posts (title, content, image, author_id, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $post['title'],
            $post['content'],
            $post['image'] ?? null,
            $post['author_id']
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updatePost(int $id, array $data): bool {
        $fields = [];
        $values = [];
        
        if (isset($data['title'])) {
            $fields[] = "title = ?";
            $values[] = $data['title'];
        }
        if (isset($data['content'])) {
            $fields[] = "content = ?";
            $values[] = $data['content'];
        }
        if (isset($data['image'])) {
            $fields[] = "image = ?";
            $values[] = $data['image'];
        }
        
        if (empty($fields)) return false;
        
        $values[] = $id;
        $sql = "UPDATE posts SET " . implode(", ", $fields) . " WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($values);
    }

    public function deletePost(int $id): void {
        $stmt = $this->pdo->prepare("DELETE FROM posts WHERE id = ?");
        $stmt->execute([$id]);
    }

    
    public function getCommentsByPost(int $postId): array {
        $stmt = $this->pdo->prepare("
            SELECT c.*, u.name as author_name 
            FROM comments c 
            LEFT JOIN users u ON c.user_id = u.id 
            WHERE c.post_id = ? 
            ORDER BY c.created_at ASC
        ");
        $stmt->execute([$postId]);
        return $stmt->fetchAll();
    }

    public function getComments(): array {
        $stmt = $this->pdo->query("
            SELECT c.*, u.name as author_name, p.title as post_title 
            FROM comments c 
            LEFT JOIN users u ON c.user_id = u.id 
            LEFT JOIN posts p ON c.post_id = p.id 
            ORDER BY c.created_at DESC
        ");
        return $stmt->fetchAll();
    }

    public function getCommentById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM comments WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function addComment(array $comment): array {
        $stmt = $this->pdo->prepare("
            INSERT INTO comments (post_id, user_id, content, created_at) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([
            $comment['post_id'],
            $comment['user_id'],
            $comment['content']
        ]);
        
        $id = (int) $this->pdo->lastInsertId();
        return $this->getCommentById($id);
    }

    public function deleteComment(int $id): void {
        $stmt = $this->pdo->prepare("DELETE FROM comments WHERE id = ?");
        $stmt->execute([$id]);
    }

    
    public function getLikesCount(string $type, int $id): int {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM likes 
            WHERE target_type = ? AND target_id = ?
        ");
        $stmt->execute([$type, $id]);
        return (int) $stmt->fetchColumn();
    }

    public function toggleLike(int $userId, string $type, int $id): array {
        $stmt = $this->pdo->prepare("
            SELECT id FROM likes 
            WHERE user_id = ? AND target_type = ? AND target_id = ?
        ");
        $stmt->execute([$userId, $type, $id]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            $stmt = $this->pdo->prepare("
                DELETE FROM likes 
                WHERE user_id = ? AND target_type = ? AND target_id = ?
            ");
            $stmt->execute([$userId, $type, $id]);
            $liked = false;
        } else {
            $stmt = $this->pdo->prepare("
                INSERT INTO likes (user_id, target_type, target_id, created_at) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$userId, $type, $id]);
            $liked = true;
        }
        
        return [
            'liked' => $liked,
            'count' => $this->getLikesCount($type, $id)
        ];
    }

    
    public function saveUploadedImage(?array $file): string {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return '';
        }

        $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];

        if (!in_array($extension, $allowed, true)) {
            return '';
        }

        $fileName = date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
        $targetPath = $this->uploadsDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return '';
        }

        return 'uploads/' . $fileName;
    }
}

$db = new Database();