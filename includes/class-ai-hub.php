<?php
/**
 * Main plugin class. Single entry point that wires admin, REST and shortcodes.
 *
 * @package AI_Hub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AI_Hub {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		AI_Hub_Admin::instance();
		AI_Hub_REST::instance();
		AI_Hub_Shortcodes::instance();

		add_action( 'wp_enqueue_scripts', array( $this, 'register_front_assets' ) );
	}

	/**
	 * Получить всех провайдеров как массив объектов AI_Hub_Provider.
	 *
	 * @return AI_Hub_Provider[]
	 */
	public function get_providers() {
		$raw  = get_option( AI_HUB_OPTION_KEY, array() );
		$list = array();
		if ( is_array( $raw ) ) {
			foreach ( $raw as $item ) {
				$list[] = new AI_Hub_Provider( $item );
			}
		}
		return $list;
	}

	/**
	 * Получить провайдера по ID.
	 *
	 * @param string $id ID провайдера.
	 * @return AI_Hub_Provider|null
	 */
	public function get_provider( $id ) {
		foreach ( $this->get_providers() as $p ) {
			if ( $p->id === $id ) {
				return $p;
			}
		}
		return null;
	}

	/**
	 * Сохранить список провайдеров.
	 *
	 * @param array $providers Массив данных провайдеров.
	 */
	public function save_providers( $providers ) {
		update_option( AI_HUB_OPTION_KEY, $providers );
	}

	/**
	 * Получить глобальные настройки.
	 *
	 * @return array
	 */
	public function get_settings() {
		$s = get_option( AI_HUB_SETTINGS_KEY, array() );
		return wp_parse_args( $s, array(
			'default_provider' => '',
			'temperature'      => 0.7,
			'max_tokens'       => 2048,
			'system_prompt'    => 'Ты полезный ассистент.',
			'allow_guest'      => 0,
		) );
	}

	/**
	 * Обновить настройки.
	 *
	 * @param array $settings Новые настройки.
	 */
	public function save_settings( $settings ) {
		update_option( AI_HUB_SETTINGS_KEY, $settings );
	}

	/**
	 * Получить активного провайдера (по умолчанию или указанного).
	 *
	 * @param string|null $preferred ID предпочтительного провайдера.
	 * @return AI_Hub_Provider|null
	 */
	public function get_active_provider( $preferred = null ) {
		$settings = $this->get_settings();
		$wanted   = $preferred ? $preferred : ( ! empty( $settings['default_provider'] ) ? $settings['default_provider'] : '' );

		if ( $wanted ) {
			$p = $this->get_provider( $wanted );
			if ( $p && $p->is_enabled() && $p->has_key() ) {
				return $p;
			}
		}
		// Иначе первый включённый с ключом.
		foreach ( $this->get_providers() as $p ) {
			if ( $p->is_enabled() && $p->has_key() ) {
				return $p;
			}
		}
		return null;
	}

	public function register_front_assets() {
		wp_register_style(
			'ai-hub-front',
			AI_HUB_URL . 'assets/css/front.css',
			array(),
			AI_HUB_VERSION
		);
		wp_register_script(
			'ai-hub-front',
			AI_HUB_URL . 'assets/js/front.js',
			array(),
			AI_HUB_VERSION,
			true
		);
		wp_localize_script( 'ai-hub-front', 'AI_Hub_Config', array(
			'rest_url'   => esc_url_raw( rest_url( 'ai-hub/v1/' ) ),
			'rest_nonce' => wp_create_nonce( 'wp_rest' ),
		) );
	}
}
