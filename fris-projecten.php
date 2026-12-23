<?php
/**
 * Plugin Name:       Fris Projecten
 * Description:       Projecten (portfolio) met diensten en locaties. Toont automatisch de juiste projecten op dienst- en locatiepagina's via een GenerateBlocks-query, met ACF-velden en 301's vanaf oude project-URL's.
 * Version:           1.5.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Fris Online
 * Text Domain:       fris-projecten
 */

defined( 'ABSPATH' ) || exit;

define( 'FRIS_PROJECTEN_VERSION', '1.5.0' );
define( 'FRIS_PROJECTEN_FILE', __FILE__ );
define( 'FRIS_PROJECTEN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FRIS_PROJECTEN_URL', plugin_dir_url( __FILE__ ) );

// Centrale updates: JSON-manifest met version + download_url (zie readme.txt).
if ( ! defined( 'FRIS_PROJECTEN_UPDATE_URL' ) ) {
	define( 'FRIS_PROJECTEN_UPDATE_URL', 'https://github.com/FrisOnline/fris-projecten/releases/latest/download/fris-projecten.json' );
}

require_once FRIS_PROJECTEN_DIR . 'includes/class-cpt.php';
require_once FRIS_PROJECTEN_DIR . 'includes/class-instellingen.php';
require_once FRIS_PROJECTEN_DIR . 'includes/class-velden.php';
require_once FRIS_PROJECTEN_DIR . 'includes/class-prijs.php';
require_once FRIS_PROJECTEN_DIR . 'includes/class-query.php';
require_once FRIS_PROJECTEN_DIR . 'includes/class-detail.php';
require_once FRIS_PROJECTEN_DIR . 'includes/class-carrousel.php';
require_once FRIS_PROJECTEN_DIR . 'includes/class-redirects.php';
require_once FRIS_PROJECTEN_DIR . 'includes/class-updater.php';

Fris_Projecten_CPT::init();
Fris_Projecten_Instellingen::init();
Fris_Projecten_Velden::init();
Fris_Projecten_Prijs::init();
Fris_Projecten_Query::init();
Fris_Projecten_Detail::init();
Fris_Projecten_Carrousel::init();
Fris_Projecten_Redirects::init();
Fris_Projecten_Updater::init();

register_activation_hook( __FILE__, function () {
	Fris_Projecten_CPT::register();
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
