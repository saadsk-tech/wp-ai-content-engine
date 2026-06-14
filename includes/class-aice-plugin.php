<?php
/**
 * Core plugin orchestrator.
 *
 * @package AI_Content_Engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin class. Wires the moving parts together; holds no business logic itself.
 */
final class AICE_Plugin {

	/**
	 * Single shared instance.
	 *
	 * @var AICE_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the shared instance.
	 *
	 * @return AICE_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor; use instance().
	 */
	private function __construct() {}

	/**
	 * Register hooks and load components.
	 *
	 * @return void
	 */
	public function run() {
		// Admin settings screen (Settings -> AI Content Engine).
		if ( is_admin() ) {
			$admin = new AICE_Admin_Settings_Page();
			$admin->hooks();

			$meta = new AICE_Admin_Meta_Box();
			$meta->hooks();
		}

		// REST endpoint that the editor button calls.
		add_action(
			'rest_api_init',
			function () {
				$controller = new AICE_Rest_Controller();
				$controller->register_routes();
			}
		);
	}
}
