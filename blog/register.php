<?php
require_once 'config/db.php';
session_start();

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($name === '' || $email === '' || $password === '' || $confirm === '') {
        $errors[] = 'Все поля обязательны.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Укажите корректный email.';
    }

    if (blog_strlen($name) < 2) {
        $errors[] = 'Имя должно содержать не менее 2 символов.';
    }

    if (blog_strlen($password) < 6) {
        $errors[] = 'Пароль должен быть не менее 6 символов.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Пароли не совпадают.';
    }

    if ($db->getUserByEmail($email)) {
        $errors[] = 'Пользователь с таким email уже существует.';
    }

    if ($db->getUserByName($name)) {
        $errors[] = 'Пользователь с таким именем уже существует.';
    }

    if (empty($errors)) {
        $db->addUser([
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'user',
        ]);

        header('Location: login.php');
        exit;
    }
}

include 'includes/header.php';
?>

<section class="container auth-layout">
    <div class="auth-card">
        <p class="eyebrow">Регистрация</p>
        <h1>Создать аккаунт</h1>

        <?php if (!empty($errors)): ?>
            <div class="form-message form-message-error">
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" class="auth-form">
            <input type="text" name="name" placeholder="Имя" value="<?= htmlspecialchars($name) ?>" required>
            <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($email) ?>" required>
            <input type="password" name="password" placeholder="Пароль" required>
            <input type="password" name="confirm" placeholder="Подтверждение пароля" required>
            <button type="submit">Зарегистрироваться</button>
        </form>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
