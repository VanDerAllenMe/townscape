<?php
// Этот файл не должен ничего выводить! Только функции.

function requireAuth(): void {
    // Если сессия ещё не стартовала — стартуем
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    // Если в сессии нет user_id — значит, игрок не вошёл
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function currentUserId(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

function currentUsername(): string {
    return (string)($_SESSION['username'] ?? 'Гость');
}