<?php
/**
 * Content generator: turns a WordPress post into a prompt and back into copy.
 *
 * @package AI_Content_Engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the prompts that produced editor-ready output at scale.
 *
 * The prompt design here is the part that mattered most in production: a tight
 * system role, explicit constraints, and the product's own context injected so
 * the model never invents facts.
 */
class AICE_Generator {

	/**
	 * OpenAI client.
	 *
	 * @var AICE_OpenAI_Client
	 */
	private $client;

	/**
	 * Constructor.
	 *
	 * @param AICE_OpenAI_Client $client Configured client.
	 */
	public function __construct( AICE_OpenAI_Client $client ) {
		$this->client = $client;
	}

	/**
	 * Generate an SEO description for a given post.
	 *
	 * @param int $post_id Post or product ID.
	 * @return string|WP_Error
	 */
	public function describe_post( $post_id ) {
		$post = get_post( $post_id );

		if ( ! $post ) {
			return new WP_Error( 'aice_no_post', __( 'Post not found.', 'ai-content-engine' ) );
		}

		$settings    = AICE_Settings::all();
		$brand_voice = $settings['brand_voice'];

		$context = $this->build_context( $post );

		$system = sprintf(
			"You are a senior e-commerce copywriter and SEO specialist.\n" .
			"Brand voice: %s\n" .
			"Rules:\n" .
			"- Write 2 to 3 sentences, 40 to 70 words.\n" .
			"- Lead with the strongest benefit, not the product name.\n" .
			"- Use only facts present in the provided context. Never invent specs.\n" .
			"- Plain, scannable language. No clichés, no exclamation marks.\n" .
			"- Output the description text only, with no preamble or quotes.",
			$brand_voice
		);

		$user = sprintf(
			"Write an SEO product description.\n\nTitle: %s\n\nContext:\n%s",
			$post->post_title,
			$context
		);

		return $this->client->complete(
			$system,
			$user,
			array(
				'temperature' => (float) $settings['temperature'],
				'max_tokens'  => (int) $settings['max_tokens'],
			)
		);
	}

	/**
	 * Assemble safe, factual context from the post for the model to draw on.
	 *
	 * @param WP_Post $post Post object.
	 * @return string
	 */
	private function build_context( WP_Post $post ) {
		$parts = array();

		$excerpt = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 60 );
		if ( $excerpt ) {
			$parts[] = 'Summary: ' . $excerpt;
		}

		$terms = wp_get_post_terms( $post->ID, array( 'product_cat', 'category' ), array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			$parts[] = 'Categories: ' . implode( ', ', $terms );
		}

		/**
		 * Allow site-specific context to be appended (e.g. WooCommerce attributes).
		 *
		 * @param array   $parts Context fragments.
		 * @param WP_Post $post  The post being described.
		 */
		$parts = apply_filters( 'aice_post_context_parts', $parts, $post );

		return implode( "\n", array_filter( $parts ) );
	}
}
