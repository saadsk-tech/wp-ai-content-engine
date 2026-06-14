<?php
/**
 * OpenAI API client.
 *
 * @package AI_Content_Engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin, dependency-free wrapper around the OpenAI Chat Completions API.
 *
 * Uses WordPress's own HTTP layer (wp_remote_post) rather than cURL directly,
 * so it inherits the site's proxy settings, filters, and timeouts.
 */
class AICE_OpenAI_Client {

	const ENDPOINT = 'https://api.openai.com/v1/chat/completions';

	/**
	 * API key.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Model identifier.
	 *
	 * @var string
	 */
	private $model;

	/**
	 * Constructor.
	 *
	 * @param string $api_key OpenAI secret key.
	 * @param string $model   Model id, e.g. gpt-4o-mini.
	 */
	public function __construct( $api_key, $model = 'gpt-4o-mini' ) {
		$this->api_key = $api_key;
		$this->model   = $model;
	}

	/**
	 * Generate a completion from a system + user prompt pair.
	 *
	 * @param string $system_prompt Instruction / role context.
	 * @param string $user_prompt   The actual content request.
	 * @param array  $args          Optional overrides: temperature, max_tokens.
	 * @return string|WP_Error       Generated text, or a WP_Error on failure.
	 */
	public function complete( $system_prompt, $user_prompt, array $args = array() ) {
		if ( '' === trim( (string) $this->api_key ) ) {
			return new WP_Error( 'aice_no_key', __( 'No OpenAI API key configured.', 'ai-content-engine' ) );
		}

		$body = array(
			'model'       => $this->model,
			'temperature' => isset( $args['temperature'] ) ? (float) $args['temperature'] : 0.7,
			'max_tokens'  => isset( $args['max_tokens'] ) ? (int) $args['max_tokens'] : 320,
			'messages'    => array(
				array(
					'role'    => 'system',
					'content' => $system_prompt,
				),
				array(
					'role'    => 'user',
					'content' => $user_prompt,
				),
			),
		);

		$response = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout' => 30,
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $this->api_key,
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( $code < 200 || $code >= 300 ) {
			$message = isset( $data['error']['message'] )
				? $data['error']['message']
				/* translators: %d: HTTP status code returned by the OpenAI API. */
				: sprintf( __( 'OpenAI API returned HTTP %d.', 'ai-content-engine' ), $code );

			// Never expose the API key in any logged or returned message.
			return new WP_Error( 'aice_api_error', $message, array( 'status' => $code ) );
		}

		if ( empty( $data['choices'][0]['message']['content'] ) ) {
			return new WP_Error( 'aice_empty', __( 'OpenAI returned an empty response.', 'ai-content-engine' ) );
		}

		return trim( $data['choices'][0]['message']['content'] );
	}
}
