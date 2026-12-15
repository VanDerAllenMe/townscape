<?php
/**
 * Начисляет ресурсы игроку за время, прошедшее с last_tick.
 * Вызывается при каждом заходе авторизованного игрока.
 */
function accrueResources(PDO $pdo, int $userId): void
{
       // ФИКС: расчёт минут делает MySQL — оба времени в одном часовом поясе
    $stmt = $pdo->prepare('
        SELECT last_tick,
               TIMESTAMPDIFF(SECOND, last_tick, NOW()) / 60 AS minutes
        FROM users WHERE id = ?
    ');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row || !$row['last_tick']) return;

    $minutes = (float)$row['minutes'];
    if ($minutes < 0.1) return;

    // 2. Сколько минут прошло
    $minutes = (time() - strtotime($lastTick)) / 60;
    if ($minutes < 0.1) return; // защита от частых запросов

    // 3. Получаем все ресурсы и активные события-бусты
    $resources = $pdo->query('SELECT id, production_rate FROM resources')->fetchAll();

    $boostStmt = $pdo->query("
        SELECT resource_id, multiplier
        FROM events
        WHERE effect_type = 'boost_production' AND expires_at > NOW()
    ");
    $boosts = [];
    foreach ($boostStmt->fetchAll() as $row) {
        $boosts[(int)$row['resource_id']] = (float)$row['multiplier'];
    }

    // 4. Начисляем каждый ресурс
    $pdo->beginTransaction();
    try {
        $upsert = $pdo->prepare("
            INSERT INTO player_resources (user_id, resource_id, amount)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE amount = amount + VALUES(amount)
        ");

        foreach ($resources as $r) {
            $rate = (float)$r['production_rate'];
            $rid = (int)$r['id'];
            if (isset($boosts[$rid])) {
                $rate *= $boosts[$rid];
            }
            $gain = $rate * $minutes;
            if ($gain > 0) {
                $upsert->execute([$userId, $rid, $gain]);
            }
        }

        // 5. Обновляем last_tick
        $pdo->prepare('UPDATE users SET last_tick = NOW() WHERE id = ?')
            ->execute([$userId]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}