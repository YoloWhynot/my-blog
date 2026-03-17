<?php
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$isAdminPage = strpos($requestUri, '/admin/') !== false;
$rootPrefix = $isAdminPage ? '../' : '';
$scriptPath = $rootPrefix . 'js/script.js';
?>
    </main>
    <footer class="site-footer">
        <div class="container footer-shell">
            <div class="footer-section">
                <h3>О блоге</h3>
                <p>Простой учебный проект с постами и комментариями.</p>
            </div>
            <div class="footer-section">
                <h3>Ссылки</h3>
                <ul class="footer-links">
                    <li><a href="<?= htmlspecialchars($rootPrefix . 'index.php') ?>">Главная</a></li>
                    <li><a href="<?= htmlspecialchars($rootPrefix . 'register.php') ?>">Регистрация</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Контакты</h3>
                <p>info@blog.com</p>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="container">
                <p>&copy; <?= date('Y') ?> Мой блог</p>
            </div>
        </div>
    </footer>
    <script src="<?= htmlspecialchars($scriptPath) ?>"></script>
</body>
</html>
