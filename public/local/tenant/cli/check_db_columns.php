<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');

// Check if tenantid column exists on mdl_user
$dbman = $DB->get_manager();
$table = new xmldb_table('user');
$col   = new xmldb_field('tenantid');
echo "mdl_user.tenantid exists: " . ($dbman->field_exists($table, $col) ? 'YES' : 'NO') . "\n";

// Check how many users have tenantid > 0
$total   = $DB->count_records_select('user', 'deleted = 0 AND id != :g', ['g' => (int)$CFG->siteguest]);
$tenanted = $DB->count_records_select('user', 'deleted = 0 AND tenantid > 0');
echo "Total non-deleted users: $total\n";
echo "Users with tenantid > 0: $tenanted\n";

// List tenants and their user counts
$tenants = $DB->get_records('local_tenant', null, 'name ASC', 'id,name,subdomain');
echo "\nTenants:\n";
foreach ($tenants as $t) {
    $cnt = $DB->count_records('user', ['tenantid' => $t->id, 'deleted' => 0]);
    echo "  [{$t->id}] {$t->name} ({$t->subdomain}): $cnt users\n";
}
