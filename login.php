<?php
/**
 * Страница входа для Fallout: Пустоши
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
    
    if (empty($username) || empty($password)) {
        $error = 'Логин и пароль обязательны';
    } else {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM players WHERE username = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Успешный вход
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            // Логирование входа
            logAdminAction($user['id'], 'user_login', null, null, null, ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
            
            header('Location: index.php');
            exit;
        } else {
            $error = 'Неверный логин или пароль';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<title>Fallout: Пустоши - Вход</title>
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
</style>
</head>
<body>
<div class="container">
    <div class="logo">☢</div>
    <h1>FALLOUT: ПУСТОШИ</h1>
    <div class="subtitle">Система авторизации Убежища</div>
    
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label for="username">Логин</label>
            <input type="text" id="username" name="username" required autocomplete="username" placeholder="Введите ваш логин">
        </div>
        <div class="form-group">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Введите ваш пароль">
        </div>
        <button type="submit">[ ВОЙТИ В СИСТЕМУ ]</button>
    </form>
    
    <div class="links">
        <p>Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
        <p style="margin-top: 10px;"><a href="index.php">← Вернуться к игре</a></p>
    </div>
</div>
</body>
</html>
