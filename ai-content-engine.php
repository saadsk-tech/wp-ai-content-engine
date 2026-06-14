<?php
/**
 * Plugin Name:       AI Content Engine
 * Plugin URI:        https://github.com/saadsk-tech/wp-ai-content-engine
 * Description:        Generates unique, SEO-optimized, schema-aware product and post descriptions in WordPress using the OpenAI API. A clean reference implementation of the content pipeline that powered a 14,000-product marketplace.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Saad Sohail
 * Author URI:        https://devify.digital
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ai-content-engine
 * Domain Path:       /languages
 *
 * @package AI_Content_Engine
 */

// Block direct access. Every entry file in the plugin does this.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AICE_VERSION', '1.0.0' );
define( 'AICE_PLUGIN_FILE', __FILE__ );
define( 'AICE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AICE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * PSR-4-ish lightweight autoloader for the AICE_ class prefix.
 *
 * Maps class AICE_Foo_Bar -> includes/class-aice-foo-bar.php
 * Admin classes (AICE_Admin_*) load from /admin instead.
 */
spl_autoload_register(
	function ( $class ) {
		if ( strpos( $class, 'AICE_' ) !== 0 ) {
			return;
		}

		$slug = strtolower( str_replace( '_', '-', $class ) );
		$file = 'class-' . $slug . '.php';

		$base = ( strpos( $class, 'AICE_Admin' ) === 0 )
			? AICE_PLUGIN_DIR . 'admin/'
			: AICE_PLUGIN_DIR . 'includes/';

		$path = $base . $file;

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);

/**
 * Activation guard: refuse to activate on unsupported PHP.
 */
register_activation_hook(
	__FILE__,
	function () {
		if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
			deactivate_plugins( plugin_basename( __FILE__ ) );
			wp_die(
				esc_html__( 'AI Content Engine requires PHP 7.4 or higher.', 'ai-content-engine' ),
				esc_html__( 'Plugin activation error', 'ai-content-engine' ),
				array( 'back_link' => true )
			);
		}

		// Set sane defaults on first activation without clobbering existing settings.
		AICE_Settings::set_defaults();
	}
);

/**
 * Boot the plugin once all plugins are loaded.
 */
add_action(
	'plugins_loaded',
	function () {
		load_plugin_textdomain( 'ai-content-engine', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
		AICE_Plugin::instance()->run();
	}
);
