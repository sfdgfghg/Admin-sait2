<?php
require_once __DIR__ . '/../auth.php';

$user = requireAuth();
$uuids = $user['characterUUIDs'];

if (empty($uuids)) jsonResponse(['characters' => []]);

$ph = implode(',', array_fill(0, count($uuids), '?'));
$characters = queryMain(
    "SELECT uuid, firstname, lastname, gender, health, armor, lvl, exp, money, bank,
            work, fraction, fractionlvl, arrest, demorgan, wanted, biz, adminlvl,
            licenses, warns, sim, createdate, time, deaths, kills, earnedmoney,
            WeddingUUID, WeddingName, drugaddi, hotel, hotelleft, PetName, IsDelete, pos
     FROM characters WHERE uuid IN ($ph) AND IsDelete = 0",
    array_values($uuids)
);

$enriched = [];
foreach ($characters as $char) {
    $name = $char['firstname'] . '_' . $char['lastname'];

    $vehicles = queryMain('SELECT auto_id, number, model, health, fuel, components FROM vehicles WHERE holder = ?', [$name]);
    $houses = queryMain('SELECT id, type, position, price, garage, bank FROM houses WHERE owner = ?', [$name]);
    $businesses = queryMain('SELECT id, type, sellprice, money, tax FROM businesses WHERE owner = ?', [$name]);
    $items = queryMain("SELECT auto_id, item_id, item_count, item_data, location, slotId FROM items_data WHERE data_id LIKE ?", [$char['uuid'] . '_%']);

    $timeData = [];
    try { $timeData = json_decode($char['time'] ?: '{}', true) ?: []; } catch (\Exception $e) { $timeData = []; }

    $licensesArr = [];
    try { $licensesArr = json_decode($char['licenses'] ?: '[]', true) ?: []; } catch (\Exception $e) { $licensesArr = []; }

    $wantedData = null;
    try { $wantedData = json_decode($char['wanted'] ?: 'null', true); } catch (\Exception $e) {}

    $char['name'] = $name;
    $char['vehicles'] = $vehicles;
    $char['houses'] = $houses;
    $char['businesses'] = $businesses;
    $char['items'] = $items;
    $char['timeData'] = $timeData;
    $char['licensesArr'] = $licensesArr;
    $char['wantedData'] = $wantedData;

    $enriched[] = $char;
}

jsonResponse(['characters' => $enriched]);
