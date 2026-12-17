<?php
/**
 * Plugin Name: Orexfi AI Research
 * Description: AI-assisted market research tools and a user dashboard for Orexfi.
 * Version: 0.2.0
 * Author: Orexfi
 * Text Domain: orexfi-ai-research
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'OREXFI_VERSION', '0.2.0' );
define( 'OREXFI_PATH', plugin_dir_path( __FILE__ ) );
define( 'OREXFI_URL', plugin_dir_url( __FILE__ ) );

require_once OREXFI_PATH . 'includes/class-orexfi-db.php';
require_once OREXFI_PATH . 'includes/class-orexfi-admin.php';
require_once OREXFI_PATH . 'includes/class-orexfi-api.php';
require_once OREXFI_PATH . 'includes/class-orexfi-frontend.php';

register_activation_hook( __FILE__, array( 'Orexfi_DB', 'activate' ) );

function orexfi_init_plugin() {
	Orexfi_Admin::init();
	Orexfi_API::init();
	Orexfi_Frontend::init();
}
add_action( 'plugins_loaded', 'orexfi_init_plugin' );
