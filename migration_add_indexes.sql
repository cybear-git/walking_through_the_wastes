-- Миграция: Добавление дополнительных индексов для оптимизации запросов
-- Выполните этот скрипт после основного install.sql

USE fallout_pustoshi;

-- =====================================================
-- ДОПОЛНИТЕЛЬНЫЕ ИНДЕКСЫ ДЛЯ ТАБЛИЦЫ game_saves
-- =====================================================

-- Индекс для быстрого поиска по координатам (для поиска игроков nearby)
ALTER TABLE game_saves ADD INDEX idx_position (position_x, position_y);

-- Индекс для сортировки по времени сохранения
ALTER TABLE game_saves ADD INDEX idx_updated (updated_at);

-- Индекс для поиска по текущей локации
ALTER TABLE game_saves ADD INDEX idx_current_location (current_tile, current_scene);

-- =====================================================
-- ДОПОЛНИТЕЛЬНЫЕ ИНДЕКСЫ ДЛЯ ТАБЛИЦЫ game_stats
-- =====================================================

-- Индекс для лидерборда по опыту
ALTER TABLE game_stats ADD INDEX idx_total_xp (total_xp DESC);

-- Индекс для лидерборда по уровням
ALTER TABLE game_stats ADD INDEX idx_max_level (max_level DESC);

-- Индекс для поиска по количеству смертей
ALTER TABLE game_stats ADD INDEX idx_deaths (total_deaths);

-- =====================================================
-- ДОПОЛНИТЕЛЬНЫЕ ИНДЕКСЫ ДЛЯ ТАБЛИЦЫ game_settings
-- =====================================================

-- Составной индекс для быстрого поиска по категории и ключу
ALTER TABLE game_settings ADD INDEX idx_category_key (category, setting_key);

-- =====================================================
-- ДОПОЛНИТЕЛЬНЫЕ ИНДЕКСЫ ДЛЯ ТАБЛИЦЫ items_*
-- =====================================================

-- Индексы для фильтрации предметов по типу и диапазону
ALTER TABLE items_weapons ADD INDEX idx_range_type (range_type, is_active);
ALTER TABLE items_weapons ADD INDEX idx_damage (dmg_dice, dmg_mod);

ALTER TABLE items_armors ADD INDEX idx_defense (defense, slot_type, is_active);
ALTER TABLE items_armors ADD INDEX idx_rad_resistance (rad_resistance);

ALTER TABLE items_consumables ADD INDEX idx_heal_amount (heal_amount, is_active);
ALTER TABLE items_consumables ADD INDEX idx_boost (boost_type, boost_duration);

-- =====================================================
-- ДОПОЛНИТЕЛЬНЫЕ ИНДЕКСЫ ДЛЯ ТАБЛИЦЫ game_monsters
-- =====================================================

-- Индекс для поиска монстров по уровню игрока
ALTER TABLE game_monsters ADD INDEX idx_level_range (min_level, max_level, spawn_weight);

-- Индекс для поиска по опыту (для балансировки)
ALTER TABLE game_monsters ADD INDEX idx_xp_reward (xp_reward DESC);

-- =====================================================
-- ДОПОЛНИТЕЛЬНЫЕ ИНДЕКСЫ ДЛЯ ТАБЛИЦЫ game_scenes
-- =====================================================

-- Индекс для поиска по уровню опасности
ALTER TABLE game_scenes ADD INDEX idx_danger (danger_level, is_active);

-- Индекс для поиска по радиации
ALTER TABLE game_scenes ADD INDEX idx_radiation (radiation_level);

-- =====================================================
-- ДОПОЛНИТЕЛЬНЫЕ ИНДЕКСЫ ДЛЯ ТАБЛИЦЫ admin_logs
-- =====================================================

-- Индекс для поиска логов по администратору и дате
ALTER TABLE admin_logs ADD INDEX idx_admin_date (admin_id, created_at);

-- Индекс для поиска по таблице
ALTER TABLE admin_logs ADD INDEX idx_table (table_name, created_at);

-- =====================================================
-- ТАБЛИЦА ДЛЯ RATE LIMITING
-- =====================================================

CREATE TABLE IF NOT EXISTS api_rate_limits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    endpoint VARCHAR(100) NOT NULL,
    request_count INT DEFAULT 1,
    first_request TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_request TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    blocked_until TIMESTAMP NULL,
    INDEX idx_ip_endpoint (ip_address, endpoint),
    INDEX idx_blocked (blocked_until),
    INDEX idx_cleanup (last_request)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ТАБЛИЦА ДЛЯ КЭШИРОВАНИЯ НАСТРОЕК
-- =====================================================

-- Таблица уже существует (game_settings), но добавим представление для кэша
-- Кэширование будет реализовано на уровне PHP через статическую переменную

-- =====================================================
-- ТАБЛИЦА ДЛЯ ДОСТИЖЕНИЙ ИГРОКОВ (НОВАЯ МЕХАНИКА)
-- =====================================================

CREATE TABLE IF NOT EXISTS player_achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    achievement_key VARCHAR(50) NOT NULL,
    unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    progress INT DEFAULT 1,
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_player_achievement (player_id, achievement_key),
    INDEX idx_player (player_id),
    INDEX idx_achievement (achievement_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ТАБЛИЦА ДЛЯ ЕЖЕДНЕВНЫХ ЗАДАНИЙ (НОВАЯ МЕХАНИКА)
-- =====================================================

CREATE TABLE IF NOT EXISTS daily_quest_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    quest_key VARCHAR(50) NOT NULL,
    quest_date DATE NOT NULL,
    progress INT DEFAULT 0,
    target INT DEFAULT 1,
    completed TINYINT(1) DEFAULT 0,
    reward_claimed TINYINT(1) DEFAULT 0,
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_player_quest_date (player_id, quest_key, quest_date),
    INDEX idx_player_date (player_id, quest_date),
    INDEX idx_completed (completed)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ТАБЛИЦА ДЛЯ ТОРГОВЛИ МЕЖДУ ИГРОКАМИ (НОВАЯ МЕХАНИКА)
-- =====================================================

CREATE TABLE IF NOT EXISTS player_trades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    item_key VARCHAR(50) NOT NULL,
    item_count INT DEFAULT 1,
    price INT NOT NULL,
    currency ENUM('caps', 'barter') DEFAULT 'caps',
    status ENUM('active', 'sold', 'cancelled') DEFAULT 'active',
    buyer_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sold_at TIMESTAMP NULL,
    FOREIGN KEY (seller_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id) REFERENCES players(id) ON DELETE SET NULL,
    INDEX idx_seller (seller_id, status),
    INDEX idx_status (status),
    INDEX idx_item (item_key, status, price)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ОБНОВЛЕНИЕ ТАБЛИЦЫ game_stats (ДОБАВЛЕНИЕ ПОЛЕЙ)
-- =====================================================

ALTER TABLE game_stats 
ADD COLUMN IF NOT EXISTS total_kills INT DEFAULT 0 AFTER total_deaths,
ADD COLUMN IF NOT EXISTS total_caps INT DEFAULT 0 AFTER total_kills,
ADD COLUMN IF NOT EXISTS quests_completed INT DEFAULT 0 AFTER total_caps,
ADD COLUMN IF NOT EXISTS achievements_unlocked INT DEFAULT 0 AFTER quests_completed,
ADD COLUMN IF NOT EXISTS playtime_minutes INT DEFAULT 0 AFTER achievements_unlocked,
ADD COLUMN IF NOT EXISTS longest_win_streak INT DEFAULT 0 AFTER playtime_minutes,
ADD COLUMN IF NOT EXISTS current_win_streak INT DEFAULT 0 AFTER longest_win_streak;

-- Индексы для новых полей
ALTER TABLE game_stats ADD INDEX idx_kills (total_kills DESC);
ALTER TABLE game_stats ADD INDEX idx_caps (total_caps DESC);

-- Таблица для фракций и репутации (НОВАЯ МЕХАНИКА)
-- =====================================================

CREATE TABLE IF NOT EXISTS player_factions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    faction VARCHAR(50) NOT NULL COMMENT 'Братство Стали, Анклав, Рейдеры, Караванщики',
    progress INT DEFAULT 0 COMMENT 'Очки репутации (-1000 до 1000)',
    rank VARCHAR(50) DEFAULT 'neutral',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_player_faction (player_id, faction),
    INDEX idx_player (player_id),
    INDEX idx_faction (faction)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ТАБЛИЦА ДЛЯ ЗАВИСИМОСТЕЙ ОТ ПРЕПАРАТОВ (НОВАЯ МЕХАНИКА)
-- =====================================================

CREATE TABLE IF NOT EXISTS player_addictions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    substance VARCHAR(50) NOT NULL COMMENT 'Ключ вещества: stimpak, mentats, buffout',
    severity INT DEFAULT 1 COMMENT 'Уровень зависимости (1-5)',
    last_use TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    withdrawal_effects TEXT COMMENT 'JSON с эффектами ломки',
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_player_substance (player_id, substance),
    INDEX idx_player (player_id),
    INDEX idx_severity (severity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ДОПОЛНИТЕЛЬНЫЕ ПОЛЯ ДЛЯ game_saves
-- =====================================================

ALTER TABLE game_saves 
ADD COLUMN IF NOT EXISTS visited_locations TEXT DEFAULT NULL AFTER current_scene COMMENT 'JSON массив посещённых локаций',
ADD COLUMN IF NOT EXISTS weather_data TEXT DEFAULT NULL AFTER map_data COMMENT 'JSON данные о погоде';

-- =====================================================
-- НАЧАЛЬНЫЕ ДАННЫЕ ДЛЯ ФРАКЦИЙ
-- =====================================================

INSERT INTO game_settings (setting_key, setting_value, value_type, category, description) VALUES
('faction_brotherhood', '{"name":"Братство Стали","description":"Технократы, хранители технологий","starting_rep":0}', 'json', 'factions', 'Фракция: Братство Стали'),
('faction_enclave', '{"name":"Анклав","description":"Остатки старого правительства","starting_rep":-100}', 'json', 'factions', 'Фракция: Анклав'),
('faction_raiders', '{"name":"Рейдеры","description":"Бандиты пустоши","starting_rep":-50}', 'json', 'factions', 'Фракция: Рейдеры'),
('faction_caravan', '{"name":"Караванщики","description":"Торговая гильдия","starting_rep":50}', 'json', 'factions', 'Фракция: Караванщики');

INSERT INTO game_settings (setting_key, setting_value, value_type, category, description) VALUES
('achievement_first_blood', '{"title":"Первая кровь","description":"Убейте первого врага","icon":"⚔️","reward_xp":50}', 'json', 'achievements', 'Достижение: Первый убийца'),
('achievement_veteran', '{"title":"Ветеран Пустоши","description":"Достигните 10 уровня","icon":"🎖️","reward_xp":500}', 'json', 'achievements', 'Достижение: Ветеран'),
('achievement_explorer', '{"title":"Исследователь","description":"Посетите 50 уникальных локаций","icon":"🗺️","reward_xp":200}', 'json', 'achievements', 'Достижение: Исследователь'),
('achievement_looter', '{"title":"Мародёр","description":"Найдите 100 предметов","icon":"🎒","reward_xp":150}', 'json', 'achievements', 'Достижение: Мародёр'),
('achievement_survivor', '{"title":"Выживший","description":"Проживите 1000 тиков","icon":"💪","reward_xp":300}', 'json', 'achievements', 'Достижение: Выживший'),
('achievement_rich', '{"title":"Магнат крышек","description":"Накопите 1000 крышек","icon":"💰","reward_xp":250}', 'json', 'achievements', 'Достижение: Богач'),
('achievement_radiated', '{"title":"Радиоактивный","description":"Получите 100 ед. радиации за раз","icon":"☢️","reward_xp":100}', 'json', 'achievements', 'Достижение: Светящийся'),
('achievement_merchant', '{"title":"Торговец","description":"Совершите 50 покупок/продаж","icon":"💵","reward_xp":200}', 'json', 'achievements', 'Достижение: Коммерсант');

-- Начальные данные для ежедневных заданий
INSERT INTO game_settings (setting_key, setting_value, value_type, category, description) VALUES
('daily_kill_enemies', '{"title":"Охотник","description":"Убейте N врагов","base_target":5,"reward_xp":100,"reward_caps":50}', 'json', 'daily_quests', 'Ежедневное задание: Охота'),
('daily_explore', '{"title":"Разведчик","description":"Посетите N локаций","base_target":10,"reward_xp":80,"reward_caps":30}', 'json', 'daily_quests', 'Ежедневное задание: Разведка'),
('daily_loot', '{"title":"Сборщик","description":"Найдите N предметов","base_target":3,"reward_xp":60,"reward_caps":25}', 'json', 'daily_quests', 'Ежедневное задание: Сбор'),
('daily_travel', '{"title":"Сталкер","description":"Пройдите N клеток","base_target":20,"reward_xp":70,"reward_caps":40}', 'json', 'daily_quests', 'Ежедневное задание: Путешествие');
