<?php
/**
 * Plugin Name:       Bloomin Stats
 * Plugin URI:        https://bloomin.dev/bloomin-stats
 * Description:       Des statistiques de visites simples, rapides et respectueuses de la vie privée. Sans cookie, sans adresse IP stockée, sans bannière RGPD à ajouter.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Bloomin
 * Author URI:        https://bloomin.dev
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bloomin-stats
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Sécurité : accès direct interdit.
}

define( 'BLOOMIN_STATS_VERSION', '1.0.0' );
define( 'BLOOMIN_STATS_DB_VERSION', '1.0' );
define( 'BLOOMIN_STATS_FILE', __FILE__ );
define( 'BLOOMIN_STATS_DIR', plugin_dir_path( __FILE__ ) );
define( 'BLOOMIN_STATS_URL', plugin_dir_url( __FILE__ ) );
define( 'BLOOMIN_STATS_BASENAME', plugin_basename( __FILE__ ) );

require_once BLOOMIN_STATS_DIR . 'includes/class-bs-db.php';
require_once BLOOMIN_STATS_DIR . 'includes/class-bs-helpers.php';
require_once BLOOMIN_STATS_DIR . 'includes/class-bs-activator.php';
require_once BLOOMIN_STATS_DIR . 'includes/class-bs-deactivator.php';
require_once BLOOMIN_STATS_DIR . 'includes/class-bs-cron.php';
require_once BLOOMIN_STATS_DIR . 'includes/class-bs-tracker.php';
require_once BLOOMIN_STATS_DIR . 'includes/class-bs-rest.php';
require_once BLOOMIN_STATS_DIR . 'includes/class-bs-admin.php';
require_once BLOOMIN_STATS_DIR . 'includes/class-bs-dashboard-widget.php';
require_once BLOOMIN_STATS_DIR . 'includes/class-bs-export.php';
require_once BLOOMIN_STATS_DIR . 'includes/class-bloomin-stats.php';

register_activation_hook( __FILE__, array( 'BS_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'BS_Deactivator', 'deactivate' ) );

/**
 * Lance le plugin.
 */
function bloomin_stats_run() {
	$plugin = new Bloomin_Stats();
	$plugin->run();
}
bloomin_stats_run();
