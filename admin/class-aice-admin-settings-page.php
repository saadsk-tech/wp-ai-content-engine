<?php
/**
 * Admin settings page.
 *
 * @package AI_Content_Engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings -> AI Content Engine. Uses the WordPress Settings API throughout,
 * with strict sanitization and a write-only API key field.
 */
class AICE_Admin_Settings_Page {

	const PAGE_SLUG  = 'aice-settings';
	const GROUP      = 'aice_settings_group';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Add the options page under Settings.
	 *
	 * @return void
	 */
	public function add_page() {
		add_options_page(
			__( 'AI Content Engine', 'ai-content-engine' ),
			__( 'AI Content Engine', 'ai-content-engine' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Register the settings, section, and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::GROUP,
			AICE_Settings::OPTION_KEY,
			array( $this, 'sanitize' )
		);

		add_settings_section(
			'aice_main',
			__( 'OpenAI configuration', 'ai-content-engine' ),
			'__return_false',
			self::PAGE_SLUG
		);

		add_settings_field( 'api_key', __( 'API key', 'ai-content-engine' ), array( $this, 'field_api_key' ), self::PAGE_SLUG, 'aice_main' );
		add_settings_field( 'model', __( 'Model', 'ai-content-engine' ), array( $this, 'field_model' ), self::PAGE_SLUG, 'aice_main' );
		add_settings_field( 'brand_voice', __( 'Brand voice', 'ai-content-engine' ), array( $this, 'field_brand_voice' ), self::PAGE_SLUG, 'aice_main' );
	}

	/**
	 * Sanitize all incoming settings before save.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public function sanitize( $input ) {
		$current = AICE_Settings::all();
		$clean   = $current;

		// API key: only overwrite if a new, non-masked value was entered.
		if ( isset( $input['api_key'] ) ) {
			$candidate = trim( (string) $input['api_key'] );
			if ( '' !== $candidate && false === strpos( $candidate, '*' ) ) {
				$clean['api_key'] = sanitize_text_field( $candidate );
			}
		}

		if ( isset( $input['model'] ) ) {
			$clean['model'] = sanitize_text_field( $input['model'] );
		}

		if ( isset( $input['brand_voice'] ) ) {
			$clean['brand_voice'] = sanitize_textarea_field( $input['brand_voice'] );
		}

		return $clean;
	}

	/**
	 * API key field. Renders a masked placeholder when a key already exists.
	 *
	 * @return void
	 */
	public function field_api_key() {
		$has = AICE_Settings::has_api_key();
		printf(
			'<input type="password" name="%1$s[api_key]" value="" class="regular-text" autocomplete="off" placeholder="%2$s" /><p class="description">%3$s</p>',
			esc_attr( AICE_Settings::OPTION_KEY ),
			esc_attr( $has ? '************ (saved — leave blank to keep)' : 'sk-...' ),
			esc_html__( 'Stored in the database and never displayed back in the browser.', 'ai-content-engine' )
		);
	}

	/**
	 * Model select field.
	 *
	 * @return void
	 */
	public function field_model() {
		$current = AICE_Settings::get( 'model', 'gpt-4o-mini' );
		$models  = array( 'gpt-4o-mini', 'gpt-4o', 'gpt-4-turbo' );
		echo '<select name="' . esc_attr( AICE_Settings::OPTION_KEY ) . '[model]">';
		foreach ( $models as $model ) {
			printf(
				'<option value="%1$s" %2$s>%1$s</option>',
				esc_attr( $model ),
				selected( $current, $model, false )
			);
		}
		echo '</select>';
	}

	/**
	 * Brand voice textarea.
	 *
	 * @return void
	 */
	public function field_brand_voice() {
		printf(
			'<textarea name="%1$s[brand_voice]" rows="3" class="large-text">%2$s</textarea><p class="description">%3$s</p>',
			esc_attr( AICE_Settings::OPTION_KEY ),
			esc_textarea( AICE_Settings::get( 'brand_voice', '' ) ),
			esc_html__( 'Injected into every prompt so output sounds like your brand.', 'ai-content-engine' )
		);
	}

	/**
	 * Render the page wrapper.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'AI Content Engine', 'ai-content-engine' ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
