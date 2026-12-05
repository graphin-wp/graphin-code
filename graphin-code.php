<?php
/**
 * Plugin Name:       Graph'in Code
 * Description:       Bouts de code maison (PHP, HTML, CSS, JavaScript) gérés depuis l'administration, sans WPCode : exécution partout, en tête ou en pied de page, ou par shortcode. Contrôle de syntaxe avant activation, arrêt automatique d'un code qui plante, mode secours.
 * Version:           0.2.0
 * Author:            Graph'in
 * Author URI:        https://www.graph-in.fr
 * Requires at least: 5.7
 * Requires PHP:      7.4
 * License:           GPL-2.0+
 * Text Domain:       graphin-code
 * Update URI:         https://github.com/graphin-wp/graphin-code
 */

if (!defined('ABSPATH')) {
    exit;
}

define('GCODE_VERSION', '0.2.0');
define('GCODE_PATH', plugin_dir_path(__FILE__));
define('GCODE_URL', plugin_dir_url(__FILE__));

require_once GCODE_PATH . 'includes/class-gcode-snippets.php';
require_once GCODE_PATH . 'includes/class-gcode-runner.php';

require_once GCODE_PATH . 'includes/class-graphin-gh-updater.php';

Graphin_GH_Updater_V1::boot(array(
    'repo'         => 'graphin-wp/graphin-code',
    'slug'         => 'graphin-code',
    'basename'     => 'graphin-code/graphin-code.php',
    'version'      => GCODE_VERSION,
    'name'         => "Graph'in Code",
    'description'  => "Bouts de code maison (PHP, HTML, CSS, JavaScript) gérés depuis l'administration.",
    'requires_php' => '7.4',
    'requires_wp'  => '5.7',
));

GCode_Snippets::init();
GCode_Runner::init();

if (is_admin()) {
    require_once GCODE_PATH . 'admin/class-gcode-admin.php';
    GCode_Admin::init();
}

register_activation_hook(__FILE__, static function () {
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
});
