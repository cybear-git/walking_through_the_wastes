<?php
/**
 * Улучшенные игровые механики для Fallout: Пустоши
 * Новые функции для повышения вовлечённости игроков
 */

/**
 * Проверка и разблокировка достижений
 */
function checkAchievements($pdo, $userId, $state) {
    $achievements = getGameSettingsByCategory('achievements');
    $unlocked = [];
    
    // Получаем уже разблокированные достижения
    $stmt = $pdo->prepare("SELECT achievement_key FROM player_achievements WHERE player_id = ?");
    $stmt->execute([$userId]);
    $existing = array_column($stmt->fetchAll(), 'achievement_key');
    
    $hero = $state['hero'] ?? [];
    $stats = getPlayerStats($pdo, $userId);
    
    // Первая кровь (первое убийство)
    if (!in_array('achievement_first_blood', $existing) && ($stats['total_kills'] ?? 0) >= 1) {
        unlockAchievement($pdo, $userId, 'achievement_first_blood', $achievements['achievement_first_blood']);
        $unlocked[] = $achievements['achievement_first_blood'];
    }
    
    // Ветеран Пустоши (уровень 10)
    if (!in_array('achievement_veteran', $existing) && ($hero['level'] ?? 1) >= 10) {
        unlockAchievement($pdo, $userId, 'achievement_veteran', $achievements['achievement_veteran']);
        $unlocked[] = $achievements['achievement_veteran'];
    }
    
    // Исследователь (50 уникальных локаций)
    if (!in_array('achievement_explorer', $existing)) {
        $uniqueLocations = count(array_unique($state['visited_locations'] ?? [$state['currentTile']]));
        if ($uniqueLocations >= 50) {
            unlockAchievement($pdo, $userId, 'achievement_explorer', $achievements['achievement_explorer']);
            $unlocked[] = $achievements['achievement_explorer'];
        }
    }
    
    // Мародёр (100 предметов найдено)
    if (!in_array('achievement_looter', $existing) && ($stats['items_found'] ?? 0) >= 100) {
        unlockAchievement($pdo, $userId, 'achievement_looter', $achievements['achievement_looter']);
        $unlocked[] = $achievements['achievement_looter'];
    }
    
    // Выживший (1000 тиков)
    if (!in_array('achievement_survivor', $existing) && ($state['tick'] ?? 0) >= 1000) {
        unlockAchievement($pdo, $userId, 'achievement_survivor', $achievements['achievement_survivor']);
        $unlocked[] = $achievements['achievement_survivor'];
    }
    
    // Магнат крышек (1000 крышек)
    if (!in_array('achievement_rich', $existing) && ($hero['caps'] ?? 0) >= 1000) {
        unlockAchievement($pdo, $userId, 'achievement_rich', $achievements['achievement_rich']);
        $unlocked[] = $achievements['achievement_rich'];
    }
    
    // Радиоактивный (100 радиации за раз)
    if (!in_array('achievement_radiated', $existing) && ($hero['rad'] ?? 0) >= 100) {
        unlockAchievement($pdo, $userId, 'achievement_radiated', $achievements['achievement_radiated']);
        $unlocked[] = $achievements['achievement_radiated'];
    }
    
    return $unlocked;
}

/**
 * Разблокировка достижения
 */
function unlockAchievement($pdo, $userId, $key, $data) {
    try {
        $stmt = $pdo->prepare("INSERT INTO player_achievements (player_id, achievement_key) VALUES (?, ?)");
        $stmt->execute([$userId, $key]);
        
        // Начисление награды
        if (isset($data['reward_xp'])) {
            $stmt = $pdo->prepare("UPDATE game_stats SET total_xp = total_xp + ?, achievements_unlocked = achievements_unlocked + 1 WHERE player_id = ?");
            $stmt->execute([$data['reward_xp'], $userId]);
        }
        
        logAdminAction($userId, "achievement_unlocked", "player_achievements", null, null, ['key' => $key]);
        
        return true;
    } catch (Exception $e) {
        // Достижение уже разблокировано
        return false;
    }
}

/**
 * Обновление прогресса ежедневных заданий
 */
function updateDailyQuestProgress($pdo, $userId, $questType, $amount = 1) {
    $today = date('Y-m-d');
    $quests = getGameSettingsByCategory('daily_quests');
    
    $questMap = [
        'kill' => 'daily_kill_enemies',
        'explore' => 'daily_explore',
        'loot' => 'daily_loot',
        'travel' => 'daily_travel'
    ];
    
    $questKey = $questMap[$questType] ?? null;
    if (!$questKey || !isset($quests[$questKey])) {
        return;
    }
    
    $quest = $quests[$questKey];
    $target = $quest['base_target'] ?? 1;
    
    // Проверяем существующий прогресс
    $stmt = $pdo->prepare("SELECT id, progress FROM daily_quest_progress WHERE player_id = ? AND quest_key = ? AND quest_date = ?");
    $stmt->execute([$userId, $questKey, $today]);
    $progress = $stmt->fetch();
    
    if (!$progress) {
        // Создаём новую запись
        $stmt = $pdo->prepare("INSERT INTO daily_quest_progress (player_id, quest_key, quest_date, progress, target) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $questKey, $today, $amount, $target]);
    } else {
        // Обновляем прогресс
        $newProgress = min($progress['progress'] + $amount, $target);
        $stmt = $pdo->prepare("UPDATE daily_quest_progress SET progress = ? WHERE id = ?");
        $stmt->execute([$newProgress, $progress['id']]);
    }
}

/**
 * Получить список доступных ежедневных заданий
 */
function getDailyQuests($pdo, $userId) {
    $today = date('Y-m-d');
    $quests = getGameSettingsByCategory('daily_quests');
    
    $stmt = $pdo->prepare("SELECT quest_key, progress, target, completed, reward_claimed FROM daily_quest_progress WHERE player_id = ? AND quest_date = ?");
    $stmt->execute([$userId, $today]);
    $progress = $stmt->fetchAll();
    $progressMap = array_column($progress, null, 'quest_key');
    
    $result = [];
    foreach ($quests as $key => $quest) {
        $prog = $progressMap[$key] ?? ['progress' => 0, 'target' => $quest['base_target'], 'completed' => 0, 'reward_claimed' => 0];
        
        $result[] = [
            'key' => $key,
            'title' => $quest['title'],
            'description' => str_replace('N', $prog['target'], $quest['description']),
            'progress' => $prog['progress'],
            'target' => $prog['target'],
            'completed' => (bool)$prog['completed'],
            'reward_claimed' => (bool)$prog['reward_claimed'],
            'reward_xp' => $quest['reward_xp'] ?? 0,
            'reward_caps' => $quest['reward_caps'] ?? 0
        ];
    }
    
    return $result;
}

/**
 * Получить статистику игрока с расширенными полями
 */
function getPlayerStats($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT * FROM game_stats WHERE player_id = ?");
    $stmt->execute([$userId]);
    $stats = $stmt->fetch();
    
    if (!$stats) {
        return [];
    }
    
    // Подсчёт дополнительных статистик
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM player_achievements WHERE player_id = ?");
    $stmt->execute([$userId]);
    $stats['achievements_count'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM daily_quest_progress WHERE player_id = ? AND completed = 1");
    $stmt->execute([$userId]);
    $stats['quests_completed_total'] = $stmt->fetch()['count'];
    
    return $stats;
}

/**
 * Система погоды с влиянием на геймплей
 */
function updateWeather(&$state) {
    $weatherTypes = [
        'ясно' => ['effect' => null, 'encounter_mod' => 0],
        'дождь' => ['effect' => 'rad_resistance+2', 'encounter_mod' => -5],
        'песчаная буря' => ['effect' => 'visibility-20%', 'encounter_mod' => -10],
        'радиационный шторм' => ['effect' => 'rad_gain+1', 'encounter_mod' => 15],
        'туман' => ['effect' => 'accuracy-10%', 'encounter_mod' => 5]
    ];
    
    // Смена погоды каждые 20 тиков
    if (($state['tick'] ?? 0) % 20 === 0 && random_int(1, 100) <= 30) {
        $weatherKeys = array_keys($weatherTypes);
        $newWeather = $weatherKeys[array_rand($weatherKeys)];
        $state['weather'] = [
            'type' => $newWeather,
            'effect' => $weatherTypes[$newWeather]['effect'],
            'encounter_mod' => $weatherTypes[$newWeather]['encounter_mod']
        ];
    }
    
    return $state['weather'] ?? ['type' => 'ясно', 'effect' => null, 'encounter_mod' => 0];
}

/**
 * Применение эффектов погоды к бою
 */
function applyWeatherEffects($state, &$hitChance, &$damage) {
    $weather = $state['weather'] ?? null;
    
    if (!$weather) {
        return;
    }
    
    switch ($weather['effect']) {
        case 'accuracy-10%':
            $hitChance *= 0.9;
            break;
        case 'visibility-20%':
            $hitChance *= 0.8;
            break;
    }
}

/**
 * Система репутации с фракциями
 */
function getFactionReputation($pdo, $userId, $faction) {
    $stmt = $pdo->prepare("SELECT setting_value FROM game_settings WHERE setting_key = ?");
    $stmt->execute(["reputation_{$faction}"]);
    $config = $stmt->fetch();
    
    $stmt = $pdo->prepare("SELECT progress FROM player_factions WHERE player_id = ? AND faction = ?");
    $stmt->execute([$userId, $faction]);
    $rep = $stmt->fetch();
    
    return $rep ? $rep['progress'] : 0;
}

/**
 * Изменение репутации с фракцией
 */
function changeFactionReputation($pdo, $userId, $faction, $amount) {
    $stmt = $pdo->prepare("INSERT INTO player_factions (player_id, faction, progress) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE progress = progress + ?");
    $stmt->execute([$userId, $faction, $amount, $amount]);
    
    return getFactionReputation($pdo, $userId, $faction);
}

/**
 * Генерация случайного события
 */
function generateRandomEvent($state) {
    $events = [
        [
            'type' => 'merchant',
            'title' => 'Странствующий торговец',
            'description' => 'Вы встречаете торговца с необычными товарами.',
            'options' => ['Торговать', 'Пройти мимо']
        ],
        [
            'type' => 'distress_signal',
            'title' => 'Сигнал бедствия',
            'description' => 'Вы слышите слабый сигнал по рации.',
            'options' => ['Идти на сигнал', 'Игнорировать']
        ],
        [
            'type' => 'radiation_storm',
            'title' => 'Радиационная буря',
            'description' => 'На горизонте собирается зелёное облако.',
            'options' => ['Искать укрытие', 'Бежать']
        ],
        [
            'type' => 'abandoned_crate',
            'title' => 'Заброшенный ящик',
            'description' => 'Вы видите старый военный ящик.',
            'options' => ['Открыть', 'Оставить']
        ]
    ];
    
    // Шанс события 5% за тик
    if (random_int(1, 100) <= 5) {
        return $events[array_rand($events)];
    }
    
    return null;
}

/**
 * Расчёт урона с учётом всех модификаторов
 */
function calculateDamage($attacker, $defender, $weapon, $state) {
    $baseDmg = rollDice(1, $weapon['dmgDice']) + $weapon['dmgMod'];
    
    // Модификатор от силы
    $strMod = floor(($attacker['str'] ?? 5) / 2);
    
    // Критический удар
    $critChance = ($weapon['critChance'] ?? 5) / 100 + (($attacker['luck'] ?? 5) * 0.01);
    $isCrit = (random_int(1, 100) / 100) < $critChance;
    
    if ($isCrit) {
        $baseDmg = floor($baseDmg * ($weapon['critMult'] ?? 1.5));
    }
    
    // Броня защитника
    $armorDef = 0;
    if (isset($defender['armor']) && defined('ARMORS')) {
        $armorDef = ARMORS[$defender['armor']]['def'] ?? 0;
    } elseif (isset($defender['armor'])) {
        $armorDef = $defender['armor'] ?? 0;
    }
    
    $finalDmg = max(0, $baseDmg + $strMod - $armorDef);
    
    return [
        'damage' => $finalDmg,
        'is_crit' => $isCrit,
        'base_dmg' => $baseDmg,
        'str_mod' => $strMod,
        'armor_def' => $armorDef
    ];
}

/**
 * Проверка и применение зависимостей от препаратов
 */
function checkAddiction($pdo, $userId, $item) {
    if (!isset($item['addictionChance']) || $item['addictionChance'] <= 0) {
        return false;
    }
    
    if (random_int(1, 100) <= $item['addictionChance']) {
        // Развитие зависимости
        $stmt = $pdo->prepare("INSERT INTO player_addictions (player_id, substance, severity) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE severity = severity + 1");
        $stmt->execute([$userId, $item['id']]);
        
        return true;
    }
    
    return false;
}

/**
 * Получить все активные зависимости игрока
 */
function getPlayerAddictions($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT substance, severity FROM player_addictions WHERE player_id = ? AND severity > 0");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}
