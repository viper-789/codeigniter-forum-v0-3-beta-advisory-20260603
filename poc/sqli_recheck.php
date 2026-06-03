<?php
/*
 * PoC: verify that the issue is not general SQL injection when executed
 * through the real CodeIgniter mysqli driver.
 *
 * Usage inside the web container:
 *   php /tmp/sqli_recheck.php
 */

ob_start();
$_SERVER['argv'] = ['index.php'];
$_SERVER['argc'] = 1;
chdir('/var/www/html');
require 'index.php';
ob_end_clean();

$CI =& get_instance();
$CI->load->database();
$CI->db->db_debug = FALSE;
$CI->load->model('install_model');

function show_result($label, $ok, $db) {
    echo "[{$label}] ";
    if ($ok) {
        echo "OK\n";
    } else {
        $err = $db->error();
        echo "FAIL errno={$err['code']} msg={$err['message']}\n";
    }
}

echo "=== Runtime recheck on real CI driver ===\n";
echo "Driver class: " . get_class($CI->db) . "\n";

$CI->db->query('DROP DATABASE IF EXISTS v10_ok');
$CI->db->query('CREATE DATABASE v10_ok');
$ok = $CI->install_model->create_tables('v10_ok');
show_result('create_tables(v10_ok)', $ok, $CI->db);

$q = $CI->db->query(
    "SELECT COUNT(*) AS c
     FROM information_schema.tables
     WHERE table_schema='v10_ok'"
);
$row = $q ? $q->row_array() : ['c' => 'ERR'];
echo "Tables created in v10_ok: {$row['c']}\n";

$payloads = [
    "v10_ok' UNION SELECT 1,2,3,4,5--",
    "v10_ok; SELECT user()",
    "v10_ok'; DROP TABLE users; --",
    "v10_ok OR 1=1#",
    "mysql"
];

foreach ($payloads as $payload) {
    $sql = 'USE ' . $payload;
    $ok = $CI->db->query($sql);
    echo "SQL => {$sql}\n";
    show_result('CI->db->query', $ok, $CI->db);
}

$CI->db->query('DROP DATABASE IF EXISTS v10_ok');
