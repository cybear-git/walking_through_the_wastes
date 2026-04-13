<?php
/**
 * Админ-панель для управления игрой Fallout: Пустоши
 * Управление контентом и настройками игры
 */

session_start();
require_once 'config.php';
initDatabase();

// Проверка прав администратора
$userId = $_SESSION['user_id'] ?? null;
if (!$userId || !isAdmin($userId)) {
    // Если не админ, пробуем авторизоваться через POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username']) && isset($_POST['password'])) {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("SELECT id, username, role FROM players WHERE username = ? AND is_active = 1");
        $stmt->execute([$_POST['username']]);
        $user = $stmt->fetch();
        
        if ($user && $user['role'] === 'admin' && password_verify($_POST['password'], $user['password_hash'] ?? '')) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $userId = $user['id'];
        } else {
            die(json_encode(['error' => 'Неверные учётные данные или недостаточно прав']));
        }
    } else {
        // Показываем форму входа
        ?>
        <!DOCTYPE html>
        <html lang="ru">
        <head>
            <meta charset="utf-8">
            <title>Вход в админ-панель</title>
            <style>
                body{background:#080c09;color:#c8e6c9;font-family:monospace;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}
                .box{background:rgba(15,22,16,0.95);border:1px solid rgba(80,200,100,0.3);padding:30px;border-radius:12px;width:350px}
                h2{color:#76ff03;text-align:center;margin-bottom:20px}
                input{width:100%;padding:10px;margin:8px 0;border:1px solid #1a3a1a;border-radius:6px;background:rgba(0,10,0,0.5);color:#c8e6c9;font-family:monospace;box-sizing:border-box}
                button{width:100%;padding:12px;margin-top:10px;border:1px solid #2a4a2a;border-radius:8px;background:rgba(76,175,80,0.2);color:#76ff03;font-family:monospace;cursor:pointer}
                button:hover{background:rgba(76,175,80,0.3)}
                .error{color:#ff5252;text-align:center;margin-top:10px}
            </style>
        </head>
        <body>
            <div class="box">
                <h2>⚙ АДМИН-ПАНЕЛЬ</h2>
                <form method="POST">
                    <input type="text" name="username" placeholder="Логин администратора" required>
                    <input type="password" name="password" placeholder="Пароль" required>
                    <button type="submit">ВОЙТИ</button>
                </form>
                <?php if(isset($_GET['error'])): ?>
                    <div class="error"><?= htmlspecialchars($_GET['error']) ?></div>
                <?php endif; ?>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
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
<style>
:root{--bg:#080c09;--panel:rgba(15,22,16,0.95);--border:rgba(80,200,100,0.2);--text:#c8e6c9;--accent:#4caf50;--accent2:#76ff03;--danger:#ff5252;--warn:#ffd740}
*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg);color:var(--text);font-family:'Share Tech Mono',monospace;min-height:100vh}
header{background:rgba(4,10,5,.97);border-bottom:1px solid var(--border);padding:15px 20px;display:flex;justify-content:space-between;align-items:center}
header h1{font-size:18px;color:var(--accent2);letter-spacing:2px}
.user-info{display:flex;gap:15px;align-items:center}
.user-info span{color:var(--accent)}
.logout-btn{padding:8px 16px;border:1px solid var(--danger);background:transparent;color:var(--danger);border-radius:6px;cursor:pointer}
.container{max-width:1400px;margin:0 auto;padding:20px}
.tabs{display:flex;gap:5px;margin-bottom:20px;border-bottom:1px solid var(--border);padding-bottom:10px}
.tab{padding:10px 20px;border:none;background:rgba(0,20,0,.5);color:var(--text);border-radius:6px;cursor:pointer;font-family:inherit}
.tab.active{background:rgba(76,175,80,.2);color:var(--accent2);border:1px solid var(--accent)}
.panel{display:none;background:var(--panel);border:1px solid var(--border);border-radius:12px;padding:20px}
.panel.active{display:block}
h2{color:var(--accent2);margin-bottom:15px;font-size:16px;letter-spacing:1px}
.data-table{width:100%;border-collapse:collapse;margin-top:15px}
.data-table th,.data-table td{padding:10px;text-align:left;border-bottom:1px solid rgba(80,200,100,0.1);font-size:12px}
.data-table th{color:var(--accent2);text-transform:uppercase;font-size:10px;letter-spacing:1px}
.data-table tr:hover{background:rgba(76,175,80,0.05)}
.form-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;margin-bottom:15px}
.form-group label{display:block;font-size:10px;color:#4a6a4a;text-transform:uppercase;margin-bottom:5px}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:10px;border:1px solid #1a3a1a;border-radius:6px;background:rgba(0,10,0,.5);color:var(--text);font-family:inherit;font-size:12px}
.btn{padding:10px 20px;border:none;border-radius:6px;cursor:pointer;font-family:inherit;font-size:11px}
.btn-primary{background:rgba(76,175,80,.2);color:var(--accent2);border:1px solid var(--accent)}
.btn-danger{background:rgba(255,80,80,.15);color:var(--danger);border:1px solid var(--danger)}
.btn-small{padding:5px 10px;font-size:10px}
.stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px}
.stat-card{background:rgba(0,20,0,.5);border:1px solid var(--border);border-radius:8px;padding:15px;text-align:center}
.stat-card .val{font-size:24px;color:var(--accent2);font-weight:bold}
.stat-card .lbl{font-size:10px;color:#4a6a4a;text-transform:uppercase;margin-top:5px}
.log-entry{padding:8px;border-bottom:1px solid rgba(80,200,100,0.1);font-size:11px}
.log-entry .time{color:#4a6a4a}
.log-entry .action{color:var(--accent2)}
.badge{padding:2px 6px;border-radius:3px;font-size:9px;background:rgba(76,175,80,.2);color:var(--accent)}
</style>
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
    <div class="tabs">
        <button class="tab active" onclick="showPanel('settings')">⚙ Настройки</button>
        <button class="tab" onclick="showPanel('monsters')">👹 Монстры</button>
        <button class="tab" onclick="showPanel('phrases')">💬 Фразы</button>
        <button class="tab" onclick="showPanel('items')">📦 Предметы</button>
        <button class="tab" onclick="showPanel('logs')">📋 Логи</button>
    </div>

    <!-- НАСТРОЙКИ -->
    <div class="panel active" id="panel-settings">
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
    
    if(name==='settings') loadSettings();
    if(name==='monsters') loadMonsters();
    if(name==='phrases') loadPhrases();
    if(name==='items') loadItems('all');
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

// Автозагрузка при старте
loadSettings();
</script>
</body>
</html>
