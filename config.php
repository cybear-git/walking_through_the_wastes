<?php
/**
 * Конфигурация базы данных
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'fallout_pustoshi');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Настройки приложения
 */
define('APP_NAME', 'Fallout: Пустоши');
define('APP_VERSION', '1.0.0');

/**
 * Создание подключения к базе данных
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
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Ошибка подключения к базе данных: ' . $e->getMessage()]));
        }
    }
    
    return $pdo;
}

/**
 * Инициализация таблиц базы данных (если не существуют)
 */
function initDatabase() {
    $pdo = getDbConnection();
    
    $sql = "
    CREATE TABLE IF NOT EXISTS players (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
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
        FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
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
        FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    try {
        $pdo->exec($sql);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}
