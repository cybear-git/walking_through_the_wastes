<?php
/**
 * Fallout: Пустоши - Игровой движок на PHP
 * Полностью серверная логика игры с AJAX интерфейсом
 */

session_start();
require_once 'config.php';
require_once 'game_enhancements.php'; // Подключение улучшенных игровых механик
initDatabase();

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$pdo = getDbConnection();
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';

// Проверка авторизации для некоторых действий
$userId = $_SESSION['user_id'] ?? null;
$username = $_SESSION['username'] ?? null;

try {
    switch ($action) {
        // Инициализация игры
        case 'init':
            echo initGame($pdo, $input, $userId);
            break;
        
        // Движение
        case 'move':
            echo handleMove($pdo, $input, $userId);
            break;
        
        // Поиск
        case 'search':
            echo handleSearch($pdo, $input, $userId);
            break;
        
        // Атака в бою
        case 'attack':
            echo handleAttack($pdo, $input, $userId);
            break;
        
        // Побег из боя
        case 'flee':
            echo handleFlee($pdo, $input, $userId);
            break;
        
        // Использование предмета
        case 'use_item':
            echo handleUseItem($pdo, $input, $userId);
            break;
        
        // Экипировка предмета
        case 'equip_item':
            echo handleEquipItem($pdo, $input, $userId);
            break;
        
        // Снять экипировку
        case 'unequip':
            echo handleUnequip($pdo, $input, $userId);
            break;
        
        // Выбросить предмет
        case 'drop_item':
            echo handleDropItem($pdo, $input, $userId);
            break;
        
        // Создание персонажа
        case 'create_character':
            echo handleCreateCharacter($pdo, $input, $userId);
            break;
        
        // Получение состояния игры
        case 'get_state':
            echo getGameState($pdo, $userId);
            break;
        
        // Сохранение игры
        case 'save':
            echo saveGame($pdo, $input, $userId);
            break;
        
        // Загрузка игры
        case 'load':
            echo loadGame($pdo, $userId);
            break;
        
        default:
            echo json_encode(['error' => 'Неизвестное действие', 'action' => $action]);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
}

// ════════════ КОНСТАНТЫ ИГРЫ ════════════
const WEAPONS = [
    'fists'     => ['id'=>'fists',    'name'=>'Кулаки',            'dmgDice'=>4, 'dmgMod'=>0, 'critChance'=>5.0, 'critMult'=>1.5, 'minStr'=>0, 'rangeType'=>'melee', 'val'=>0,   'desc'=>'1d4',    'type'=>'weapon', 'weight'=>0],
    'tire_iron' => ['id'=>'tire_iron','name'=>'Монтировка',        'dmgDice'=>6, 'dmgMod'=>1, 'critChance'=>5.0, 'critMult'=>1.5, 'minStr'=>3, 'rangeType'=>'melee', 'val'=>10,  'desc'=>'1d6+1',  'type'=>'weapon', 'weight'=>2.5],
    'knife'     => ['id'=>'knife',    'name'=>'Боевой нож',         'dmgDice'=>4, 'dmgMod'=>3, 'critChance'=>10.0, 'critMult'=>1.8, 'minStr'=>1, 'rangeType'=>'melee', 'val'=>25,  'desc'=>'1d4+3',  'type'=>'weapon', 'weight'=>0.5],
    'pipe_gun'  => ['id'=>'pipe_gun', 'name'=>'Труба-пистолет',    'dmgDice'=>6, 'dmgMod'=>2, 'critChance'=>5.0, 'critMult'=>1.5, 'minStr'=>2, 'rangeType'=>'short', 'val'=>30,  'desc'=>'1d6+2',  'type'=>'weapon', 'weight'=>3.0],
    'bb_gun'    => ['id'=>'bb_gun',   'name'=>'Пистолет BB',       'dmgDice'=>6, 'dmgMod'=>1, 'critChance'=>5.0, 'critMult'=>1.5, 'minStr'=>1, 'rangeType'=>'short', 'val'=>20,  'desc'=>'1d6+1',  'type'=>'weapon', 'weight'=>2.0],
    'mm10'      => ['id'=>'mm10',     'name'=>'10мм Пистолет',     'dmgDice'=>8, 'dmgMod'=>2, 'critChance'=>7.0, 'critMult'=>1.6, 'minStr'=>2, 'rangeType'=>'short', 'val'=>60,  'desc'=>'1d8+2',  'type'=>'weapon', 'weight'=>2.5],
    'laser'     => ['id'=>'laser',    'name'=>'Лазерный пистолет', 'dmgDice'=>8, 'dmgMod'=>3, 'critChance'=>10.0, 'critMult'=>2.0, 'minStr'=>3, 'rangeType'=>'short', 'val'=>90,  'desc'=>'1d8+3',  'type'=>'weapon', 'weight'=>3.5],
    'shotgun'   => ['id'=>'shotgun',  'name'=>'Дробовик',          'dmgDice'=>10,'dmgMod'=>3, 'critChance'=>5.0, 'critMult'=>1.8, 'minStr'=>4, 'rangeType'=>'short', 'val'=>100, 'desc'=>'1d10+3', 'type'=>'weapon', 'weight'=>4.5],
    'hunting'   => ['id'=>'hunting',  'name'=>'Охотничья винтовка','dmgDice'=>12,'dmgMod'=>2, 'critChance'=>15.0, 'critMult'=>2.0, 'minStr'=>3, 'rangeType'=>'long', 'val'=>120, 'desc'=>'1d12+2', 'type'=>'weapon', 'weight'=>5.0],
    'plasma'    => ['id'=>'plasma',   'name'=>'Плазменный пистолет','dmgDice'=>10,'dmgMod'=>4, 'critChance'=>12.0, 'critMult'=>2.2, 'minStr'=>4, 'rangeType'=>'medium', 'val'=>150, 'desc'=>'1d10+4', 'type'=>'weapon', 'weight'=>3.0],
    'minigun'   => ['id'=>'minigun',  'name'=>'Миниган',           'dmgDice'=>6, 'dmgMod'=>6, 'critChance'=>3.0, 'critMult'=>1.5, 'minStr'=>8, 'rangeType'=>'medium', 'val'=>200, 'desc'=>'1d6+6×3','type'=>'weapon', 'weight'=>12.0],
];

const ARMORS = [
    'vault'     => ['id'=>'vault',    'name'=>'Комбинезон Убежища', 'def'=>2, 'radDef'=>1, 'minStr'=>0, 'slotType'=>'body', 'val'=>60,  'type'=>'armor', 'weight'=>3.0],
    'raider'    => ['id'=>'raider',   'name'=>'Рейдерские лохмотья','def'=>1, 'radDef'=>0, 'minStr'=>0, 'slotType'=>'body', 'val'=>20,  'type'=>'armor', 'weight'=>2.0],
    'road'      => ['id'=>'road',     'name'=>'Дорожный жакет',     'def'=>2, 'radDef'=>0, 'minStr'=>0, 'slotType'=>'body', 'val'=>40,  'type'=>'armor', 'weight'=>2.5],
    'leather'   => ['id'=>'leather',  'name'=>'Кожаный жилет',      'def'=>3, 'radDef'=>0, 'minStr'=>1, 'slotType'=>'body', 'val'=>55,  'type'=>'armor', 'weight'=>3.0],
    'mercenary' => ['id'=>'mercenary','name'=>'Броня наёмника',     'def'=>3, 'radDef'=>1, 'minStr'=>2, 'slotType'=>'body', 'val'=>80,  'type'=>'armor', 'weight'=>4.0],
    'combat'    => ['id'=>'combat',   'name'=>'Боевая броня',       'def'=>5, 'radDef'=>1, 'minStr'=>5, 'slotType'=>'body', 'val'=>120, 'type'=>'armor', 'weight'=>6.0],
    'metal'     => ['id'=>'metal',    'name'=>'Металлическая броня','def'=>4, 'radDef'=>0, 'minStr'=>4, 'slotType'=>'body', 'val'=>95,  'type'=>'armor', 'weight'=>7.0],
    'hazmat'    => ['id'=>'hazmat',   'name'=>'Хазмат-костюм',      'def'=>2, 'radDef'=>6, 'minStr'=>2, 'slotType'=>'body', 'val'=>150, 'type'=>'armor', 'weight'=>5.0],
    'tshirt'    => ['id'=>'tshirt',   'name'=>'Майка в клеточку',   'def'=>0, 'radDef'=>0, 'minStr'=>0, 'slotType'=>'body', 'val'=>2,   'type'=>'armor', 'weight'=>0.5],
    'pa_frame'  => ['id'=>'pa_frame', 'name'=>'Силовая броня (рама)','def'=>8, 'radDef'=>3, 'minStr'=>7, 'slotType'=>'body', 'val'=>400, 'type'=>'armor', 'weight'=>15.0],
];

const CONSUMABLES = [
    'stimpak'  => ['id'=>'stimpak',  'name'=>'Стимпак',      'heal'=>30, 'radHeal'=>0,  'addictionChance'=>0.0, 'effectDuration'=>0, 'specialEffect'=>null, 'boost'=>null, 'val'=>40, 'type'=>'consumable', 'weight'=>0.3],
    'radaway'  => ['id'=>'radaway',  'name'=>'РадАвей',      'heal'=>0,  'radHeal'=>40, 'addictionChance'=>0.0, 'effectDuration'=>0, 'specialEffect'=>null, 'boost'=>null, 'val'=>50, 'type'=>'consumable', 'weight'=>0.3],
    'nuka'     => ['id'=>'nuka',     'name'=>'Нюка-Кола',    'heal'=>10, 'radHeal'=>0,  'addictionChance'=>0.0, 'effectDuration'=>0, 'specialEffect'=>null, 'boost'=>null, 'val'=>15, 'type'=>'consumable', 'weight'=>0.5, 'leavesCap'=>true],
    'nuka_qt'  => ['id'=>'nuka_qt',  'name'=>'Нюка-Квантум', 'heal'=>25, 'radHeal'=>10, 'addictionChance'=>0.0, 'effectDuration'=>0, 'specialEffect'=>null, 'boost'=>null, 'val'=>80, 'type'=>'consumable', 'weight'=>0.5, 'leavesCap'=>true, 'rare'=>true],
    'mentats'  => ['id'=>'mentats',  'name'=>'Ментаты',      'heal'=>0,  'radHeal'=>0,  'addictionChance'=>5.0, 'effectDuration'=>5, 'specialEffect'=>'intelligence_boost', 'boost'=>'per', 'val'=>20, 'type'=>'consumable', 'weight'=>0.1],
    'buffout'  => ['id'=>'buffout',  'name'=>'Баффаут',      'heal'=>20, 'radHeal'=>0,  'addictionChance'=>10.0, 'effectDuration'=>3, 'specialEffect'=>'strength_boost', 'boost'=>'str', 'val'=>35, 'type'=>'consumable', 'weight'=>0.2],
];

const ENEMIES = [
    ['type'=>'Крот-крыса',      'hp'=>12, 'armor'=>0, 'dmg'=>3,  'xp'=>5,  'icon'=>'🐀', 'loot'=>['nuka','knife','stimpak']],
    ['type'=>'Дикий гуль',      'hp'=>20, 'armor'=>0, 'dmg'=>6,  'xp'=>8,  'icon'=>'🧟', 'loot'=>['radaway','road','stimpak']],
    ['type'=>'Рейдер',          'hp'=>28, 'armor'=>1, 'dmg'=>7,  'xp'=>12, 'icon'=>'💀', 'loot'=>['pipe_gun','raider','stimpak','mentats']],
    ['type'=>'Рейдер-снайпер',  'hp'=>20, 'armor'=>1, 'dmg'=>10, 'xp'=>14, 'icon'=>'🎯', 'loot'=>['hunting','mm10','mentats']],
    ['type'=>'Радскорпион',     'hp'=>38, 'armor'=>2, 'dmg'=>9,  'xp'=>16, 'icon'=>'🦂', 'loot'=>['stimpak','radaway','leather']],
    ['type'=>'Супермутант',     'hp'=>55, 'armor'=>3, 'dmg'=>13, 'xp'=>28, 'icon'=>'👹', 'loot'=>['shotgun','combat','buffout']],
    ['type'=>'Банши',           'hp'=>15, 'armor'=>0, 'dmg'=>12, 'xp'=>18, 'icon'=>'👻', 'loot'=>['nuka_qt','plasma','mentats']],
    ['type'=>'Когтемарь',       'hp'=>70, 'armor'=>4, 'dmg'=>16, 'xp'=>40, 'icon'=>'🦅', 'loot'=>['pa_frame','plasma','stimpak']],
];

const SCENES = [
    'vault_exit'       => ['label'=>'// ВЫХОД ИЗ УБЕЖИЩА 101', 'hue'=>200, 'style'=>'vault'],
    'wasteland_road'   => ['label'=>'// ЗАБРОШЕННОЕ ШОССЕ', 'hue'=>85, 'style'=>'road'],
    'abandoned_camp'   => ['label'=>'// БРОШЕННЫЙ ЛАГЕРЬ', 'hue'=>45, 'style'=>'camp'],
    'raider_camp'      => ['label'=>'// ЛАГЕРЬ РЕЙДЕРОВ', 'hue'=>20, 'style'=>'raidcamp'],
    'city_ruins'       => ['label'=>'// РУИНЫ СТАРОГО МИРА', 'hue'=>210, 'style'=>'ruin'],
    'radiation_zone'   => ['label'=>'// РАДИАЦИОННАЯ ЗОНА', 'hue'=>270, 'style'=>'rad'],
    'military_base'    => ['label'=>'// ВОЕННЫЙ ОБЪЕКТ', 'hue'=>155, 'style'=>'base'],
    'factory_ruins'    => ['label'=>'// РАЗРУШЕННЫЙ ЗАВОД', 'hue'=>175, 'style'=>'factory'],
    'market_outpost'   => ['label'=>'// РЫНОЧНЫЙ ФОРПОСТ', 'hue'=>38, 'style'=>'market'],
    'combat_zone'      => ['label'=>'// СХВАТКА', 'hue'=>10, 'style'=>'combat'],
];

const TILE_TO_SCENE = [
    'убежище' => 'vault_exit',
    'дорога' => 'wasteland_road',
    'лагерь' => 'abandoned_camp',
    'руины' => 'city_ruins',
    'радзона' => 'radiation_zone',
    'база' => 'military_base',
    'рынок' => 'market_outpost',
    'завод' => 'factory_ruins',
    'рейдлагерь' => 'raider_camp',
];

const ATMOS_PHRASES = [
    'дорога' => ['Пыль, ветер и запах горелой резины.', 'На горизонте — ничего.', 'Радиация сегодня умеренная.'],
    'лагерь' => ['Кто-то здесь ночевал совсем недавно.', 'Догорающий костёр. Тепло. Уютно. Опасно.'],
    'руины' => ['Раньше здесь был город. Теперь это просто «раньше».', 'Обломки цивилизации под ногами.'],
    'радзона' => ['Счётчик Гейгера заходится истерикой.', 'Воздух светится. Это смертельно.'],
    'база' => ['Старая военная база. Что-то пошло не так.', 'Пахнет старой смазкой и разочарованием.'],
    'убежище' => ['Массивные стальные двери открываются.', 'Первый шаг наружу.'],
    'рынок' => ['Торговцы кричат наперебой.', 'Мусор одного — сокровище другого.'],
    'завод' => ['Ржавые машины молчат двести лет.', 'Токсичные лужи светятся.'],
    'рейдлагерь' => ['Украшения из черепов — дурной вкус.', 'Здесь пахнет кровью и порохом.'],
];

// ════════════ ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ ════════════

function rollDice($count, $sides) {
    $total = 0;
    for ($i = 0; $i < $count; $i++) {
        $total += random_int(1, $sides);
    }
    return $total;
}

function getItem($id) {
    if (isset(CONSUMABLES[$id])) return CONSUMABLES[$id];
    if (isset(WEAPONS[$id])) return WEAPONS[$id];
    if (isset(ARMORS[$id])) return ARMORS[$id];
    return null;
}

function getCurrentWeight($hero) {
    $total = 0;
    foreach ($hero['inventory'] as $id) {
        $item = getItem($id);
        if ($item) $total += $item['weight'] ?? 0;
    }
    $wpn = WEAPONS[$hero['weapon']] ?? null;
    $arm = ARMORS[$hero['armor']] ?? null;
    if ($wpn) $total += $wpn['weight'] ?? 0;
    if ($arm) $total += $arm['weight'] ?? 0;
    return $total;
}

function getInventoryLimit($hero) {
    return 50 + ($hero['str'] * 5);
}

function getPhrase($tile) {
    $phrases = ATMOS_PHRASES[$tile] ?? ['Вы продолжаете путь...'];
    return $phrases[array_rand($phrases)];
}

function selectEnemyForTile($tile, $playerLevel, $distance) {
    $enemyType = null;
    
    switch($tile) {
        case 'дорога':
            $enemyType = $playerLevel < 3 ? (random_int(1, 100) <= 70 ? 'Крот-крыса' : 'Дикий гуль') 
                                           : (random_int(1, 100) <= 50 ? 'Дикий гуль' : 'Рейдер');
            break;
        case 'лагерь':
        case 'руины':
            $enemyType = random_int(1, 100) <= 60 ? 'Рейдер' : 'Дикий гуль';
            break;
        case 'радзона':
            $enemyType = $playerLevel < 4 ? 'Дикий гуль' : (random_int(1, 100) <= 50 ? 'Дикий гуль' : 'Радскорпион');
            break;
        case 'база':
            $enemyType = $playerLevel >= 5 ? 'Супермутант' : 'Рейдер-снайпер';
            break;
        case 'завод':
            $enemyType = $playerLevel < 4 ? 'Радскорпион' : (random_int(1, 100) <= 60 ? 'Супермутант' : 'Радскорпион');
            break;
        case 'рейдлагерь':
            $enemyType = random_int(1, 100) <= 70 ? 'Рейдер' : 'Рейдер-снайпер';
            break;
        default:
            $enemyType = 'Крот-крыса';
    }
    
    // Шанс на сильного монстра
    $strongChance = min(0.15 + ($playerLevel * 0.02), $distance * 0.015 + ($playerLevel * 0.01));
    if (random_int(1, 100) <= ($strongChance * 100) && $playerLevel >= 3) {
        $strongEnemies = $playerLevel >= 6 
            ? ['Супермутант', 'Банши', 'Когтемарь']
            : ['Радскорпион', 'Супермутант'];
        $enemyType = $strongEnemies[array_rand($strongEnemies)];
    }
    
    $enemyTemplate = null;
    foreach (ENEMIES as $e) {
        if ($e['type'] === $enemyType) {
            $enemyTemplate = $e;
            break;
        }
    }
    if (!$enemyTemplate) $enemyTemplate = ENEMIES[0];
    
    // Скалирование
    $scaleMultiplier = 1 + (($playerLevel - 1) * 0.15);
    return [
        ...$enemyTemplate,
        'hp' => floor($enemyTemplate['hp'] * $scaleMultiplier),
        'maxHp' => floor($enemyTemplate['hp'] * $scaleMultiplier),
        'dmg' => floor($enemyTemplate['dmg'] * $scaleMultiplier),
        'xp' => floor($enemyTemplate['xp'] * $scaleMultiplier),
        'level' => round($scaleMultiplier * 10) / 10
    ];
}

// ════════════ ОСНОВНЫЕ ФУНКЦИИ ИГРЫ ════════════

function initGame($pdo, $input, $userId) {
    $state = [
        'hero' => [
            'hp' => 100, 'maxHp' => 100, 'rad' => 0, 'xp' => 0, 'level' => 1,
            'str' => 5, 'agi' => 5, 'int' => 5, 'luck' => 5, 'cha' => 5, 'per' => 5, 'end' => 5,
            'gender' => 'male', 'name' => '', 'age' => 20,
            'weapon' => 'fists', 'armor' => 'vault',
            'inventory' => ['stimpak', 'nuka'],
            'equipmentBroken' => ['weapon' => false, 'armor' => false],
            'caps' => 0
        ],
        'pos' => ['x' => 0, 'y' => 0],
        'currentTile' => 'убежище',
        'currentScene' => 'vault_exit',
        'tick' => 0,
        'inCombat' => false,
        'currentEnemy' => null,
        'map' => [],
        'logs' => [],
        'alive' => true,
        'weather' => ['type' => 'ясно', 'effect' => null]
    ];
    
    return json_encode(['success' => true, 'state' => $state, 'message' => 'Игра инициализирована']);
}

function handleCreateCharacter($pdo, $input, $userId) {
    $name = trim($input['name'] ?? '');
    $age = intval($input['age'] ?? 20);
    $gender = $input['gender'] ?? 'male';
    $stats = $input['stats'] ?? [];
    
    $state = [
        'hero' => [
            'hp' => 100, 'maxHp' => 100, 'rad' => 0, 'xp' => 0, 'level' => 1,
            'str' => $stats['str'] ?? 5,
            'agi' => $stats['agi'] ?? 5,
            'int' => $stats['int'] ?? 5,
            'luck' => $stats['luck'] ?? 5,
            'cha' => $stats['cha'] ?? 5,
            'per' => $stats['per'] ?? 5,
            'end' => $stats['end'] ?? 5,
            'gender' => $gender,
            'name' => $name ?: 'Неизвестно',
            'age' => $age,
            'weapon' => 'fists', 'armor' => 'vault',
            'inventory' => ['stimpak', 'nuka'],
            'equipmentBroken' => ['weapon' => false, 'armor' => false],
            'caps' => 0
        ],
        'pos' => ['x' => 0, 'y' => 0],
        'currentTile' => 'дорога',
        'currentScene' => 'wasteland_road',
        'tick' => 0,
        'inCombat' => false,
        'currentEnemy' => null,
        'map' => [],
        'logs' => [[
            'time' => date('H:i'),
            'msg' => "Вы выходите из Убежища 101. Пустошь встречает вас пыльным ветром.",
            'type' => 'vault'
        ]],
        'alive' => true,
        'weather' => ['type' => 'ясно', 'effect' => null]
    ];
    
    // Сохраняем состояние в сессии
    $_SESSION['game_state'] = $state;
    
    // Если пользователь авторизован, сохраняем в БД
    if ($userId) {
        saveGameToDb($pdo, $userId, $state);
    }
    
    return json_encode(['success' => true, 'state' => $state]);
}

function handleMove($pdo, $input, $userId) {
    $state = $_SESSION['game_state'] ?? null;
    if (!$state || !$state['alive'] || $state['inCombat']) {
        return json_encode(['error' => 'Нельзя двигаться']);
    }
    
    $dx = intval($input['dx'] ?? 0);
    $dy = intval($input['dy'] ?? 0);
    
    $state['pos']['x'] += $dx;
    $state['pos']['y'] += $dy;
    $state['tick']++;
    
    // Обновление погоды
    updateWeather($state);
    
    // Добавление локации в посещённые
    if (!isset($state['visited_locations'])) {
        $state['visited_locations'] = [];
    }
    
    // Генерация новой локации
    $tiles = ['дорога','лагерь','руины','радзона','база','рынок','завод','рейдлагерь'];
    $rand = random_int(1, 100);
    $newTile = 'дорога';
    if ($rand <= 35) $newTile = 'дорога';
    elseif ($rand <= 50) $newTile = 'лагерь';
    elseif ($rand <= 65) $newTile = 'руины';
    elseif ($rand <= 75) $newTile = 'радзона';
    elseif ($rand <= 85) $newTile = 'база';
    elseif ($rand <= 92) $newTile = 'рынок';
    elseif ($rand <= 97) $newTile = 'завод';
    else $newTile = 'рейдлагерь';
    
    $state['currentTile'] = $newTile;
    $state['currentScene'] = TILE_TO_SCENE[$newTile] ?? 'wasteland_road';
    
    // Добавляем локацию в посещённые
    if (!in_array($newTile, $state['visited_locations'])) {
        $state['visited_locations'][] = $newTile;
    }
    
    $logs = [];
    $weatherInfo = $state['weather']['type'] ?? 'ясно';
    $logs[] = ['time' => date('H:i'), 'msg' => "Вы идёте дальше... ({$state['pos']['x']}, {$state['pos']['y']}) [Погода: {$weatherInfo}]", 'type' => 'system'];
    $logs[] = ['time' => date('H:i'), 'msg' => getPhrase($newTile), 'type' => 'info'];
    
    // Радиация в радзоне
    if ($newTile === 'радзона') {
        $radGain = rollDice(1, 6);
        $state['hero']['rad'] = min(100, $state['hero']['rad'] + $radGain);
        $logs[] = ['time' => date('H:i'), 'msg' => "Вы получили {$radGain} ед. радиации!", 'type' => 'rad'];
        
        // Проверка достижения "Радиоактивный"
        if ($userId && $state['hero']['rad'] >= 100) {
            checkAchievements($pdo, $userId, $state);
        }
    }
    
    // Случайная встреча с учётом погоды
    $distance = abs($state['pos']['x']) + abs($state['pos']['y']);
    $baseChance = 0.20 + min(0.25, $distance * 0.01);
    
    // Модификатор от погоды
    $weatherMod = $state['weather']['encounter_mod'] ?? 0;
    $finalChance = max(0.05, min(0.95, $baseChance + $weatherMod / 100));
    
    if ((random_int(1, 100) / 100) < $finalChance && $newTile !== 'рынок' && $newTile !== 'убежище') {
        $enemy = selectEnemyForTile($newTile, $state['hero']['level'], $distance);
        $state['currentEnemy'] = $enemy;
        $state['inCombat'] = true;
        $state['currentScene'] = 'combat_zone';
        $logs[] = ['time' => date('H:i'), 'msg' => "⚔ НА ВАС НАПАДАЕТ {$enemy['type']}!", 'type' => 'combat'];
    }
    
    // Обновление прогресса ежедневных заданий (путешествие)
    if ($userId) {
        updateDailyQuestProgress($pdo, $userId, 'travel', 1);
    }
    
    $state['logs'] = array_merge($state['logs'], $logs);
    $_SESSION['game_state'] = $state;
    
    if ($userId) saveGameToDb($pdo, $userId, $state);
    
    return json_encode(['success' => true, 'state' => $state, 'logs' => $logs]);
}

function handleSearch($pdo, $input, $userId) {
    $state = $_SESSION['game_state'] ?? null;
    if (!$state || !$state['alive'] || $state['inCombat']) {
        return json_encode(['error' => 'Нельзя искать']);
    }
    
    $state['tick']++;
    $tile = $state['currentTile'];
    $logs = [];
    $foundSomething = false;
    
    // Радиация при поиске в радзоне
    if ($tile === 'радзона') {
        $radGain = rollDice(1, 4);
        $state['hero']['rad'] = min(100, $state['hero']['rad'] + $radGain);
        $logs[] = ['time' => date('H:i'), 'msg' => "☢ Поиск в радиационной зоне: +{$radGain} RAD", 'type' => 'rad'];
    }
    
    // Шанс найти предмет
    $searchChance = 0.35;
    $lootTable = ['nuka','stimpak','radaway'];
    
    if ($tile === 'дорога') {
        $searchChance = 0.12;
        $lootTable = ['nuka', 'tire_iron'];
        if (random_int(1, 100) <= 1) $lootTable = ['nuka_qt'];
    } elseif ($tile === 'руины' || $tile === 'мусорка') {
        if (random_int(1, 100) <= 25) {
            $enemy = selectEnemyForTile('дорога', $state['hero']['level'], abs($state['pos']['x']) + abs($state['pos']['y']));
            $state['currentEnemy'] = $enemy;
            $state['inCombat'] = true;
            $state['currentScene'] = 'combat_zone';
            $logs[] = ['time' => date('H:i'), 'msg' => "⚔ НА ВАС НАПАДАЕТ {$enemy['type']}!", 'type' => 'combat'];
            $state['logs'] = array_merge($state['logs'], $logs);
            $_SESSION['game_state'] = $state;
            if ($userId) saveGameToDb($pdo, $userId, $state);
            return json_encode(['success' => true, 'state' => $state, 'logs' => $logs, 'combat' => true]);
        }
        $searchChance = 0.4;
        $lootTable = ['nuka','tire_iron','knife'];
    } elseif ($tile === 'лагерь' || $tile === 'рейдлагерь') {
        if (random_int(1, 100) <= 30) {
            $enemy = selectEnemyForTile($tile, $state['hero']['level'], abs($state['pos']['x']) + abs($state['pos']['y']));
            $state['currentEnemy'] = $enemy;
            $state['inCombat'] = true;
            $state['currentScene'] = 'combat_zone';
            $logs[] = ['time' => date('H:i'), 'msg' => "⚔ НА ВАС НАПАДАЕТ {$enemy['type']}!", 'type' => 'combat'];
            $state['logs'] = array_merge($state['logs'], $logs);
            $_SESSION['game_state'] = $state;
            if ($userId) saveGameToDb($pdo, $userId, $state);
            return json_encode(['success' => true, 'state' => $state, 'logs' => $logs, 'combat' => true]);
        }
        $searchChance = 0.45;
        $lootTable = ['nuka','stimpak','pipe_gun','raider'];
    } elseif ($tile === 'база' || $tile === 'завод') {
        if (random_int(1, 100) <= 20) {
            $enemy = selectEnemyForTile('база', $state['hero']['level'], abs($state['pos']['x']) + abs($state['pos']['y']));
            $state['currentEnemy'] = $enemy;
            $state['inCombat'] = true;
            $state['currentScene'] = 'combat_zone';
            $logs[] = ['time' => date('H:i'), 'msg' => "⚔ НА ВАС НАПАДАЕТ {$enemy['type']}!", 'type' => 'combat'];
            $state['logs'] = array_merge($state['logs'], $logs);
            $_SESSION['game_state'] = $state;
            if ($userId) saveGameToDb($pdo, $userId, $state);
            return json_encode(['success' => true, 'state' => $state, 'logs' => $logs, 'combat' => true]);
        }
        $searchChance = 0.4;
        $lootTable = ['stimpak','mm10','combat','laser'];
    }
    
    if ((random_int(1, 100) / 100) < $searchChance) {
        $found = $lootTable[array_rand($lootTable)];
        $item = getItem($found);
        $currentWeight = getCurrentWeight($state['hero']);
        $maxWeight = getInventoryLimit($state['hero']);
        $itemWeight = $item['weight'] ?? 1;
        
        if ($currentWeight + $itemWeight > $maxWeight) {
            $logs[] = ['time' => date('H:i'), 'msg' => "⚠️ Инвентарь переполнен! (Вес: ".number_format($currentWeight, 1)."/{$maxWeight})", 'type' => 'warn'];
        } else {
            $state['hero']['inventory'][] = $found;
            $logs[] = ['time' => date('H:i'), 'msg' => "🎁 Вы нашли: {$item['name']}", 'type' => 'done'];
            $foundSomething = true;
            
            // Обновление прогресса ежедневных заданий (сбор предметов)
            if ($userId) {
                updateDailyQuestProgress($pdo, $userId, 'loot', 1);
            }
        }
    } else {
        $logs[] = ['time' => date('H:i'), 'msg' => "Вы ничего не нашли...", 'type' => 'info'];
    }
    
    $state['logs'] = array_merge($state['logs'], $logs);
    $_SESSION['game_state'] = $state;
    
    if ($userId) saveGameToDb($pdo, $userId, $state);
    
    return json_encode(['success' => true, 'state' => $state, 'logs' => $logs]);
        } else {
            $state['hero']['inventory'][] = $found;
            $itemName = $item['name'] ?? $found;
            $logs[] = ['time' => date('H:i'), 'msg' => "🔍 Вы нашли: {$itemName}! (+{$itemWeight}кг)", 'type' => 'done'];
            $foundSomething = true;
            
            // Авто-экипировка
            if (isset(WEAPONS[$found])) {
                $currentWpn = WEAPONS[$state['hero']['weapon']];
                $newWpn = WEAPONS[$found];
                if ($newWpn['dmgDice'] > $currentWpn['dmgDice'] || 
                    ($newWpn['dmgDice'] == $currentWpn['dmgDice'] && $newWpn['dmgMod'] > $currentWpn['dmgMod'])) {
                    $state['hero']['weapon'] = $found;
                    $logs[] = ['time' => date('H:i'), 'msg' => "⚡ Автоматически экипировано: {$newWpn['name']}!", 'type' => 'done'];
                }
            } elseif (isset(ARMORS[$found])) {
                $currentArm = ARMORS[$state['hero']['armor']];
                $newArm = ARMORS[$found];
                if ($newArm['def'] > $currentArm['def'] || 
                    ($newArm['def'] == $currentArm['def'] && ($newArm['radDef'] ?? 0) > ($currentArm['radDef'] ?? 0))) {
                    $state['hero']['armor'] = $found;
                    $logs[] = ['time' => date('H:i'), 'msg' => "⚡ Автоматически экипировано: {$newArm['name']}!", 'type' => 'done'];
                }
            }
        }
    }
    
    // Шанс найти крышки
    if (!$foundSomething && random_int(1, 100) <= 15) {
        $capsFound = rollDice(1, 6) + floor($state['hero']['luck'] / 2);
        $state['hero']['caps'] = ($state['hero']['caps'] ?? 0) + $capsFound;
        $logs[] = ['time' => date('H:i'), 'msg' => "💰 Вы нашли {$capsFound} крышек!", 'type' => 'done'];
        $foundSomething = true;
    }
    
    if (!$foundSomething) {
        $logs[] = ['time' => date('H:i'), 'msg' => '🔍 Вы тщательно обыскали местность... ничего.', 'type' => 'system'];
    }
    
    $state['logs'] = array_merge($state['logs'], $logs);
    $_SESSION['game_state'] = $state;
    
    if ($userId) saveGameToDb($pdo, $userId, $state);
    
    return json_encode(['success' => true, 'state' => $state, 'logs' => $logs]);
}

function handleAttack($pdo, $input, $userId) {
    $state = $_SESSION['game_state'] ?? null;
    if (!$state || !$state['inCombat'] || !$state['currentEnemy']) {
        return json_encode(['error' => 'Нет боя']);
    }
    
    $enemy = &$state['currentEnemy'];
    $hero = &$state['hero'];
    $wpn = WEAPONS[$hero['weapon']] ?? ['dmgDice' => 4, 'dmgMod' => 0];
    $logs = [];
    
    // Шанс поломки оружия (5%)
    if (random_int(1, 100) <= 5 && $hero['weapon'] !== 'fists' && !$state['equipmentBroken']['weapon']) {
        $state['equipmentBroken']['weapon'] = true;
        $logs[] = ['time' => date('H:i'), 'msg' => "⚠️ Ваше оружие {$wpn['name']} сломалось!", 'type' => 'warn'];
    }
    
    // Атака героя с использованием улучшенной системы расчёта урона
    $hitChance = 40 + $hero['agi'] * 5 + $hero['per'] * 3;
    $critChance = 0.05 + $hero['luck'] * 0.01;
    
    // Применение эффектов погоды к шансу попадания
    applyWeatherEffects($state, $hitChance, $dmg);
    
    if (random_int(1, 100) > $hitChance) {
        $logs[] = ['time' => date('H:i'), 'msg' => "Вы промахнулись по {$enemy['type']}!", 'type' => 'warn'];
    } else {
        // Используем улучшенную функцию расчёта урона
        $damageResult = calculateDamage($hero, $enemy, $wpn, $state);
        $finalDmg = $damageResult['damage'];
        $isCrit = $damageResult['is_crit'];
        
        $enemy['hp'] -= $finalDmg;
        $logMsg = ($isCrit ? '💥 КРИТ! ' : '')."Вы нанесли {$finalDmg} урона {$enemy['type']}";
        if ($damageResult['armor_def'] > 0) {
            $logMsg .= " (броня поглотила {$damageResult['armor_def']})";
        }
        $logs[] = ['time' => date('H:i'), 'msg' => $logMsg, 'type' => 'done'];
    }
    
    if ($enemy['hp'] <= 0) {
        // Победа
        $xp = $enemy['xp'];
        $hero['xp'] += $xp;
        $logs[] = ['time' => date('H:i'), 'msg' => "🏆 Вы победили {$enemy['type']}! +{$xp} XP", 'type' => 'done'];
        
        // Обновление статистики убийств
        if ($userId) {
            $stmt = $pdo->prepare("UPDATE game_stats SET total_kills = total_kills + 1 WHERE player_id = ?");
            $stmt->execute([$userId]);
        }
        
        // Проверка достижений
        if ($userId) {
            $unlocked = checkAchievements($pdo, $userId, $state);
            foreach ($unlocked as $achievement) {
                $logs[] = ['time' => date('H:i'), 'msg' => "🏅 Достигнуто: {$achievement['title']}", 'type' => 'done'];
            }
        }
        
        // Обновление прогресса ежедневных заданий
        if ($userId) {
            updateDailyQuestProgress($pdo, $userId, 'kill', 1);
        }
        
        // Проверка уровня
        $nextLevel = $hero['level'] * 100;
        if ($hero['xp'] >= $nextLevel) {
            $hero['level']++;
            $hero['xp'] = 0;
            $hero['maxHp'] += 10;
            $hero['hp'] = $hero['maxHp'];
            $logs[] = ['time' => date('H:i'), 'msg' => "🎉 НОВЫЙ УРОВЕНЬ! Теперь вы {$hero['level']} уровня!", 'type' => 'done'];
        }
        
        // Дроп с врага
        if ($enemy['loot'] && random_int(1, 100) <= 60) {
            $loot = $enemy['loot'][array_rand($enemy['loot'])];
            $currentWeight = getCurrentWeight($hero);
            $maxWeight = getInventoryLimit($hero);
            $item = getItem($loot);
            $itemWeight = $item['weight'] ?? 1;
            
            if ($currentWeight + $itemWeight <= $maxWeight) {
                $hero['inventory'][] = $loot;
                $logs[] = ['time' => date('H:i'), 'msg' => "🎁 Вы получили: {$item['name']}", 'type' => 'done'];
                
                // Рейдеры чаще дропают оружие и броню
                if (strpos($enemy['type'], 'Рейдер') !== false && random_int(1, 100) <= 40) {
                    $weaponLoot = ['pipe_gun', 'mm10', 'hunting', 'shotgun'];
                    $randomWpn = $weaponLoot[array_rand($weaponLoot)];
                    if (!in_array($randomWpn, $hero['inventory'])) {
                        $hero['inventory'][] = $randomWpn;
                        $logs[] = ['time' => date('H:i'), 'msg' => "🔫 Рейдер dropped: ".WEAPONS[$randomWpn]['name'], 'type' => 'done'];
                    }
                }
            }
        }
        
        $state['inCombat'] = false;
        $state['currentEnemy'] = null;
        $state['currentScene'] = TILE_TO_SCENE[$state['currentTile']] ?? 'wasteland_road';
    } else {
        // Ответный удар врага
        $armorDef = isset(ARMORS[$hero['armor']]) ? ($state['equipmentBroken']['armor'] ? 0 : ARMORS[$hero['armor']]['def']) : 0;
        $enemyDmg = max(0, $enemy['dmg'] - $armorDef);
        
        // Шанс поломки брони при получении урона (10%)
        if (random_int(1, 100) <= 10 && $hero['armor'] !== 'tshirt' && !$state['equipmentBroken']['armor']) {
            $state['equipmentBroken']['armor'] = true;
            $logs[] = ['time' => date('H:i'), 'msg' => "⚠️ Ваша броня повреждена!", 'type' => 'warn'];
        }
        
        $hero['hp'] -= $enemyDmg;
        $logs[] = ['time' => date('H:i'), 'msg' => "{$enemy['type']} наносит вам {$enemyDmg} урона", 'type' => 'combat'];
        
        if ($hero['hp'] <= 0) {
            $hero['hp'] = 0;
            $state['alive'] = false;
            $logs[] = ['time' => date('H:i'), 'msg' => '💀 ВЫ ПОГИБЛИ...', 'type' => 'combat'];
        }
    }
    
    $state['logs'] = array_merge($state['logs'], $logs);
    $_SESSION['game_state'] = $state;
    
    if ($userId) saveGameToDb($pdo, $userId, $state);
    
    return json_encode(['success' => true, 'state' => $state, 'logs' => $logs]);
}

function handleFlee($pdo, $input, $userId) {
    $state = $_SESSION['game_state'] ?? null;
    if (!$state || !$state['inCombat']) {
        return json_encode(['error' => 'Нет боя']);
    }
    
    $logs = [];
    $escapeChance = 30 + $state['hero']['agi'] * 3;
    
    if (random_int(1, 100) <= $escapeChance) {
        $state['inCombat'] = false;
        $state['currentEnemy'] = null;
        $state['currentScene'] = TILE_TO_SCENE[$state['currentTile']] ?? 'wasteland_road';
        $logs[] = ['time' => date('H:i'), 'msg' => '💨 Вам удалось сбежать!', 'type' => 'warn'];
    } else {
        $logs[] = ['time' => date('H:i'), 'msg' => '⚠️ Не удалось сбежать!', 'type' => 'warn'];
        // Враг атакует
        $enemy = &$state['currentEnemy'];
        $hero = &$state['hero'];
        $armorDef = isset(ARMORS[$hero['armor']]) ? ($state['equipmentBroken']['armor'] ? 0 : ARMORS[$hero['armor']]['def']) : 0;
        $enemyDmg = max(0, $enemy['dmg'] - $armorDef);
        $hero['hp'] -= $enemyDmg;
        $logs[] = ['time' => date('H:i'), 'msg' => "{$enemy['type']} наносит вам {$enemyDmg} урона", 'type' => 'combat'];
        
        if ($hero['hp'] <= 0) {
            $hero['hp'] = 0;
            $state['alive'] = false;
            $logs[] = ['time' => date('H:i'), 'msg' => '💀 ВЫ ПОГИБЛИ...', 'type' => 'combat'];
        }
    }
    
    $state['logs'] = array_merge($state['logs'], $logs);
    $_SESSION['game_state'] = $state;
    
    if ($userId) saveGameToDb($pdo, $userId, $state);
    
    return json_encode(['success' => true, 'state' => $state, 'logs' => $logs]);
}

function handleUseItem($pdo, $input, $userId) {
    $state = $_SESSION['game_state'] ?? null;
    if (!$state || !$state['alive']) {
        return json_encode(['error' => 'Нельзя использовать предметы']);
    }
    
    $itemId = $input['item_id'] ?? '';
    $idx = array_search($itemId, $state['hero']['inventory']);
    
    if ($idx === false) {
        return json_encode(['error' => 'Предмет не найден']);
    }
    
    $item = CONSUMABLES[$itemId] ?? null;
    if (!$item) {
        return json_encode(['error' => 'Неверный тип предмета']);
    }
    
    $logs = [];
    array_splice($state['hero']['inventory'], $idx, 1);
    
    if ($item['heal']) {
        $healAmount = $item['heal'] + floor($state['hero']['end'] / 2);
        $state['hero']['hp'] = min($state['hero']['maxHp'], $state['hero']['hp'] + $healAmount);
        $logs[] = ['time' => date('H:i'), 'msg' => "💊 Вы использовали {$item['name']}. +{$healAmount} HP", 'type' => 'done'];
    }
    
    if ($item['radHeal']) {
        $state['hero']['rad'] = max(0, $state['hero']['rad'] - $item['radHeal']);
        $logs[] = ['time' => date('H:i'), 'msg' => "☢ Вы использовали {$item['name']}. -{$item['radHeal']} RAD", 'type' => 'done'];
    }
    
    if ($item['boost']) {
        $boostValue = 3 + floor($state['hero']['int'] / 3);
        $originalStat = $state['hero'][$item['boost']];
        $state['hero'][$item['boost']] += $boostValue;
        $statName = ['str'=>'Силу', 'per'=>'Восприятие', 'agi'=>'Ловкость', 'int'=>'Интеллект', 'cha'=>'Харизму', 'end'=>'Выносливость', 'luck'=>'Удачу'][$item['boost']] ?? $item['boost'];
        $logs[] = ['time' => date('H:i'), 'msg' => "🧠 {$item['name']} повышает {$statName} на +{$boostValue}!", 'type' => 'done'];
        
        // Возврат стата через 60 секунд (упрощено - сразу возвращаем для сессии)
        // В реальной игре нужно использовать setTimeout на клиенте
    }
    
    // Крышка после Нюка-Колы
    if ($item['leavesCap']) {
        $capsFromBottle = $item['rare'] ? rollDice(2, 4) : 1;
        $state['hero']['caps'] = ($state['hero']['caps'] ?? 0) + $capsFromBottle;
        $logs[] = ['time' => date('H:i'), 'msg' => "🧃 Пустая бутылка из-под {$item['name']}. Вы нашли {$capsFromBottle} крышек!", 'type' => 'info'];
    }
    
    $state['logs'] = array_merge($state['logs'], $logs);
    $_SESSION['game_state'] = $state;
    
    if ($userId) saveGameToDb($pdo, $userId, $state);
    
    return json_encode(['success' => true, 'state' => $state, 'logs' => $logs]);
}

function handleEquipItem($pdo, $input, $userId) {
    $state = $_SESSION['game_state'] ?? null;
    if (!$state || !$state['alive']) {
        return json_encode(['error' => 'Нельзя экипировать']);
    }
    
    $itemId = $input['item_id'] ?? '';
    $item = getItem($itemId);
    
    if (!$item) {
        return json_encode(['error' => 'Предмет не найден']);
    }
    
    $logs = [];
    
    if ($item['type'] === 'weapon') {
        $state['hero']['weapon'] = $itemId;
        $logs[] = ['time' => date('H:i'), 'msg' => "⚡ Вы экипировали: {$item['name']}", 'type' => 'done'];
    } elseif ($item['type'] === 'armor') {
        $state['hero']['armor'] = $itemId;
        $logs[] = ['time' => date('H:i'), 'msg' => "🛡️ Вы экипировали: {$item['name']}", 'type' => 'done'];
    }
    
    $state['logs'] = array_merge($state['logs'], $logs);
    $_SESSION['game_state'] = $state;
    
    if ($userId) saveGameToDb($pdo, $userId, $state);
    
    return json_encode(['success' => true, 'state' => $state, 'logs' => $logs]);
}

function handleUnequip($pdo, $input, $userId) {
    $state = $_SESSION['game_state'] ?? null;
    if (!$state || !$state['alive']) {
        return json_encode(['error' => 'Нельзя снять']);
    }
    
    $slot = $input['slot'] ?? '';
    $logs = [];
    
    if ($slot === 'weapon') {
        $state['hero']['weapon'] = 'fists';
        $logs[] = ['time' => date('H:i'), 'msg' => 'Вы сняли оружие. Теперь сражаетесь кулаками.', 'type' => 'system'];
    } elseif ($slot === 'armor') {
        $state['hero']['armor'] = 'tshirt';
        $logs[] = ['time' => date('H:i'), 'msg' => 'Вы сняли броню.', 'type' => 'system'];
    }
    
    $state['logs'] = array_merge($state['logs'], $logs);
    $_SESSION['game_state'] = $state;
    
    if ($userId) saveGameToDb($pdo, $userId, $state);
    
    return json_encode(['success' => true, 'state' => $state, 'logs' => $logs]);
}

function handleDropItem($pdo, $input, $userId) {
    $state = $_SESSION['game_state'] ?? null;
    if (!$state || !$state['alive']) {
        return json_encode(['error' => 'Нельзя выбросить']);
    }
    
    $itemId = $input['item_id'] ?? '';
    $idx = array_search($itemId, $state['hero']['inventory']);
    
    if ($idx === false) {
        return json_encode(['error' => 'Предмет не найден']);
    }
    
    $item = getItem($itemId);
    if ($state['hero']['weapon'] === $itemId || $state['hero']['armor'] === $itemId) {
        return json_encode(['error' => 'Нельзя выбросить экипированный предмет']);
    }
    
    array_splice($state['hero']['inventory'], $idx, 1);
    $logs = [['time' => date('H:i'), 'msg' => "Вы выбросили ".($item['name'] ?? $itemId), 'type' => 'system']];
    
    $state['logs'] = array_merge($state['logs'], $logs);
    $_SESSION['game_state'] = $state;
    
    if ($userId) saveGameToDb($pdo, $userId, $state);
    
    return json_encode(['success' => true, 'state' => $state, 'logs' => $logs]);
}

function getGameState($pdo, $userId) {
    $state = $_SESSION['game_state'] ?? null;
    
    if (!$state && $userId) {
        $state = loadGameFromDb($pdo, $userId);
        if ($state) $_SESSION['game_state'] = $state;
    }
    
    if (!$state) {
        return json_encode(['success' => false, 'message' => 'Нет сохраненной игры']);
    }
    
    return json_encode(['success' => true, 'state' => $state]);
}

function saveGame($pdo, $input, $userId) {
    if (!$userId) {
        return json_encode(['error' => 'Требуется авторизация']);
    }
    
    $state = $input['state'] ?? $_SESSION['game_state'] ?? null;
    if (!$state) {
        return json_encode(['error' => 'Нет данных для сохранения']);
    }
    
    saveGameToDb($pdo, $userId, $state);
    $_SESSION['game_state'] = $state;
    
    return json_encode(['success' => true, 'message' => 'Игра сохранена']);
}

function loadGame($pdo, $userId) {
    if (!$userId) {
        return json_encode(['error' => 'Требуется авторизация']);
    }
    
    $state = loadGameFromDb($pdo, $userId);
    if ($state) {
        $_SESSION['game_state'] = $state;
        return json_encode(['success' => true, 'state' => $state]);
    }
    
    return json_encode(['success' => false, 'message' => 'Сохранение не найдено']);
}

// ════════════ ФУНКЦИИ БАЗЫ ДАННЫХ ════════════

function saveGameToDb($pdo, $userId, $state) {
    $stmt = $pdo->prepare("SELECT id FROM game_saves WHERE player_id = ?");
    $stmt->execute([$userId]);
    $existing = $stmt->fetch();
    
    $heroData = json_encode($state['hero'] ?? [], JSON_UNESCAPED_UNICODE);
    $enemyData = $state['currentEnemy'] ? json_encode($state['currentEnemy'], JSON_UNESCAPED_UNICODE) : null;
    $mapData = json_encode($state['map'] ?? [], JSON_UNESCAPED_UNICODE);
    $inventoryData = json_encode($state['hero']['inventory'] ?? [], JSON_UNESCAPED_UNICODE);
    $logsData = json_encode(array_slice($state['logs'] ?? [], -50), JSON_UNESCAPED_UNICODE);
    
    if ($existing) {
        $stmt = $pdo->prepare("
            UPDATE game_saves SET
                hero_data = ?, position_x = ?, position_y = ?, current_tile = ?, current_scene = ?,
                tick_count = ?, in_combat = ?, enemy_data = ?, map_data = ?, inventory_data = ?,
                logs_data = ?, is_alive = ?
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
            $userId
        ]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO game_saves (
                player_id, hero_data, position_x, position_y, current_tile, current_scene,
                tick_count, in_combat, enemy_data, map_data, inventory_data, logs_data, is_alive
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $userId,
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
}

function loadGameFromDb($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT * FROM game_saves WHERE player_id = ? AND is_alive = 1");
    $stmt->execute([$userId]);
    $save = $stmt->fetch();
    
    if (!$save) return null;
    
    return [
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
}
