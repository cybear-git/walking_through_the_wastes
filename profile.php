<?php
/**
 * Личный кабинет игрока - просмотр статистики, смена пароля
 */

session_start();
require_once 'config.php';
initDatabase();

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];
$error = '';
$success = '';

$pdo = getDbConnection();

// Обработка смены пароля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($currentPassword) || empty($newPassword)) {
        $error = 'Заполните все поля';
    } elseif (strlen($newPassword) < 4) {
        $error = 'Новый пароль должен быть минимум 4 символа';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Новые пароли не совпадают';
    } else {
        // Проверка текущего пароля
        $stmt = $pdo->prepare("SELECT password_hash FROM players WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($currentPassword, $user['password_hash'])) {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE players SET password_hash = ? WHERE id = ?");
            $stmt->execute([$newHash, $userId]);
            
            $success = 'Пароль успешно изменён';
            logAdminAction($userId, 'password_change', 'players', $userId, null, ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
        } else {
            $error = 'Неверный текущий пароль';
        }
    }
}

// Получение статистики игрока
$stmt = $pdo->prepare("SELECT * FROM game_stats WHERE player_id = ?");
$stmt->execute([$userId]);
$stats = $stmt->fetch() ?: [];

// Получение текущего сохранения (персонажа)
$stmt = $pdo->prepare("SELECT * FROM game_saves WHERE player_id = ? AND is_alive = 1");
$stmt->execute([$userId]);
$save = $stmt->fetch();
$character = null;
if ($save) {
    $character = json_decode($save['hero_data'], true);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<title>Fallout: Пустоши - Личный кабинет</title>
<style>
    :root {
        --bg: #0a0f0d;
        --accent: #76ff03;
        --accent-dim: #4a6a4a;
        --border: #1a3a2a;
        --text: #c8e6c9;
        --error: #ff5252;
        --success: #69f0ae;
        --card-bg: rgba(10, 20, 15, 0.95);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
        background: var(--bg);
        color: var(--text);
        font-family: 'Courier New', monospace;
        min-height: 100vh;
        padding: 20px;
    }
    .container {
        max-width: 900px;
        margin: 0 auto;
    }
    header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--border);
    }
    h1 {
        color: var(--accent);
        font-size: 24px;
        letter-spacing: 3px;
    }
    .back-link {
        color: var(--accent-dim);
        text-decoration: none;
        font-size: 12px;
    }
    .back-link:hover {
        color: var(--accent);
    }
    .grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .card {
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 20px;
    }
    .card h2 {
        color: var(--accent);
        font-size: 16px;
        letter-spacing: 2px;
        margin-bottom: 15px;
        text-transform: uppercase;
    }
    .stat-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid rgba(26, 58, 42, 0.5);
    }
    .stat-row:last-child {
        border-bottom: none;
    }
    .stat-label {
        color: var(--accent-dim);
        font-size: 12px;
        text-transform: uppercase;
    }
    .stat-value {
        color: var(--text);
        font-weight: bold;
    }
    .form-group {
        margin-bottom: 15px;
    }
    label {
        display: block;
        color: var(--accent);
        font-size: 12px;
        text-transform: uppercase;
        margin-bottom: 8px;
    }
    input[type="password"] {
        width: 100%;
        padding: 12px;
        background: #051008;
        border: 1px solid var(--border);
        border-radius: 6px;
        color: var(--text);
        font-family: inherit;
        font-size: 14px;
    }
    input:focus {
        outline: none;
        border-color: var(--accent);
    }
    button {
        padding: 12px 20px;
        background: var(--accent);
        color: #000;
        border: none;
        border-radius: 6px;
        font-family: inherit;
        font-size: 14px;
        font-weight: bold;
        text-transform: uppercase;
        cursor: pointer;
        transition: all 0.2s;
    }
    button:hover {
        background: #9aff3a;
        transform: translateY(-1px);
    }
    .btn-danger {
        background: var(--error);
        color: #fff;
    }
    .btn-danger:hover {
        background: #ff6b6b;
    }
    .error {
        color: var(--error);
        font-size: 12px;
        margin-bottom: 15px;
        padding: 10px;
        background: rgba(255, 82, 82, 0.1);
        border-radius: 6px;
    }
    .success {
        color: var(--success);
        font-size: 12px;
        margin-bottom: 15px;
        padding: 10px;
        background: rgba(105, 240, 174, 0.1);
        border-radius: 6px;
    }
    .char-info {
        font-size: 14px;
        line-height: 1.8;
    }
    .char-name {
        color: var(--accent);
        font-size: 18px;
        margin-bottom: 10px;
    }
    .special-stats {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 5px;
        margin-top: 10px;
    }
    .special-stat {
        text-align: center;
        background: rgba(26, 58, 42, 0.5);
        padding: 8px 4px;
        border-radius: 4px;
    }
    .special-stat .key {
        color: var(--accent);
        font-size: 14px;
        font-weight: bold;
    }
    .special-stat .val {
        color: var(--text);
        font-size: 12px;
    }
    .no-character {
        color: var(--accent-dim);
        font-style: italic;
        text-align: center;
        padding: 20px;
    }
    .actions {
        display: flex;
        gap: 10px;
        margin-top: 20px;
    }
</style>
</head>
<body>
<div class="container">
    <header>
        <h1>☢ ЛИЧНЫЙ КАБИНЕТ</h1>
        <div>
            <span style="color: var(--accent-dim); font-size: 12px;">👤 <?= htmlspecialchars($username) ?></span>
            <a href="index.php" class="back-link" style="margin-left: 15px;">[ В ИГРУ ]</a>
            <a href="logout.php" class="back-link" style="margin-left: 10px;">[ ВЫХОД ]</a>
        </div>
    </header>
    
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <div class="grid">
        <!-- Статистика игрока -->
        <div class="card">
            <h2>📊 Общая статистика</h2>
            <div class="stat-row">
                <span class="stat-label">Игр сыграно</span>
                <span class="stat-value"><?= $stats['games_played'] ?? 0 ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-label">Всего шагов</span>
                <span class="stat-value"><?= $stats['total_ticks'] ?? 0 ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-label">Макс. уровень</span>
                <span class="stat-value"><?= $stats['max_level'] ?? 1 ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-label">Всего опыта</span>
                <span class="stat-value"><?= $stats['total_xp'] ?? 0 ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-label">Смертей</span>
                <span class="stat-value"><?= $stats['total_deaths'] ?? 0 ?></span>
            </div>
            <?php if ($stats['last_death_reason']): ?>
            <div class="stat-row">
                <span class="stat-label">Последняя смерть</span>
                <span class="stat-value" style="font-size: 10px;"><?= htmlspecialchars($stats['last_death_reason']) ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Текущий персонаж -->
        <div class="card">
            <h2>🎭 Текущий персонаж</h2>
            <?php if ($character): ?>
            <div class="char-info">
                <div class="char-name"><?= htmlspecialchars($character['name'] ?? 'Безымянный') ?></div>
                <div>Пол: <?= $character['gender'] === 'male' ? 'Мужской ♂' : 'Женский ♀' ?></div>
                <div>Возраст: <?= $character['age'] ?? 20 ?> лет</div>
                <div>Уровень: <?= $character['level'] ?? 1 ?></div>
                <div>Опыт: <?= $character['xp'] ?? 0 ?> XP</div>
                <div>HP: <?= $character['hp'] ?? 100 ?>/<?= $character['maxHp'] ?? 100 ?></div>
                <div>Радиация: <?= $character['rad'] ?? 0 ?>/100</div>
                
                <div class="special-stats">
                    <?php foreach (['str', 'per', 'end', 'cha', 'int', 'agi', 'luck'] as $stat): ?>
                    <div class="special-stat">
                        <div class="key"><?= strtoupper($stat[0]) ?></div>
                        <div class="val"><?= $character[$stat] ?? 5 ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="margin-top: 15px;">
                    <div>Оружие: <?= $character['weapon'] ?? 'fists' ?></div>
                    <div>Броня: <?= $character['armor'] ?? 'vault' ?></div>
                </div>
            </div>
            <?php else: ?>
            <div class="no-character">Персонаж ещё не создан</div>
            <?php endif; ?>
        </div>
        
        <!-- Смена пароля -->
        <div class="card">
            <h2>🔐 Смена пароля</h2>
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label>Текущий пароль</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label>Новый пароль</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label>Подтверждение нового пароля</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit">[ ИЗМЕНИТЬ ПАРОЛЬ ]</button>
            </form>
        </div>
        
        <!-- Действия -->
        <div class="card">
            <h2>⚙ Действия</h2>
            <div class="actions">
                <a href="index.php"><button>[ В ИГРУ ]</button></a>
                <?php if (isAdmin($userId)): ?>
                <a href="admin.php"><button>[ АДМИНКА ]</button></a>
                <?php endif; ?>
                <a href="logout.php"><button class="btn-danger">[ ВЫХОД ]</button></a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
