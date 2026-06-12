<?php
namespace tiny_colors;

use editor_tiny\plugin;
use editor_tiny\plugin_with_buttons;

defined('MOODLE_INTERNAL') || die();

/**
 * Adds the built-in TinyMCE forecolor (text colour) and backcolor
 * (background/highlight colour) buttons to the editor toolbar.
 */
class plugininfo extends plugin implements plugin_with_buttons {

    public static function get_available_buttons(): array {
        return ['forecolor', 'backcolor'];
    }
}
