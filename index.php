<?php
/**
 * Fallout: Пустоши - Главная страница игры
 * PHP версия с интеграцией базы данных
 */

session_start();
require_once 'config.php';
initDatabase();

$userId = $_SESSION['user_id'] ?? null;
$username = $_SESSION['username'] ?? null;
$isAdmin = $userId && isAdmin($userId);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
<title>Fallout: Пустоши</title>
<link rel="stylesheet" href="css/game.css">
</head>
<body>

<!-- VAULT INTRO -->
<div id="vaultIntro">
  <div class="vault-sub">УБЕЖИЩЕ 101 — ВЫХОД</div>
  <h2>☢ ДОБРО ПОЖАЛОВАТЬ<br>В ПУСТОШИ</h2>
  <div id="vaultText"></div>
  <button id="vaultBtn" onclick="showCharCreation()">[ СОЗДАТЬ ПЕРСОНАЖА ]</button>
</div>

<!-- CHARACTER CREATION -->
<div id="charCreation" style="position:fixed;inset:0;background:#000;z-index:600;display:none;flex-direction:column;align-items:center;justify-content:center;gap:18px;padding:24px;overflow-y:auto">
  <h2 style="font-family:var(--font-head);font-size:22px;color:#76ff03;letter-spacing:3px;text-align:center">СОЗДАНИЕ ПЕРСОНАЖА</h2>
  <div style="background:rgba(10,20,15,.95);border:1px solid var(--border);border-radius:12px;padding:24px;max-width:500px;width:90%">
    <div class="form-group">
      <label>ПОЛ</label>
      <div style="display:flex;gap:10px;margin-top:8px">
        <button class="modal-btn primary" id="genderMale" onclick="setGender('male')" style="flex:1">♂ МУЖСКОЙ</button>
        <button class="modal-btn" id="genderFemale" onclick="setGender('female')" style="flex:1">♀ ЖЕНСКИЙ</button>
      </div>
    </div>
    <div class="form-group">
      <label>ИМЯ <span style="color:#4a6a4a;font-size:9px">(или случайно)</span></label>
      <div style="display:flex;gap:8px">
        <input type="text" id="charName" placeholder="Введите имя" style="flex:1">
        <button class="modal-btn" onclick="randomName()">🎲</button>
      </div>
    </div>
    <div class="form-group">
      <label>ВОЗРАСТ: <span id="ageDisplay" style="color:var(--accent2)">20</span> лет</label>
      <input type="range" id="ageSlider" min="18" max="60" value="20" oninput="document.getElementById('ageDisplay').textContent=this.value" style="width:100%;margin-top:8px">
    </div>
    <div class="form-group">
      <label>S.P.E.C.I.A.L. <span style="color:#4a6a4a;font-size:9px">(осталось очков: <span id="pointsLeft" style="color:var(--accent2)">5</span>)</span></label>
      <div id="specialStats" style="margin-top:8px"></div>
    </div>
    <button class="modal-btn primary" onclick="startGame()" style="width:100%;margin-top:16px;padding:14px">[ НАЧАТЬ ИГРУ ]</button>
  </div>
</div>

<!-- DEATH SCREEN -->
<div id="deathScreen">
  <div style="font-size:10px;color:#2a0a0a;letter-spacing:3px;text-transform:uppercase;font-family:var(--font-mono)">Пустошь снова победила</div>
  <h2>ВЫ ПОГИБЛИ</h2>
  <div class="dstats">
    <div class="dstat"><div class="dsv" id="dsTicks">0</div><div class="dsl">Шагов</div></div>
    <div class="dstat"><div class="dsv" id="dsXP">0</div><div class="dsl">Опыта</div></div>
    <div class="dstat"><div class="dsv" id="dsLvl">1</div><div class="dsl">Уровень</div></div>
  </div>
  <p id="deathMsg"></p>
  <button class="restart-btn" onclick="restartGame()">☢ НАЧАТЬ ЗАНОВО</button>
</div>

<!-- TOPBAR -->
<div id="topbar">
  <h1>☢ FALLOUT: ПУСТОШИ</h1>
  <div class="hud">
    <div class="hud-stat">
      <div class="hud-label">HP</div>
      <div class="hud-bar"><div class="hud-fill hp-fill" id="hpBar" style="width:100%"></div></div>
      <div class="hud-val" id="hpVal">100/100</div>
    </div>
    <div class="hud-stat">
      <div class="hud-label">RAD</div>
      <div class="hud-bar"><div class="hud-fill rad-fill" id="radBar" style="width:0%"></div></div>
      <div class="hud-val" id="radVal">0/100</div>
    </div>
    <?php if ($userId): ?>
      <div class="user-info">
        <span class="uname">👤 <?= htmlspecialchars($username) ?></span>
        <?php if ($isAdmin): ?><span class="admin-badge">ADMIN</span><?php endif; ?>
      </div>
      <?php if ($isAdmin): ?>
        <a href="admin.php" class="top-btn">⚙ Админка</a>
      <?php endif; ?>
      <button class="top-btn" onclick="saveGameServer()">💾 Сохранить</button>
      <button class="top-btn" onclick="logout()">🚪 Выход</button>
    <?php else: ?>
      <button class="top-btn" onclick="saveGameLocal()">💾 Локально</button>
      <button class="top-btn" onclick="openAuthModal()">👤 Войти</button>
    <?php endif; ?>
  </div>
</div>

<!-- AUTH MODAL -->
<div class="modal-overlay" id="authModal">
  <div class="modal-box">
    <h3 id="modalTitle">👤 АВТОРИЗАЦИЯ</h3>
    <div class="form-group">
      <label>Логин</label>
      <input type="text" id="authUsername" placeholder="Введите логин" maxlength="50">
    </div>
    <div class="form-group">
      <label>Пароль</label>
      <input type="password" id="authPassword" placeholder="Введите пароль" maxlength="50">
    </div>
    <div class="modal-btns">
      <button class="modal-btn" onclick="closeAuthModal()">Отмена</button>
      <button class="modal-btn primary" id="authSubmitBtn" onclick="submitAuth()">Войти</button>
    </div>
    <div style="text-align:center;margin-top:15px;font-size:10px;color:#4a6a4a">
      <span id="toggleAuth" style="cursor:pointer;text-decoration:underline" onclick="toggleAuthMode()">Нет аккаунта? Зарегистрироваться</span>
    </div>
  </div>
</div>

<main id="app">
  <div id="leftPanel">
    <div id="sceneBox">
      <canvas id="sceneCanvas" width="900" height="180"></canvas>
      <div id="sceneLabel">[ ВХОД В УБЕЖИЩЕ 101 ]</div>
      <div id="scenePrompt"></div>
    </div>
    <div id="statusStrip">
      <div class="stat-chip"><span class="lbl">Ур.</span><span class="val" id="lvlChip">1</span></div>
      <div class="stat-chip"><span class="lbl">XP</span><span class="val" id="xpChip">0</span></div>
      <div class="stat-chip"><span class="lbl">STR</span><span class="val" id="strChip">5</span></div>
      <div class="stat-chip"><span class="lbl">PER</span><span class="val" id="perChip">5</span></div>
      <div class="stat-chip"><span class="lbl">END</span><span class="val" id="endChip">5</span></div>
      <div class="stat-chip"><span class="lbl">Оружие</span><span class="val eq-val" id="weaponChip">—</span></div>
      <div class="stat-chip"><span class="lbl">Броня</span><span class="val eq-val" id="armorChip">—</span></div>
      <div class="stat-chip"><span class="lbl">Урон</span><span class="val" id="dmgChip">1d4</span></div>
      <div class="stat-chip"><span class="lbl">Защита</span><span class="val" id="defChip">0</span></div>
      <div class="stat-chip"><span class="lbl">Вес</span><span class="val" id="weightChip">0</span></div>
      <div class="stat-chip"><span class="lbl">Крышки</span><span class="val" id="capsChip" style="color:#ffd740">0</span></div>
      <div class="stat-chip"><span class="lbl">Шаг</span><span class="val" id="tickChip">0</span></div>
    </div>
    <div id="logBox">
      <div id="logHead">
        <span>// ЖУРНАЛ ВЫЖИВАЛЬЩИКА</span>
        <span style="color:#1a3a1a;font-size:9px" id="logCount"></span>
      </div>
      <div id="log"></div>
    </div>
  </div>
  
  <div id="rightPanel">
    <div id="combatPanel">
      <h3>⚔ БОЙ — АКТИВЕН</h3>
      <div class="ebar">
        <div class="ename" id="enemyName">—</div>
        <div class="ehpbar"><div class="ehpfill" id="enemyHpBar" style="width:100%"></div></div>
        <div style="font-size:10px;color:#4a2a2a;margin-top:2px" id="enemyHpVal">—</div>
      </div>
      <div id="cbBtns">
        <button class="cb atk" onclick="doAttack()">⚡ АТАКА [F]</button>
        <button class="cb flee" onclick="doFlee()">💨 БЕЖАТЬ [R]</button>
      </div>
    </div>
 
    <div id="controlsPanel">
      <h3>// УПРАВЛЕНИЕ [WASD / ↑↓←→]</h3>
      <div id="dpad">
        <div></div>
        <button class="dp" onclick="move(0,-1)">▲</button>
        <div></div>
        <button class="dp" onclick="move(-1,0)">◄</button>
        <div class="dp center">✦</div>
        <button class="dp" onclick="move(1,0)">►</button>
        <div></div>
        <button class="dp" onclick="move(0,1)">▼</button>
        <div></div>
      </div>
      <div id="actBtns">
        <button class="ab p" onclick="doSearch()">🔍 Искать</button>
        <button class="ab w" onclick="useStimpak()">💉 Стимпак</button>
        <button class="ab" onclick="useRadaway()">☢ РадАвей</button>
        <button class="ab d" onclick="useMentats()">🧠 Ментаты</button>
      </div>
    </div>
 
    <div id="tabs">
      <button class="tab active" onclick="openTab('inv')">ИНВЕНТАРЬ</button>
      <button class="tab" onclick="openTab('equip')">ЭКИПИРОВКА</button>
    </div>
    <div class="rpanel open" id="panelInv"><div class="rscroll" id="invList"></div></div>
    <div class="rpanel" id="panelEquip"><div class="rscroll" id="equipList"></div></div>
  </div>
</main>

<script>
// Конфигурация из PHP
const CONFIG = {
  userId: <?= json_encode($userId) ?>,
  username: <?= json_encode($username) ?>,
  isAdmin: <?= json_encode($isAdmin) ?>
};

// ════════════ СОСТОЯНИЕ ИГРЫ ════════════
let gameState = null;

// ════════════ СИСТЕМНЫЕ ФУНКЦИИ ════════════
function log(msg, type='info') {
  const logEl = document.getElementById('log');
  const entry = document.createElement('div');
  entry.className = `ll ${type}`;
  const time = new Date().toLocaleTimeString('ru-RU', {hour:'2-digit',minute:'2-digit'});
  entry.innerHTML = `<span class="lt">[${time}]</span>${msg}`;
  logEl.appendChild(entry);
  logEl.scrollTop = logEl.scrollHeight;
  document.getElementById('logCount').textContent = logEl.children.length;
}

async function apiCall(action, data = {}) {
  try {
    const response = await fetch(`game.php?action=${action}`, {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify(data)
    });
    const result = await response.json();
    if (result.error) {
      log(`Ошибка: ${result.error}`, 'warn');
      return null;
    }
    return result;
  } catch(e) {
    log('Ошибка соединения с сервером', 'warn');
    return null;
  }
}

function updateUI() {
  if (!gameState) return;
  
  const h = gameState.hero;
  document.getElementById('hpBar').style.width = `${(h.hp/h.maxHp)*100}%`;
  document.getElementById('hpVal').textContent = `${h.hp}/${h.maxHp}`;
  document.getElementById('radBar').style.width = `${Math.min(h.rad,100)}%`;
  document.getElementById('radVal').textContent = `${h.rad}/100`;
  document.getElementById('lvlChip').textContent = h.level;
  document.getElementById('xpChip').textContent = h.xp;
  document.getElementById('weaponChip').textContent = WEAPONS[h.weapon]?.name || '—';
  document.getElementById('armorChip').textContent = ARMORS[h.armor]?.name || '—';
  const wpn = WEAPONS[h.weapon];
  document.getElementById('dmgChip').textContent = wpn ? wpn.desc : '1d4';
  const arm = ARMORS[h.armor];
  document.getElementById('defChip').textContent = arm ? (gameState.equipmentBroken?.armor ? 0 : arm.def) : 0;
  document.getElementById('tickChip').textContent = gameState.tick;
  
  // Крышки
  if(document.getElementById('capsChip')) {
    document.getElementById('capsChip').textContent = h.caps || 0;
  }
  
  // S.P.E.C.I.A.L. статы
  if(document.getElementById('strChip')) document.getElementById('strChip').textContent = h.str;
  if(document.getElementById('perChip')) document.getElementById('perChip').textContent = h.per;
  if(document.getElementById('endChip')) document.getElementById('endChip').textContent = h.end;
  
  // Вес инвентаря
  const currentWeight = getCurrentWeight();
  const maxWeight = getInventoryLimit();
  if(document.getElementById('weightChip')) {
    document.getElementById('weightChip').textContent = `${currentWeight.toFixed(1)}/${maxWeight}`;
  }
  
  renderInventory();
  renderEquipment();
  drawScene();
}

function startGame() {
  // Сохраняем данные из создания персонажа
  const nameInput = document.getElementById('charName');
  if(nameInput && nameInput.value.trim()) {
    gameState.hero.name = nameInput.value.trim();
  }
  gameState.hero.age = parseInt(document.getElementById('ageSlider').value);
  
  document.getElementById('charCreation').style.display = 'none';
  log(`Вы выходите из Убежища 101. Пустошь встречает вас пыльным ветром.`, 'vault');
  log(`Имя: ${gameState.hero.name || 'Неизвестно'}, Возраст: ${gameState.hero.age} лет, Пол: ${gameState.hero.gender === 'male' ? 'Мужской' : 'Женский'}`, 'info');
  log(getPhrase('убежище'), 'info');
  gameState.currentTile = 'дорога';
  gameState.currentScene = 'wasteland_road';
  move(1, 0);
  updateUI();
}

function restartGame() {
  document.getElementById('deathScreen').classList.remove('show');
  document.getElementById('charCreation').style.display = 'flex';
  gameState = {
    hero: {
      hp: 100, maxHp: 100, rad: 0, xp: 0, level: 1,
      str: 5, agi: 5, int: 5, luck: 5, cha: 5, per: 5, end: 5,
      gender: 'male', name: '', age: 20,
      weapon: 'fists', armor: 'vault',
      inventory: ['stimpak', 'nuka'],
      equipmentBroken: { weapon: false, armor: false }
    },
    pos: { x: 0, y: 0 },
    currentTile: 'убежище',
    currentScene: 'vault_exit',
    tick: 0,
    inCombat: false,
    currentEnemy: null,
    map: {},
    logs: [],
    alive: true
  };
  initSpecialStats();
  document.getElementById('vaultIntro').style.display = 'none';
}

function showCharCreation() {
  document.getElementById('vaultIntro').style.display = 'none';
  document.getElementById('charCreation').style.display = 'flex';
  initSpecialStats();
}

function initSpecialStats() {
  const stats = [
    {key:'str', name:'Сила', desc:'Ближний бой, переносимый вес'},
    {key:'per', name:'Восприятие', desc:'Дальний бой, обнаружение'},
    {key:'end', name:'Выносливость', desc:'Здоровье, сопротивление'},
    {key:'cha', name:'Харизма', desc:'Торговля, лидерство'},
    {key:'int', name:'Интеллект', desc:'Наука, ремонт'},
    {key:'agi', name:'Ловкость', desc:'Инициатива, скрытность'},
    {key:'luck', name:'Удача', desc:'Криты, случайные события'}
  ];
  let html = '';
  stats.forEach(s => {
    const val = gameState.hero[s.key];
    html += `<div style=\"display:flex;align-items:center;gap:8px;margin-bottom:6px;font-size:11px\">
      <span style=\"width:30px;color:var(--accent2);font-weight:bold\">${s.key.toUpperCase()}</span>
      <button class=\"modal-btn\" onclick=\"adjustStat('${s.key}',-1)\" style=\"padding:2px 8px\">-</button>
      <span style=\"width:20px;text-align:center;color:var(--text)\">${val}</span>
      <button class=\"modal-btn primary\" onclick=\"adjustStat('${s.key}',1)\" style=\"padding:2px 8px\">+</button>
      <span style=\"color:#4a6a4a;font-size:9px;flex:1\">${s.desc}</span>
    </div>`;
  });
  document.getElementById('specialStats').innerHTML = html;
  updatePointsLeft();
}

function adjustStat(stat, delta) {
  const current = gameState.hero[stat];
  const pointsLeft = 40 - (gameState.hero.str + gameState.hero.per + gameState.hero.end + gameState.hero.cha + gameState.hero.int + gameState.hero.agi + gameState.hero.luck);
  
  if (delta > 0 && pointsLeft <= 0) return;
  if (delta < 0 && current <= 1) return;
  if (current >= 10 && delta > 0) return;
  
  gameState.hero[stat] += delta;
  initSpecialStats();
}

function updatePointsLeft() {
  const total = gameState.hero.str + gameState.hero.per + gameState.hero.end + gameState.hero.cha + gameState.hero.int + gameState.hero.agi + gameState.hero.luck;
  document.getElementById('pointsLeft').textContent = 40 - total;
}

function setGender(gender) {
  gameState.hero.gender = gender;
  document.getElementById('genderMale').classList.toggle('primary', gender === 'male');
  document.getElementById('genderFemale').classList.toggle('primary', gender === 'female');
}

const MALE_NAMES = ['Макс', 'Нэйт', 'Гаррет', 'Райли', 'Калеб', 'Джейк', 'Оуэн', 'Мейсон'];
const FEMALE_NAMES = ['Нора', 'Элли', 'Клэр', 'Зоуи', 'Мэйси', 'Айви', 'Руби', 'Ханна'];

function randomName() {
  const names = gameState.hero.gender === 'male' ? MALE_NAMES : FEMALE_NAMES;
  const name = names[Math.floor(Math.random() * names.length)];
  document.getElementById('charName').value = name;
}

function showVaultIntro() {
  const texts = [
    '2161 год. Великая война осталась в прошлом...',
    'Вы — выходец из Убежища 101.',
    'Ваш Надсмотрщик дал вам задание: найти чип для системы очистки воды.',
    'Пустошь полна опасностей... но и возможностей.'
  ];
  let i = 0;
  const el = document.getElementById('vaultText');
  el.textContent = '';
  const interval = setInterval(() => {
    if(i >= texts.length) {
      clearInterval(interval);
      document.getElementById('vaultBtn').style.display = 'block';
      return;
    }
    el.textContent += texts[i] + '\n\n';
    i++;
  }, 800);
}

function move(dx, dy) {
  if(!gameState.alive || gameState.inCombat) return;
  
  gameState.pos.x += dx;
  gameState.pos.y += dy;
  gameState.tick++;
  
  const tiles = ['дорога','лагерь','руины','радзона','база','рынок','завод','рейдлагерь'];
  const rand = Math.random();
  let newTile = 'дорога';
  if(rand < 0.35) newTile = 'дорога';
  else if(rand < 0.50) newTile = 'лагерь';
  else if(rand < 0.65) newTile = 'руины';
  else if(rand < 0.75) newTile = 'радзона';
  else if(rand < 0.85) newTile = 'база';
  else if(rand < 0.92) newTile = 'рынок';
  else if(rand < 0.97) newTile = 'завод';
  else newTile = 'рейдлагерь';
  
  gameState.currentTile = newTile;
  gameState.currentScene = TILE_TO_SCENE[newTile] || 'wasteland_road';
  
  log(`Вы идёте дальше... (${gameState.pos.x}, ${gameState.pos.y})`, 'system');
  log(getPhrase(newTile), 'info');
  
  // Радиация - накапливается при каждом поиске в радзоне
  if(newTile === 'радзона') {
    const radGain = rollDice(1, 6);
    gameState.hero.rad = Math.min(100, gameState.hero.rad + radGain);
    log(`Вы получили ${radGain} ед. радиации!`, 'rad');
  }
  
  // Случайная встреча с зависимостью от локации и расстояния
  const distance = Math.abs(gameState.pos.x) + Math.abs(gameState.pos.y);
  const baseChance = 0.20 + Math.min(0.25, distance * 0.01); // Шанс растет с удалением
  
  if(Math.random() < baseChance && newTile !== 'рынок' && newTile !== 'убежище') {
    startCombatForTile(newTile);
  }
  
  drawScene();
  updateUI();
}

function startCombatForTile(tile) {
  let enemyType;
  
  // Выбор врага в зависимости от локации с учетом уровня игрока
  const playerLevel = gameState.hero.level;
  
  switch(tile) {
    case 'дорога': // Пустошь - кротокрыса или дикий гуль
      if(playerLevel < 3) enemyType = Math.random() < 0.7 ? 'Крот-крыса' : 'Дикий гуль';
      else enemyType = Math.random() < 0.5 ? 'Дикий гуль' : 'Рейдер';
      break;
    case 'лагерь': // Заброшенный лагерь - рейдер или гуль
      enemyType = Math.random() < 0.6 ? 'Рейдер' : 'Дикий гуль';
      break;
    case 'руины': // Заброшенный дом - рейдер или гуль
      enemyType = Math.random() < 0.5 ? 'Рейдер' : 'Дикий гуль';
      break;
    case 'радзона': // Радзона - гуль или радскорпион
      if(playerLevel < 4) enemyType = 'Дикий гуль';
      else enemyType = Math.random() < 0.5 ? 'Дикий гуль' : 'Радскорпион';
      break;
    case 'база': // Военная база - супермутант
      enemyType = playerLevel >= 5 ? 'Супермутант' : 'Рейдер-снайпер';
      break;
    case 'завод': // Завод - супермутант или радскорпион
      if(playerLevel < 4) enemyType = 'Радскорпион';
      else enemyType = Math.random() < 0.6 ? 'Супермутант' : 'Радскорпион';
      break;
    case 'рейдлагерь': // Лагерь рейдеров - рейдеры
      enemyType = Math.random() < 0.7 ? 'Рейдер' : 'Рейдер-снайпер';
      break;
    default:
      enemyType = 'Крот-крыса';
  }
  
  // Чем больше шагов и выше уровень, тем выше шанс сильного монстра
  const distance = Math.abs(gameState.pos.x) + Math.abs(gameState.pos.y);
  const strongChance = Math.min(0.15 + (playerLevel * 0.02), distance * 0.015 + (playerLevel * 0.01));
  
  if(Math.random() < strongChance && playerLevel >= 3) {
    const strongEnemies = playerLevel >= 6 
      ? ['Супермутант', 'Банши', 'Когтемарь']
      : ['Радскорпион', 'Супермутант'];
    enemyType = strongEnemies[Math.floor(Math.random() * strongEnemies.length)];
  }
  
  const enemyTemplate = ENEMIES.find(e => e.type === enemyType) || ENEMIES[0];
  
  // Скалирование монстра от уровня игрока
  const scaleMultiplier = 1 + ((playerLevel - 1) * 0.15); // +15% за каждый уровень
  const enemy = {
    ...enemyTemplate,
    hp: Math.floor(enemyTemplate.hp * scaleMultiplier),
    maxHp: Math.floor(enemyTemplate.hp * scaleMultiplier),
    dmg: Math.floor(enemyTemplate.dmg * scaleMultiplier),
    xp: Math.floor(enemyTemplate.xp * scaleMultiplier)
  };
  
  gameState.currentEnemy = enemy;
  gameState.inCombat = true;
  
  document.getElementById('combatPanel').classList.add('active');
  document.getElementById('enemyName').textContent = `${enemy.icon} ${enemy.type} (ур.${Math.ceil(scaleMultiplier*10)/10})`;
  document.getElementById('enemyHpBar').style.width = '100%';
  document.getElementById('enemyHpVal').textContent = `${enemy.hp}/${enemy.maxHp}`;
  
  log(`⚔ НА ВАС НАПАДАЕТ ${enemy.type.toUpperCase()}!`, 'combat');
  gameState.currentScene = 'combat_zone';
  drawScene();
}

function drawScene() {
  const canvas = document.getElementById('sceneCanvas');
  const ctx = canvas.getContext('2d');
  const scene = SCENES[gameState.currentScene];
  
  // Фон
  const hue = scene?.hue || 100;
  const gradient = ctx.createLinearGradient(0,0,0,canvas.height);
  gradient.addColorStop(0, `hsl(${hue}, 30%, 15%)`);
  gradient.addColorStop(1, `hsl(${hue}, 40%, 8%)`);
  ctx.fillStyle = gradient;
  ctx.fillRect(0,0,canvas.width,canvas.height);
  
  // Элементы сцены
  ctx.fillStyle = `hsla(${hue}, 50%, 50%, 0.3)`;
  for(let i=0;i<20;i++) {
    const x = Math.random()*canvas.width;
    const y = Math.random()*canvas.height*0.7 + canvas.height*0.2;
    const s = Math.random()*30+10;
    ctx.beginPath();
    ctx.arc(x,y,s,0,Math.PI*2);
    ctx.fill();
  }
  
  // Сканирующая линия
  ctx.strokeStyle = 'rgba(100,255,150,0.1)';
  ctx.lineWidth = 2;
  ctx.beginPath();
  ctx.moveTo(0, (Date.now()/50)%canvas.height);
  ctx.lineTo(canvas.width, (Date.now()/50)%canvas.height);
  ctx.stroke();
  
  document.getElementById('sceneLabel').textContent = scene?.label || '// НЕИЗВЕСТНО';
  document.getElementById('scenePrompt').textContent = scene?.prompt || '';
}

function startCombat() {
  const enemy = ENEMIES[Math.floor(Math.random()*ENEMIES.length)];
  gameState.currentEnemy = {...enemy, maxHp: enemy.hp};
  gameState.inCombat = true;
  
  document.getElementById('combatPanel').classList.add('active');
  document.getElementById('enemyName').textContent = `${enemy.icon} ${enemy.type}`;
  document.getElementById('enemyHpBar').style.width = '100%';
  document.getElementById('enemyHpVal').textContent = `${enemy.hp}/${enemy.hp}`;
  
  log(`⚔ НА ВАС НАПАДАЕТ ${enemy.type.toUpperCase()}!`, 'combat');
  gameState.currentScene = 'combat_zone';
  drawScene();
}

function doAttack() {
  if(!gameState.inCombat) return;
  
  const enemy = gameState.currentEnemy;
  const hero = gameState.hero;
  const wpn = WEAPONS[hero.weapon];
  
  // Шанс поломки оружия (5% за атаку)
  if(Math.random() < 0.05 && hero.weapon !== 'fists') {
    gameState.equipmentBroken.weapon = true;
    log(`⚠️ Ваше оружие ${wpn.name} сломалось!`, 'warn');
  }
  
  // Атака героя с учетом S.P.E.C.I.A.L.
  const hitChance = 40 + hero.agi*5 + hero.per*3;
  const critChance = 0.05 + hero.luck*0.01;
  
  if(Math.random()*100 > hitChance) {
    log(`Вы промахнулись по ${enemy.type}!`, 'warn');
  } else {
    let dmg = rollDice(1, wpn.dmgDice) + wpn.dmgMod + Math.floor(hero.str/2);
    const isCrit = Math.random() < critChance;
    const finalDmg = isCrit ? Math.floor(dmg*1.5) : dmg;
    enemy.hp -= finalDmg;
    log(`${isCrit?'💥 КРИТ! ':''}Вы нанесли ${finalDmg} урона ${enemy.type}`, 'done');
  }
  
  if(enemy.hp <= 0) {
    endCombat(true);
    return;
  }
  
  // Атака врага
  const armorDef = ARMORS[hero.armor]?.def || 0;
  const enemyHit = Math.max(1, enemy.dmg - armorDef);
  hero.hp -= enemyHit;
  log(`${enemy.type} атакует вас на ${enemyHit} урона!`, 'combat');
  
  // Шанс поломки брони (8% за попадание)
  if(Math.random() < 0.08 && hero.armor !== 'tshirt') {
    gameState.equipmentBroken.armor = true;
    log(`⚠️ Ваша броня ${ARMORS[hero.armor].name} повреждена!`, 'warn');
  }
  
  if(hero.hp <= 0) {
    hero.hp = 0;
    endCombat(false);
    return;
  }
  
  document.getElementById('enemyHpBar').style.width = `${(enemy.hp/enemy.maxHp)*100}%`;
  document.getElementById('enemyHpVal').textContent = `${enemy.hp}/${enemy.maxHp}`;
  updateUI();
}

function doFlee() {
  if(!gameState.inCombat) return;
  
  if(Math.random() < 0.6) {
    log('Вы успешно сбежали!', 'done');
    gameState.inCombat = false;
    gameState.currentEnemy = null;
    document.getElementById('combatPanel').classList.remove('active');
    gameState.currentScene = TILE_TO_SCENE[gameState.currentTile] || 'wasteland_road';
    drawScene();
  } else {
    log('Побег не удался!', 'warn');
    doAttack(); // Враг атакует
  }
}

function endCombat(win) {
  gameState.inCombat = false;
  const enemy = gameState.currentEnemy;
  
  if(win) {
    log(`Вы победили ${enemy.type}! +${enemy.xp} XP`, 'done');
    gameState.hero.xp += enemy.xp;
    
    // Проверка уровня
    const nextLevel = gameState.hero.level * 100;
    if(gameState.hero.xp >= nextLevel) {
      gameState.hero.level++;
      gameState.hero.maxHp += 10;
      gameState.hero.hp = gameState.hero.maxHp;
      log(`🎉 НОВЫЙ УРОВЕНЬ! Теперь вы ${gameState.hero.level} уровня!`, 'done');
    }
    
    // Лут - у рейдеров выше шанс оружия и экипировки
    let lootChance = 0.5;
    if(enemy.type.includes('Рейдер')) {
      lootChance = 0.8; // 80% шанс лута с рейдеров
    }
    
    if(enemy.loot && Math.random() < lootChance) {
      const item = enemy.loot[Math.floor(Math.random()*enemy.loot.length)];
      gameState.hero.inventory.push(item);
      const itemName = CONSUMABLES[item]?.name || WEAPONS[item]?.name || ARMORS[item]?.name;
      log(`📦 Вы нашли: ${itemName}!`, 'done');
      
      // Авто-экипировка если предмет лучше
      if(WEAPONS[item]) {
        const currentWpn = WEAPONS[gameState.hero.weapon];
        const newWpn = WEAPONS[item];
        if(newWpn.dmgDice > currentWpn.dmgDice || (newWpn.dmgDice === currentWpn.dmgDice && newWpn.dmgMod > currentWpn.dmgMod)) {
          gameState.hero.weapon = item;
          log(`⚡ Автоматически экипировано: ${newWpn.name}!`, 'done');
        }
      } else if(ARMORS[item]) {
        const currentArm = ARMORS[gameState.hero.armor];
        const newArm = ARMORS[item];
        if(newArm.def > currentArm.def || (newArm.def === currentArm.def && newArm.radDef > (currentArm.radDef||0))) {
          gameState.hero.armor = item;
          log(`⚡ Автоматически экипировано: ${newArm.name}!`, 'done');
        }
      }
    }
    
    // Шанс найти крышки на врагах (10-30%)
    if(Math.random() < 0.2) {
      const capsFound = rollDice(1, 10) + Math.floor(gameState.hero.luck / 3);
      gameState.hero.caps += capsFound;
      log(`💰 На теле ${enemy.type} вы нашли ${capsFound} крышек!`, 'done');
    }
    
    gameState.currentEnemy = null;
  } else {
    log(`💀 Вас убил ${enemy.type}...`, 'combat');
    gameState.alive = false;
    showDeathScreen(enemy.type);
  }
  
  document.getElementById('combatPanel').classList.remove('active');
  gameState.currentScene = TILE_TO_SCENE[gameState.currentTile] || 'wasteland_road';
  drawScene();
  updateUI();
}

function showDeathScreen(killer) {
  document.getElementById('dsTicks').textContent = gameState.tick;
  document.getElementById('dsXP').textContent = gameState.hero.xp;
  document.getElementById('dsLvl').textContent = gameState.hero.level;
  document.getElementById('deathMsg').textContent = `Ваш путь закончился от когтей "${killer}". Пустошь не прощает ошибок.`;
  document.getElementById('deathScreen').classList.add('show');
}

function doSearch() {
  if(gameState.inCombat) return;
  gameState.tick++;
  
  const tile = gameState.currentTile;
  let foundSomething = false;
  
  // Радиация при поиске в радзоне - накапливается за каждый поиск
  if(tile === 'радзона') {
    const radGain = rollDice(1, 4);
    gameState.hero.rad = Math.min(100, gameState.hero.rad + radGain);
    log(`☢ Поиск в радиационной зоне: +${radGain} RAD`, 'rad');
  }
  
  // Шанс найти предмет зависит от локации
  let searchChance = 0.35;
  let lootTable = ['nuka','stimpak','radaway'];
  
  if(tile === 'дорога' || tile === 'пустошь') {
    // Пустошь - сильно уменьшаем количество полезных предметов
    searchChance = 0.12;
    lootTable = ['nuka', 'tire_iron'];
    // Очень редкий шанс найти Нюка-Колу (1%)
    if(Math.random() < 0.01) {
      lootTable = ['nuka_qt'];
    }
  } else if(tile === 'мусорка' || tile === 'руины') {
    // Мусорка/руины - шанс встретить кротокрысу
    if(Math.random() < 0.25) {
      startCombatForTile('дорога'); // Крот-крыса
      return;
    }
    searchChance = 0.4;
    lootTable = ['nuka','tire_iron','knife'];
  } else if(tile === 'лагерь' || tile === 'рейдлагерь') {
    // Лагерь/рейдлагерь - шанс встретить рейдера или гуля
    if(Math.random() < 0.3) {
      startCombatForTile(tile);
      return;
    }
    searchChance = 0.45;
    lootTable = ['nuka','stimpak','pipe_gun','raider'];
  } else if(tile === 'база' || tile === 'завод') {
    // Военная база/завод - шанс встретить супермутанта
    if(Math.random() < 0.2) {
      startCombatForTile('база');
      return;
    }
    searchChance = 0.4;
    lootTable = ['stimpak','mm10','combat','laser'];
  }
  
  if(Math.random() < searchChance) {
    const found = lootTable[Math.floor(Math.random()*lootTable.length)];
    
    // Проверка веса перед поднятием предмета
    const item = CONSUMABLES[found] || WEAPONS[found] || ARMORS[found];
    const currentWeight = getCurrentWeight();
    const maxWeight = getInventoryLimit();
    const itemWeight = item ? item.weight : 1;
    
    if(currentWeight + itemWeight > maxWeight) {
      log(`⚠️ Инвентарь переполнен! (Вес: ${currentWeight.toFixed(1)}/${maxWeight})`, 'warn');
      foundSomething = false;
    } else {
      gameState.hero.inventory.push(found);
      const itemName = item?.name || found;
      log(`🔍 Вы нашли: ${itemName}! (+${itemWeight}кг)`, 'done');
      foundSomething = true;
      
      // Авто-экипировка если лучше
      if(WEAPONS[found]) {
        const currentWpn = WEAPONS[gameState.hero.weapon];
        const newWpn = WEAPONS[found];
        if(newWpn.dmgDice > currentWpn.dmgDice || (newWpn.dmgDice === currentWpn.dmgDice && newWpn.dmgMod > currentWpn.dmgMod)) {
          gameState.hero.weapon = found;
          log(`⚡ Автоматически экипировано: ${newWpn.name}!`, 'done');
        }
      } else if(ARMORS[found]) {
        const currentArm = ARMORS[gameState.hero.armor];
        const newArm = ARMORS[found];
        if(newArm.def > currentArm.def || (newArm.def === currentArm.def && newArm.radDef > (currentArm.radDef||0))) {
          gameState.hero.armor = found;
          log(`⚡ Автоматически экипировано: ${newArm.name}!`, 'done');
        }
      }
    }
  }
  
  // Шанс найти крышки при любом поиске (15%)
  if(!foundSomething && Math.random() < 0.15) {
    const capsFound = rollDice(1, 6) + Math.floor(gameState.hero.luck / 2);
    gameState.hero.caps += capsFound;
    log(`💰 Вы нашли ${capsFound} крышек!`, 'done');
    foundSomething = true;
  }
  
  if(!foundSomething) {
    log('🔍 Вы тщательно обыскали местность... ничего.', 'system');
  }
  updateUI();
}

function useStimpak() {
  useConsumable('stimpak');
}

function useRadaway() {
  useConsumable('radaway');
}

function useMentats() {
  useConsumable('mentats');
}

function useConsumable(itemId) {
  const idx = gameState.hero.inventory.indexOf(itemId);
  if(idx === -1) {
    log('У вас нет этого предмета!', 'warn');
    return;
  }
  
  const item = CONSUMABLES[itemId];
  if(!item) return;
  
  gameState.hero.inventory.splice(idx, 1);
  
  let used = false;
  
  if(item.heal) {
    const healAmount = item.heal + Math.floor(gameState.hero.end / 2);
    gameState.hero.hp = Math.min(gameState.hero.maxHp, gameState.hero.hp + healAmount);
    log(`💊 Вы использовали ${item.name}. +${healAmount} HP`, 'done');
    used = true;
  }
  if(item.radHeal) {
    gameState.hero.rad = Math.max(0, gameState.hero.rad - item.radHeal);
    log(`☢ Вы использовали ${item.name}. -${item.radHeal} RAD`, 'done');
    used = true;
  }
  // Ментаты и другие бусты через S.P.E.C.I.A.L.
  if(item.boost) {
    const boostValue = 3 + Math.floor(gameState.hero.int / 3);
    if(item.boost === 'per') {
      const originalPer = gameState.hero.per;
      gameState.hero.per += boostValue;
      log(`🧠 Ментаты повышают Восприятие на +${boostValue}!`, 'done');
      setTimeout(() => {
        gameState.hero.per = originalPer;
        log(`⏰ Действие ментатов закончилось.`, 'system');
        updateUI();
      }, 60000);
      used = true;
    } else if(item.boost === 'str') {
      const originalStr = gameState.hero.str;
      gameState.hero.str += boostValue;
      log(`💪 Баффаут повышает Силу на +${boostValue}!`, 'done');
      setTimeout(() => {
        gameState.hero.str = originalStr;
        log(`⏰ Действие баффаута закончилось.`, 'system');
        updateUI();
      }, 60000);
      used = true;
    }
  }
  
  // Оставляем крышку после Нюка-Колы
  if(item.leavesCap) {
    const capsFromBottle = item.rare ? rollDice(2, 4) : 1; // Нюка-Квантум дает больше крышек
    gameState.hero.caps += capsFromBottle;
    log(`🧃 Пустая бутылка из-под ${item.name}. Вы нашли ${capsFromBottle} крышек!`, 'info');
  }
  
  if(used || item.leavesCap) updateUI();
}

function renderInventory() {
  const list = document.getElementById('invList');
  
  // Отображаем вес инвентаря
  const currentWeight = getCurrentWeight();
  const maxWeight = getInventoryLimit();
  const weightPercent = (currentWeight / maxWeight) * 100;
  
  list.innerHTML = `
    <div class="sec-head">// ПРЕДМЕТЫ</div>
    <div style="padding:6px;font-size:10px;color:#4a6a4a;margin-bottom:8px">
      Вес: ${currentWeight.toFixed(1)}кг / ${maxWeight}кг
      <div style="height:4px;background:#1a2e1a;border-radius:2px;margin-top:4px;overflow:hidden">
        <div style="height:100%;width:${weightPercent}%;background:${weightPercent > 90 ? '#ff5252' : '#4caf50'};border-radius:2px"></div>
      </div>
    </div>
    <div style="padding:6px;font-size:10px;color:#ffd740;margin-bottom:8px;border-bottom:1px solid #2a3a2a">
      💰 Крышки: ${gameState.hero.caps || 0}
    </div>
  `;
  
  const counts = {};
  gameState.hero.inventory.forEach(id => {
    counts[id] = (counts[id]||0)+1;
  });
  
  Object.entries(counts).forEach(([id, count]) => {
    const item = CONSUMABLES[id] || WEAPONS[id] || ARMORS[id];
    if(!item) return;
    
    const div = document.createElement('div');
    div.className = 'ii';
    div.innerHTML = `
      <span class="ii-name">${item.icon || '📦'} ${item.name}</span>
      <span class="ii-stat">x${count} (${(item.weight||0)*count}кг)</span>
      ${item.heal || item.radHeal ? `<button class="ii-btn" onclick="useConsumable('${id}')">Исп.</button>` : ''}
      <button class="ii-btn" onclick="dropItem('${id}')" style="color:#ff5252;border-color:#3a1a1a">🗑</button>
    `;
    list.appendChild(div);
  });
  
  if(Object.keys(counts).length === 0) {
    list.innerHTML += '<div style="padding:10px;color:#444;font-size:11px">Инвентарь пуст</div>';
  }
}

// Выбросить предмет
function dropItem(itemId) {
  const idx = gameState.hero.inventory.indexOf(itemId);
  if(idx === -1) return;
  
  const item = CONSUMABLES[itemId] || WEAPONS[itemId] || ARMORS[itemId];
  if(item && (gameState.hero.weapon === itemId || gameState.hero.armor === itemId)) {
    log('Нельзя выбросить экипированный предмет! Сначала снимите.', 'warn');
    return;
  }
  
  gameState.hero.inventory.splice(idx, 1);
  log(`Вы выбросили ${item?.name || itemId}`, 'system');
  updateUI();
}

function renderEquipment() {
  const list = document.getElementById('equipList');
  list.innerHTML = '<div class="sec-head">// ЭКИПИРОВКА</div>';
  
  // Оружие
  const wpn = WEAPONS[gameState.hero.weapon];
  if(wpn) {
    const broken = gameState.equipmentBroken.weapon;
    const div = document.createElement('div');
    div.className = 'eslot';
    div.style.borderColor = broken ? '#5a1a1a' : '#1a3a1a';
    div.style.background = broken ? 'rgba(60,0,0,.4)' : 'rgba(0,12,0,.6)';
    div.innerHTML = `
      <div class="eslot-icon">${broken?'🔧':'🔫'}</div>
      <div class="eslot-info">
        <div class="eslot-name">${wpn.name} ${broken?'<span style="color:#ff5252;font-size:9px">(СЛОМАНО)</span>':''}</div>
        <div class="eslot-stat">${wpn.desc} | Вес: ${wpn.weight||0}кг</div>
      </div>
      ${broken ? '' : `<button class="ii-btn" onclick="unequipWeapon()">Снять</button>`}
    `;
    list.appendChild(div);
  }
  
  // Броня
  const arm = ARMORS[gameState.hero.armor];
  if(arm) {
    const broken = gameState.equipmentBroken.armor;
    const div = document.createElement('div');
    div.className = 'eslot';
    div.style.borderColor = broken ? '#5a1a1a' : '#1a3a1a';
    div.style.background = broken ? 'rgba(60,0,0,.4)' : 'rgba(0,12,0,.6)';
    div.innerHTML = `
      <div class="eslot-icon">${broken?'🔧':'🛡️'}</div>
      <div class="eslot-info">
        <div class="eslot-name">${arm.name} ${broken?'<span style="color:#ff5252;font-size:9px">(ПОВРЕЖДЕНО)</span>':''}</div>
        <div class="eslot-stat">Защита: ${broken?0:arm.def}, Рад: ${broken?0:(arm.radDef||0)} | Вес: ${arm.weight||0}кг</div>
      </div>
      ${broken ? '' : `<button class="ii-btn" onclick="unequipArmor()">Снять</button>`}
    `;
    list.appendChild(div);
  }
}

function unequipWeapon() {
  gameState.hero.weapon = 'fists';
  log('Вы сняли оружие. Теперь сражаетесь кулаками.', 'system');
  updateUI();
}

function unequipArmor() {
  gameState.hero.armor = 'tshirt';
  log('Вы сняли броню.', 'system');
  updateUI();
}

function openTab(tab) {
  document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
  document.querySelectorAll('.rpanel').forEach(p=>p.classList.remove('open'));
  
  event.target.classList.add('active');
  document.getElementById('panel'+(tab==='inv'?'Inv':'Equip')).classList.add('open');
}

// ════════════ СОХРАНЕНИЕ/ЗАГРУЗКА ════════════
function saveGameLocal() {
  localStorage.setItem('fallout_save', JSON.stringify(gameState));
  log('💾 Игра сохранена локально', 'system');
}

function loadGameLocal() {
  const saved = localStorage.getItem('fallout_save');
  if(saved) {
    gameState = JSON.parse(saved);
    log('💾 Игра загружена', 'system');
    updateUI();
    drawScene();
    return true;
  }
  return false;
}

async function saveGameServer() {
  if(!CONFIG.userId) {
    log('Сначала войдите в аккаунт!', 'warn');
    openAuthModal();
    return;
  }
  
  try {
    const response = await fetch('api.php?action=save', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({
        player_id: CONFIG.userId,
        state: gameState
      })
    });
    const result = await response.json();
    if(result.success) {
      log('💾 Игра сохранена на сервере', 'done');
    } else {
      log('Ошибка сохранения: ' + result.error, 'warn');
    }
  } catch(e) {
    log('Ошибка соединения с сервером', 'warn');
  }
}

async function loadGameServer() {
  if(!CONFIG.userId) return false;
  
  try {
    const response = await fetch('api.php?action=load', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({player_id: CONFIG.userId})
    });
    const result = await response.json();
    if(result.success && result.state) {
      gameState = result.state;
      log('💾 Игра загружена с сервера', 'system');
      updateUI();
      drawScene();
      return true;
    }
  } catch(e) {
    console.error(e);
  }
  return false;
}

// ════════════ АВТОРИЗАЦИЯ ════════════
let authMode = 'login';

function openAuthModal() {
  document.getElementById('authModal').classList.add('show');
}

function closeAuthModal() {
  document.getElementById('authModal').classList.remove('show');
}

function toggleAuthMode() {
  authMode = authMode === 'login' ? 'register' : 'login';
  document.getElementById('modalTitle').textContent = authMode === 'login' ? '👤 АВТОРИЗАЦИЯ' : '📝 РЕГИСТРАЦИЯ';
  document.getElementById('authSubmitBtn').textContent = authMode === 'login' ? 'Войти' : 'Зарегистрироваться';
  document.getElementById('toggleAuth').textContent = authMode === 'login' 
    ? 'Нет аккаунта? Зарегистрироваться' 
    : 'Уже есть аккаунт? Войти';
}

async function submitAuth() {
  const username = document.getElementById('authUsername').value.trim();
  const password = document.getElementById('authPassword').value;
  
  if(!username || !password) {
    alert('Введите логин и пароль');
    return;
  }
  
  try {
    const response = await fetch(`api.php?action=${authMode}`, {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({username, password})
    });
    const result = await response.json();
    
    if(result.success) {
      log(`Добро пожаловать, ${result.username}!`, 'vault');
      closeAuthModal();
      
      // Попытка загрузки сохранения
      if(authMode === 'login') {
        const loaded = await loadGameServer();
        if(!loaded) {
          log('Новая игра началась!', 'system');
        }
      }
    } else {
      alert(result.error || 'Ошибка');
    }
  } catch(e) {
    alert('Ошибка соединения');
  }
}

function logout() {
  saveGameLocal();
  location.reload();
}

// ════════════ ИНИЦИАЛИЗАЦИЯ ════════════
window.onload = function() {
  showVaultIntro();
  
  // Автозагрузка если есть пользователь
  if(CONFIG.userId) {
    loadGameServer();
  }
  
  // Клавиатура
  document.addEventListener('keydown', e => {
    if(gameState.inCombat) {
      if(e.key.toLowerCase()==='f') doAttack();
      if(e.key.toLowerCase()==='r') doFlee();
      return;
    }
    
    switch(e.key) {
      case 'ArrowUp': case 'w': case 'W': move(0,-1); break;
      case 'ArrowDown': case 's': case 'S': move(0,1); break;
      case 'ArrowLeft': case 'a': case 'A': move(-1,0); break;
      case 'ArrowRight': case 'd': case 'D': move(1,0); break;
    }
  });
  
  // Анимация сцены
  setInterval(drawScene, 100);
};
</script>
</body>
</html>
