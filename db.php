<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/dictionaries.php';
$user = getCurrentUser();
if (!$user) { header('Location: index.php'); exit; }
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(SERVER_NAME) ?> — Кабинет</title>
<link rel="stylesheet" href="style.css">
<script src="fire.js" defer></script>
</head>
<body>
<div class="h-screen">
  <nav class="nav">
    <div class="nav-inner">
      <div class="flex items-center gap-3">
        <div class="nav-logo"><span>R</span></div>
        <span class="text-sm font-semibold text-white tracking-tight">Panel</span>
      </div>
      <div class="flex items-center gap-3">
        <div class="text-right">
          <div class="text-sm font-medium text-white"><?= e($user['login']) ?></div>
          <div class="text-xs text-gray-500"><?= e($VIP_NAMES[$user['viplvl']] ?? 'Standard') ?> / RB: <?= (int)$user['redbucks'] ?></div>
        </div>
        <?php if ($user['isAdmin']): ?>
          <a href="admin.php" class="btn-secondary btn-sm">Админка</a>
        <?php endif; ?>
        <button onclick="logout()" class="text-gray-500 text-xs uppercase tracking-wider" style="background:none;border:none;cursor:pointer">Выход</button>
      </div>
    </div>
  </nav>

  <div class="flex-1 overflow-auto">
    <div class="max-w-6xl px-4 py-4">
      <div id="loading" class="flex justify-center py-6"><div class="spinner spinner-lg"></div></div>
      <div id="charTabs" class="flex gap-1-5 mb-4 overflow-x-auto shrink-0" style="display:none"></div>
      <div id="content"></div>
    </div>
  </div>
</div>

<script>
const FRACTIONS = <?= json_encode($FRACTIONS, JSON_UNESCAPED_UNICODE) ?>;
const FRACTION_TYPES = <?= json_encode($FRACTION_TYPES) ?>;
const FRACTION_TYPE_NAMES = <?= json_encode($FRACTION_TYPE_NAMES, JSON_UNESCAPED_UNICODE) ?>;
const JOBS = <?= json_encode($JOBS, JSON_UNESCAPED_UNICODE) ?>;
const HOUSE_TYPES = <?= json_encode($HOUSE_TYPES, JSON_UNESCAPED_UNICODE) ?>;
const BIZ_TYPES = <?= json_encode($BIZ_TYPES, JSON_UNESCAPED_UNICODE) ?>;
const VIP_NAMES = <?= json_encode($VIP_NAMES, JSON_UNESCAPED_UNICODE) ?>;
const LICENSES = <?= json_encode($LICENSES, JSON_UNESCAPED_UNICODE) ?>;

function e(s) { const d = document.createElement('div'); d.textContent = s ?? ''; return d.innerHTML; }
function formatMoney(n) { return Number(n||0).toLocaleString('ru-RU'); }
function formatTime(min) { if (!min) return '0ч'; const h = Math.floor(min/60), m = min%60; return h > 0 ? h+'ч '+m+'м' : m+'м'; }
function getFracType(id) {
  for (const [type, ids] of Object.entries(FRACTION_TYPES)) { if (ids.includes(Number(id))) return FRACTION_TYPE_NAMES[type]; }
  return null;
}

let characters = [];
let selectedChar = 0;

async function logout() {
  await fetch('api/logout.php', { method: 'POST' });
  window.location.href = 'index.php';
}

function renderTabs() {
  const el = document.getElementById('charTabs');
  if (characters.length <= 1) { el.style.display = 'none'; return; }
  el.style.display = 'flex';
  el.innerHTML = characters.map((c, i) =>
    `<button onclick="selectChar(${i})" class="tab-btn ${i === selectedChar ? 'active' : ''}">${e(c.firstname)} ${e(c.lastname)} <span style="opacity:0.5">Lv.${c.lvl}</span></button>`
  ).join('');
}

function selectChar(i) { selectedChar = i; renderTabs(); renderChar(); }

function renderChar() {
  if (!characters.length) {
    document.getElementById('content').innerHTML = '<div class="card text-center py-16 animate-in"><h3 class="text-sm font-semibold text-gray-500">Нет персонажей</h3><p class="text-gray-600 text-sm mt-1">Персонажи не найдены</p></div>';
    return;
  }
  const c = characters[selectedChar];
  const licenses = Array.isArray(c.licensesArr) ? c.licensesArr : [];
  const fracName = FRACTIONS[c.fraction] || null;
  const fracType = getFracType(c.fraction);
  const totalTime = c.timeData?.TotalTime || 0;
  const todayTime = c.timeData?.TodayTime || 0;

  let html = '<div class="space-y-3 animate-in">';

  // Name header
  html += `<div class="flex flex-wrap items-center gap-2">
    <h2 class="text-lg font-bold text-white tracking-tight">${e(c.firstname)} ${e(c.lastname)}</h2>
    <span class="badge-blue">UUID ${c.uuid}</span>
    ${c.adminlvl > 0 ? `<span class="badge-red">ADM ${c.adminlvl}</span>` : ''}
  </div>`;

  // Fraction block
  html += `<div class="card flex items-center gap-4">
    <div><div class="text-xs text-gray-500 uppercase tracking-wider">${fracType || 'Фракция'}</div>
    <div class="text-base font-bold text-white mt-0-5">${fracName || 'Без фракции'}</div></div>
    ${c.fraction > 0 ? `<div style="height:32px;width:1px;background:#1a1a24"></div>
    <div><div class="text-xs text-gray-500 uppercase tracking-wider">Ранг</div>
    <div class="text-base font-bold text-red-400 mt-0-5">${c.fractionlvl}</div></div>` : ''}
  </div>`;

  html += '<div class="divider"></div>';

  // Stats grid
  const stats = [
    ['Уровень', c.lvl, 'EXP '+(c.exp||0)],
    ['Наличные', '$'+formatMoney(c.money)],
    ['Банк', '$'+formatMoney(c.bank)],
    ['HP / Броня', (c.health||0)+' / '+(c.armor||0)],
    ['Работа', JOBS[c.work] || '—'],
    ['Время в игре', formatTime(totalTime), 'Сегодня: '+formatTime(todayTime)],
    ['K/D', (c.kills||0)+' / '+(c.deaths||0)],
    ['Заработано', '$'+formatMoney(c.earnedmoney)],
    ['SIM', c.sim || '—'],
    ['Варны', (c.warns||0)+'/3'],
  ];
  html += '<div style="display:grid;grid-template-columns:repeat(5,1fr);gap:8px">';
  stats.forEach(([label, val, sub]) => {
    html += `<div class="card-hover"><div class="stat-value">${e(String(val))}</div><div class="stat-label">${e(label)}</div>${sub ? `<div class="text-10 text-gray-600 mt-0-5">${e(sub)}</div>` : ''}</div>`;
  });
  html += '</div>';

  // Demorgan / Arrest
  if (c.demorgan > 0 || c.arrest > 0) {
    html += '<div class="flex flex-wrap gap-2">';
    if (c.demorgan > 0) html += `<div class="alert alert-error">Demorgan: <strong>${c.demorgan} мин</strong></div>`;
    if (c.arrest > 0) html += `<div class="alert alert-warn">Арест: <strong>${c.arrest} мин</strong></div>`;
    html += '</div>';
  }

  // Licenses
  html += '<div class="card"><h3 class="text-sm font-semibold text-white uppercase tracking-wider mb-3">Лицензии</h3><div class="flex flex-wrap gap-1-5">';
  LICENSES.forEach((lic, i) => {
    const has = licenses[i];
    html += `<span class="badge ${has ? 'badge-green' : ''}" style="${has ? '' : 'background:#0a0a0e;color:#4b5563;border:1px solid #1a1a24'}">${e(lic)}</span>`;
  });
  html += '</div></div>';

  // Vehicles
  html += `<div class="card"><h3 class="text-sm font-semibold text-white uppercase tracking-wider mb-3">Транспорт <span class="text-gray-500 font-medium">(${(c.vehicles||[]).length})</span></h3>`;
  if (c.vehicles?.length) {
    html += '<div class="overflow-x-auto"><table><thead><tr class="table-row"><th>Модель</th><th>Номер</th><th>HP</th><th>Топливо</th></tr></thead><tbody>';
    c.vehicles.forEach(v => {
      const hpClass = v.health > 500 ? 'text-emerald-400' : 'text-red-400';
      html += `<tr class="table-row"><td class="font-medium text-white">${e(v.model)}</td><td class="font-mono text-amber-400">${e(v.number)}</td><td class="${hpClass}">${v.health}</td><td class="text-gray-400">${v.fuel}%</td></tr>`;
    });
    html += '</tbody></table></div>';
  } else { html += '<p class="text-sm text-gray-600">Нет транспорта</p>'; }
  html += '</div>';

  // Houses
  html += `<div class="card"><h3 class="text-sm font-semibold text-white uppercase tracking-wider mb-3">Недвижимость <span class="text-gray-500 font-medium">(${(c.houses||[]).length})</span></h3>`;
  if (c.houses?.length) {
    html += '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px">';
    c.houses.forEach(h => {
      html += `<div class="card-inner"><div class="flex justify-between items-center mb-1-5"><span class="text-white text-sm font-medium">#${h.id}</span><span class="badge-gold">${HOUSE_TYPES[h.type] || 'Тип '+h.type}</span></div><div class="text-sm text-gray-500 space-y-1"><div>Цена: <span class="text-emerald-400">$${formatMoney(h.price)}</span></div><div>Сейф: <span class="text-blue-400">$${formatMoney(h.bank)}</span></div></div></div>`;
    });
    html += '</div>';
  } else { html += '<p class="text-sm text-gray-600">Нет недвижимости</p>'; }
  html += '</div>';

  // Businesses
  html += `<div class="card"><h3 class="text-sm font-semibold text-white uppercase tracking-wider mb-3">Бизнесы <span class="text-gray-500 font-medium">(${(c.businesses||[]).length})</span></h3>`;
  if (c.businesses?.length) {
    html += '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px">';
    c.businesses.forEach(b => {
      html += `<div class="card-inner"><div class="flex justify-between items-center mb-1-5"><span class="text-white text-sm font-medium">#${b.id}</span><span class="badge-blue">${BIZ_TYPES[b.type] || 'Тип '+b.type}</span></div><div class="text-sm text-gray-500 space-y-1"><div>Продажа: <span class="text-emerald-400">$${formatMoney(b.sellprice)}</span></div><div>Касса: <span class="text-amber-400">$${formatMoney(b.money)}</span></div><div>Налог: ${((b.tax||0)*100).toFixed(1)}%</div></div></div>`;
    });
    html += '</div>';
  } else { html += '<p class="text-sm text-gray-600">Нет бизнесов</p>'; }
  html += '</div>';

  html += '</div>';
  document.getElementById('content').innerHTML = html;
}

// Init
fetch('api/characters.php').then(r => r.ok ? r.json() : Promise.reject()).then(data => {
  characters = data.characters || [];
  document.getElementById('loading').style.display = 'none';
  renderTabs();
  renderChar();
}).catch(() => { window.location.href = 'index.php'; });
</script>
</body>
</html>
