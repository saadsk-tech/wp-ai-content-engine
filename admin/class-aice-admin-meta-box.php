<?php
/**
 * Editor meta box with the "Generate" button.
 *
 * @package AI_Content_Engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a meta box to supported post types and enqueues the script that
 * talks to the REST endpoint using a properly-scoped nonce.
 */
class AICE_Admin_Meta_Box {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'add_meta_boxes', array( $this, 'add' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Register the meta box on configured post types.
	 *
	 * @return void
	 */
	public function add() {
		$post_types = (array) AICE_Settings::get( 'post_types', array( 'post' ) );

		foreach ( $post_types as $type ) {
			add_meta_box(
				'aice_box',
				__( 'AI Content Engine', 'ai-content-engine' ),
				array( $this, 'render' ),
				$type,
				'side',
				'high'
			);
		}
	}

	/**
	 * Render the meta box body.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public function render( $post ) {
		if ( ! AICE_Settings::has_api_key() ) {
			printf(
				'<p>%s</p>',
				esc_html__( 'Add your OpenAI API key in Settings to enable generation.', 'ai-content-engine' )
			);
			return;
		}
		?>
		<p class="description"><?php esc_html_e( 'Generate an SEO description from this post’s title and content.', 'ai-content-engine' ); ?></p>
		<button type="button" class="button button-primary" id="aice-generate" data-post="<?php echo esc_attr( $post->ID ); ?>">
			<?php esc_html_e( 'Generate description', 'ai-content-engine' ); ?>
		</button>
		<div id="aice-result" style="margin-top:10px;"></div>
		<?php
	}

	/**
	 * Enqueue the editor script only on post-edit screens.
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		wp_enqueue_script(
			'aice-editor',
			AICE_PLUGIN_URL . 'admin/editor.js',
			array( 'wp-api-fetch' ),
			AICE_VERSION,
			true
		);

		wp_localize_script(
			'aice-editor',
			'AICE',
			array(
				'restUrl' => esc_url_raw( rest_url( 'aice/v1/generate' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'i18n'    => array(
					'working' => __( 'Generating…', 'ai-content-engine' ),
					'failed'  => __( 'Generation failed:', 'ai-content-engine' ),
					'copy'    => __( 'Copy', 'ai-content-engine' ),
				),
			)
		);
	}
}
