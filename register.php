<?php
// 1. Стартуем сессию — она нужна, чтобы сохранить сообщения об ошибках и потом данные игрока
session_start();

// 2. Подключаем базу данных (файл config/db.php мы создали в шаге 3)
require_once __DIR__ . '/config/db.php';

$errors = [];

// 3. Обрабатываем только POST-запрос (когда пользователь нажал "Зарегистрироваться")
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // 3.1. Валидация: не пустые ли поля
    if ($username === '') {
        $errors[] = 'Введите имя игрока';
    }
    if (mb_strlen($username) < 3 || mb_strlen($username) > 20) {
        $errors[] = 'Имя должно быть от 3 до 20 символов';
    }
    if ($password === '') {
        $errors[] = 'Введите пароль';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Пароль должен быть не короче 6 символов';
    }

    // 3.2. Проверяем, что имя не занято
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = 'Это имя уже занято, выберите другое';
        }
    }

    // 3.3. Если ошибок нет — хешируем пароль и вставляем запись
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
        $stmt->execute([$username, $hash]);

        // Автоматически логиним игрока и отправляем на дашборд
        $_SESSION['user_id'] = (int)$pdo->lastInsertId();
        $_SESSION['username'] = $username;
        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация — Townscape</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container" style="max-width: 480px; margin-top: 80px;">
    <div class="card shadow-sm">
        <div class="card-body">
            <h3 class="mb-4">🌆 Регистрация в Townscape</h3>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $e): ?>
                        <div><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <div class="mb-3">
                    <label class="form-label">Имя игрока</label>
                    <input type="text" name="username" class="form-control"
                           value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           required minlength="3" maxlength="20" autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Пароль</label>
                    <input type="password" name="password" class="form-control" required minlength="6">
                </div>
                <button type="submit" class="btn btn-primary w-100">Создать персонажа</button>
            </form>

            <p class="mt-3 mb-0 text-center">
                Уже есть аккаунт? <a href="login.php">Войти</a>
            </p>
        </div>
    </div>
</div>
</body>
</html>