<?php
// ===== ФРАКЦИИ (из Manager.cs -> FractionNames) =====
$FRACTIONS = [
    0 => '', 1 => 'The Families', 2 => 'The Ballas Gang', 3 => 'Los Santos Vagos',
    4 => 'Marabunta Grande', 5 => 'Blood Street', 6 => 'Cityhall', 7 => 'Police',
    8 => 'Hospital', 9 => 'FIB', 10 => 'La Cosa Nostra', 11 => 'Russian Mafia',
    12 => 'Yakuza', 13 => 'Armenian Mafia', 14 => 'Army', 15 => 'News',
    16 => 'The Lost', 17 => 'Merryweather Security', 18 => 'Sheriff', 19 => 'Firefighters',
];

$FRACTION_TYPES = [
    'gang' => [1,2,3,4,5,16], 'gov' => [6,7,8,9,14,18,19], 'mafia' => [10,11,12,13,17], 'media' => [15],
];
$FRACTION_TYPE_NAMES = ['gang'=>'Банда','gov'=>'Гос. структура','mafia'=>'Мафия','media'=>'СМИ'];

function getFractionType($id) {
    global $FRACTION_TYPES, $FRACTION_TYPE_NAMES;
    foreach ($FRACTION_TYPES as $type => $ids) {
        if (in_array((int)$id, $ids)) return $FRACTION_TYPE_NAMES[$type];
    }
    return null;
}

// ===== РАБОТЫ (из JobsId enum + LibraryRu.cs) =====
$JOBS = [
    0 => 'Безработный', 1 => 'Электрик', 2 => 'Почтальон', 3 => 'Таксист',
    4 => 'Водитель автобуса', 5 => 'Газонокосильщик', 6 => 'Дальнобойщик',
    7 => 'Инкассатор', 8 => 'Механик', 9 => 'Пожарный',
];

// ===== ТИПЫ ДОМОВ =====
$HOUSE_TYPES = [
    0 => 'Трейлер', 1 => 'Эконом', 2 => 'Эконом+', 3 => 'Комфорт', 4 => 'Комфорт+',
    5 => 'Премиум', 6 => 'Премиум+', 7 => 'Премиум++', 8 => 'Люкс',
];

// ===== ТИПЫ БИЗНЕСОВ (из Businesses.cs -> BusinessTypeNames) =====
$BIZ_TYPES = [
    0 => '24/7', 1 => 'Заправка', 2 => 'Премиум авто', 3 => 'Люкс авто',
    4 => 'Эконом авто', 5 => 'Мото салон', 6 => 'Оружейный', 7 => 'Магазин одежды',
    8 => 'Burger Shot', 9 => 'Тату-салон', 10 => 'Парикмахерская', 11 => 'Магазин масок',
    12 => 'LS Customs', 13 => 'Автомойка', 14 => 'Зоомагазин', 15 => 'Элит авто',
];

// ===== VIP =====
$VIP_NAMES = [0=>'Нет', 1=>'Silver', 2=>'Gold', 3=>'Platinum', 4=>'Diamond'];

// ===== ЛИЦЕНЗИИ (из Main.cs -> LicWords) =====
$LICENSES = [
    'A — Мотоциклы', 'B — Автомобили', 'C — Грузовой', 'V — Водный',
    'LV — Вертолёт', 'LS — Самолёт', 'G — Оружие', 'MED — Мед. карта', 'PM',
];

// ===== ТАБЛИЦЫ ЛОГОВ =====
$LOG_TABS = [
    'adminlog'  => 'Админ-лог',   'moneylog'  => 'Деньги',     'itemslog'  => 'Предметы',
    'banlog'    => 'Баны',        'killlog'   => 'Убийства',   'arrestlog' => 'Аресты',
    'ticketlog' => 'Штрафы',      'fraclog'   => 'Фракции',    'acclog'    => 'Входы',
    'idlog'     => 'Сессии',      'namelog'    => 'Имена',      'stocklog'  => 'Склады',
    'deletelog' => 'Удалённые',
];

$LOG_COLUMNS = [
    'acclog'    => ['time','login','hwid','ip','sclub','action'],
    'adminlog'  => ['time','admin','action','player'],
    'banlog'    => ['time','admin','player','login','until','reason','ishard'],
    'moneylog'  => ['time','`from`','`to`','amount','comment'],
    'itemslog'  => ['time','`from`','`to`','type','amount','data'],
    'killlog'   => ['time','killer','weapon','victim','pos'],
    'arrestlog' => ['time','pnick','tnick','reason','stars'],
    'ticketlog' => ['time','pnick','tnick','sum','reason'],
    'fraclog'   => ['time','frac','pname','tname','action'],
    'namelog'   => ['time','uuid','`old`','`new`'],
    'stocklog'  => ['time','frac','uuid','name','type','amount','`in`'],
    'idlog'     => ['`in`','`out`','uuid','id','name','login','ip','reason'],
    'deletelog' => ['time','uuid','name','account','bank'],
];

// ===== ХЕЛПЕРЫ =====
function formatMoney($n) {
    return number_format((float)$n, 0, '.', ' ');
}

function formatDate($d) {
    if (!$d) return '-';
    $ts = is_numeric($d) ? $d : strtotime($d);
    if (!$ts) return (string)$d;
    return date('d.m.Y H:i', $ts);
}

function formatTime($minutes) {
    if (!$minutes) return '0ч';
    $h = floor($minutes / 60);
    $m = $minutes % 60;
    return $h > 0 ? "{$h}ч {$m}м" : "{$m}м";
}
