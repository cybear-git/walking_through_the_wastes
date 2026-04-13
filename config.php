<?php
/**
 * Конфигурация базы данных и приложения Fallout: Пустоши
 */

// Настройки подключения к БД
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'fallout_pustoshi');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Настройки приложения
define('APP_NAME', 'Fallout: Пустоши');
define('APP_VERSION', '2.0.0');
define('ADMIN_EMAIL', 'admin@fallout.local');

// Сессионные настройки
define('SESSION_TIMEOUT', 3600); // 1 час
define('COOKIE_SECURE', false);
define('COOKIE_HTTPONLY', true);

/**
 * Создание подключения к базе данных через PDO
 */
function getDbConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("DB Connection Error: " . $e->getMessage());
            die(json_encode(['error' => 'Ошибка подключения к базе данных']));
        }
    }
    
    return $pdo;
}

/**
 * Проверка существования таблиц и их создание при необходимости
 */
function initDatabase() {
    $pdo = getDbConnection();
    
    $sql = "
    CREATE TABLE IF NOT EXISTS players (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        email VARCHAR(100),
        role ENUM('player', 'admin') DEFAULT 'player',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_username (username),
        INDEX idx_role (role)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    
    CREATE TABLE IF NOT EXISTS game_saves (
        id INT AUTO_INCREMENT PRIMARY KEY,
        player_id INT NOT NULL,
        hero_data TEXT NOT NULL,
        position_x INT DEFAULT 0,
        position_y INT DEFAULT 0,
        current_tile VARCHAR(50) DEFAULT 'дорога',
        current_scene VARCHAR(50) DEFAULT 'wasteland_road',
        tick_count INT DEFAULT 0,
        in_combat TINYINT(1) DEFAULT 0,
        enemy_data TEXT DEFAULT NULL,
        map_data LONGTEXT,
        inventory_data LONGTEXT,
        logs_data LONGTEXT,
        is_alive TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
        INDEX idx_player_alive (player_id, is_alive)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    
    CREATE TABLE IF NOT EXISTS game_stats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        player_id INT NOT NULL,
        total_deaths INT DEFAULT 0,
        total_ticks INT DEFAULT 0,
        max_level INT DEFAULT 1,
        total_xp INT DEFAULT 0,
        games_played INT DEFAULT 1,
        last_death_reason TEXT DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
        INDEX idx_player_stats (player_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    
    CREATE TABLE IF NOT EXISTS game_phrases (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tile_type VARCHAR(50) NOT NULL,
        phrase TEXT NOT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_tile_type (tile_type),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    
    CREATE TABLE IF NOT EXISTS items_weapons (
        id INT AUTO_INCREMENT PRIMARY KEY,
        item_key VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        dmg_dice INT DEFAULT 4,
        dmg_mod INT DEFAULT 0,
        crit_chance DECIMAL(5,2) DEFAULT 5.0,
        crit_mult DECIMAL(3,2) DEFAULT 1.5,
        min_range INT DEFAULT 1,
        max_range INT DEFAULT 1,
        weight DECIMAL(5,2) DEFAULT 1.0,
        value INT DEFAULT 0,
        description TEXT,
        icon VARCHAR(10) DEFAULT '🔫',
        min_str INT DEFAULT 0,
        range_type ENUM('melee', 'short', 'medium', 'long') DEFAULT 'melee',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_key (item_key),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    
    CREATE TABLE IF NOT EXISTS items_armors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        item_key VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        defense INT DEFAULT 0,
        rad_resistance INT DEFAULT 0,
        weight DECIMAL(5,2) DEFAULT 1.0,
        value INT DEFAULT 0,
        description TEXT,
        icon VARCHAR(10) DEFAULT '🛡️',
        slot_type ENUM('body', 'head', 'arms', 'legs') DEFAULT 'body',
        min_str INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_key (item_key),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    
    CREATE TABLE IF NOT EXISTS items_consumables (
        id INT AUTO_INCREMENT PRIMARY KEY,
        item_key VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        heal_amount INT DEFAULT 0,
        rad_heal INT DEFAULT 0,
        addiction_chance DECIMAL(5,2) DEFAULT 0.0,
        boost_type VARCHAR(50) DEFAULT NULL,
        boost_value INT DEFAULT 0,
        boost_duration INT DEFAULT 0,
        effect_duration INT DEFAULT 0,
        special_effect VARCHAR(100) DEFAULT NULL,
        weight DECIMAL(5,2) DEFAULT 0.5,
        value INT DEFAULT 0,
        description TEXT,
        icon VARCHAR(10) DEFAULT '💊',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_key (item_key),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    
    CREATE TABLE IF NOT EXISTS game_monsters (
        id INT AUTO_INCREMENT PRIMARY KEY,
        monster_key VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        base_hp INT DEFAULT 10,
        base_armor INT DEFAULT 0,
        base_dmg INT DEFAULT 3,
        xp_reward INT DEFAULT 5,
        icon VARCHAR(10) DEFAULT '👹',
        loot_table TEXT,
        spawn_weight INT DEFAULT 10,
        min_level INT DEFAULT 1,
        max_level INT DEFAULT 100,
        habitat VARCHAR(100) DEFAULT 'wasteland',
        description TEXT,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_key (monster_key),
        INDEX idx_active (is_active),
        INDEX idx_habitat (habitat)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    
    CREATE TABLE IF NOT EXISTS game_scenes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        scene_key VARCHAR(50) UNIQUE NOT NULL,
        label VARCHAR(100) NOT NULL,
        prompt TEXT,
        hue INT DEFAULT 0,
        style_name VARCHAR(50) DEFAULT 'default',
        danger_level INT DEFAULT 1,
        radiation_level INT DEFAULT 0,
        encounter_chance DECIMAL(5,2) DEFAULT 20.0,
        loot_chance DECIMAL(5,2) DEFAULT 30.0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_key (scene_key),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    
    CREATE TABLE IF NOT EXISTS tile_scene_mapping (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tile_type VARCHAR(50) NOT NULL,
        scene_key VARCHAR(50) NOT NULL,
        weight INT DEFAULT 10,
        FOREIGN KEY (scene_key) REFERENCES game_scenes(scene_key) ON DELETE CASCADE,
        INDEX idx_tile (tile_type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    
    CREATE TABLE IF NOT EXISTS game_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT NOT NULL,
        value_type ENUM('int', 'float', 'string', 'json', 'bool') DEFAULT 'string',
        category VARCHAR(50) DEFAULT 'general',
        description TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_key (setting_key),
        INDEX idx_category (category)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    
    CREATE TABLE IF NOT EXISTS admin_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT,
        action VARCHAR(100) NOT NULL,
        table_name VARCHAR(50),
        record_id INT,
        old_values TEXT,
        new_values TEXT,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (admin_id) REFERENCES players(id) ON DELETE SET NULL,
        INDEX idx_admin (admin_id),
        INDEX idx_action (action),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    try {
        $pdo->exec($sql);
        return true;
    } catch (PDOException $e) {
        error_log("DB Init Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Получить значение настройки из БД
 */
function getGameSetting($key, $default = null) {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("SELECT setting_value, value_type FROM game_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch();
    
    if (!$result) {
        return $default;
    }
    
    $value = $result['setting_value'];
    $type = $result['value_type'];
    
    switch ($type) {
        case 'int':
            return (int)$value;
        case 'float':
            return (float)$value;
        case 'bool':
            return (bool)$value;
        case 'json':
            return json_decode($value, true);
        default:
            return $value;
    }
}

/**
 * Обновить настройку игры
 */
function updateGameSetting($key, $value) {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("UPDATE game_settings SET setting_value = ? WHERE setting_key = ?");
    return $stmt->execute([$value, $key]);
}

/**
 * Логирование действий администратора
 */
function logAdminAction($adminId, $action, $tableName = null, $recordId = null, $oldValues = null, $newValues = null) {
    $pdo = getDbConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    $stmt = $pdo->prepare("
        INSERT INTO admin_logs (admin_id, action, table_name, record_id, old_values, new_values, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    return $stmt->execute([
        $adminId,
        $action,
        $tableName,
        $recordId,
        $oldValues ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
        $newValues ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
        $ip
    ]);
}

/**
 * Получение случайной фразы для локации
 */
function getRandomPhrase($tileType) {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("
        SELECT phrase FROM game_phrases 
        WHERE tile_type = ? AND is_active = 1 
        ORDER BY RAND() LIMIT 1
    ");
    $stmt->execute([$tileType]);
    $result = $stmt->fetch();
    
    return $result ? $result['phrase'] : null;
}

/**
 * Получение списка монстров для локации
 */
function getMonstersForHabitat($habitat, $playerLevel = 1) {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("
        SELECT * FROM game_monsters 
        WHERE habitat = ? AND is_active = 1 
        AND min_level <= ? AND max_level >= ?
        ORDER BY spawn_weight DESC
    ");
    $stmt->execute([$habitat, $playerLevel, $playerLevel]);
    
    return $stmt->fetchAll();
}

/**
 * Получить сцену по тайлу
 */
function getSceneForTile($tileType) {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("
        SELECT gs.* FROM game_scenes gs
        JOIN tile_scene_mapping tsm ON gs.scene_key = tsm.scene_key
        WHERE tsm.tile_type = ? AND gs.is_active = 1
        ORDER BY tsm.weight DESC, RAND()
        LIMIT 1
    ");
    $stmt->execute([$tileType]);
    
    return $stmt->fetch();
}

/**
 * Проверка прав администратора
 */
function isAdmin($userId) {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("SELECT role FROM players WHERE id = ? AND is_active = 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    return $user && $user['role'] === 'admin';
}

/**
 * Безопасный вывод JSON
 */
function jsonResponse($data) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Обработка ошибок
 */
function handleError($message, $code = 400) {
    http_response_code($code);
    jsonResponse(['error' => $message]);
}

/**
 * Проверка авторизации пользователя
 */
function checkAuth() {
    session_start();
    
    if (!isset($_SESSION['user_id'])) {
        handleError('Требуется авторизация', 401);
    }
    
    return $_SESSION['user_id'];
}

/**
 * Проверка прав администратора с редиректом
 */
function checkAdminAuth() {
    $userId = checkAuth();
    
    if (!isAdmin($userId)) {
        handleError('Доступ запрещён. Требуются права администратора', 403);
    }
    
    return $userId;
}
