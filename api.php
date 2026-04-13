<?php
/**
 * API для игры Fallout: Пустоши
 * Обработка запросов на сохранение/загрузку игры, регистрацию и авторизацию
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once 'config.php';

// Инициализация базы данных
initDatabase();

$pdo = getDbConnection();
$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);

try {
    switch ($action) {
        case 'register':
            echo registerUser($pdo, $input);
            break;
        case 'login':
            echo loginUser($pdo, $input);
            break;
        case 'save':
            echo saveGame($pdo, $input);
            break;
        case 'load':
            echo loadGame($pdo, $input);
            break;
        case 'delete':
            echo deleteSave($pdo, $input);
            break;
        case 'stats':
            echo getStats($pdo, $input);
            break;
        default:
            echo json_encode(['error' => 'Неизвестное действие']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * Регистрация нового пользователя
 */
function registerUser($pdo, $input) {
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        return json_encode(['error' => 'Логин и пароль обязательны']);
    }
    
    if (strlen($username) < 3 || strlen($username) > 50) {
        return json_encode(['error' => 'Логин должен быть от 3 до 50 символов']);
    }
    
    if (strlen($password) < 4) {
        return json_encode(['error' => 'Пароль должен быть минимум 4 символа']);
    }
    
    // Проверка существования пользователя
    $stmt = $pdo->prepare("SELECT id FROM players WHERE username = ?");
    $stmt->execute([$username]);
    
    if ($stmt->fetch()) {
        return json_encode(['error' => 'Пользователь уже существует']);
    }
    
    // Создание пользователя
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO players (username, password_hash) VALUES (?, ?)");
    $stmt->execute([$username, $passwordHash]);
    
    $playerId = $pdo->lastInsertId();
    
    // Создание начальной статистики
    $stmt = $pdo->prepare("INSERT INTO game_stats (player_id) VALUES (?)");
    $stmt->execute([$playerId]);
    
    return json_encode([
        'success' => true,
        'player_id' => $playerId,
        'username' => $username
    ]);
}

/**
 * Авторизация пользователя
 */
function loginUser($pdo, $input) {
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        return json_encode(['error' => 'Логин и пароль обязательны']);
    }
    
    $stmt = $pdo->prepare("SELECT id, username, password_hash FROM players WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return json_encode(['error' => 'Неверный логин или пароль']);
    }
    
    return json_encode([
        'success' => true,
        'player_id' => $user['id'],
        'username' => $user['username']
    ]);
}

/**
 * Сохранение игры
 */
function saveGame($pdo, $input) {
    $playerId = $input['player_id'] ?? 0;
    $state = $input['state'] ?? null;
    
    if (!$playerId || !$state) {
        return json_encode(['error' => 'Некорректные данные']);
    }
    
    // Проверка существования сохранения
    $stmt = $pdo->prepare("SELECT id FROM game_saves WHERE player_id = ?");
    $stmt->execute([$playerId]);
    $existing = $stmt->fetch();
    
    $heroData = json_encode($state['hero'] ?? []);
    $enemyData = $state['currentEnemy'] ? json_encode($state['currentEnemy']) : null;
    $mapData = json_encode($state['map'] ?? []);
    $inventoryData = json_encode($state['hero']['inventory'] ?? []);
    $logsData = json_encode($state['logs'] ?? []);
    
    if ($existing) {
        // Обновление существующего сохранения
        $stmt = $pdo->prepare("
            UPDATE game_saves SET
                hero_data = ?,
                position_x = ?,
                position_y = ?,
                current_tile = ?,
                current_scene = ?,
                tick_count = ?,
                in_combat = ?,
                enemy_data = ?,
                map_data = ?,
                inventory_data = ?,
                logs_data = ?,
                is_alive = ?
            WHERE player_id = ?
        ");
        $stmt->execute([
            $heroData,
            $state['pos']['x'] ?? 0,
            $state['pos']['y'] ?? 0,
            $state['currentTile'] ?? 'дорога',
            $state['currentScene'] ?? 'wasteland_road',
            $state['tick'] ?? 0,
            $state['inCombat'] ? 1 : 0,
            $enemyData,
            $mapData,
            $inventoryData,
            $logsData,
            $state['alive'] ? 1 : 0,
            $playerId
        ]);
    } else {
        // Создание нового сохранения
        $stmt = $pdo->prepare("
            INSERT INTO game_saves (
                player_id, hero_data, position_x, position_y, current_tile, current_scene,
                tick_count, in_combat, enemy_data, map_data, inventory_data, logs_data, is_alive
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $playerId,
            $heroData,
            $state['pos']['x'] ?? 0,
            $state['pos']['y'] ?? 0,
            $state['currentTile'] ?? 'дорога',
            $state['currentScene'] ?? 'wasteland_road',
            $state['tick'] ?? 0,
            $state['inCombat'] ? 1 : 0,
            $enemyData,
            $mapData,
            $inventoryData,
            $logsData,
            $state['alive'] ? 1 : 0
        ]);
    }
    
    // Обновление статистики
    if ($state['alive'] && isset($state['hero'])) {
        $hero = $state['hero'];
        $stmt = $pdo->prepare("
            UPDATE game_stats SET
                total_ticks = GREATEST(total_ticks, ?),
                max_level = GREATEST(max_level, ?),
                total_xp = GREATEST(total_xp, ?)
            WHERE player_id = ?
        ");
        $stmt->execute([
            $state['tick'] ?? 0,
            $hero['level'] ?? 1,
            $hero['xp'] ?? 0,
            $playerId
        ]);
    }
    
    return json_encode(['success' => true, 'message' => 'Игра сохранена']);
}

/**
 * Загрузка игры
 */
function loadGame($pdo, $input) {
    $playerId = $input['player_id'] ?? 0;
    
    if (!$playerId) {
        return json_encode(['error' => 'Некорректный ID игрока']);
    }
    
    $stmt = $pdo->prepare("SELECT * FROM game_saves WHERE player_id = ? AND is_alive = 1");
    $stmt->execute([$playerId]);
    $save = $stmt->fetch();
    
    if (!$save) {
        return json_encode(['success' => false, 'message' => 'Сохранение не найдено']);
    }
    
    $state = [
        'hero' => json_decode($save['hero_data'], true),
        'pos' => ['x' => $save['position_x'], 'y' => $save['position_y']],
        'currentTile' => $save['current_tile'],
        'currentScene' => $save['current_scene'],
        'tick' => $save['tick_count'],
        'inCombat' => (bool)$save['in_combat'],
        'currentEnemy' => $save['enemy_data'] ? json_decode($save['enemy_data'], true) : null,
        'map' => json_decode($save['map_data'], true),
        'logs' => json_decode($save['logs_data'], true) ?: [],
        'alive' => (bool)$save['is_alive']
    ];
    
    return json_encode(['success' => true, 'state' => $state]);
}

/**
 * Удаление сохранения
 */
function deleteSave($pdo, $input) {
    $playerId = $input['player_id'] ?? 0;
    
    if (!$playerId) {
        return json_encode(['error' => 'Некорректный ID игрока']);
    }
    
    $stmt = $pdo->prepare("DELETE FROM game_saves WHERE player_id = ?");
    $stmt->execute([$playerId]);
    
    return json_encode(['success' => true, 'message' => 'Сохранение удалено']);
}

/**
 * Получение статистики игрока
 */
function getStats($pdo, $input) {
    $playerId = $input['player_id'] ?? 0;
    
    if (!$playerId) {
        return json_encode(['error' => 'Некорректный ID игрока']);
    }
    
    $stmt = $pdo->prepare("SELECT * FROM game_stats WHERE player_id = ?");
    $stmt->execute([$playerId]);
    $stats = $stmt->fetch();
    
    if (!$stats) {
        return json_encode(['error' => 'Статистика не найдена']);
    }
    
    // Получение количества смертей из обновлений статистики
    $stmt = $pdo->prepare("
        SELECT 
            gs.total_deaths,
            gs.total_ticks,
            gs.max_level,
            gs.total_xp,
            gs.games_played,
            gs.last_death_reason,
            COUNT(gs2.id) as death_count
        FROM game_stats gs
        LEFT JOIN game_saves gs2 ON gs.player_id = gs2.player_id AND gs2.is_alive = 0
        WHERE gs.player_id = ?
        GROUP BY gs.id
    ");
    $stmt->execute([$playerId]);
    $fullStats = $stmt->fetch();
    
    return json_encode([
        'success' => true,
        'stats' => $fullStats ?: $stats
    ]);
}
