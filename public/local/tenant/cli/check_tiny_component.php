<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');

// Check if tiny_colors is a recognized component
$dir = core_component::get_component_directory('tiny_colors');
echo "tiny_colors directory: " . ($dir ?: 'NOT FOUND') . "\n";

$dir2 = core_component::get_component_directory('tiny_link');
echo "tiny_link directory:   " . ($dir2 ?: 'NOT FOUND') . "\n";

// Check plugin type for 'tiny'
$types = core_component::get_plugin_types();
echo "\ntiny plugin type dir: " . ($types['tiny'] ?? 'NOT SET') . "\n";

// List all 'tiny_' plugins that Moodle knows about
$tinyplugins = core_component::get_plugin_list('tiny');
echo "\nKnown tiny plugins:\n";
foreach ($tinyplugins as $name => $path) {
    echo "  tiny_$name → $path\n";
}

// Check if tiny_colors AMD files are accessible
$colorsdir = $CFG->dirroot . '/lib/editor/tiny/plugins/colors';
echo "\ncolors dir exists: " . (is_dir($colorsdir) ? 'YES' : 'NO') . "\n";
echo "plugin.min.js exists: " . (file_exists($colorsdir . '/amd/build/plugin.min.js') ? 'YES' : 'NO') . "\n";
echo "configuration.min.js: " . (file_exists($colorsdir . '/amd/build/configuration.min.js') ? 'YES' : 'NO') . "\n";
echo "plugin.min.js.map:    " . (file_exists($colorsdir . '/amd/build/plugin.min.js.map') ? 'YES' : 'NO') . "\n";
