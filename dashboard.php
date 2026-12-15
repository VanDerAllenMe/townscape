<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

// ─── НОВОЕ В ШАГЕ 3.3 ───────────────────────────────────────────────
require_once __DIR__ . '/core/engine.php';
// ────────────────────────────────────────────────────────────────────

// Если игрок не вошёл — его перекинет на login.php и выполнение остановится
requireAuth();

$userId = currentUserId();
$username = currentUsername();

// ─── НОВОЕ В ШАГЕ 3.3 ───────────────────────────────────────────────
// Начисляем ресурсы за время, прошедшее с прошлого захода.
// ВАЖНО: вызываем ДО выборки данных из БД, чтобы ниже получить
// уже актуальные значения (в День 4 здесь появятся ресурсы).
accrueResources($pdo, $userId);
// ────────────────────────────────────────────────────────────────────

// Получаем актуальные данные из БД (золото и дату регистрации)
$stmt = $pdo->prepare('SELECT gold, created_at FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Городок — Townscape</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container" style="max-width: 720px; margin-top: 60px;">
    <div class="card shadow-sm">
        <div class="card-body">
            <h2>👋 Привет, <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>!</h2>
            <p class="text-muted">Вы в городке с <?= htmlspecialchars($user['created_at']) ?>.</p>
            <p>💰 Ваше золото: <strong><?= number_format((float)$user['gold'], 2) ?></strong></p>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Выйти</a>
        </div>
    </div>
</div>
</body>
</html>