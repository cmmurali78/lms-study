<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');

$context = context_system::instance();
$manager = new editor_tiny\manager();
$plugins = $manager->get_plugin_configuration($context, [], []);

echo "=== TinyMCE plugin configuration ===\n\n";
foreach ($plugins as $name => $info) {
    echo "Plugin: $name\n";
    if (!empty($info['buttons'])) {
        echo "  buttons: " . implode(', ', $info['buttons']) . "\n";
    }
}

echo "\n\ntiny_colors/plugin in list: " . (isset($plugins['tiny_colors/plugin']) ? 'YES' : 'NO') . "\n";
if (isset($plugins['tiny_colors/plugin'])) {
    echo "tiny_colors info: " . json_encode($plugins['tiny_colors/plugin']) . "\n";
}
