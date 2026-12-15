<?php
session_start();
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/engine.php';

requireAuth();
$userId = currentUserId();
accrueResources($pdo, $userId);

$errors = [];

// ─── Создание ордера ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $resourceId = (int)($_POST['resource_id'] ?? 0);
    $type = $_POST['type'] ?? '';
    $amount = (float)($_POST['amount'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);

    if (!in_array($type, ['buy','sell'], true)) $errors[] = 'Неверный тип ордера';
    if ($amount <= 0) $errors[] = 'Количество должно быть больше 0';
    if ($price <= 0) $errors[] = 'Цена должна быть больше 0';
    if ($resourceId <= 0) $errors[] = 'Выберите ресурс';

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            if ($type === 'buy') {
                $total = $amount * $price;
                $stmt = $pdo->prepare('SELECT gold FROM users WHERE id = ? FOR UPDATE');
                $stmt->execute([$userId]);
                if ((float)$stmt->fetchColumn() < $total) throw new Exception('Недостаточно золота');
                $pdo->prepare('UPDATE users SET gold = gold - ? WHERE id = ?')
                    ->execute([$total, $userId]);
            } else {
                $stmt = $pdo->prepare('SELECT amount FROM player_resources WHERE user_id = ? AND resource_id = ? FOR UPDATE');
                $stmt->execute([$userId, $resourceId]);
                if ((float)($stmt->fetchColumn() ?: 0) < $amount) throw new Exception('Недостаточно ресурса');
                $pdo->prepare('UPDATE player_resources SET amount = amount - ? WHERE user_id = ? AND resource_id = ?')
                    ->execute([$amount, $userId, $resourceId]);
            }

            $pdo->prepare("
                INSERT INTO market_orders (user_id, resource_id, type, amount, price, available_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ")->execute([$userId, $resourceId, $type, $amount, $price]);

            $pdo->commit();
            header('Location: market.php');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

// ─── Отмена ордера ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM market_orders WHERE id = ? AND user_id = ? AND status = 'active' FOR UPDATE");
        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch();
        if (!$order) throw new Exception('Ордер не найден или уже исполнен');

        if ($order['type'] === 'buy') {
            $refund = (float)$order['amount'] * (float)$order['price'];
            $pdo->prepare('UPDATE users SET gold = gold + ? WHERE id = ?')
                ->execute([$refund, $userId]);
        } else {
            $pdo->prepare("
                INSERT INTO player_resources (user_id, resource_id, amount)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE amount = amount + VALUES(amount)
            ")->execute([$userId, $order['resource_id'], $order['amount']]);
        }

        $pdo->prepare("UPDATE market_orders SET status = 'cancelled' WHERE id = ?")
            ->execute([$orderId]);

        $pdo->commit();
        header('Location: market.php');
        exit;
    } catch (Throwable $e) {
        $pdo->rollBack();
        $errors[] = $e->getMessage();
    }
}

// ─── Данные для отображения ───────────────────────────────────────
$resources = $pdo->query('SELECT id, name FROM resources ORDER BY id')->fetchAll();

$orders = $pdo->query("
    SELECT o.*, r.name AS resource_name, u.username
    FROM market_orders o
    JOIN resources r ON r.id = o.resource_id
    JOIN users u ON u.id = o.user_id
    WHERE o.status = 'active' AND o.available_at <= NOW()
    ORDER BY 
        CASE WHEN o.type = 'buy' THEN 0 ELSE 1 END,
        CASE WHEN o.type = 'buy' THEN -o.price ELSE o.price END,
        o.created_at
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Рынок — Townscape</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container" style="max-width: 1000px; margin-top: 30px;">
    <a href="dashboard.php" class="btn btn-link mb-2">← Назад в городок</a>
    <h2>📈 Рынок</h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger"><?= htmlspecialchars(implode('. ', $errors)) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5>Новый ордер</h5>
            <form method="POST" class="row g-2">
                <input type="hidden" name="action" value="create">
                <div class="col-md-2">
                    <select name="resource_id" class="form-select" required>
                        <?php foreach ($resources as $r): ?>
                            <option value="<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="type" class="form-select" required>
                        <option value="buy">Купить</option>
                        <option value="sell">Продать</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="Кол-во" required>
                </div>
                <div class="col-md-2">
                    <input type="number" step="0.01" min="0.01" name="price" class="form-control" placeholder="Цена за 1" required>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100">Выставить</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h5>Активные ордера</h5>
            <table class="table table-sm table-striped">
                <thead>
                    <tr><th>Тип</th><th>Ресурс</th><th>Кол-во</th><th>Цена</th><th>Игрок</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><?= $o['type'] === 'buy' ? '🟢 Покупка' : '🔴 Продажа' ?></td>
                        <td><?= htmlspecialchars($o['resource_name']) ?></td>
                        <td><?= number_format((float)$o['amount'], 2) ?></td>
                        <td><?= number_format((float)$o['price'], 2) ?></td>
                        <td><?= htmlspecialchars($o['username']) ?></td>
                        <td>
                            <?php if ((int)$o['user_id'] === $userId): ?>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">Отменить</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>