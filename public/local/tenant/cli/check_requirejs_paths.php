<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');

// Simulate what Moodle outputs for RequireJS config
$jsmodules = new stdClass();
$jsmodules->paths = array();

// This is how Moodle builds paths — from get_component_directory
$plugintypes = core_component::get_plugin_types();
foreach ($plugintypes as $type => $fullpath) {
    $plugins = core_component::get_plugin_list($type);
    foreach ($plugins as $plugin => $pluginpath) {
        $component = $type . '_' . $plugin;
        $amdpath = $pluginpath . '/amd/build';
        if (is_dir($amdpath)) {
            // Make it relative to dirroot for browser URL
            $relpath = str_replace($CFG->dirroot, '', $pluginpath);
            $jsmodules->paths[$component] = $relpath . '/amd/build';
        }
    }
}

echo "tiny_colors path: " . ($jsmodules->paths['tiny_colors'] ?? 'NOT SET') . "\n";
echo "tiny_link path:   " . ($jsmodules->paths['tiny_link']   ?? 'NOT SET') . "\n";

// Also check the actual js_amd_loader output
// Look for how Moodle builds the requirejs config
$loaderfile = $CFG->dirroot . '/lib/javascript-static.js';
if (file_exists($loaderfile)) {
    echo "\njavascript-static.js exists\n";
}

// The real check: look at lib/outputrequirementslib.php to see how paths are built
$reqfile = $CFG->dirroot . '/lib/outputrequirementslib.php';
$content = file_get_contents($reqfile);
if (strpos($content, 'tiny_') !== false || strpos($content, 'amd/build') !== false) {
    echo "outputrequirementslib.php references amd/build\n";
}

// Check js_amd_loader
$loaderfiles = glob($CFG->dirroot . '/lib/*loader*');
foreach ($loaderfiles as $f) {
    echo "Loader file: $f\n";
}
