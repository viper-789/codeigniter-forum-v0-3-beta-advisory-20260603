<?php
/*
 * PoC: verify that create_tables('mysql') succeeds and creates the forum tables
 * in an unintended existing schema.
 *
 * Usage inside the web container:
 *   php /tmp/runtime_impact.php
 *
 * Assumptions:
 *   - The target source tree is mounted at /var/www/html
 *   - The bundled CodeIgniter app is configured to reach MySQL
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

$targetSchema = 'mysql';
$tableList = ['ci_sessions', 'forums', 'options', 'posts', 'topics', 'users'];

$inList = "'" . implode("','", $tableList) . "'";

$q = $CI->db->query(
    "SELECT COUNT(*) AS c
     FROM information_schema.tables
     WHERE table_schema='{$targetSchema}'
       AND table_name IN ({$inList})"
);
$before = $q ? $q->row()->c : 'ERR';
echo "before={$before}\n";

$ok = $CI->install_model->create_tables($targetSchema);
$err = $CI->db->error();
echo "create_tables({$targetSchema})=" . ($ok ? 'OK' : 'FAIL') .
     " errno={$err['code']} msg={$err['message']}\n";

$q = $CI->db->query(
    "SELECT table_name
     FROM information_schema.tables
     WHERE table_schema='{$targetSchema}'
       AND table_name IN ({$inList})
     ORDER BY table_name"
);

if ($q) {
    foreach ($q->result() as $row) {
        echo $row->table_name . "\n";
    }
}

