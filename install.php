<?php
/**
 * Fallout: Пустоши - Установка системы
 * Проверка первого запуска, создание администратора, инициализация БД
 */

session_start();
require_once 'config.php';

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// Инициализация базы данных (создание таблиц)
initDatabase();

$pdo = getDbConnection();

// Проверка существования таблицы администраторов и наличия админов
function hasAdmins() {
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->query("SELECT COUNT(*) FROM players WHERE role = 'admin'");
        return $stmt->fetchColumn() > 0;
    } catch (Exception $e) {
        return false;
    }
}

$hasAdmin = hasAdmins();

// Если админ уже есть и пользователь авторизован как админ - редирект в админку
if ($hasAdmin && isset($_SESSION['user_id']) && isAdmin($_SESSION['user_id'])) {
    header('Location: admin.php');
    exit;
}

// Обработка создания администратора
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_admin'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $email = trim($_POST['email'] ?? '');
    
    if (empty($username)) {
        $error = 'Логин обязателен';
    } elseif (strlen($username) < 3) {
        $error = 'Логин должен быть не менее 3 символов';
    } elseif (!preg_match('/^[a-zA-Zа-яА-ЯёЁ0-9_]+$/', $username)) {
        $error = 'Логин может содержать только буквы, цифры и подчёркивание';
    } elseif (empty($password)) {
        $error = 'Пароль обязателен';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен быть не менее 6 символов';
    } elseif ($password !== $confirmPassword) {
        $error = 'Пароли не совпадают';
    } else {
        try {
            // Проверка на существование такого логина
            $stmt = $pdo->prepare("SELECT id FROM players WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'Пользователь с таким логином уже существует';
            } else {
                // Создание администратора
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO players (username, password_hash, email, role, is_active, created_at)
                    VALUES (?, ?, ?, 'admin', 1, NOW())
                ");
                $stmt->execute([$username, $passwordHash, $email]);
                
                $adminId = $pdo->lastInsertId();
                
                // Логирование
                logAdminAction($adminId, 'ADMIN_CREATED', 'players', $adminId, null, ['username' => $username]);
                
                // Автоматическая авторизация
                $_SESSION['user_id'] = $adminId;
                $_SESSION['username'] = $username;
                $_SESSION['role'] = 'admin';
                
                $success = 'Администратор успешно создан! Перенаправление...';
                header('Refresh: 2; URL=admin.php');
            }
        } catch (PDOException $e) {
            error_log("Create admin error: " . $e->getMessage());
            $error = 'Ошибка при создании администратора: ' . $e->getMessage();
        }
    }
}

// Наполнение базы данных начальными данными
if (isset($_POST['populate_data'])) {
    try {
        populateInitialData($pdo);
        $success = 'База данных наполнена начальными данными!';
        $step = 2;
    } catch (PDOException $e) {
        $error = 'Ошибка при наполнении БД: ' . $e->getMessage();
    }
}

// Функция наполнения БД начальными данными
function populateInitialData($pdo) {
    // Проверка есть ли уже данные
    $count = $pdo->query("SELECT COUNT(*) FROM game_monsters")->fetchColumn();
    if ($count > 0) {
        return; // Данные уже есть
    }
    
    // Монстры - 36 видов с категориями и вариациями
    $monsters = [
        // Крот-крысы (4 вариации)
        ['mole_rat', 'Крот-крыса', 12, 0, 3, 5, '🐀', '["nuka","knife"]', 30, 1, 'wasteland,road', 'Обычный грызун пустошей', 'common'],
        ['mole_rat_young', 'Молодой крот-крыс', 8, 0, 2, 3, '🐀', '["nuka"]', 40, 1, 'wasteland,road', 'Ещё не набрался сил', 'common'],
        ['mole_rat_alpha', 'Альфа-крот', 20, 1, 5, 10, '🐀', '["stimpak","knife"]', 15, 1, 'wasteland,cave', 'Вожак стаи', 'rare'],
        ['mole_rat_giant', 'Гигантский крот', 35, 2, 7, 18, '🐀', '["stimpak","buffout"]', 8, 1, 'cave,tunnel', 'Мутировал до невероятных размеров', 'epic'],
        
        // Гули (4 вариации)
        ['feral_ghoul', 'Дикий гуль', 20, 0, 6, 8, '🧟', '["radaway","stimpak"]', 25, 1, 'wasteland,ruins,city', 'Зомбированный житель', 'common'],
        ['feral_ghoul_weak', 'Хромой гуль', 12, 0, 4, 5, '🧟', '["radaway"]', 35, 1, 'ruins,sewer', 'Еле держится на ногах', 'common'],
        ['feral_ghoul_fast', 'Быстрый гуль', 18, 0, 8, 12, '🧟', '["radaway","mentats"]', 20, 1, 'wasteland,city', 'Невероятно проворен', 'uncommon'],
        ['glowing_one', 'Светящийся гуль', 30, 1, 10, 25, '🧟', '["radaway","stimpak","fusion_cell"]', 10, 1, 'radiation_zone', 'Излучает радиацию', 'legendary'],
        
        // Рейдеры (5 вариаций)
        ['raider', 'Рейдер', 28, 1, 7, 12, '💀', '["pipe_gun","stimpak"]', 40, 1, 'wasteland,camp,road', 'Бандит пустошей', 'common'],
        ['raider_scout', 'Рейдер-разведчик', 20, 1, 10, 14, '🎯', '["hunting","mentats"]', 20, 1, 'wasteland,ruins', 'Снайпер рейдеров', 'uncommon'],
        ['raider_heavy', 'Рейдер-тяжеловес', 45, 3, 9, 18, '🛡️', '["combat_armor","shotgun","buffout"]', 15, 1, 'camp,fortress', 'В тяжёлой броне', 'rare'],
        ['raider_boss', 'Босс рейдеров', 60, 4, 12, 30, '👑', '["plasma_pistol","power_armor","stimpak"]', 5, 1, 'fortress,base', 'Лидер банды', 'legendary'],
        ['raider_psycho', 'Рейдер-псих', 25, 0, 14, 16, '😈', '["psycho","knife"]', 25, 1, 'wasteland,camp', 'Под воздействием психо', 'uncommon'],
        
        // Радскорпионы (3 вариации)
        ['radscorpion', 'Радскорпион', 38, 2, 9, 16, '🦂', '["stimpak","radaway"]', 15, 1, 'wasteland,desert', 'Мутировавший скорпион', 'common'],
        ['radscorpion_small', 'Молодой радскорпион', 22, 1, 6, 10, '🦂', '["stimpak"]', 30, 1, 'desert,cave', 'Ещё маленький но ядовитый', 'common'],
        ['radscorpion_king', 'Король скорпионов', 75, 5, 14, 45, '🦂', '["stimpak","radaway","pa_frame"]', 3, 1, 'desert,cave', 'Гигантский альфа-скорпион', 'legendary'],
        
        // Супермутанты (4 вариации)
        ['super_mutant', 'Супермутант', 55, 3, 13, 28, '👹', '["shotgun","combat","buffout"]', 20, 1, 'military,city,base', 'Гигантский мутант', 'common'],
        ['super_mutant_grunt', 'Супермутант-новобранец', 40, 2, 10, 20, '👹', '["pipe_gun","buffout"]', 30, 1, 'military,base', 'Только обратился', 'common'],
        ['super_mutant_behemoth', 'Супермутант-бегемот', 120, 6, 18, 60, '👹', '["minigun","fat_man","stimpak"]', 2, 1, 'military,city', 'Огромный как гора', 'legendary'],
        ['nightkin', 'Найткин', 50, 3, 14, 35, '👤', '["plasma","minigun","mentats"]', 8, 1, 'military,base,vault', 'Элитный невидимый мутант', 'rare'],
        
        // Смертокогти (3 вариации)
        ['deathclaw', 'Когтемарь', 70, 4, 16, 40, '🦅', '["pa_frame","plasma"]', 5, 1, 'mountain,cave', 'Вершина пищевой цепи', 'rare'],
        ['deathclaw_young', 'Молодой когтемарь', 45, 2, 12, 25, '🦅', '["combat","stimpak"]', 12, 1, 'cave,mountain', 'Ещё растёт', 'uncommon'],
        ['deathclaw_alpha', 'Альфа-когтемарь', 100, 6, 22, 70, '🦅', '["pa_frame","fat_man","stimpak"]', 2, 1, 'cave,mountain', 'Вождь стаи', 'legendary'],
        
        // Роботы (4 вариации)
        ['sentinel_bot', 'Робот-страж', 60, 5, 12, 30, '🤖', '["laser","plasma","fusion_cell"]', 10, 1, 'military,vault', 'Боевой робот', 'uncommon'],
        ['protectron', 'Протектрон', 35, 3, 8, 15, '🤖', '["laser","fusion_cell"]', 25, 1, 'vault,facility', 'Робот-охранник', 'common'],
        ['sentry_bot', 'Сентри-бот', 80, 6, 15, 45, '🤖', '["minigun","laser","fusion_core"]', 5, 1, 'military,vault', 'Ходячая турель', 'rare'],
        ['liberty_prime', 'Либерти Прайм', 200, 10, 25, 150, '🤖', '["fusion_core","pa_frame"]', 1, 1, 'military', 'Легендарный робот', 'legendary'],
        
        // Дикие животные (5 вариаций)
        ['yao_guai', 'Яо-Гуай', 45, 2, 11, 22, '🐻', '["combat","stimpak"]', 12, 1, 'forest,mountain', 'Мутировавший медведь', 'uncommon'],
        ['bloatfly', 'Раздутень', 15, 0, 4, 6, '🪰', '["stimpak"]', 40, 1, 'wasteland,swamp', 'Летающая мерзость', 'common'],
        ['bloodbug', 'Кровосос', 18, 0, 5, 8, '🪲', '["stimpak","antivenom"]', 35, 1, 'forest,swamp', 'Мутировавший комар', 'common'],
        ['mirelurk', 'Болотник', 40, 4, 10, 20, '🦀', '["stimpak","meat"]', 15, 1, 'swamp,water', 'Крабоподобный мутант', 'uncommon'],
        ['mirelurk_king', 'Король болотников', 65, 5, 14, 40, '🦀', '["stimpak","rare_meat"]', 5, 1, 'swamp', 'Вождь болотников', 'rare'],
        
        // Призраки и аномалии (4 вариации)
        ['banshee', 'Банши', 15, 0, 12, 18, '👻', '["nuka_qt","plasma"]', 10, 1, 'ruins,graveyard', 'Призрак старого мира', 'rare'],
        ['wraith', 'Призрак', 20, 0, 14, 22, '👻', '["ectoplasm","mentats"]', 8, 1, 'graveyard,ruins', 'Дух погибшего', 'rare'],
        ['mutant_hound', 'Гончая мутант', 30, 1, 9, 15, '🐕', '["meat","stimpak"]', 25, 1, 'wasteland,camp', 'Мутировавшая собака', 'common'],
        ['fenwick_ghost', 'Призрак Фенвика', 50, 2, 16, 50, '👻', '["unique_item","stimpak"]', 1, 1, 'haunted_house', 'Легендарный призрак', 'legendary'],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO game_monsters (monster_key, name, base_hp, base_armor, base_dmg, xp_reward, icon, loot_table, spawn_weight, category, habitat, description, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    foreach ($monsters as $m) {
        $stmt->execute($m);
    }
    
    // Оружие - 36 видов с категориями
    $weapons = [
        // Холодное оружие (melee) - 8 видов
        ['fists', 'Кулаки', 4, 0, 5.0, 1.5, 0, 0, 0.0, 'melee', '🥊', 'Пустые руки тоже оружие', 'common'],
        ['tire_iron', 'Монтировка', 6, 1, 5.0, 1.5, 2, 10, 3.0, 'melee', '🔧', 'Классика пустошей', 'common'],
        ['knife', 'Боевой нож', 4, 3, 10.0, 1.8, 1, 25, 1.0, 'melee', '🔪', 'Острый как бритва', 'common'],
        ['switchblade', 'Выкидной нож', 5, 2, 12.0, 1.9, 1, 35, 0.5, 'melee', '🔪', 'Скрытное оружие', 'uncommon'],
        ['combat_knife', 'Армейский нож', 6, 4, 8.0, 2.0, 2, 50, 1.5, 'melee', '🔪', 'Военное качество', 'uncommon'],
        ['baseball_bat', 'Бейсбольная бита', 7, 2, 5.0, 1.7, 3, 40, 4.0, 'melee', '🏏', 'С гвоздями ещё лучше', 'common'],
        ['sledgehammer', 'Кувалда', 10, 4, 3.0, 2.2, 5, 80, 8.0, 'melee', '🔨', 'Для тяжёлой работы', 'rare'],
        ['super_sledge', 'Суперкувалда', 15, 6, 5.0, 2.5, 7, 200, 10.0, 'melee', '🔨', 'Легендарное оружие', 'legendary'],
        
        // Пистолеты (short) - 8 видов
        ['pipe_gun', 'Труба-пистолет', 6, 2, 5.0, 1.5, 1, 30, 2.0, 'short', '🔫', 'Сделано из труб', 'common'],
        ['bb_gun', 'Пневматический пистолет', 6, 1, 5.0, 1.5, 1, 20, 1.5, 'short', '🎯', 'Для начинающих', 'common'],
        ['mm10', '10мм пистолет', 8, 2, 7.0, 1.6, 2, 60, 2.5, 'short', '🔫', 'Надёжное оружие', 'common'],
        ['revolver', 'Револьвер .357', 9, 3, 8.0, 1.8, 3, 85, 3.0, 'short', '🔫', 'Ковбойская классика', 'uncommon'],
        ['laser_pistol', 'Лазерный пистолет', 8, 3, 10.0, 2.0, 3, 90, 3.5, 'short', '⚡', 'Энергетическое оружие', 'uncommon'],
        ['silenced_10mm', 'Глушитель 10мм', 8, 2, 9.0, 1.7, 2, 75, 2.5, 'short', '🔫', 'Тихая смерть', 'rare'],
        ['plasma_pistol', 'Плазменный пистолет', 10, 4, 12.0, 2.2, 4, 150, 4.0, 'short', '⚡', 'Расплавляет врагов', 'rare'],
        ['alien_blaster', 'Бластер пришельцев', 15, 8, 15.0, 3.0, 5, 500, 2.0, 'short', '🛸', 'Инопланетные технологии', 'legendary'],
        
        // Винтовки и дробовики (medium/long) - 10 видов
        ['shotgun', 'Дробовик', 10, 3, 5.0, 1.8, 4, 100, 5.0, 'medium', '💥', 'Смерть вблизи', 'common'],
        ['hunting_rifle', 'Охотничья винтовка', 12, 2, 15.0, 2.0, 3, 120, 6.0, 'long', '🎯', 'Точный выстрел', 'common'],
        ['assault_rifle', 'Штурмовая винтовка', 9, 3, 8.0, 1.7, 4, 180, 7.0, 'medium', '🔫', 'Армейский стандарт', 'uncommon'],
        ['sniper_rifle', 'Снайперская винтовка', 15, 4, 20.0, 2.5, 5, 250, 8.0, 'long', '🎯', 'Один выстрел - один труп', 'rare'],
        ['combat_shotgun', 'Боевой дробовик', 12, 4, 6.0, 1.9, 5, 160, 6.0, 'medium', '💥', 'Для зачистки помещений', 'uncommon'],
        ['laser_rifle', 'Лазерная винтовка', 11, 4, 12.0, 2.1, 4, 200, 5.0, 'long', '⚡', 'Луч смерти', 'uncommon'],
        ['plasma_rifle', 'Плазменная винтовка', 13, 5, 10.0, 2.3, 5, 280, 6.0, 'long', '⚡', 'Сгустки плазмы', 'rare'],
        ['gatling_laser', 'Гатлинг-лазер', 8, 5, 6.0, 1.8, 6, 350, 12.0, 'medium', '⚡', 'Лазерный шторм', 'epic'],
        ['minigun', 'Миниган', 6, 6, 3.0, 1.5, 8, 200, 15.0, 'medium', '🔥', 'Огонь на подавление', 'rare'],
        ['fat_man', 'Фэтмен', 20, 10, 5.0, 3.0, 10, 500, 20.0, 'long', '☢', 'Тактическое ядерное оружие', 'legendary'],
        
        // Уникальное оружие - 10 видов
        ['pool_cue', 'Кий для пула', 5, 1, 8.0, 1.6, 2, 30, 2.0, 'melee', '🎱', 'Удар восьмёркой', 'uncommon'],
        ['chainsaw', 'Бензопила', 12, 5, 4.0, 2.0, 6, 150, 10.0, 'melee', '🪚', 'Ревёт как зверь', 'rare'],
        ['ripper', 'Потрошитель', 10, 4, 6.0, 1.9, 5, 180, 4.0, 'melee', '🪚', 'Хирургическая точность', 'rare'],
        ['power_fist', 'Силовой кастет', 12, 6, 5.0, 2.2, 6, 220, 3.0, 'melee', '🥊', 'Удар халка', 'epic'],
        ['shishkebab', 'Шишкебаб', 14, 5, 8.0, 2.3, 5, 200, 4.0, 'melee', '🔥', 'Огненный меч', 'epic'],
        ['vampire_edge', 'Вампирское лезвие', 8, 4, 15.0, 2.5, 3, 300, 2.0, 'melee', '🗡️', 'Крадёт здоровье', 'legendary'],
        ['experimental_mirage', 'Экспериментальное зеркало', 10, 5, 10.0, 2.0, 4, 400, 3.0, 'long', '✨', 'Иллюзии смерти', 'legendary'],
        ['aer9_laser', 'AER9 лазерная винтовка', 10, 3, 11.0, 2.0, 4, 170, 5.0, 'long', '⚡', 'Военный стандарт', 'common'],
        ['institute_laser', 'Лазер Института', 12, 4, 13.0, 2.2, 4, 280, 4.0, 'long', '⚡', 'Передовые технологии', 'epic'],
        ['wasteland_special', 'Спецоружие Пустоши', 18, 8, 10.0, 2.8, 8, 600, 8.0, 'long', '☢', 'Легендарное творение', 'legendary'],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO items_weapons (item_key, name, dmg_dice, dmg_mod, crit_chance, crit_mult, min_str, value, weight, range_type, icon, description, category, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    foreach ($weapons as $w) {
        $stmt->execute($w);
    }
    
    // Броня
    $armors = [
        ['vault_suit', 'Комбинезон Убежища', 2, 1, 3.0, 60, 'body', 0, '👕', 'Стандартная одежда Убежища'],
        ['raider_rags', 'Рейдерские лохмотья', 1, 0, 2.0, 20, 'body', 0, '🧥', 'Вонючие тряпки'],
        ['road_jacket', 'Дорожный жакет', 2, 0, 2.5, 40, 'body', 0, '🧥', 'Практичная одежда'],
        ['leather_vest', 'Кожаный жилет', 3, 0, 3.0, 55, 'body', 1, '🛡️', 'Простая защита'],
        ['mercenary_armor', 'Броня наёмника', 3, 1, 4.0, 80, 'body', 2, '🛡️', 'Для профессионалов'],
        ['combat_armor', 'Боевая броня', 5, 1, 6.0, 120, 'body', 5, '🛡️', 'Военная защита'],
        ['metal_armor', 'Металлическая броня', 4, 0, 7.0, 95, 'body', 4, '🛡️', 'Тяжёлая но прочная'],
        ['hazmat_suit', 'Хазмат-костюм', 2, 6, 5.0, 150, 'body', 2, '☢', 'Защита от радиации'],
        ['tshirt', 'Майка в клеточку', 0, 0, 0.5, 2, 'body', 0, '👕', 'Лучшая броня - майка'],
        ['power_armor', 'Силовая броня T-51b', 8, 3, 15.0, 400, 'body', 7, '🤖', 'Вершина инженерии'],
        ['leather_helm', 'Кожаный шлем', 1, 0, 1.0, 25, 'head', 0, '⛑️', 'Защита головы'],
        ['combat_helm', 'Боевой шлем', 2, 0, 2.0, 50, 'head', 0, '⛑️', 'Военный стандарт'],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO items_armors (item_key, name, defense, rad_resistance, weight, value, slot_type, min_str, icon, description, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    foreach ($armors as $a) {
        $stmt->execute($a);
    }
    
    // Расходники
    $consumables = [
        ['stimpak', 'Стимпак', 30, 0, 0.0, null, 0, 0, 0, null, 0.3, 40, '💊', 'Быстрое лечение'],
        ['radaway', 'РадАвей', 0, 40, 0.0, null, 0, 0, 0, null, 0.3, 50, '☢', 'Очищает от радиации'],
        ['nuka_cola', 'Нюка-Кола', 10, 0, 0.0, null, 0, 0, 0, null, 0.5, 15, '🥤', 'Освежающий напиток'],
        ['nuka_quantum', 'Нюка-Квантум', 25, 10, 0.0, null, 0, 0, 0, null, 0.5, 80, '🥤', 'Редкий вкус'],
        ['mentats', 'Ментаты', 0, 0, 5.0, 'perception', 2, 5, 0, null, 0.1, 20, '🧠', '+2 к Восприятию'],
        ['buffout', 'Баффаут', 20, 0, 10.0, 'strength', 3, 3, 0, null, 0.2, 35, '💪', '+2 к Силе'],
        ['psycho', 'Психо', 0, 0, 15.0, 'damage_boost', 5, 4, 0, null, 0.1, 45, '💉', '+25% урона'],
        ['medx', 'Мед-Х', 15, 0, 8.0, null, 0, 0, 0, null, 0.2, 30, '💊', 'Сильное обезболивающее'],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO items_consumables (item_key, name, heal_amount, rad_heal, addiction_chance, boost_type, boost_value, boost_duration, effect_duration, special_effect, weight, value, icon, description, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    foreach ($consumables as $c) {
        $stmt->execute($c);
    }
    
    // Локации
    $scenes = [
        ['vault_exit', 'Выход из Убежища 101', 'Вы стоите у выхода из вашего родного Убежища. Впереди лежит неизведанная Пустошь.', 200, 'vault', 1, 0, 10.0, 20.0],
        ['wasteland_road', 'Заброшенное шоссе', 'Бесконечная дорога среди руин старого мира. Опасность подстерегает на каждом шагу.', 85, 'road', 2, 5, 25.0, 30.0],
        ['abandoned_camp', 'Брошенный лагерь', 'Когда-то здесь жили люди. Теперь только пепелище и воспоминания.', 45, 'camp', 2, 10, 20.0, 40.0],
        ['raider_camp', 'Лагерь рейдеров', 'Здесь обосновались бандиты. Лучше обойти стороной... или зачистить.', 20, 'raidcamp', 4, 5, 60.0, 20.0],
        ['city_ruins', 'Руины города', 'Остатки цивилизации поглощены природой и радиацией.', 210, 'ruin', 3, 15, 35.0, 35.0],
        ['radiation_zone', 'Радиационная зона', 'Счётчик Гейгера трещит как пулемёт. Нужна защита!', 270, 'rad', 5, 50, 40.0, 25.0],
        ['military_base', 'Военная база', 'Заброшенный военный объект. Здесь можно найти ценное снаряжение.', 155, 'base', 4, 10, 45.0, 50.0],
        ['factory_ruins', 'Разрушенный завод', 'Индустриальные гиганты прошлого теперь лишь скелеты из ржавчины.', 175, 'factory', 3, 20, 30.0, 40.0],
        ['market_outpost', 'Торговый пост', 'Здесь ещё теплится жизнь. Можно обменять крышки на припасы.', 38, 'market', 1, 0, 5.0, 10.0],
        ['combat_zone', 'Зона боя', 'Вы вступили в бой! Жизнь или смерть?', 10, 'combat', 5, 0, 100.0, 0.0],
        ['forest_waste', 'Мёртвый лес', 'Деревья мертвы, но опасность жива.', 120, 'forest', 3, 10, 30.0, 30.0],
        ['cave_entrance', 'Вход в пещеру', 'Темнота скрывает неизвестные ужасы.', 180, 'cave', 4, 5, 50.0, 20.0],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO game_scenes (scene_key, label, prompt, hue, style_name, danger_level, radiation_level, encounter_chance, loot_chance, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    foreach ($scenes as $s) {
        $stmt->execute($s);
    }
    
    // Маппинг тайлов к сценам
    $tileMappings = [
        ['убежище', 'vault_exit', 100],
        ['дорога', 'wasteland_road', 50],
        ['дорога', 'market_outpost', 10],
        ['лагерь', 'abandoned_camp', 60],
        ['лагерь', 'raider_camp', 20],
        ['руины', 'city_ruins', 50],
        ['руины', 'factory_ruins', 30],
        ['радиация', 'radiation_zone', 80],
        ['военные', 'military_base', 70],
        ['рынок', 'market_outpost', 90],
        ['лес', 'forest_waste', 60],
        ['пещера', 'cave_entrance', 70],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO tile_scene_mapping (tile_type, scene_key, weight) VALUES (?, ?, ?)");
    foreach ($tileMappings as $m) {
        $stmt->execute($m);
    }
    
    // Фразы
    $phrases = [
        ['убежище', 'Дверь Убежища закрыта за вашей спиной. Обратного пути нет.'],
        ['убежище', 'Вы делаете первый шаг в Пустошь. Надеемся, вы готовы.'],
        ['дорога', 'Бесконечное шоссе уходит за горизонт. Куда приведёт вас судьба?'],
        ['дорога', 'Асфальт потрескался от времени. Природа медленно завоёвывает своё.'],
        ['лагерь', 'Чей-то костёр давно погас. Хозяева исчезли.'],
        ['лагерь', 'Здесь ещё чувствуется запах дыма. Кто-то был недавно.'],
        ['руины', 'Здания как скелеты великанов смотрят в небо.'],
        ['руины', 'Граффити на стене: "War. War never changes."'],
        ['радиация', 'Счётчик Гейгера сходит с ума. Нужно уходить!'],
        ['радиация', 'Зелёное свечение в темноте. Красиво и смертельно.'],
        ['военные', 'Здесь пахнет порохом и маслом. Военные ушли, оставив игрушки.'],
        ['рынок', 'Торговец кричит о своих товарах. Крышки звенят.'],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO game_phrases (tile_type, phrase, is_active) VALUES (?, ?, 1)");
    foreach ($phrases as $p) {
        $stmt->execute($p);
    }
    
    // Настройки игры
    $settings = [
        ['game_combat_xp_multiplier', '1.0', 'float', 'combat', 'Множитель опыта за бой'],
        ['game_combat_damage_player', '1.0', 'float', 'combat', 'Множитель урона игрока'],
        ['game_combat_damage_enemy', '1.0', 'float', 'combat', 'Множитель урона врагов'],
        ['game_loot_chance', '30', 'int', 'loot', 'Шанс нахождения лута (%)'],
        ['game_loot_quality', 'normal', 'string', 'loot', 'Качество лута (poor/normal/good/excellent)'],
        ['game_encounter_rate', '25', 'int', 'encounters', 'Частота встреч (%)'],
        ['game_max_inventory_weight', '100', 'int', 'inventory', 'Максимальный вес инвентаря'],
        ['game_stimpak_heal_bonus', '0', 'int', 'items', 'Бонус к лечению стимпаком'],
        ['game_rad_decay_rate', '1', 'int', 'survival', 'Скорость спада радиации за тик'],
        ['game_hp_regen_rate', '0', 'int', 'survival', 'Регенерация HP за тик'],
        ['game_day_night_cycle', '0', 'bool', 'world', 'Включить цикл дня и ночи'],
        ['game_hardcore_mode', '0', 'bool', 'difficulty', 'Режим хардкора (еда/вода/сон)'],
        ['game_pvp_enabled', '0', 'bool', 'multiplayer', 'Включить PvP'],
        ['game_trade_enabled', '1', 'bool', 'multiplayer', 'Включить торговлю между игроками'],
        ['game_clan_system', '0', 'bool', 'social', 'Включить систему кланов'],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO game_settings (setting_key, setting_value, value_type, category, description) VALUES (?, ?, ?, ?, ?)");
    foreach ($settings as $s) {
        $stmt->execute($s);
    }
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<title>Fallout: Пустоши - Установка</title>
<style>
    :root {
        --bg: #0a0f0d;
        --accent: #76ff03;
        --accent-dim: #4a6a4a;
        --border: #1a3a2a;
        --text: #c8e6c9;
        --error: #ff5252;
        --success: #69f0ae;
        --warning: #ffd740;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
        background: var(--bg);
        color: var(--text);
        font-family: 'Courier New', monospace;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background-image: 
            radial-gradient(ellipse at 20% 80%, rgba(118, 255, 3, 0.05) 0%, transparent 50%),
            radial-gradient(ellipse at 80% 20%, rgba(118, 255, 3, 0.03) 0%, transparent 50%);
    }
    .container {
        max-width: 550px;
        width: 100%;
        background: rgba(10, 20, 15, 0.98);
        border: 2px solid var(--border);
        border-radius: 12px;
        padding: 35px;
        box-shadow: 0 0 40px rgba(118, 255, 3, 0.1);
    }
    h1 {
        color: var(--accent);
        text-align: center;
        margin-bottom: 8px;
        font-size: 26px;
        letter-spacing: 4px;
        text-transform: uppercase;
    }
    .subtitle {
        text-align: center;
        color: var(--accent-dim);
        font-size: 11px;
        margin-bottom: 25px;
        text-transform: uppercase;
        letter-spacing: 2px;
    }
    .logo {
        text-align: center;
        font-size: 56px;
        margin-bottom: 15px;
        animation: pulse 2s infinite;
    }
    @keyframes pulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.8; transform: scale(1.05); }
    }
    .form-group {
        margin-bottom: 20px;
    }
    label {
        display: block;
        color: var(--accent);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 8px;
        font-weight: bold;
    }
    input[type="text"],
    input[type="password"],
    input[type="email"] {
        width: 100%;
        padding: 14px;
        background: #051008;
        border: 1px solid var(--border);
        border-radius: 6px;
        color: var(--text);
        font-family: inherit;
        font-size: 14px;
        transition: border-color 0.2s;
    }
    input:focus {
        outline: none;
        border-color: var(--accent);
    }
    .hint {
        font-size: 10px;
        color: var(--accent-dim);
        margin-top: 5px;
    }
    button {
        width: 100%;
        padding: 16px;
        background: linear-gradient(135deg, var(--accent) 0%, #5cb802 100%);
        color: #000;
        border: none;
        border-radius: 6px;
        font-family: inherit;
        font-size: 14px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 2px;
        cursor: pointer;
        transition: all 0.2s;
        margin-top: 10px;
    }
    button:hover {
        background: linear-gradient(135deg, #9aff3a 0%, #76ff03 100%);
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(118, 255, 3, 0.3);
    }
    button:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        transform: none;
    }
    .error {
        color: var(--error);
        font-size: 11px;
        text-align: center;
        margin-bottom: 15px;
        padding: 12px;
        background: rgba(255, 82, 82, 0.1);
        border-radius: 6px;
        border: 1px solid rgba(255, 82, 82, 0.2);
    }
    .success {
        color: var(--success);
        font-size: 11px;
        text-align: center;
        margin-bottom: 15px;
        padding: 12px;
        background: rgba(105, 240, 174, 0.1);
        border-radius: 6px;
        border: 1px solid rgba(105, 240, 174, 0.2);
    }
    .info {
        color: var(--warning);
        font-size: 11px;
        text-align: center;
        margin-bottom: 15px;
        padding: 12px;
        background: rgba(255, 215, 64, 0.1);
        border-radius: 6px;
        border: 1px solid rgba(255, 215, 64, 0.2);
    }
    .steps {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-bottom: 25px;
    }
    .step {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: bold;
        border: 2px solid var(--border);
        color: var(--accent-dim);
    }
    .step.active {
        border-color: var(--accent);
        color: var(--accent);
        background: rgba(118, 255, 3, 0.1);
    }
    .step.completed {
        border-color: var(--success);
        color: var(--success);
        background: rgba(105, 240, 174, 0.1);
    }
    .divider {
        height: 1px;
        background: var(--border);
        margin: 25px 0;
    }
    .feature-list {
        list-style: none;
        margin: 15px 0;
    }
    .feature-list li {
        padding: 8px 0;
        font-size: 12px;
        color: var(--text);
        border-bottom: 1px dashed var(--border);
    }
    .feature-list li:last-child {
        border-bottom: none;
    }
    .feature-list li::before {
        content: '✓ ';
        color: var(--accent);
    }
    a {
        color: var(--accent);
        text-decoration: none;
    }
    a:hover {
        text-decoration: underline;
    }
</style>
</head>
<body>
<div class="container">
    <div class="logo">☢</div>
    <h1>FALLOUT: ПУСТОШИ</h1>
    <div class="subtitle">Мастер установки системы</div>
    
    <?php if ($error): ?>
        <div class="error">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="success">✓ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <div class="steps">
        <div class="step <?= $step >= 1 ? 'active' : '' ?> <?= $step > 1 ? 'completed' : '' ?>">1</div>
        <div class="step <?= $step >= 2 ? 'active' : '' ?> <?= $step > 2 ? 'completed' : '' ?>">2</div>
        <div class="step <?= $step >= 3 ? 'active' : '' ?>">3</div>
    </div>
    
    <?php if (!$hasAdmin): ?>
        <!-- ШАГ 1: Создание администратора -->
        <form method="POST">
            <h2 style="color:var(--accent);font-size:16px;margin-bottom:20px;text-transform:uppercase;letter-spacing:2px">
                🔐 Создание администратора
            </h2>
            
            <div class="info">
                Для начала работы необходимо создать учётную запись главного администратора.
                Этот аккаунт будет иметь полный доступ ко всем функциям управления игрой.
            </div>
            
            <div class="form-group">
                <label for="username">Логин администратора *</label>
                <input type="text" id="username" name="username" required 
                       placeholder="Введите логин" maxlength="50"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                <div class="hint">3-50 символов, буквы, цифры, подчёркивание</div>
            </div>
            
            <div class="form-group">
                <label for="email">Email (необязательно)</label>
                <input type="email" id="email" name="email" 
                       placeholder="admin@fallout.local"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Пароль *</label>
                <input type="password" id="password" name="password" required 
                       placeholder="Введите пароль" maxlength="100">
                <div class="hint">Минимум 6 символов</div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Подтверждение пароля *</label>
                <input type="password" id="confirm_password" name="confirm_password" required 
                       placeholder="Повторите пароль" maxlength="100">
            </div>
            
            <button type="submit" name="create_admin" value="1">
                ⚡ Создать администратора
            </button>
        </form>
        
    <?php else: ?>
        <!-- Админ уже создан -->
        <div class="success">
            ✓ Администратор уже создан.<br>
            <?php if (isset($_SESSION['user_id']) && isAdmin($_SESSION['user_id'])): ?>
                Вы будете перенаправлены в панель администратора...
            <?php else: ?>
                <a href="login.php">Войти в систему</a>
            <?php endif; ?>
        </div>
        
        <?php if (isset($_SESSION['user_id']) && isAdmin($_SESSION['user_id'])): ?>
            <script>setTimeout(() => window.location.href='admin.php', 1500);</script>
        <?php endif; ?>
    <?php endif; ?>
    
    <div class="divider"></div>
    
    <div style="text-align:center;font-size:10px;color:var(--accent-dim)">
        <p>Fallout: Пустоши v2.0 | Система текстовой RPG</p>
        <p style="margin-top:8px">
            <a href="index.php">← Вернуться к игре</a>
        </p>
    </div>
</div>
</body>
</html>
