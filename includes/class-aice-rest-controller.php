<?php
/**
 * REST API controller for on-demand generation.
 *
 * @package AI_Content_Engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exposes POST /wp-json/aice/v1/generate for the editor meta box button.
 *
 * Security is enforced in three layers: the REST nonce (cookie auth),
 * an explicit per-request capability check, and per-post permission.
 */
class AICE_Rest_Controller {

	const NAMESPACE = 'aice/v1';

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/generate',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_generate' ),
				'permission_callback' => array( $this, 'can_generate' ),
				'args'                => array(
					'post_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $value ) {
							return $value > 0;
						},
					),
				),
			)
		);
	}

	/**
	 * Permission check: must be able to edit the target post.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function can_generate( WP_REST_Request $request ) {
		$post_id = absint( $request->get_param( 'post_id' ) );

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error(
				'aice_forbidden',
				__( 'You are not allowed to edit this post.', 'ai-content-engine' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}

		return true;
	}

	/**
	 * Handle the generation request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_generate( WP_REST_Request $request ) {
		if ( ! AICE_Settings::has_api_key() ) {
			return new WP_Error(
				'aice_no_key',
				__( 'Add your OpenAI API key in Settings -> AI Content Engine first.', 'ai-content-engine' ),
				array( 'status' => 400 )
			);
		}

		$post_id = absint( $request->get_param( 'post_id' ) );

		$client    = new AICE_OpenAI_Client(
			AICE_Settings::get( 'api_key' ),
			AICE_Settings::get( 'model', 'gpt-4o-mini' )
		);
		$generator = new AICE_Generator( $client );

		$result = $generator->describe_post( $post_id );

		if ( is_wp_error( $result ) ) {
			$status = $result->get_error_data();
			$status = is_array( $status ) && isset( $status['status'] ) ? (int) $status['status'] : 500;
			return new WP_Error( $result->get_error_code(), $result->get_error_message(), array( 'status' => $status ) );
		}

		return new WP_REST_Response(
			array(
				'post_id'     => $post_id,
				'description' => $result,
				'generated'   => current_time( 'mysql' ),
			),
			200
		);
	}
}
