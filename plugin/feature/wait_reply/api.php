<?php
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../../../config.php';

$db_host = $core_config['db']['host'] ?? 'localhost';
$db_user = $core_config['db']['user'] ?? '';
$db_pass = $core_config['db']['pass'] ?? '';
$db_name = $core_config['db']['name'] ?? 'playsms';
$db_port = !empty($core_config['db']['port']) ? (int)$core_config['db']['port'] : 3306;
$db_pref = $core_config['db']['pref'] ?? (defined('_DB_PREF_') ? _DB_PREF_ : 'playsms');

$mysqli = @new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);

if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => $mysqli->connect_error]);
    exit;
}

$uid = isset($_GET['uid']) ? (int)$_GET['uid'] : 0;
$table = $db_pref . '_featureWait_reply';
$res = $mysqli->query("SELECT id, target_number, keyword, status FROM `$table` WHERE uid = $uid ORDER BY id DESC LIMIT 10");

$rows = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
}

echo json_encode($rows);
