<?php
/**
 * Provider model. One AI provider = one instance.
 *
 * @package AI_Hub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AI_Hub_Provider {

	public $id;
	public $name;
	public $type;          // 'openai' (OpenAI-compatible), 'anthropic', 'gemini'
	public $base_url;
	public $api_key;
	public $default_model;
	public $models;        // строка с моделями через перенос строки
	public $enabled;

	public function __construct( $data = array() ) {
		$this->id            = isset( $data['id'] ) ? sanitize_key( $data['id'] ) : '';
		$this->name          = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';
		$this->type          = isset( $data['type'] ) ? sanitize_key( $data['type'] ) : 'openai';
		$this->base_url      = isset( $data['base_url'] ) ? esc_url_raw( $data['base_url'] ) : '';
		$this->api_key       = isset( $data['api_key'] ) ? trim( $data['api_key'] ) : '';
		$this->default_model = isset( $data['default_model'] ) ? sanitize_text_field( $data['default_model'] ) : '';
		$this->models        = isset( $data['models'] ) ? $data['models'] : '';
		$this->enabled       = ! empty( $data['enabled'] ) ? 1 : 0;
	}

	public function is_enabled() {
		return ! empty( $this->enabled );
	}

	public function has_key() {
		return ! empty( $this->api_key );
	}

	public function get_models_list() {
		$raw  = preg_split( '/\r\n|\r|\n/', $this->models );
		$clean = array();
		foreach ( $raw as $m ) {
			$m = trim( $m );
			if ( '' !== $m ) {
				$clean[] = $m;
			}
		}
		return $clean;
	}

	public function to_array() {
		return array(
			'id'            => $this->id,
			'name'          => $this->name,
			'type'          => $this->type,
			'base_url'      => $this->base_url,
			'api_key'       => $this->api_key,
			'default_model' => $this->default_model,
			'models'        => $this->models,
			'enabled'       => $this->enabled,
		);
	}
}
