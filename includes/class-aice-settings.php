<?php
/**
 * Settings storage and retrieval.
 *
 * @package AI_Content_Engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes plugin settings via a single options row.
 *
 * The API key is never echoed back to the browser. We store it, but the
 * settings field shows only a masked placeholder once a key is present.
 */
class AICE_Settings {

	const OPTION_KEY = 'aice_settings';

	/**
	 * Default settings applied on activation.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'api_key'     => '',
			'model'       => 'gpt-4o-mini',
			'temperature' => 0.7,
			'max_tokens'  => 320,
			'brand_voice' => 'Clear, confident, benefit-led. Avoid hype and filler.',
			'post_types'  => array( 'product', 'post' ),
		);
	}

	/**
	 * Seed defaults without overwriting an existing configuration.
	 *
	 * @return void
	 */
	public static function set_defaults() {
		$existing = get_option( self::OPTION_KEY, array() );
		if ( empty( $existing ) ) {
			add_option( self::OPTION_KEY, self::defaults() );
		}
	}

	/**
	 * Get all settings merged over defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function all() {
		$saved = get_option( self::OPTION_KEY, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Get a single setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Whether a usable API key is configured.
	 *
	 * @return bool
	 */
	public static function has_api_key() {
		$key = self::get( 'api_key', '' );
		return is_string( $key ) && '' !== trim( $key );
	}
}
