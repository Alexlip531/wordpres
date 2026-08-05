<?php
/**
 * REST API endpoints.
 *
 * @package AI_Hub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AI_Hub_REST {

	const NAMESPACE = 'ai-hub/v1';

	public static function instance() {
		static $inst = null;
		if ( null === $inst ) {
			$inst = new self();
		}
		return $inst;
	}

	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route( self::NAMESPACE, '/chat', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'handle_chat' ),
			'permission_callback' => array( $this, 'permission_check' ),
			'args'                => array(
				'provider'    => array( 'type' => 'string', 'required' => false ),
				'model'       => array( 'type' => 'string', 'required' => false ),
				'messages'    => array(
					'required'          => true,
					'type'              => 'array',
					'validate_callback' => array( $this, 'validate_messages' ),
				),
				'temperature' => array( 'type' => 'number', 'required' => false ),
				'max_tokens'  => array( 'type' => 'integer', 'required' => false ),
				'system'      => array( 'type' => 'string', 'required' => false ),
			),
		) );

		register_rest_route( self::NAMESPACE, '/providers', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'list_providers' ),
			'permission_callback' => array( $this, 'permission_check' ),
		) );
	}

	public function permission_check( WP_REST_Request $req ) {
		$settings = AI_Hub::instance()->get_settings();
		if ( ! empty( $settings['allow_guest'] ) ) {
			return true;
		}
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'ai_hub_not_authorized', 'Требуется авторизация.', array( 'status' => 401 ) );
		}
		return current_user_can( 'read' );
	}

	public function validate_messages( $v ) {
		if ( ! is_array( $v ) || empty( $v ) ) {
			return false;
		}
		foreach ( $v as $m ) {
			if ( ! isset( $m['role'], $m['content'] ) ) {
				return false;
			}
		}
		return true;
	}

	public function handle_chat( WP_REST_Request $req ) {
		$messages = $req->get_param( 'messages' );
		$provider_id = $req->get_param( 'provider' );
		$system   = $req->get_param( 'system' );

		$provider = AI_Hub::instance()->get_active_provider( $provider_id );
		if ( ! $provider ) {
			return new WP_Error( 'ai_hub_no_provider', 'Нет активного AI-провайдера. Настройте в Settings → AI Hub.', array( 'status' => 500 ) );
		}

		$settings = AI_Hub::instance()->get_settings();
		$sys_prompt = $system ? $system : $settings['system_prompt'];

		// Подставить системный промпт в начало, если его ещё нет.
		$has_system = false;
		foreach ( $messages as $m ) {
			if ( 'system' === $m['role'] ) {
				$has_system = true;
				break;
			}
		}
		if ( ! $has_system && $sys_prompt ) {
			array_unshift( $messages, array( 'role' => 'system', 'content' => $sys_prompt ) );
		}

		$args = array(
			'model'       => $req->get_param( 'model' ),
			'temperature' => $req->get_param( 'temperature' ),
			'max_tokens'  => $req->get_param( 'max_tokens' ),
		);

		$result = AI_Hub_API::chat( $provider, $messages, $args );

		if ( is_wp_error( $result ) ) {
			return new WP_Error(
				'ai_hub_request_failed',
				$result->get_error_message(),
				array( 'status' => 502 )
			);
		}

		return rest_ensure_response( $result );
	}

	public function list_providers( WP_REST_Request $req ) {
		$providers = AI_Hub::instance()->get_providers();
		$out = array();
		foreach ( $providers as $p ) {
			if ( $p->is_enabled() && $p->has_key() ) {
				$out[] = array(
					'id'            => $p->id,
					'name'          => $p->name,
					'default_model' => $p->default_model,
					'models'        => $p->get_models_list(),
				);
			}
		}
		return rest_ensure_response( $out );
	}
}
