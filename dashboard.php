<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/engine.php';

requireAuth();
$userId = currentUserId();
$username = currentUsername();

accrueResources($pdo, $userId);

$stmt = $pdo->prepare('SELECT gold, created_at FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

$resStmt = $pdo->prepare("
    SELECT r.name, pr.amount, r.base_price
    FROM player_resources pr
    JOIN resources r ON r.id = pr.resource_id
    WHERE pr.user_id = ?
    ORDER BY r.id
");
$resStmt->execute([$userId]);
$resources = $resStmt->fetchAll();

$eventStmt = $pdo->query("
    SELECT name, description, expires_at
    FROM events
    WHERE expires_at > NOW()
    ORDER BY expires_at DESC LIMIT 1
");
$activeEvent = $eventStmt->fetch();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Городок — Townscape</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container" style="max-width: 860px; margin-top: 40px;">
    <?php if ($activeEvent): ?>
        <div class="alert alert-warning">
            <strong>⚡ Событие:</strong> <?= htmlspecialchars($activeEvent['name']) ?> —
            <?= htmlspecialchars($activeEvent['description']) ?>
            <small class="text-muted">(до <?= htmlspecialchars($activeEvent['expires_at']) ?>)</small>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2>👋 Привет, <?= htmlspecialchars($username) ?>!</h2>
            <p class="mb-1">💰 Золото: <strong><?= number_format((float)$user['gold'], 2) ?></strong></p>
            <p class="text-muted small mb-3">В городке с <?= htmlspecialchars($user['created_at']) ?></p>
            <a href="market.php" class="btn btn-primary btn-sm">📈 Рынок</a>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Выйти</a>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h4>📦 Ваши ресурсы</h4>
            <table class="table table-striped mb-0">
                <thead>
                    <tr><th>Ресурс</th><th>Количество</th><th>Базовая цена</th></tr>
                </thead>
                <tbody>
                <?php foreach ($resources as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['name']) ?></td>
                        <td><?= number_format((float)$r['amount'], 2) ?></td>
                        <td><?= number_format((float)$r['base_price'], 2) ?> 💰</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>