-- SQL скрипт для создания базы данных и таблиц игры Fallout: Пустоши
-- Выполните этот скрипт в MySQL/MariaDB

-- Создание базы данных
CREATE DATABASE IF NOT EXISTS fallout_pustoshi 
    CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE fallout_pustoshi;

-- =====================================================
-- ТАБЛИЦЫ ПОЛЬЗОВАТЕЛЕЙ И ИГРЫ
-- =====================================================

-- Таблица игроков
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

-- Таблица сохранений игр
CREATE TABLE IF NOT EXISTS game_saves (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    hero_data TEXT NOT NULL COMMENT 'JSON данные героя',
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

-- Таблица статистики игроков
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

-- =====================================================
-- ТАБЛИЦЫ КОНТЕНТА ИГРЫ
-- =====================================================

-- Таблица атмосферных фраз по локациям
CREATE TABLE IF NOT EXISTS game_phrases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tile_type VARCHAR(50) NOT NULL COMMENT 'Тип местности: дорога, лагерь, руины, радзона, база, убежище, рынок, завод, рейдлагерь',
    phrase TEXT NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tile_type (tile_type),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица оружия
CREATE TABLE IF NOT EXISTS items_weapons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_key VARCHAR(50) UNIQUE NOT NULL COMMENT 'Уникальный ключ: fists, knife, pipe_gun',
    name VARCHAR(100) NOT NULL,
    dmg_dice INT DEFAULT 4 COMMENT 'Кость урона (dX)',
    dmg_mod INT DEFAULT 0 COMMENT 'Модификатор урона',
    crit_chance DECIMAL(5,2) DEFAULT 5.0 COMMENT 'Шанс критического удара (%)',
    crit_mult DECIMAL(3,2) DEFAULT 1.5 COMMENT 'Множитель критического урона',
    min_range INT DEFAULT 1,
    max_range INT DEFAULT 1,
    weight DECIMAL(5,2) DEFAULT 1.0,
    value INT DEFAULT 0,
    description TEXT,
    icon VARCHAR(10) DEFAULT '🔫',
    min_str INT DEFAULT 0 COMMENT 'Минимальная сила для использования',
    range_type ENUM('melee', 'short', 'medium', 'long') DEFAULT 'melee' COMMENT 'Тип дальности',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (item_key),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица брони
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
    slot_type ENUM('body', 'head', 'arms', 'legs') DEFAULT 'body' COMMENT 'Тип слота экипировки',
    min_str INT DEFAULT 0 COMMENT 'Минимальная сила для использования',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (item_key),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица расходников
CREATE TABLE IF NOT EXISTS items_consumables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_key VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    heal_amount INT DEFAULT 0,
    rad_heal INT DEFAULT 0,
    addiction_chance DECIMAL(5,2) DEFAULT 0.0 COMMENT 'Шанс развития зависимости (%)',
    boost_type VARCHAR(50) DEFAULT NULL,
    boost_value INT DEFAULT 0,
    boost_duration INT DEFAULT 0 COMMENT 'В ходов',
    weight DECIMAL(5,2) DEFAULT 0.5,
    value INT DEFAULT 0,
    description TEXT,
    icon VARCHAR(10) DEFAULT '💊',
    effect_duration INT DEFAULT 0 COMMENT 'Длительность эффекта в ходах',
    special_effect VARCHAR(100) DEFAULT NULL COMMENT 'Специальный эффект',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (item_key),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица монстров/врагов
CREATE TABLE IF NOT EXISTS game_monsters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    monster_key VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    base_hp INT DEFAULT 10,
    base_armor INT DEFAULT 0,
    base_dmg INT DEFAULT 3,
    xp_reward INT DEFAULT 5,
    icon VARCHAR(10) DEFAULT '👹',
    loot_table TEXT COMMENT 'JSON массив ключей предметов',
    spawn_weight INT DEFAULT 10 COMMENT 'Вес вероятности появления',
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

-- Таблица локаций/сцен
CREATE TABLE IF NOT EXISTS game_scenes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    scene_key VARCHAR(50) UNIQUE NOT NULL,
    label VARCHAR(100) NOT NULL,
    prompt TEXT COMMENT 'Промт для генерации изображения',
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

-- Связь тайлов и сцен
CREATE TABLE IF NOT EXISTS tile_scene_mapping (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tile_type VARCHAR(50) NOT NULL,
    scene_key VARCHAR(50) NOT NULL,
    weight INT DEFAULT 10,
    FOREIGN KEY (scene_key) REFERENCES game_scenes(scene_key) ON DELETE CASCADE,
    INDEX idx_tile (tile_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ТАБЛИЦА НАСТРОЕК ИГРЫ (БАЛАНС)
-- =====================================================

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

-- =====================================================
-- ТАБЛИЦА ЛОГОВ АДМИНИСТРАТОРА
-- =====================================================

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

-- =====================================================
-- НАЧАЛЬНЫЕ ДАННЫЕ
-- =====================================================

-- Оружие
INSERT INTO items_weapons (item_key, name, dmg_dice, dmg_mod, crit_chance, crit_mult, weight, value, description, icon, min_str, range_type) VALUES
('fists', 'Кулаки', 4, 0, 5.0, 1.5, 0, 0, 'Ваши верные кулаки всегда с вами', '👊', 0, 'melee'),
('tire_iron', 'Монтировка', 6, 1, 5.0, 1.5, 2.5, 10, 'Классика пустоши', '🔧', 3, 'melee'),
('knife', 'Боевой нож', 4, 3, 10.0, 1.8, 0.5, 25, 'Тихий и смертоносный', '🔪', 1, 'melee'),
('pipe_gun', 'Труба-пистолет', 6, 2, 5.0, 1.5, 1.5, 30, 'Сделано из труб и надежды', '🔫', 2, 'short'),
('bb_gun', 'Пистолет BB', 6, 1, 5.0, 1.5, 1.0, 20, 'Для начинающих сталкеров', '🎯', 1, 'short'),
('mm10', '10мм Пистолет', 8, 2, 7.0, 1.6, 1.2, 60, 'Надёжное оружие', '🔫', 2, 'short'),
('laser', 'Лазерный пистолет', 8, 3, 10.0, 2.0, 2.0, 90, 'Технологии старого мира', '⚡', 3, 'short'),
('shotgun', 'Дробовик', 10, 3, 5.0, 1.8, 3.5, 100, 'Ближний бой — его стихия', '💥', 4, 'short'),
('hunting', 'Охотничья винтовка', 12, 2, 15.0, 2.0, 4.0, 120, 'Точность на расстоянии', '🎯', 3, 'long'),
('plasma', 'Плазменный пистолет', 10, 4, 12.0, 2.2, 2.5, 150, 'Расплавит что угодно', '☢️', 4, 'medium'),
('minigun', 'Миниган', 6, 6, 3.0, 1.5, 15.0, 200, 'Когда нужно много пуль', '🔥', 8, 'medium');

-- Броня
INSERT INTO items_armors (item_key, name, defense, rad_resistance, weight, value, description, icon, slot_type, min_str) VALUES
('tshirt', 'Майка в клеточку', 0, 0, 0.2, 2, 'Лучше чем ничего', '👕', 'body', 0),
('vault', 'Комбинезон Убежища', 2, 1, 1.0, 60, 'Символ убежища', '👔', 'body', 0),
('raider', 'Рейдерские лохмотья', 1, 0, 0.8, 20, 'Пахнет опасностью', '🧥', 'body', 0),
('road', 'Дорожный жакет', 2, 0, 0.7, 40, 'Практично для путешествий', '🧥', 'body', 0),
('leather', 'Кожаный жилет', 3, 0, 1.2, 55, 'Натуральная кожа', '🦺', 'body', 1),
('mercenary', 'Броня наёмника', 3, 1, 2.0, 80, 'Для профессионалов', '🦺', 'body', 2),
('metal', 'Металлическая броня', 4, 0, 5.0, 95, 'Тяжёлая но надёжная', '🛡️', 'body', 4),
('combat', 'Боевая броня', 5, 1, 4.5, 120, 'Военное качество', '🛡️', 'body', 5),
('hazmat', 'Хазмат-костюм', 2, 6, 3.0, 150, 'Защита от радиации', '👨‍🚒', 'body', 2),
('pa_frame', 'Силовая броня (рама)', 8, 3, 25.0, 400, 'Вершина инженерии', '🤖', 'body', 7);

-- Расходники
INSERT INTO items_consumables (item_key, name, heal_amount, rad_heal, addiction_chance, boost_type, boost_value, boost_duration, weight, value, description, icon, effect_duration, special_effect) VALUES
('stimpak', 'Стимпак', 30, 0, 0.0, NULL, 0, 0, 0.3, 40, 'Быстрое лечение', '💉', 0, NULL),
('radaway', 'РадАвей', 0, 40, 0.0, NULL, 0, 0, 0.3, 50, 'Выводит радиацию', '☢️', 0, NULL),
('nuka', 'Нюка-Кола', 10, 0, 0.0, NULL, 0, 0, 0.4, 15, 'Освежает', '🥤', 0, NULL),
('nuka_qt', 'Нюка-Квантум', 25, 10, 0.0, NULL, 0, 0, 0.4, 80, 'Ярче, вкуснее, радиоактивнее', '✨', 0, NULL),
('mentats', 'Ментаты', 0, 0, 5.0, 'luck', 2, 5, 0.1, 20, 'Повышает удачу', '🧠', 5, 'intelligence_boost'),
('buffout', 'Баффаут', 20, 0, 10.0, 'hp', 10, 3, 0.2, 35, 'Временное усиление', '💪', 3, 'strength_boost');

-- Монстры
INSERT INTO game_monsters (monster_key, name, base_hp, base_armor, base_dmg, xp_reward, icon, loot_table, spawn_weight, habitat, description) VALUES
('mole_rat', 'Крот-крыса', 12, 0, 3, 5, '🐀', '["nuka","knife","stimpak"]', 30, 'wasteland', 'Мутировавший грызун'),
('feral_ghoul', 'Дикий гуль', 20, 0, 6, 8, '🧟', '["radaway","road","stimpak"]', 25, 'ruins', 'Облучённый мертвец'),
('raider', 'Рейдер', 28, 1, 7, 12, '💀', '["pipe_gun","raider","stimpak","mentats"]', 20, 'wasteland', 'Человек человеку волк'),
('raider_sniper', 'Рейдер-снайпер', 20, 1, 10, 14, '🎯', '["hunting","mm10","mentats"]', 15, 'ruins', 'Мастер дальнего боя'),
('radscorpion', 'Радскорпион', 38, 2, 9, 16, '🦂', '["stimpak","radaway","leather"]', 18, 'wasteland', 'Огромный мутировавший скорпион'),
('super_mutant', 'Супермутант', 55, 3, 13, 28, '👹', '["shotgun","combat","buffout"]', 12, 'military', 'Зелёный гигант'),
('banshee', 'Банши', 15, 0, 12, 18, '👻', '["nuka_qt","plasma","mentats"]', 10, 'radzone', 'Призрак пустоши'),
('deathclaw', 'Когтемарь', 70, 4, 16, 40, '🦅', '["pa_frame","plasma","stimpak"]', 5, 'wasteland', 'Абсолютный хищник');

-- Локации/сцены
INSERT INTO game_scenes (scene_key, label, prompt, hue, style_name, danger_level, radiation_level, encounter_chance, loot_chance) VALUES
('vault_exit', 'ВЫХОД ИЗ УБЕЖИЩА 101', 'Fallout art: massive retro-futuristic vault door opening, light rays streaming through', 200, 'vault', 1, 0, 5.0, 10.0),
('wasteland_road', 'ЗАБРОШЕННОЕ ШОССЕ', 'Fallout art: desolate highway through barren nuclear wasteland, rusted cars', 85, 'road', 2, 5, 20.0, 30.0),
('abandoned_camp', 'БРОШЕННЫЙ ЛАГЕРЬ', 'Fallout art: abandoned survivor campsite at dusk, dying embers', 45, 'camp', 2, 0, 15.0, 40.0),
('raider_camp', 'ЛАГЕРЬ РЕЙДЕРОВ', 'Fallout art: menacing raider camp, skull-topped barricades', 20, 'raidcamp', 7, 0, 70.0, 20.0),
('city_ruins', 'РУИНЫ СТАРОГО МИРА', 'Fallout art: bombed-out pre-war city, skeletal skyscrapers', 210, 'ruin', 4, 10, 35.0, 35.0),
('radiation_zone', 'РАДИАЦИОННАЯ ЗОНА', 'Fallout art: highly irradiated zone, eerie green fog', 270, 'rad', 6, 50, 40.0, 25.0),
('military_base', 'ВОЕННЫЙ ОБЪЕКТ', 'Fallout art: pre-war military installation ruins', 155, 'base', 5, 5, 45.0, 40.0),
('factory_ruins', 'РАЗРУШЕННЫЙ ЗАВОД', 'Fallout art: collapsed industrial factory, toxic waste pools', 175, 'factory', 5, 20, 40.0, 35.0),
('market_outpost', 'РЫНОЧНЫЙ ФОРПОСТ', 'Fallout art: bustling post-apocalyptic bazaar', 38, 'market', 1, 0, 5.0, 50.0),
('combat_zone', 'СХВАТКА', 'Fallout art: intense wasteland firefight', 10, 'combat', 10, 0, 100.0, 0.0);

-- Связь тайлов и сцен
INSERT INTO tile_scene_mapping (tile_type, scene_key, weight) VALUES
('убежище', 'vault_exit', 100),
('дорога', 'wasteland_road', 80),
('дорога', 'abandoned_camp', 20),
('лагерь', 'abandoned_camp', 100),
('рейдлагерь', 'raider_camp', 100),
('руины', 'city_ruins', 100),
('радзона', 'radiation_zone', 100),
('база', 'military_base', 100),
('завод', 'factory_ruins', 100),
('рынок', 'market_outpost', 100);

-- Атмосферные фразы
INSERT INTO game_phrases (tile_type, phrase) VALUES
('дорога', 'Пыль, ветер и запах горелой резины. Как дома.'),
('дорога', 'На горизонте — ничего. Это называется оптимизм в чистом виде.'),
('дорога', 'Радиация сегодня умеренная. По меркам пустоши — прекрасный день.'),
('дорога', 'Тихо. Подозрительно тихо. Пустошь не умеет быть тихой по-доброму.'),
('дорога', 'Ноги несут вперёд. Назад идти уже поздно.'),
('лагерь', 'Кто-то здесь ночевал совсем недавно. Ушёл не своими ногами.'),
('лагерь', 'Догорающий костёр. Тепло. Уютно. Опасно.'),
('лагерь', 'Консервные банки и чьи-то надежды — всё одинаково пусто.'),
('руины', 'Раньше здесь был город. Теперь это просто «раньше».'),
('руины', 'Обломки цивилизации буквально под ногами.'),
('руины', 'На стене граффити: «Мы вернёмся». Не вернулись.'),
('радзона', 'Счётчик Гейгера заходится истерикой.'),
('радзона', 'Воздух светится. Это не красиво — это смертельно.'),
('радзона', 'Зелёное свечение — это не магия. Хотя результат похожий.'),
('база', 'Старая военная база. Что-то пошло не так.'),
('база', 'Пахнет старой смазкой и разочарованием.'),
('убежище', 'Массивные стальные двери медленно открываются.'),
('убежище', 'Первый шаг наружу. Солнце больно бьёт по глазам.'),
('рынок', 'Торговцы кричат наперебой. Мусор одного — сокровище другого.'),
('рынок', 'Прилавки из металлолома. Товары сомнительного происхождения.'),
('завод', 'Ржавые машины молчат двести лет.'),
('завод', 'Токсичные лужи светятся в темноте.'),
('рейдлагерь', 'Украшения из черепов — дурной вкус.'),
('рейдлагерь', 'Здесь пахнет кровью и порохом.');

-- Настройки игры
INSERT INTO game_settings (setting_key, setting_value, value_type, category, description) VALUES
('combat_encounter_base_chance', '25.0', 'float', 'combat', 'Базовый шанс встречи с врагом (%)'),
('combat_encounter_radzone_mult', '2.0', 'float', 'combat', 'Множитель шанса встречи в радзоне'),
('loot_find_base_chance', '30.0', 'float', 'loot', 'Базовый шанс найти предмет (%)'),
('xp_kill_multiplier', '1.0', 'float', 'progression', 'Множитель опыта за убийство'),
('xp_level_base', '100', 'int', 'progression', 'Базовое количество опыта для уровня 2'),
('xp_level_scale', '1.5', 'float', 'progression', 'Множитель роста опыта уровней'),
('hp_level_gain', '10', 'int', 'progression', 'Прирост HP за уровень'),
('damage_variance', '0.2', 'float', 'combat', 'Вариативность урона (0.2 = ±20%)'),
('crit_chance_base', '5.0', 'float', 'combat', 'Базовый шанс крита (%)'),
('crit_damage_mult', '1.5', 'float', 'combat', 'Множитель урона крита'),
('flee_success_base', '60.0', 'float', 'combat', 'Базовый шанс побега (%)'),
('radiation_tick_damage', '5', 'int', 'environment', 'Урон от высокой радиации за ход'),
('radiation_threshold', '80', 'int', 'environment', 'Порог радиации для получения урона'),
('max_inventory_weight', '50.0', 'float', 'inventory', 'Максимальный вес инвентаря'),
('stash_save_enabled', '1', 'bool', 'system', 'Разрешить сохранение в тайниках'),
('session_timeout', '3600', 'int', 'security', 'Таймаут сессии в секундах');

-- Создадим тестового админа (пароль: admin123)
INSERT INTO players (username, password_hash, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@fallout.local', 'admin');

-- Комментарии к таблицам
ALTER TABLE players COMMENT = 'Пользователи игры Fallout: Пустоши';
ALTER TABLE game_saves COMMENT = 'Сохранения игровых сессий';
ALTER TABLE game_stats COMMENT = 'Статистика достижений игроков';
ALTER TABLE game_phrases COMMENT = 'Атмосферные фразы по локациям';
ALTER TABLE items_weapons COMMENT = 'База данных оружия';
ALTER TABLE items_armors COMMENT = 'База данных брони';
ALTER TABLE items_consumables COMMENT = 'База данных расходников';
ALTER TABLE game_monsters COMMENT = 'База данных монстров и врагов';
ALTER TABLE game_scenes COMMENT = 'Локации и сцены игры';
ALTER TABLE game_settings COMMENT = 'Настройки баланса игры';
ALTER TABLE admin_logs COMMENT = 'Журнал действий администратора';
