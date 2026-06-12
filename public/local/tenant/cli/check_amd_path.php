<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');

// Simulate how Moodle builds AMD module paths
$jsmodules = new stdClass();
$jsmodules->paths = array();

// Get all plugin types and build paths
$plugintypes = core_component::get_plugin_types();
foreach ($plugintypes as $type => $fullpath) {
    $plugins = core_component::get_plugin_list($type);
    foreach ($plugins as $plugin => $pluginpath) {
        $component = $type . '_' . $plugin;
        $amdpath = $pluginpath . '/amd/build';
        if (is_dir($amdpath)) {
            $jsmodules->paths[$component] = str_replace($CFG->dirroot, '', $pluginpath) . '/amd/build';
        }
    }
}

echo "tiny_colors AMD path: " . ($jsmodules->paths['tiny_colors'] ?? 'NOT FOUND') . "\n";
echo "tiny_link AMD path: " . ($jsmodules->paths['tiny_link'] ?? 'NOT FOUND') . "\n";

// Also check the actual amd/build directory
$colorsdir = $CFG->dirroot . '/lib/editor/tiny/plugins/colors/amd/build';
echo "\ncolors amd/build dir exists: " . (is_dir($colorsdir) ? 'YES' : 'NO') . "\n";
echo "plugin.min.js exists: " . (file_exists($colorsdir . '/plugin.min.js') ? 'YES' : 'NO') . "\n";
