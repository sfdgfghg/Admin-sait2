<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/dictionaries.php';
$user = getCurrentUser();
if (!$user) { header('Location: index.php'); exit; }
if (!$user['isAdmin']) { header('Location: dashboard.php'); exit; }
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(SERVER_NAME) ?> — Админка</title>
<link rel="stylesheet" href="style.css">
<script src="fire.js" defer></script>
</head>
<body>
<div class="h-screen">
  <nav class="nav">
    <div class="nav-inner">
      <div class="flex items-center gap-2">
        <div class="nav-logo" style="width:24px;height:24px;border-radius:2px"><span style="font-size:10px">A</span></div>
        <span class="text-sm font-semibold text-white tracking-tight">Admin</span>
        <span class="badge-red text-10">Lv.<?= (int)$user['adminLevel'] ?></span>
      </div>
      <div class="flex items-center gap-2">
        <a href="dashboard.php" class="btn-secondary btn-sm">Кабинет</a>
        <button onclick="logout()" class="text-gray-600 text-10 uppercase tracking-wider" style="background:none;border:none;cursor:pointer">Выход</button>
      </div>
    </div>
  </nav>

  <div class="max-w-6xl px-4" style="padding-top:12px;display:flex;flex-direction:column;height:calc(100vh - 48px);min-height:0;overflow:hidden">
    <div class="flex gap-1-5 mb-3 overflow-x-auto shrink-0">
      <button onclick="setView('logs')" id="vbtn-logs" class="tab-btn active" style="font-weight:600;padding:6px 14px">Логи</button>
      <button onclick="setView('player')" id="vbtn-player" class="tab-btn" style="font-weight:600;padding:6px 14px">Игрок</button>
    </div>
    <div class="flex-1 overflow-hidden" style="padding-bottom:8px" id="viewContainer"></div>
  </div>
</div>

<script>
const FRACTIONS = <?= json_encode($FRACTIONS, JSON_UNESCAPED_UNICODE) ?>;
const LOG_TABS = <?= json_encode($LOG_TABS, JSON_UNESCAPED_UNICODE) ?>;

function esc(s) { const d = document.createElement('div'); d.textContent = s ?? ''; return d.innerHTML; }
function formatMoney(n) { return Number(n||0).toLocaleString('ru-RU'); }
function formatDate(d) {
  if (!d) return '-';
  const dt = new Date(d);
  if (isNaN(dt)) return String(d);
  return dt.toLocaleString('ru-RU', {day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'});
}

async function logout() { await fetch('api/logout.php',{method:'POST'}); window.location.href='index.php'; }

let currentView = 'logs';
function setView(v) {
  currentView = v;
  document.querySelectorAll('[id^="vbtn-"]').forEach(b => b.classList.remove('active'));
  document.getElementById('vbtn-'+v).classList.add('active');
  if (v === 'logs') initLogs();
  else if (v === 'player') initPlayer();
}

// ========== LOGS ==========
let logsTab = 'adminlog', logsPage = 1, logsSearch = '';

function initLogs() {
  let tabsHtml = '<div class="tab-bar mb-2">';
  for (const [key, label] of Object.entries(LOG_TABS)) {
    tabsHtml += `<button class="tab-btn ${key===logsTab?'active':''}" onclick="setLogsTab('${key}')">${esc(label)}</button>`;
  }
  tabsHtml += '</div>';
  document.getElementById('viewContainer').innerHTML = `
    <div style="display:flex;flex-direction:column;height:100%;min-height:0;gap:8px" class="animate-in">
      ${tabsHtml}
      <form onsubmit="searchLogs(event)" class="flex gap-2 shrink-0">
        <input type="text" id="logsSearchInput" class="input-field text-xs" style="flex:1" placeholder="Поиск (имя, дата дд.мм.гггг, действие...)" value="${esc(logsSearch)}">
        <button type="submit" class="btn-primary btn-sm">Поиск</button>
      </form>
      <div class="card" style="flex:1;overflow:hidden;display:flex;flex-direction:column;min-height:0" id="logsContent">
        <div class="flex justify-center py-6"><div class="spinner"></div></div>
      </div>
    </div>`;
  fetchLogs();
}

function setLogsTab(t) { logsTab = t; logsPage = 1; logsSearch = ''; initLogs(); }
function searchLogs(e) { e.preventDefault(); logsSearch = document.getElementById('logsSearchInput').value; logsPage = 1; fetchLogs(); }
function setLogsPage(p) { logsPage = p; fetchLogs(); }

async function fetchLogs() {
  const el = document.getElementById('logsContent');
  el.innerHTML = '<div class="flex justify-center py-6"><div class="spinner"></div></div>';
  const params = new URLSearchParams({table:logsTab,page:logsPage,limit:50});
  if (logsSearch) params.set('search', logsSearch);
  try {
    const res = await fetch('api/logs.php?'+params);
    const data = await res.json();
    if (!res.ok) { el.innerHTML = `<p class="text-red-400 text-xs text-center py-6">${esc(data.error)}</p>`; return; }
    let html = `<div class="flex justify-between items-center mb-2 shrink-0">
      <h3 class="text-xs font-semibold text-white uppercase tracking-wider">${esc(data.tableName)}</h3>
      <span class="text-10 text-gray-600">${formatMoney(data.total)} / Стр. ${data.page}/${data.totalPages}</span>
    </div>`;
    html += '<div style="flex:1;overflow:auto;min-height:0"><table style="font-size:11px"><thead class="sticky-top"><tr class="table-row">';
    data.columns.forEach(c => { html += `<th>${esc(c)}</th>`; });
    html += '</tr></thead><tbody>';
    if (data.rows.length) {
      data.rows.forEach(row => {
        html += '<tr class="table-row">';
        data.columns.forEach(col => {
          let val = row[col];
          if (['time','in','out','until'].includes(col) && val) val = formatDate(val);
          html += `<td>${val != null ? esc(String(val)) : '-'}</td>`;
        });
        html += '</tr>';
      });
    } else {
      html += `<tr><td colspan="${data.columns.length}" class="text-center text-gray-700 text-xs py-6">Нет записей</td></tr>`;
    }
    html += '</tbody></table></div>';
    if (data.totalPages > 1) {
      html += '<div class="pagination shrink-0">';
      html += `<button class="page-btn btn-secondary" onclick="setLogsPage(${Math.max(1,logsPage-1)})" ${logsPage<=1?'disabled':''}>&larr;</button>`;
      const start = Math.max(1, Math.min(logsPage-2, data.totalPages-4));
      for (let i = start; i <= Math.min(start+4, data.totalPages); i++) {
        html += `<button class="page-btn ${i===logsPage?'active':''}" onclick="setLogsPage(${i})">${i}</button>`;
      }
      html += `<button class="page-btn btn-secondary" onclick="setLogsPage(${Math.min(data.totalPages,logsPage+1)})" ${logsPage>=data.totalPages?'disabled':''}>&rarr;</button>`;
      html += '</div>';
    }
    el.innerHTML = html;
  } catch (err) {
    try {
      const text = err.message || 'Нет подключения';
      el.innerHTML = `<p class="text-red-400 text-xs text-center py-6">${esc(text)}</p>`;
    } catch(e) { el.innerHTML = '<p class="text-red-400 text-xs text-center py-6">Нет подключения к серверу</p>'; }
  }
}

// ========== PLAYER SEARCH ==========
let playerResults = null, selectedPlayer = null;

function initPlayer() {
  document.getElementById('viewContainer').innerHTML = `
    <div style="display:flex;flex-direction:column;height:100%;min-height:0;gap:8px" class="animate-in">
      <form onsubmit="searchPlayer(event)" class="flex gap-2 shrink-0">
        <input type="text" id="playerSearchInput" class="input-field text-xs" style="flex:1" placeholder="UUID или Имя_Фамилия">
        <button type="submit" class="btn-primary btn-sm">Поиск</button>
      </form>
      <div class="flex-1 overflow-auto" id="playerContent"></div>
    </div>`;
}

async function searchPlayer(e) {
  e.preventDefault();
  const q = document.getElementById('playerSearchInput').value.trim();
  if (!q) return;
  const el = document.getElementById('playerContent');
  el.innerHTML = '<div class="flex justify-center py-6"><div class="spinner"></div></div>';
  selectedPlayer = null;
  try {
    const res = await fetch('api/player.php?search='+encodeURIComponent(q));
    const data = await res.json();
    playerResults = data.players || [];
    if (playerResults.length === 1) { showPlayer(playerResults[0]); return; }
    if (!playerResults.length) { el.innerHTML = '<div class="card text-center py-6"><p class="text-gray-600 text-xs">Ничего не найдено</p></div>'; return; }
    let html = '<div class="card animate-in"><h3 class="text-xs font-semibold text-white uppercase tracking-wider mb-2">Найдено: '+playerResults.length+'</h3><div class="space-y-1">';
    playerResults.forEach((p,i) => {
      html += `<button onclick="showPlayer(playerResults[${i}])" class="w-full flex justify-between items-center p-2 animate-slide" style="background:#0a0a0e;border:1px solid #1a1a24;cursor:pointer;text-align:left;animation-delay:${i*0.03}s">
        <div><div class="text-white text-xs font-medium">${esc(p.name)}</div><div class="text-10 text-gray-600">UUID ${p.uuid} / Lv.${p.lvl} / ${esc(FRACTIONS[p.fraction]||'-')}</div></div>
        <span class="text-10 text-gray-600">&rarr;</span></button>`;
    });
    html += '</div></div>';
    el.innerHTML = html;
  } catch (err) {
    el.innerHTML = '<p class="text-red-400 text-xs text-center py-6">Нет подключения к серверу</p>';
  }
}

function showPlayer(p) {
  selectedPlayer = p;
  const el = document.getElementById('playerContent');
  let html = '<div class="space-y-2 animate-in">';
  html += `<button onclick="initPlayer()" class="text-gray-500 text-sm" style="background:none;border:none;cursor:pointer">&larr; Назад</button>`;

  // Header card
  html += '<div class="card">';
  html += `<div class="flex flex-wrap items-center gap-2 mb-3"><h2 class="text-lg font-bold text-white tracking-tight">${esc(p.name)}</h2><span class="badge-blue">UUID ${p.uuid}</span>${p.adminlvl>0?`<span class="badge-red">ADM ${p.adminlvl}</span>`:''}</div>`;
  if (p.fraction > 0) {
    html += `<div class="flex items-center gap-4 mb-3 p-3" style="background:#0a0a0e;border:1px solid #1a1a24">
      <div><div class="text-xs text-gray-500 uppercase tracking-wider">Фракция</div><div class="text-sm font-bold text-white mt-0-5">${esc(FRACTIONS[p.fraction]||'#'+p.fraction)}</div></div>
      <div style="height:32px;width:1px;background:#1a1a24"></div>
      <div><div class="text-xs text-gray-500 uppercase tracking-wider">Ранг</div><div class="text-sm font-bold text-red-400 mt-0-5">${p.fractionlvl}</div></div>
    </div>`;
  }
  const stats = [
    ['Уровень',p.lvl],['Наличные','$'+formatMoney(p.money)],['Банк','$'+formatMoney(p.bank)],
    ['K/D',(p.kills||0)+'/'+(p.deaths||0)],['Варны',(p.warns||0)+'/3'],['SIM',p.sim||'-'],
    ['Создан',formatDate(p.createdate)],['Время',Math.floor((p.timeData?.TotalTime||0)/60)+'ч'],
    ['Бизнесы',p.biz||'-'],['Работа',p.work||'-'],
  ];
  html += '<div style="display:grid;grid-template-columns:repeat(5,1fr);gap:8px">';
  stats.forEach(([l,v]) => { html += `<div><div class="text-10 text-gray-500 uppercase tracking-wider">${esc(l)}</div><div class="text-xs font-semibold text-white mt-0-5 break-all">${esc(String(v))}</div></div>`; });
  html += '</div></div>';

  // Account
  if (p.account) {
    html += '<div class="card"><h3 class="text-10 font-semibold text-white uppercase tracking-wider mb-1-5">Аккаунт</h3><div class="divider mb-2"></div><div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px" class="text-xs">';
    [['Логин',p.account.login],['Email',p.account.email],['SC',p.account.socialclub],['VIP',p.account.viplvl],['RB',p.account.redbucks]].forEach(([l,v]) => {
      html += `<div><span class="text-8 text-gray-600 uppercase tracking-wider">${esc(l)}</span><div class="text-white font-medium mt-0-5 truncate text-11">${esc(String(v??''))}</div></div>`;
    });
    html += `<div><span class="text-8 text-gray-600 uppercase tracking-wider">IP</span><div class="text-white font-mono text-10 mt-0-5 truncate">${esc(p.account.ip)}</div></div>`;
    html += `<div class="col-span-2"><span class="text-8 text-gray-600 uppercase tracking-wider">HWID</span><div class="text-white font-mono text-10 mt-0-5 truncate">${esc(p.account.hwid)}</div></div>`;
    html += '</div></div>';
  }

  // Bans
  if (p.bans?.length) {
    html += `<div class="card" style="border-color:rgba(239,68,68,0.1)"><h3 class="text-10 font-semibold text-red-400 uppercase tracking-wider mb-1-5">Баны (${p.bans.length})</h3>`;
    p.bans.forEach(ban => {
      html += `<div style="background:rgba(239,68,68,0.05);border:1px solid rgba(239,68,68,0.1);padding:8px;margin-bottom:4px;font-size:11px">
        <div class="flex flex-wrap gap-2 text-gray-500"><span>Дата: <span class="text-white">${formatDate(ban.time)}</span></span><span>До: <span class="text-white">${formatDate(ban.until)}</span></span><span>Админ: <span class="text-white">${esc(ban.byadmin)}</span></span>${ban.ishard>0?'<span class="badge-red text-9">HARD</span>':''}</div>
        <div class="text-red-400 mt-0-5" style="opacity:0.8">${esc(ban.reason)}</div></div>`;
    });
    html += '</div>';
  }

  // Vehicles
  if (p.vehicles?.length) {
    html += `<div class="card"><h3 class="text-10 font-semibold text-white uppercase tracking-wider mb-1-5">Транспорт (${p.vehicles.length})</h3>`;
    html += miniTable(['Модель','Номер','HP','Топливо'], p.vehicles.map(v=>[v.model,v.number,v.health,v.fuel+'%']));
    html += '</div>';
  }

  // Houses
  if (p.houses?.length) {
    html += `<div class="card"><h3 class="text-10 font-semibold text-white uppercase tracking-wider mb-1-5">Недвижимость (${p.houses.length})</h3><div class="flex flex-wrap gap-1">`;
    p.houses.forEach(h => { html += `<span class="badge" style="background:#0e0e14;border:1px solid #1a1a24;color:#9ca3af">#${h.id} <span class="text-emerald-400">$${formatMoney(h.price)}</span></span>`; });
    html += '</div></div>';
  }

  // Businesses
  if (p.businesses?.length) {
    html += `<div class="card"><h3 class="text-10 font-semibold text-white uppercase tracking-wider mb-1-5">Бизнесы (${p.businesses.length})</h3><div class="flex flex-wrap gap-1">`;
    p.businesses.forEach(b => { html += `<span class="badge" style="background:#0e0e14;border:1px solid #1a1a24;color:#9ca3af">#${b.id} <span class="text-amber-400">$${formatMoney(b.money)}</span></span>`; });
    html += '</div></div>';
  }

  // Money logs
  if (p.moneyLogs?.length) {
    html += `<div class="card"><h3 class="text-10 font-semibold text-white uppercase tracking-wider mb-1-5">Транзакции</h3>`;
    html += miniTable(['Время','От','Кому','Сумма','Комментарий'], p.moneyLogs.map(l=>[formatDate(l.time),l.from,l.to,'$'+formatMoney(l.amount),l.comment]));
    html += '</div>';
  }

  // Admin logs
  if (p.adminLogs?.length) {
    html += `<div class="card"><h3 class="text-10 font-semibold text-white uppercase tracking-wider mb-1-5">Действия админов</h3>`;
    html += miniTable(['Время','Админ','Действие'], p.adminLogs.map(l=>[formatDate(l.time),l.admin,l.action]));
    html += '</div>';
  }

  // Sessions
  if (p.sessions?.length) {
    html += `<div class="card"><h3 class="text-10 font-semibold text-white uppercase tracking-wider mb-1-5">Сессии</h3>`;
    html += miniTable(['Вход','Выход','ID','IP','Причина'], p.sessions.map(s=>[formatDate(s.in),formatDate(s.out),s.id,s.ip,s.reason||'-']));
    html += '</div>';
  }

  html += '</div>';
  el.innerHTML = html;
}

function miniTable(headers, rows) {
  let h = '<div class="overflow-x-auto"><table style="font-size:11px"><thead><tr class="table-row">';
  headers.forEach(hd => { h += `<th>${esc(hd)}</th>`; });
  h += '</tr></thead><tbody>';
  rows.forEach(cells => {
    h += '<tr class="table-row">';
    cells.forEach(c => { h += `<td>${esc(String(c??'-'))}</td>`; });
    h += '</tr>';
  });
  h += '</tbody></table></div>';
  return h;
}

// Init
initLogs();
</script>
</body>
</html>
