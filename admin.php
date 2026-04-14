<?php
/**
 * Админ-панель для управления игрой Fallout: Пустоши
 * Полный CRUD для управления контентом и настройками игры
 */

session_start();
require_once 'config.php';
initDatabase();

// Проверка прав администратора
$userId = $_SESSION['user_id'] ?? null;

// Если не авторизован - редирект на страницу входа
if (!$userId) {
    header('Location: login.php');
    exit;
}

// Проверка прав администратора
if (!isAdmin($userId)) {
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Доступ запрещён</title>
        <link rel="stylesheet" href="css/admin.css">
    </head>
    <body>
        <div class="login-container">
            <div class="login-box">
                <span class="login-icon">⛔</span>
                <h2>ДОСТУП ЗАПРЕЩЁН<br><small style="font-size:12px;color:var(--text-dim)">Требуются права администратора</small></h2>
                <div class="alert alert-error" style="margin-top:20px">❌ У вас недостаточно прав для доступа к админ-панели</div>
                <div style="margin-top:20px;font-size:11px;color:var(--text-dim)">
                    <a href="index.php" style="color:var(--text-accent)">← Вернуться к игре</a> | 
                    <a href="profile.php" style="color:var(--text-accent)">Личный кабинет</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$username = $_SESSION['username'] ?? 'Admin';
$pdo = getDbConnection();

// Обработка AJAX запросов
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    
    switch ($_GET['ajax']) {
        case 'get_settings':
            $stmt = $pdo->query("SELECT * FROM game_settings ORDER BY category, setting_key");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;
            
        case 'update_setting':
            $key = $_POST['setting_key'] ?? '';
            $value = $_POST['setting_value'] ?? '';
            if ($key) {
                updateGameSetting($key, $value);
                logAdminAction($userId, 'UPDATE_SETTING', 'game_settings', null, ['key'=>$key], ['value'=>$value]);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['error' => 'Не указан ключ настройки']);
            }
            break;
            
        case 'get_monsters':
            $stmt = $pdo->query("SELECT * FROM game_monsters ORDER BY name");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;
            
        case 'add_monster':
            $stmt = $pdo->prepare("
                INSERT INTO game_monsters (monster_key, name, base_hp, base_armor, base_dmg, xp_reward, icon, loot_table, spawn_weight, habitat, description)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['monster_key'], $_POST['name'], $_POST['base_hp'], $_POST['base_armor'],
                $_POST['base_dmg'], $_POST['xp_reward'], $_POST['icon'], $_POST['loot_table'],
                $_POST['spawn_weight'], $_POST['habitat'], $_POST['description']
            ]);
            logAdminAction($userId, 'ADD_MONSTER', 'game_monsters', $pdo->lastInsertId(), null, $_POST);
            echo json_encode(['success' => true]);
            break;
            
        case 'update_monster':
            $stmt = $pdo->prepare("
                UPDATE game_monsters SET name=?, base_hp=?, base_armor=?, base_dmg=?, xp_reward=?, 
                icon=?, loot_table=?, spawn_weight=?, habitat=?, description=? WHERE monster_key=?
            ");
            $stmt->execute([
                $_POST['name'], $_POST['base_hp'], $_POST['base_armor'], $_POST['base_dmg'],
                $_POST['xp_reward'], $_POST['icon'], $_POST['loot_table'], $_POST['spawn_weight'],
                $_POST['habitat'], $_POST['description'], $_POST['monster_key']
            ]);
            logAdminAction($userId, 'UPDATE_MONSTER', 'game_monsters', $_POST['monster_key'], null, $_POST);
            echo json_encode(['success' => true]);
            break;
            
        case 'delete_monster':
            $key = $_POST['monster_key'] ?? '';
            if ($key) {
                $stmt = $pdo->prepare("DELETE FROM game_monsters WHERE monster_key = ?");
                $stmt->execute([$key]);
                logAdminAction($userId, 'DELETE_MONSTER', 'game_monsters', $key, ['key'=>$key], null);
                echo json_encode(['success' => true]);
            }
            break;
            
        case 'get_phrases':
            $stmt = $pdo->query("SELECT * FROM game_phrases ORDER BY tile_type, id DESC LIMIT 100");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;
            
        case 'add_phrase':
            $stmt = $pdo->prepare("INSERT INTO game_phrases (tile_type, phrase) VALUES (?, ?)");
            $stmt->execute([$_POST['tile_type'], $_POST['phrase']]);
            logAdminAction($userId, 'ADD_PHRASE', 'game_phrases', $pdo->lastInsertId(), null, $_POST);
            echo json_encode(['success' => true]);
            break;
            
        case 'delete_phrase':
            $id = $_POST['id'] ?? 0;
            if ($id) {
                $stmt = $pdo->prepare("DELETE FROM game_phrases WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true]);
            }
            break;
            
        case 'get_items':
            $type = $_GET['type'] ?? 'all';
            $items = [];
            if ($type === 'all' || $type === 'weapons') {
                $stmt = $pdo->query("SELECT *, 'weapon' as item_type FROM items_weapons ORDER BY name");
                $items = array_merge($items, $stmt->fetchAll());
            }
            if ($type === 'all' || $type === 'armors') {
                $stmt = $pdo->query("SELECT *, 'armor' as item_type FROM items_armors ORDER BY name");
                $items = array_merge($items, $stmt->fetchAll());
            }
            if ($type === 'all' || $type === 'consumables') {
                $stmt = $pdo->query("SELECT *, 'consumable' as item_type FROM items_consumables ORDER BY name");
                $items = array_merge($items, $stmt->fetchAll());
            }
            echo json_encode(['success' => true, 'data' => $items]);
            break;
            
        case 'get_logs':
            $stmt = $pdo->query("
                SELECT al.*, p.username as admin_name 
                FROM admin_logs al 
                LEFT JOIN players p ON al.admin_id = p.id 
                ORDER BY al.created_at DESC LIMIT 100
            ");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;
            
        // CRUD для оружия
        case 'add_weapon':
            $stmt = $pdo->prepare("
                INSERT INTO items_weapons (item_key, name, dmg_dice, dmg_mod, crit_chance, crit_mult, weight, value, icon, description, min_str, range_type)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['item_key'], $_POST['name'], $_POST['dmg_dice'], $_POST['dmg_mod'],
                $_POST['crit_chance'], $_POST['crit_mult'], $_POST['weight'], $_POST['value'],
                $_POST['icon'], $_POST['description'], $_POST['min_str'], $_POST['range_type']
            ]);
            logAdminAction($userId, 'ADD_WEAPON', 'items_weapons', $pdo->lastInsertId(), null, $_POST);
            echo json_encode(['success' => true]);
            break;
            
        case 'update_weapon':
            $stmt = $pdo->prepare("
                UPDATE items_weapons SET name=?, dmg_dice=?, dmg_mod=?, crit_chance=?, crit_mult=?, 
                weight=?, value=?, icon=?, description=?, min_str=?, range_type=? WHERE item_key=?
            ");
            $stmt->execute([
                $_POST['name'], $_POST['dmg_dice'], $_POST['dmg_mod'], $_POST['crit_chance'],
                $_POST['crit_mult'], $_POST['weight'], $_POST['value'], $_POST['icon'],
                $_POST['description'], $_POST['min_str'], $_POST['range_type'], $_POST['item_key']
            ]);
            logAdminAction($userId, 'UPDATE_WEAPON', 'items_weapons', $_POST['item_key'], null, $_POST);
            echo json_encode(['success' => true]);
            break;
            
        case 'delete_weapon':
            $key = $_POST['item_key'] ?? '';
            if ($key) {
                $stmt = $pdo->prepare("DELETE FROM items_weapons WHERE item_key = ?");
                $stmt->execute([$key]);
                logAdminAction($userId, 'DELETE_WEAPON', 'items_weapons', $key, ['key'=>$key], null);
                echo json_encode(['success' => true]);
            }
            break;
            
        // CRUD для брони
        case 'add_armor':
            $stmt = $pdo->prepare("
                INSERT INTO items_armors (item_key, name, defense, rad_resistance, weight, value, icon, description, slot_type, min_str)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['item_key'], $_POST['name'], $_POST['defense'], $_POST['rad_resistance'],
                $_POST['weight'], $_POST['value'], $_POST['icon'], $_POST['description'],
                $_POST['slot_type'], $_POST['min_str']
            ]);
            logAdminAction($userId, 'ADD_ARMOR', 'items_armors', $pdo->lastInsertId(), null, $_POST);
            echo json_encode(['success' => true]);
            break;
            
        case 'update_armor':
            $stmt = $pdo->prepare("
                UPDATE items_armors SET name=?, defense=?, rad_resistance=?, weight=?, value=?, 
                icon=?, description=?, slot_type=?, min_str=? WHERE item_key=?
            ");
            $stmt->execute([
                $_POST['name'], $_POST['defense'], $_POST['rad_resistance'], $_POST['weight'],
                $_POST['value'], $_POST['icon'], $_POST['description'], $_POST['slot_type'],
                $_POST['min_str'], $_POST['item_key']
            ]);
            logAdminAction($userId, 'UPDATE_ARMOR', 'items_armors', $_POST['item_key'], null, $_POST);
            echo json_encode(['success' => true]);
            break;
            
        case 'delete_armor':
            $key = $_POST['item_key'] ?? '';
            if ($key) {
                $stmt = $pdo->prepare("DELETE FROM items_armors WHERE item_key = ?");
                $stmt->execute([$key]);
                logAdminAction($userId, 'DELETE_ARMOR', 'items_armors', $key, ['key'=>$key], null);
                echo json_encode(['success' => true]);
            }
            break;
            
        // CRUD для расходников
        case 'add_consumable':
            $stmt = $pdo->prepare("
                INSERT INTO items_consumables (item_key, name, heal_amount, rad_heal, addiction_chance, weight, value, icon, description, effect_duration, special_effect)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['item_key'], $_POST['name'], $_POST['heal_amount'], $_POST['rad_heal'],
                $_POST['addiction_chance'], $_POST['weight'], $_POST['value'], $_POST['icon'],
                $_POST['description'], $_POST['effect_duration'], $_POST['special_effect']
            ]);
            logAdminAction($userId, 'ADD_CONSUMABLE', 'items_consumables', $pdo->lastInsertId(), null, $_POST);
            echo json_encode(['success' => true]);
            break;
            
        case 'update_consumable':
            $stmt = $pdo->prepare("
                UPDATE items_consumables SET name=?, heal_amount=?, rad_heal=?, addiction_chance=?, 
                weight=?, value=?, icon=?, description=?, effect_duration=?, special_effect=? WHERE item_key=?
            ");
            $stmt->execute([
                $_POST['name'], $_POST['heal_amount'], $_POST['rad_heal'], $_POST['addiction_chance'],
                $_POST['weight'], $_POST['value'], $_POST['icon'], $_POST['description'],
                $_POST['effect_duration'], $_POST['special_effect'], $_POST['item_key']
            ]);
            logAdminAction($userId, 'UPDATE_CONSUMABLE', 'items_consumables', $_POST['item_key'], null, $_POST);
            echo json_encode(['success' => true]);
            break;
            
        case 'delete_consumable':
            $key = $_POST['item_key'] ?? '';
            if ($key) {
                $stmt = $pdo->prepare("DELETE FROM items_consumables WHERE item_key = ?");
                $stmt->execute([$key]);
                logAdminAction($userId, 'DELETE_CONSUMABLE', 'items_consumables', $key, ['key'=>$key], null);
                echo json_encode(['success' => true]);
            }
            break;
            
        // CRUD для локаций
        case 'get_locations':
            $stmt = $pdo->query("SELECT * FROM game_scenes ORDER BY label");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;
            
        case 'add_location':
            $stmt = $pdo->prepare("
                INSERT INTO game_scenes (scene_key, label, prompt, hue, style_name, danger_level, radiation_level, encounter_chance, loot_chance)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['scene_key'], $_POST['label'], $_POST['prompt'], $_POST['hue'],
                $_POST['style_name'], $_POST['danger_level'], $_POST['radiation_level'],
                $_POST['encounter_chance'], $_POST['loot_chance']
            ]);
            logAdminAction($userId, 'ADD_LOCATION', 'game_scenes', $pdo->lastInsertId(), null, $_POST);
            echo json_encode(['success' => true]);
            break;
            
        case 'update_location':
            $stmt = $pdo->prepare("
                UPDATE game_scenes SET label=?, prompt=?, hue=?, style_name=?, danger_level=?, 
                radiation_level=?, encounter_chance=?, loot_chance=? WHERE scene_key=?
            ");
            $stmt->execute([
                $_POST['label'], $_POST['prompt'], $_POST['hue'], $_POST['style_name'],
                $_POST['danger_level'], $_POST['radiation_level'], $_POST['encounter_chance'],
                $_POST['loot_chance'], $_POST['scene_key']
            ]);
            logAdminAction($userId, 'UPDATE_LOCATION', 'game_scenes', $_POST['scene_key'], null, $_POST);
            echo json_encode(['success' => true]);
            break;
            
        case 'delete_location':
            $key = $_POST['scene_key'] ?? '';
            if ($key) {
                $stmt = $pdo->prepare("DELETE FROM game_scenes WHERE scene_key = ?");
                $stmt->execute([$key]);
                logAdminAction($userId, 'DELETE_LOCATION', 'game_scenes', $key, ['key'=>$key], null);
                echo json_encode(['success' => true]);
            }
            break;
            
        // Статистика для дашборда
        case 'get_dashboard_stats':
            $stats = [];
            $stats['players'] = $pdo->query("SELECT COUNT(*) FROM players")->fetchColumn();
            $stats['monsters'] = $pdo->query("SELECT COUNT(*) FROM game_monsters WHERE is_active=1")->fetchColumn();
            $stats['weapons'] = $pdo->query("SELECT COUNT(*) FROM items_weapons")->fetchColumn();
            $stats['armors'] = $pdo->query("SELECT COUNT(*) FROM items_armors")->fetchColumn();
            $stats['consumables'] = $pdo->query("SELECT COUNT(*) FROM items_consumables")->fetchColumn();
            $stats['locations'] = $pdo->query("SELECT COUNT(*) FROM game_scenes")->fetchColumn();
            $stats['phrases'] = $pdo->query("SELECT COUNT(*) FROM game_phrases")->fetchColumn();
            $stats['settings'] = $pdo->query("SELECT COUNT(*) FROM game_settings")->fetchColumn();
            echo json_encode(['success' => true, 'data' => $stats]);
            break;

        // CRUD для пользователей
        case 'get_users':
            $stmt = $pdo->query("
                SELECT p.*, 
                       (SELECT COUNT(*) FROM game_saves gs WHERE gs.player_id = p.id) as saves_count,
                       (SELECT MAX(updated_at) FROM game_saves gs WHERE gs.player_id = p.id) as last_played
                FROM players p 
                ORDER BY p.created_at DESC
            ");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'update_user':
            $id = $_POST['user_id'] ?? 0;
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role = $_POST['role'] ?? 'player';
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            $new_password = $_POST['new_password'] ?? '';
            
            if ($id && $username) {
                // Проверка на дублирование логина
                $stmt = $pdo->prepare("SELECT id FROM players WHERE username = ? AND id != ?");
                $stmt->execute([$username, $id]);
                if ($stmt->fetch()) {
                    echo json_encode(['error' => 'Пользователь с таким логином уже существует']);
                    exit;
                }
                
                // Получаем старые данные для лога
                $stmt = $pdo->prepare("SELECT * FROM players WHERE id = ?");
                $stmt->execute([$id]);
                $oldData = $stmt->fetch();
                
                // Обновление данных
                if (!empty($new_password)) {
                    $passwordHash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        UPDATE players 
                        SET username = ?, email = ?, role = ?, is_active = ?, password_hash = ?, updated_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$username, $email, $role, $is_active, $passwordHash, $id]);
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE players 
                        SET username = ?, email = ?, role = ?, is_active = ?, updated_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$username, $email, $role, $is_active, $id]);
                }
                
                logAdminAction($userId, 'UPDATE_USER', 'players', $id, $oldData, [
                    'username' => $username,
                    'email' => $email,
                    'role' => $role,
                    'is_active' => $is_active,
                    'password_changed' => !empty($new_password)
                ]);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['error' => 'Некорректные данные']);
            }
            break;

        case 'delete_user':
            $id = $_POST['user_id'] ?? 0;
            if ($id && $id != $userId) { // Нельзя удалить самого себя
                $stmt = $pdo->prepare("SELECT * FROM players WHERE id = ?");
                $stmt->execute([$id]);
                $oldData = $stmt->fetch();
                
                $stmt = $pdo->prepare("DELETE FROM players WHERE id = ?");
                $stmt->execute([$id]);
                
                logAdminAction($userId, 'DELETE_USER', 'players', $id, $oldData, null);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['error' => 'Нельзя удалить себя или некорректный ID']);
            }
            break;
            
        default:
            echo json_encode(['error' => 'Неизвестный запрос']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Админ-панель - Fallout: Пустоши</title>
<link rel="stylesheet" href="css/admin.css">
</head>
<body>

<header>
    <h1>⚙ АДМИН-ПАНЕЛЬ — FALLOUT: ПУСТОШИ</h1>
    <div class="user-info">
        <span>👤 <?= htmlspecialchars($username) ?></span>
        <button class="logout-btn" onclick="location.href='index.php'">🚪 Выход</button>
    </div>
</header>

<div class="container">
    <!-- ДАШБОРД СО СТАТИСТИКОЙ -->
    <div class="stat-grid" id="dashboardStats" style="margin-bottom:20px"></div>
    
    <div class="tabs">
        <button class="tab active" onclick="showPanel('dashboard')">📊 Дашборд</button>
        <button class="tab" onclick="showPanel('users')">👥 Пользователи</button>
        <button class="tab" onclick="showPanel('settings')">⚙ Настройки</button>
        <button class="tab" onclick="showPanel('monsters')">👹 Монстры</button>
        <button class="tab" onclick="showPanel('phrases')">💬 Фразы</button>
        <button class="tab" onclick="showPanel('items')">📦 Предметы</button>
        <button class="tab" onclick="showPanel('locations')">🗺 Локации</button>
        <button class="tab" onclick="showPanel('logs')">📋 Логи</button>
    </div>

    <!-- ДАШБОРД -->
    <div class="panel active" id="panel-dashboard">
        <h2>📊 СТАТИСТИКА ИГРЫ</h2>
        <div class="stat-grid" id="statsGrid"></div>
    </div>

    <!-- ПОЛЬЗОВАТЕЛИ -->
    <div class="panel" id="panel-users">
        <h2>👥 УПРАВЛЕНИЕ ПОЛЬЗОВАТЕЛЯМИ</h2>
        <div style="margin-bottom:15px;font-size:11px;color:var(--text-dim)">
            Управление учётными записями игроков: смена логина, пароля, роли, блокировка
        </div>
        <table class="data-table" id="usersTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Логин</th>
                    <th>Email</th>
                    <th>Роль</th>
                    <th>Статус</th>
                    <th>Сохранений</th>
                    <th>Последняя игра</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        
        <!-- Модальное окно редактирования пользователя -->
        <div id="userModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.8);z-index:1000;align-items:center;justify-content:center">
            <div style="background:#0a140f;border:2px solid var(--border);border-radius:12px;padding:24px;max-width:500px;width:90%">
                <h3 style="color:var(--accent);margin-bottom:15px">✏️ Редактирование пользователя</h3>
                <input type="hidden" id="editUserId">
                <div class="form-group">
                    <label>Логин</label>
                    <input type="text" id="editUsername" placeholder="Логин">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="editEmail" placeholder="Email">
                </div>
                <div class="form-group">
                    <label>Роль</label>
                    <select id="editRole" style="width:100%;padding:10px;background:#051008;border:1px solid var(--border);color:var(--text);border-radius:6px">
                        <option value="player">Игрок</option>
                        <option value="admin">Администратор</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Новый пароль (оставьте пустым для сохранения текущего)</label>
                    <input type="password" id="editPassword" placeholder="Новый пароль">
                </div>
                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px">
                        <input type="checkbox" id="editActive" checked> Активен
                    </label>
                </div>
                <div style="display:flex;gap:10px;margin-top:20px">
                    <button class="modal-btn primary" onclick="saveUser()" style="flex:1">💾 Сохранить</button>
                    <button class="modal-btn" onclick="closeUserModal()" style="flex:1">Отмена</button>
                </div>
            </div>
        </div>
    </div>

    <!-- НАСТРОЙКИ -->
    <div class="panel" id="panel-settings">
        <h2>⚙ ПАРАМЕТРЫ ИГРЫ</h2>
        <div id="settingsList"></div>
    </div>

    <!-- МОНСТРЫ -->
    <div class="panel" id="panel-monsters">
        <h2>👹 УПРАВЛЕНИЕ МОНСТРАМИ</h2>
        <div class="form-row">
            <div class="form-group"><label>Ключ</label><input type="text" id="mKey" placeholder="deathclaw"></div>
            <div class="form-group"><label>Имя</label><input type="text" id="mName" placeholder="Когтемарь"></div>
            <div class="form-group"><label>HP</label><input type="number" id="mHp" value="50"></div>
            <div class="form-group"><label>Броня</label><input type="number" id="mArmor" value="2"></div>
            <div class="form-group"><label>Урон</label><input type="number" id="mDmg" value="10"></div>
            <div class="form-group"><label>XP</label><input type="number" id="mXp" value="25"></div>
            <div class="form-group"><label>Иконка</label><input type="text" id="mIcon" value="👹"></div>
            <div class="form-group"><label>Спавн вес</label><input type="number" id="mWeight" value="10"></div>
            <div class="form-group"><label>Хабитат</label><input type="text" id="mHabitat" value="wasteland"></div>
            <div class="form-group"><label>Лут (JSON)</label><input type="text" id="mLoot" value='["stimpak"]'></div>
            <div class="form-group"><label>Описание</label><input type="text" id="mDesc" value="Опасный монстр"></div>
        </div>
        <button class="btn btn-primary" onclick="saveMonster()">💾 Сохранить</button>
        <table class="data-table">
            <thead><tr><th>Ключ</th><th>Имя</th><th>HP</th><th>Урон</th><th>XP</th><th>Хабитат</th><th>Действия</th></tr></thead>
            <tbody id="monstersTable"></tbody>
        </table>
    </div>

    <!-- ФРАЗЫ -->
    <div class="panel" id="panel-phrases">
        <h2>💬 АТМОСФЕРНЫЕ ФРАЗЫ</h2>
        <div class="form-row">
            <div class="form-group"><label>Тип локации</label>
                <select id="pTile">
                    <option value="дорога">Дорога</option>
                    <option value="лагерь">Лагерь</option>
                    <option value="руины">Руины</option>
                    <option value="радзона">Радзона</option>
                    <option value="база">База</option>
                    <option value="рынок">Рынок</option>
                    <option value="завод">Завод</option>
                    <option value="рейдлагерь">Рейдлагерь</option>
                </select>
            </div>
            <div class="form-group"><label>Фраза</label><input type="text" id="pPhrase" placeholder="Введите фразу..."></div>
        </div>
        <button class="btn btn-primary" onclick="addPhrase()">➕ Добавить</button>
        <table class="data-table">
            <thead><tr><th>ID</th><th>Локация</th><th>Фраза</th><th>Действия</th></tr></thead>
            <tbody id="phrasesTable"></tbody>
        </table>
    </div>

    <!-- ПРЕДМЕТЫ -->
    <div class="panel" id="panel-items">
        <h2>📦 ПРЕДМЕТЫ</h2>
        <div style="margin-bottom:15px">
            <button class="btn btn-small" onclick="loadItems('all')">Все</button>
            <button class="btn btn-small" onclick="loadItems('weapons')">Оружие</button>
            <button class="btn btn-small" onclick="loadItems('armors')">Броня</button>
            <button class="btn btn-small" onclick="loadItems('consumables')">Расходники</button>
        </div>
        <table class="data-table">
            <thead><tr><th>Тип</th><th>Ключ</th><th>Название</th><th>Параметры</th><th>Цена</th></tr></thead>
            <tbody id="itemsTable"></tbody>
        </table>
    </div>

    <!-- ЛОКАЦИИ -->
    <div class="panel" id="panel-locations">
        <h2>🗺 ЛОКАЦИИ И СЦЕНЫ</h2>
        <div class="form-row">
            <div class="form-group"><label>Ключ</label><input type="text" id="lKey" placeholder="wasteland_road"></div>
            <div class="form-group"><label>Название</label><input type="text" id="lLabel" placeholder="ЗАБРОШЕННОЕ ШОССЕ"></div>
            <div class="form-group"><label>Hue</label><input type="number" id="lHue" value="85"></div>
            <div class="form-group"><label>Стиль</label><input type="text" id="lStyle" value="road"></div>
            <div class="form-group"><label>Опасность</label><input type="number" id="lDanger" value="2"></div>
            <div class="form-group"><label>Радиация</label><input type="number" id="lRad" value="5"></div>
            <div class="form-group"><label>Шанс встречи %</label><input type="number" id="lEncounter" value="20"></div>
            <div class="form-group"><label>Шанс лута %</label><input type="number" id="lLoot" value="30"></div>
            <div class="form-group" style="grid-column:span 2"><label>Prompt для AI</label><input type="text" id="lPrompt" placeholder="Fallout art: desolate highway..."></div>
        </div>
        <button class="btn btn-primary" onclick="saveLocation()">💾 Сохранить</button>
        <table class="data-table">
            <thead><tr><th>Ключ</th><th>Название</th><th>Опасность</th><th>Рад</th><th>Встречи</th><th>Лут</th><th>Действия</th></tr></thead>
            <tbody id="locationsTable"></tbody>
        </table>
    </div>

    <!-- ЛОГИ -->
    <div class="panel" id="panel-logs">
        <h2>📋 ЖУРНАЛ ДЕЙСТВИЙ</h2>
        <div id="logsList"></div>
    </div>
</div>

<script>
function showPanel(name) {
    document.querySelectorAll('.panel').forEach(p=>p.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
    document.getElementById('panel-'+name).classList.add('active');
    event.target.classList.add('active');
    
    if(name==='dashboard') loadDashboard();
    if(name==='users') loadUsers();
    if(name==='settings') loadSettings();
    if(name==='monsters') loadMonsters();
    if(name==='phrases') loadPhrases();
    if(name==='items') loadItems('all');
    if(name==='locations') loadLocations();
    if(name==='logs') loadLogs();
}

async function loadSettings() {
    const res = await fetch('?ajax=get_settings');
    const data = await res.json();
    const container = document.getElementById('settingsList');
    container.innerHTML = '<div class="stat-grid">' + data.data.map(s => `
        <div class="stat-card">
            <div class="lbl">${s.setting_key}</div>
            <div class="val" style="font-size:16px">${s.setting_value}</div>
            <div style="font-size:9px;color:#4a6a4a;margin-top:5px">${s.description||''}</div>
            <input type="text" value="${s.setting_value}" onchange="updateSetting('${s.setting_key}',this.value)" 
                   style="margin-top:10px;width:100%;padding:5px;font-size:10px;background:rgba(0,10,0,.5);border:1px solid #1a3a1a;color:var(--text)">
        </div>
    `).join('') + '</div>';
}

async function updateSetting(key, value) {
    await fetch('?ajax=update_setting', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `setting_key=${encodeURIComponent(key)}&setting_value=${encodeURIComponent(value)}`
    });
}

async function loadMonsters() {
    const res = await fetch('?ajax=get_monsters');
    const data = await res.json();
    document.getElementById('monstersTable').innerHTML = data.data.map(m => `
        <tr>
            <td>${m.monster_key}</td>
            <td>${m.icon} ${m.name}</td>
            <td>${m.base_hp}</td>
            <td>${m.base_dmg}</td>
            <td>${m.xp_reward}</td>
            <td><span class="badge">${m.habitat}</span></td>
            <td>
                <button class="btn btn-small btn-danger" onclick="deleteMonster('${m.monster_key}')">🗑</button>
            </td>
        </tr>
    `).join('');
}

async function saveMonster() {
    const data = {
        monster_key: document.getElementById('mKey').value,
        name: document.getElementById('mName').value,
        base_hp: document.getElementById('mHp').value,
        base_armor: document.getElementById('mArmor').value,
        base_dmg: document.getElementById('mDmg').value,
        xp_reward: document.getElementById('mXp').value,
        icon: document.getElementById('mIcon').value,
        spawn_weight: document.getElementById('mWeight').value,
        habitat: document.getElementById('mHabitat').value,
        loot_table: document.getElementById('mLoot').value,
        description: document.getElementById('mDesc').value
    };
    
    await fetch('?ajax=add_monster', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams(data)
    });
    loadMonsters();
    alert('Монстр сохранён!');
}

async function deleteMonster(key) {
    if(!confirm('Удалить монстра?')) return;
    await fetch('?ajax=delete_monster', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `monster_key=${key}`
    });
    loadMonsters();
}

async function loadPhrases() {
    const res = await fetch('?ajax=get_phrases');
    const data = await res.json();
    document.getElementById('phrasesTable').innerHTML = data.data.map(p => `
        <tr>
            <td>${p.id}</td>
            <td><span class="badge">${p.tile_type}</span></td>
            <td>${p.phrase}</td>
            <td><button class="btn btn-small btn-danger" onclick="deletePhrase(${p.id})">🗑</button></td>
        </tr>
    `).join('');
}

async function addPhrase() {
    await fetch('?ajax=add_phrase', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `tile_type=${document.getElementById('pTile').value}&phrase=${encodeURIComponent(document.getElementById('pPhrase').value)}`
    });
    loadPhrases();
    document.getElementById('pPhrase').value = '';
}

async function deletePhrase(id) {
    await fetch('?ajax=delete_phrase', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `id=${id}`
    });
    loadPhrases();
}

async function loadItems(type) {
    const res = await fetch(`?ajax=get_items&type=${type}`);
    const data = await res.json();
    document.getElementById('itemsTable').innerHTML = data.data.map(i => `
        <tr>
            <td><span class="badge">${i.item_type}</span></td>
            <td>${i.item_key}</td>
            <td>${i.name}</td>
            <td>${getParams(i)}</td>
            <td>${i.value||0}</td>
        </tr>
    `).join('');
}

function getParams(item) {
    if(item.dmg_dice) return `Урон: ${item.dmg_dice}d${item.dmg_mod}`;
    if(item.defense !== undefined) return `Защита: ${item.defense}, Рад: ${item.rad_resistance}`;
    if(item.heal_amount) return `Лечение: ${item.heal_amount}, Рад: ${item.rad_heal}`;
    return '-';
}

async function loadLogs() {
    const res = await fetch('?ajax=get_logs');
    const data = await res.json();
    document.getElementById('logsList').innerHTML = data.data.map(l => `
        <div class="log-entry">
            <span class="time">${l.created_at}</span> | 
            <span class="action">${l.action}</span> | 
            Админ: ${l.admin_name||'N/A'} | 
            Таблица: ${l.table_name||'-'} | 
            ${l.record_id ? 'ID: '+l.record_id : ''}
        </div>
    `).join('');
}

// Управление пользователями
async function loadUsers() {
    const res = await fetch('?ajax=get_users');
    const data = await res.json();
    if (data.success) {
        document.getElementById('usersTable').querySelector('tbody').innerHTML = data.data.map(u => `
            <tr>
                <td>${u.id}</td>
                <td><strong>${escapeHtml(u.username)}</strong></td>
                <td>${escapeHtml(u.email||'—')}</td>
                <td><span class="badge ${u.role==='admin'?'badge-danger':'badge-warning'}">${u.role==='admin'?'ADMIN':'Игрок'}</span></td>
                <td>${u.is_active==1?'<span style="color:var(--success)">✓ Активен</span>':'<span style="color:var(--error)">✗ Заблокирован</span>'}</td>
                <td>${u.saves_count||0}</td>
                <td>${u.last_played?formatDate(u.last_played):'—'}</td>
                <td class="actions">
                    <button class="btn btn-small" onclick="editUser(${u.id},'${escapeJs(u.username)}','${escapeJs(u.email||'')}',${u.role=='admin'?1:0},${u.is_active})">✏️</button>
                    <button class="btn btn-small btn-danger" onclick="deleteUser(${u.id},'${escapeJs(u.username)}')">🗑</button>
                </td>
            </tr>
        `).join('');
    }
}

function editUser(id, username, email, isAdmin, isActive) {
    document.getElementById('editUserId').value = id;
    document.getElementById('editUsername').value = username;
    document.getElementById('editEmail').value = email;
    document.getElementById('editRole').value = isAdmin ? 'admin' : 'player';
    document.getElementById('editPassword').value = '';
    document.getElementById('editActive').checked = isActive == 1;
    document.getElementById('userModal').style.display = 'flex';
}

function closeUserModal() {
    document.getElementById('userModal').style.display = 'none';
}

async function saveUser() {
    const data = {
        user_id: document.getElementById('editUserId').value,
        username: document.getElementById('editUsername').value,
        email: document.getElementById('editEmail').value,
        role: document.getElementById('editRole').value,
        new_password: document.getElementById('editPassword').value,
        is_active: document.getElementById('editActive').checked ? 1 : 0
    };
    
    const res = await fetch('?ajax=update_user', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams(data)
    });
    const result = await res.json();
    if (result.success) {
        alert('Пользователь обновлён!');
        closeUserModal();
        loadUsers();
    } else {
        alert('Ошибка: ' + (result.error || 'Неизвестная ошибка'));
    }
}

async function deleteUser(id, username) {
    if (!confirm('Вы уверены, что хотите удалить пользователя "' + username + '"?\\nЭто действие необратимо!')) return;
    
    const res = await fetch('?ajax=delete_user', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `user_id=${id}`
    });
    const result = await res.json();
    if (result.success) {
        alert('Пользователь удалён');
        loadUsers();
    } else {
        alert('Ошибка: ' + (result.error || 'Неизвестная ошибка'));
    }
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function escapeJs(text) {
    if (!text) return '';
    return text.replace(/'/g, "\\'").replace(/"/g, '\\"').replace(/\n/g, '\\n');
}

function formatDate(dateStr) {
    const d = new Date(dateStr);
    return d.toLocaleDateString('ru-RU') + ' ' + d.toLocaleTimeString('ru-RU', {hour:'2-digit',minute:'2-digit'});
}

// Автозагрузка при старте
loadDashboard();

async function loadDashboard() {
    const res = await fetch('?ajax=get_dashboard_stats');
    const data = await res.json();
    if(data.success) {
        const stats = data.data;
        document.getElementById('statsGrid').innerHTML = `
            <div class="stat-card"><div class="val">${stats.players}</div><div class="lbl">👥 Игроков</div></div>
            <div class="stat-card"><div class="val">${stats.monsters}</div><div class="lbl">👹 Монстров</div></div>
            <div class="stat-card"><div class="val">${stats.weapons}</div><div class="lbl">⚔️ Оружия</div></div>
            <div class="stat-card"><div class="val">${stats.armors}</div><div class="lbl">🛡 Брони</div></div>
            <div class="stat-card"><div class="val">${stats.consumables}</div><div class="lbl">💊 Расходников</div></div>
            <div class="stat-card"><div class="val">${stats.locations}</div><div class="lbl">🗺 Локаций</div></div>
            <div class="stat-card"><div class="val">${stats.phrases}</div><div class="lbl">💬 Фраз</div></div>
            <div class="stat-card"><div class="val">${stats.settings}</div><div class="lbl">⚙ Настроек</div></div>
        `;
    }
}

async function loadLocations() {
    const res = await fetch('?ajax=get_locations');
    const data = await res.json();
    document.getElementById('locationsTable').innerHTML = data.data.map(l => `
        <tr>
            <td>${l.scene_key}</td>
            <td>${l.label}</td>
            <td><span class="badge ${l.danger_level > 5 ? 'badge-danger' : l.danger_level > 3 ? 'badge-warning' : ''}">${l.danger_level}</span></td>
            <td>${l.radiation_level}</td>
            <td>${l.encounter_chance}%</td>
            <td>${l.loot_chance}%</td>
            <td class="actions">
                <button class="btn btn-small btn-danger" onclick="deleteLocation('${l.scene_key}')">🗑</button>
            </td>
        </tr>
    `).join('');
}

async function saveLocation() {
    const data = {
        scene_key: document.getElementById('lKey').value,
        label: document.getElementById('lLabel').value,
        hue: document.getElementById('lHue').value,
        style_name: document.getElementById('lStyle').value,
        danger_level: document.getElementById('lDanger').value,
        radiation_level: document.getElementById('lRad').value,
        encounter_chance: document.getElementById('lEncounter').value,
        loot_chance: document.getElementById('lLoot').value,
        prompt: document.getElementById('lPrompt').value
    };

    await fetch('?ajax=add_location', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams(data)
    });
    loadLocations();
    alert('Локация сохранена!');
}

async function deleteLocation(key) {
    if(!confirm('Удалить локацию?')) return;
    await fetch('?ajax=delete_location', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `scene_key=${key}`
    });
    loadLocations();
}
</script>
</body>
</html>
