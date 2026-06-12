<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');

// Check if tiny_colors is in the plugin list
$plugins = core_component::get_plugin_list('tiny');
echo "Tiny plugins found:\n";
foreach ($plugins as $name => $path) {
    echo "  $name => $path\n";
}

// Check DB registration
$ver = $DB->get_field('config_plugins', 'value', ['plugin' => 'tiny_colors', 'name' => 'version']);
echo "\ntiny_colors DB version: " . ($ver ?: 'NOT FOUND') . "\n";

// Check disabled flag
$disabled = get_config('tiny_colors', 'disabled');
echo "tiny_colors disabled flag: " . ($disabled === false ? 'not set (enabled)' : $disabled) . "\n";

// Simulate get_enabled_plugins
$pluginmanager = core_plugin_manager::instance();
$installed = $pluginmanager->get_installed_plugins('tiny');
echo "\nInstalled tiny plugins:\n";
foreach ($installed as $n => $v) {
    echo "  $n => $v\n";
}
