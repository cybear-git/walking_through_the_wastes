<?php
/**
 * Страница регистрации для Fallout: Пустоши
 */

session_start();
require_once 'config.php';
initDatabase();

$error = '';
$success = '';

// Если уже авторизован - редирект на главную
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Логин и пароль обязательны';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $error = 'Логин должен быть от 3 до 50 символов';
    } elseif (strlen($password) < 4) {
        $error = 'Пароль должен быть минимум 4 символа';
    } elseif ($password !== $confirmPassword) {
        $error = 'Пароли не совпадают';
    } else {
        $pdo = getDbConnection();
        
        // Проверка существования пользователя
        $stmt = $pdo->prepare("SELECT id FROM players WHERE username = ?");
        $stmt->execute([$username]);
        
        if ($stmt->fetch()) {
            $error = 'Пользователь уже существует';
        } else {
            // Создание пользователя
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO players (username, password_hash) VALUES (?, ?)");
            $stmt->execute([$username, $passwordHash]);
            
            $playerId = $pdo->lastInsertId();
            
            // Создание начальной статистики
            $stmt = $pdo->prepare("INSERT INTO game_stats (player_id) VALUES (?)");
            $stmt->execute([$playerId]);
            
            // Автоматический вход после регистрации
            $_SESSION['user_id'] = $playerId;
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'player';
            
            logAdminAction($playerId, 'user_register', null, null, null, ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
            
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<title>Fallout: Пустоши - Регистрация</title>
<style>
    :root {
        --bg: #0a0f0d;
        --accent: #76ff03;
        --accent-dim: #4a6a4a;
        --border: #1a3a2a;
        --text: #c8e6c9;
        --error: #ff5252;
        --success: #69f0ae;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
        background: var(--bg);
        color: var(--text);
        font-family: 'Courier New', monospace;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .container {
        max-width: 400px;
        width: 100%;
        background: rgba(10, 20, 15, 0.95);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 30px;
    }
    h1 {
        color: var(--accent);
        text-align: center;
        margin-bottom: 10px;
        font-size: 24px;
        letter-spacing: 3px;
    }
    .subtitle {
        text-align: center;
        color: var(--accent-dim);
        font-size: 12px;
        margin-bottom: 25px;
        text-transform: uppercase;
        letter-spacing: 2px;
    }
    .form-group {
        margin-bottom: 20px;
    }
    label {
        display: block;
        color: var(--accent);
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 8px;
    }
    input[type="text"],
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
        width: 100%;
        padding: 14px;
        background: var(--accent);
        color: #000;
        border: none;
        border-radius: 6px;
        font-family: inherit;
        font-size: 14px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 2px;
        cursor: pointer;
        transition: all 0.2s;
    }
    button:hover {
        background: #9aff3a;
        transform: translateY(-1px);
    }
    .error {
        color: var(--error);
        font-size: 12px;
        text-align: center;
        margin-bottom: 15px;
        padding: 10px;
        background: rgba(255, 82, 82, 0.1);
        border-radius: 6px;
    }
    .success {
        color: var(--success);
        font-size: 12px;
        text-align: center;
        margin-bottom: 15px;
    }
    .links {
        margin-top: 20px;
        text-align: center;
        font-size: 12px;
    }
    .links a {
        color: var(--accent-dim);
        text-decoration: none;
    }
    .links a:hover {
        color: var(--accent);
        text-decoration: underline;
    }
    .logo {
        text-align: center;
        font-size: 48px;
        margin-bottom: 10px;
    }
    .requirements {
        font-size: 10px;
        color: var(--accent-dim);
        margin-top: 5px;
    }
</style>
</head>
<body>
<div class="container">
    <div class="logo">☢</div>
    <h1>FALLOUT: ПУСТОШИ</h1>
    <div class="subtitle">Регистрация нового жителя</div>
    
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label for="username">Логин</label>
            <input type="text" id="username" name="username" required autocomplete="username" placeholder="Придумайте логин">
            <div class="requirements">От 3 до 50 символов</div>
        </div>
        <div class="form-group">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" required autocomplete="new-password" placeholder="Придумайте пароль">
            <div class="requirements">Минимум 4 символа</div>
        </div>
        <div class="form-group">
            <label for="confirm_password">Подтверждение пароля</label>
            <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password" placeholder="Повторите пароль">
        </div>
        <button type="submit">[ ЗАРЕГИСТРИРОВАТЬСЯ ]</button>
    </form>
    
    <div class="links">
        <p>Уже есть аккаунт? <a href="login.php">Войти</a></p>
        <p style="margin-top: 10px;"><a href="index.php">← Вернуться к игре</a></p>
    </div>
</div>
</body>
</html>
