<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');

$existing = $DB->get_field('config_plugins', 'value', ['plugin' => 'tiny_colors', 'name' => 'version']);
if ($existing) {
    echo "tiny_colors already registered (version {$existing})" . PHP_EOL;
} else {
    $DB->insert_record('config_plugins', (object)[
        'plugin' => 'tiny_colors',
        'name'   => 'version',
        'value'  => '2026060801',
    ]);
    echo "tiny_colors registered (version 2026060801)" . PHP_EOL;
}
