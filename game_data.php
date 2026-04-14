<?php
/**
 * Fallout: Пустоши - Система загрузки и кэширования данных из БД
 * Версия 3.0 - Все данные хранятся только в базе данных
 */

require_once 'config.php';

/**
 * Глобальный кэш данных
 */
class GameDataCache {
    private static $instance = null;
    private $cache = [];
    private $cacheTime = [];
    private $cacheLifetime = 300; // 5 минут
    
    private function __construct() {}
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function get($key) {
        if (isset($this->cache[$key]) && isset($this->cacheTime[$key])) {
            if (time() - $this->cacheTime[$key] < $this->cacheLifetime) {
                return $this->cache[$key];
            }
        }
        return null;
    }
    
    public function set($key, $data) {
        $this->cache[$key] = $data;
        $this->cacheTime[$key] = time();
    }
    
    public function clear() {
        $this->cache = [];
        $this->cacheTime = [];
    }
    
    public function clearCategory($category) {
        foreach ($this->cacheTime as $key => $time) {
            if (strpos($key, $category . '_') === 0) {
                unset($this->cache[$key]);
                unset($this->cacheTime[$key]);
            }
        }
    }
}

/**
 * Загрузить всех монстров из БД с кэшированием
 */
function loadAllMonsters($forceRefresh = false) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'monsters_all';
    
    if (!$forceRefresh) {
        $cached = $cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->query("SELECT * FROM game_monsters WHERE is_active = 1 ORDER BY spawn_weight DESC, name");
    $monsters = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $cache->set($cacheKey, $monsters);
    return $monsters;
}

/**
 * Загрузить монстра по ключу
 */
function loadMonsterByKey($key) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'monster_' . $key;
    
    $cached = $cache->get($cacheKey);
    if ($cached !== null) {
        return $cached;
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("SELECT * FROM game_monsters WHERE monster_key = ? AND is_active = 1");
    $stmt->execute([$key]);
    $monster = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($monster) {
        $cache->set($cacheKey, $monster);
    }
    
    return $monster;
}

/**
 * Получить случайного монстра для локации
 */
function getRandomMonsterForLocation($locationType, $playerLevel = 1) {
    $pdo = getDbConnection();
    
    // Получаем монстров подходящих для этой локации и уровня
    $stmt = $pdo->prepare("
        SELECT * FROM game_monsters 
        WHERE is_active = 1 
        AND (habitat LIKE ? OR habitat LIKE '%wasteland%')
        AND min_level <= ? 
        AND max_level >= ?
        ORDER BY RAND() * spawn_weight DESC
        LIMIT 1
    ");
    $stmt->execute(["%{$locationType}%", $playerLevel, $playerLevel]);
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Загрузить всё оружие из БД
 */
function loadAllWeapons($forceRefresh = false) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'weapons_all';
    
    if (!$forceRefresh) {
        $cached = $cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->query("SELECT * FROM items_weapons WHERE is_active = 1 ORDER BY value ASC");
    $weapons = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $cache->set($cacheKey, $weapons);
    return $weapons;
}

/**
 * Загрузить оружие по ключу
 */
function loadWeaponByKey($key) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'weapon_' . $key;
    
    $cached = $cache->get($cacheKey);
    if ($cached !== null) {
        return $cached;
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("SELECT * FROM items_weapons WHERE item_key = ? AND is_active = 1");
    $stmt->execute([$key]);
    $weapon = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($weapon) {
        $cache->set($cacheKey, $weapon);
    }
    
    return $weapon;
}

/**
 * Загрузить всю броню из БД
 */
function loadAllArmors($forceRefresh = false) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'armors_all';
    
    if (!$forceRefresh) {
        $cached = $cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->query("SELECT * FROM items_armors WHERE is_active = 1 ORDER BY value ASC");
    $armors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $cache->set($cacheKey, $armors);
    return $armors;
}

/**
 * Загрузить броню по ключу
 */
function loadArmorByKey($key) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'armor_' . $key;
    
    $cached = $cache->get($cacheKey);
    if ($cached !== null) {
        return $cached;
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("SELECT * FROM items_armors WHERE item_key = ? AND is_active = 1");
    $stmt->execute([$key]);
    $armor = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($armor) {
        $cache->set($cacheKey, $armor);
    }
    
    return $armor;
}

/**
 * Загрузить все расходники из БД
 */
function loadAllConsumables($forceRefresh = false) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'consumables_all';
    
    if (!$forceRefresh) {
        $cached = $cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->query("SELECT * FROM items_consumables WHERE is_active = 1 ORDER BY value ASC");
    $consumables = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $cache->set($cacheKey, $consumables);
    return $consumables;
}

/**
 * Загрузить расходник по ключу
 */
function loadConsumableByKey($key) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'consumable_' . $key;
    
    $cached = $cache->get($cacheKey);
    if ($cached !== null) {
        return $cached;
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("SELECT * FROM items_consumables WHERE item_key = ? AND is_active = 1");
    $stmt->execute([$key]);
    $consumable = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($consumable) {
        $cache->set($cacheKey, $consumable);
    }
    
    return $consumable;
}

/**
 * Загрузить все локации/сцены из БД
 */
function loadAllScenes($forceRefresh = false) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'scenes_all';
    
    if (!$forceRefresh) {
        $cached = $cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->query("SELECT * FROM game_scenes WHERE is_active = 1 ORDER BY label");
    $scenes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $cache->set($cacheKey, $scenes);
    return $scenes;
}

/**
 * Загрузить сцену по ключу
 */
function loadSceneByKey($key) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'scene_' . $key;
    
    $cached = $cache->get($cacheKey);
    if ($cached !== null) {
        return $cached;
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("SELECT * FROM game_scenes WHERE scene_key = ? AND is_active = 1");
    $stmt->execute([$key]);
    $scene = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($scene) {
        $cache->set($cacheKey, $scene);
    }
    
    return $scene;
}

/**
 * Загрузить все фразы из БД
 */
function loadAllPhrases($forceRefresh = false) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'phrases_all';
    
    if (!$forceRefresh) {
        $cached = $cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->query("SELECT * FROM game_phrases WHERE is_active = 1 ORDER BY tile_type, id DESC");
    $phrases = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $cache->set($cacheKey, $phrases);
    return $phrases;
}

/**
 * Получить случайную фразу для типа тайла
 */
function getRandomPhraseForTile($tileType) {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("
        SELECT phrase FROM game_phrases 
        WHERE tile_type = ? AND is_active = 1 
        ORDER BY RAND() 
        LIMIT 1
    ");
    $stmt->execute([$tileType]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result ? $result['phrase'] : null;
}

/**
 * Загрузить маппинг тайлов к сценам
 */
function loadTileSceneMapping($forceRefresh = false) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'tile_mapping';
    
    if (!$forceRefresh) {
        $cached = $cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->query("
        SELECT tsm.tile_type, tsm.scene_key, tsm.weight, gs.label, gs.prompt, gs.hue, gs.style_name, gs.danger_level, gs.radiation_level
        FROM tile_scene_mapping tsm
        JOIN game_scenes gs ON tsm.scene_key = gs.scene_key
        WHERE gs.is_active = 1
        ORDER BY tsm.tile_type, tsm.weight DESC
    ");
    $mapping = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $cache->set($cacheKey, $mapping);
    return $mapping;
}

/**
 * Получить сцену для типа тайла
 */
function getSceneForTile($tileType) {
    $mapping = loadTileSceneMapping();
    
    $tileScenes = array_filter($mapping, function($m) use ($tileType) {
        return $m['tile_type'] === $tileType;
    });
    
    if (empty($tileScenes)) {
        // Возвращаем дефолтную сцену для пустоши
        return loadSceneByKey('wasteland_road');
    }
    
    // Выбираем случайную сцену с учётом веса
    $totalWeight = array_sum(array_column($tileScenes, 'weight'));
    $random = mt_rand(1, $totalWeight);
    $cumulative = 0;
    
    foreach ($tileScenes as $scene) {
        $cumulative += $scene['weight'];
        if ($random <= $cumulative) {
            return $scene;
        }
    }
    
    return reset($tileScenes);
}

/**
 * Загрузить все настройки игры
 */
function loadAllGameSettings($forceRefresh = false) {
    $cache = GameDataCache::getInstance();
    $cacheKey = 'settings_all';
    
    if (!$forceRefresh) {
        $cached = $cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->query("SELECT * FROM game_settings ORDER BY category, setting_key");
    $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $result = [];
    foreach ($settings as $setting) {
        $value = $setting['setting_value'];
        $type = $setting['value_type'];
        
        switch ($type) {
            case 'int':
                $result[$setting['setting_key']] = (int)$value;
                break;
            case 'float':
                $result[$setting['setting_key']] = (float)$value;
                break;
            case 'bool':
                $result[$setting['setting_key']] = (bool)$value;
                break;
            case 'json':
                $result[$setting['setting_key']] = json_decode($value, true);
                break;
            default:
                $result[$setting['setting_key']] = $value;
        }
    }
    
    $cache->set($cacheKey, $result);
    return $result;
}

/**
 * Очистить весь кэш при обновлении данных админом
 */
function clearAllGameDataCache() {
    $cache = GameDataCache::getInstance();
    $cache->clear();
}

/**
 * Очистить кэш конкретной категории
 */
function clearGameDataCacheByType($type) {
    $cache = GameDataCache::getInstance();
    $types = [
        'monsters' => 'monsters',
        'weapons' => 'weapons',
        'armors' => 'armors',
        'consumables' => 'consumables',
        'scenes' => 'scenes',
        'phrases' => 'phrases',
        'settings' => 'settings',
        'mapping' => 'tile_mapping'
    ];
    
    if (isset($types[$type])) {
        $cache->clearCategory($types[$type]);
    } else {
        $cache->clear();
    }
}

/**
 * Получить все предметы (оружие + броня + расходники)
 */
function loadAllItems($forceRefresh = false) {
    $items = [
        'weapons' => loadAllWeapons($forceRefresh),
        'armors' => loadAllArmors($forceRefresh),
        'consumables' => loadAllConsumables($forceRefresh)
    ];
    return $items;
}

/**
 * Предмет по ключу из любой таблицы
 */
function getItemByKey($key) {
    if ($item = loadWeaponByKey($key)) {
        $item['item_type'] = 'weapon';
        return $item;
    }
    if ($item = loadArmorByKey($key)) {
        $item['item_type'] = 'armor';
        return $item;
    }
    if ($item = loadConsumableByKey($key)) {
        $item['item_type'] = 'consumable';
        return $item;
    }
    return null;
}
