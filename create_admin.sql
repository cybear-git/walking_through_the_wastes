-- Скрипт для создания администратора по умолчанию
-- Логин: admin, Пароль: admin123

INSERT INTO players (username, password_hash, email, role, is_active) 
VALUES (
    'admin', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'admin@fallout.local', 
    'admin', 
    1
)
ON DUPLICATE KEY UPDATE 
    password_hash = VALUES(password_hash),
    role = 'admin';

-- Также создадим тестового игрока для проверки
-- Логин: player, Пароль: player123
INSERT INTO players (username, password_hash, email, role, is_active) 
VALUES (
    'player', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'player@fallout.local', 
    'player', 
    1
)
ON DUPLICATE KEY UPDATE 
    password_hash = VALUES(password_hash);

-- Создадим начальную статистику для этих пользователей
INSERT INTO game_stats (player_id) 
SELECT id FROM players WHERE username IN ('admin', 'player')
ON DUPLICATE KEY UPDATE player_id = player_id;
