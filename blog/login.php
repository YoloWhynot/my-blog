<?php
require_once 'config/db.php';
session_start();

$error = '';
$loginValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginValue = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($loginValue === '' || $password === '') {
        $error = 'Заполните логин и пароль.';
    } else {
        $user = $db->getUserByLogin($loginValue);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['role'] = $user['role'] ?? 'user';
            header('Location: index.php');
            exit;
        }

        $error = 'Неверный email, имя или пароль.';
    }
}

include 'includes/header.php';
?>

<section class="container auth-layout">
    <div class="auth-card">
        <p class="eyebrow">Авторизация</p>
        <h1>Вход в аккаунт</h1>

        <?php if ($error !== ''): ?>
            <p class="form-message form-message-error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post" class="auth-form">
            <input type="text" name="login" placeholder="Email или имя" value="<?= htmlspecialchars($loginValue) ?>" required>
            <input type="password" name="password" placeholder="Пароль" required>
            <button type="submit">Войти</button>
        </form>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
