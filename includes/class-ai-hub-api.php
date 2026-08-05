<?php
/**
 * AI API client. Sends chat completion requests to the configured provider.
 *
 * @package AI_Hub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AI_Hub_API {

	/**
	 * Выполнить чат-запрос к провайдеру.
	 *
	 * @param AI_Hub_Provider $provider    Провайдер.
	 * @param array           $messages    Массив сообщений [['role' => 'user|system|assistant', 'content' => '...']].
	 * @param array           $args        Доп. параметры (temperature, max_tokens, model).
	 * @return array|WP_Error  ['content' => string, 'raw' => array] или WP_Error.
	 */
	public static function chat( AI_Hub_Provider $provider, array $messages, array $args = array() ) {
		$settings = AI_Hub::instance()->get_settings();

		$model       = ! empty( $args['model'] ) ? $args['model'] : $provider->default_model;
		$temperature = isset( $args['temperature'] ) ? (float) $args['temperature'] : (float) $settings['temperature'];
		$max_tokens  = ! empty( $args['max_tokens'] ) ? (int) $args['max_tokens'] : (int) $settings['max_tokens'];

		if ( empty( $model ) ) {
			$models = $provider->get_models_list();
			$model  = ! empty( $models ) ? $models[0] : 'gpt-3.5-turbo';
		}

		switch ( $provider->type ) {
			case 'anthropic':
				return self::chat_anthropic( $provider, $messages, $model, $temperature, $max_tokens );
			case 'gemini':
				return self::chat_gemini( $provider, $messages, $model, $temperature, $max_tokens );
			case 'openai':
			default:
				return self::chat_openai( $provider, $messages, $model, $temperature, $max_tokens );
		}
	}

	/**
	 * OpenAI-compatible endpoint (OpenAI, Mimo, DeepSeek, Z.ai, Mistral, ...).
	 */
	private static function chat_openai( AI_Hub_Provider $p, array $messages, $model, $temperature, $max_tokens ) {
		$base = rtrim( $p->base_url, '/' );
		$url  = $base . '/chat/completions';

		$body = array(
			'model'       => $model,
			'messages'    => $messages,
			'temperature' => $temperature,
		);
		if ( $max_tokens > 0 ) {
			$body['max_tokens'] = $max_tokens;
		}

		$resp = wp_remote_post( $url, array(
			'timeout' => 60,
			'headers' => array(
				'Authorization' => 'Bearer ' . $p->api_key,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		) );

		if ( is_wp_error( $resp ) ) {
			return $resp;
		}

		$code = wp_remote_retrieve_response_code( $resp );
		$raw  = wp_remote_retrieve_body( $resp );
		$json = json_decode( $raw, true );

		if ( $code < 200 || $code >= 300 ) {
			$err_msg = isset( $json['error']['message'] ) ? $json['error']['message']
				: ( isset( $json['error'] ) && is_string( $json['error'] ) ? $json['error']
				: sprintf( 'HTTP %d: %s', $code, $raw ) );
			return new WP_Error( 'ai_hub_http_error', $err_msg, array( 'status' => $code ) );
		}

		$content = '';
		if ( isset( $json['choices'][0]['message']['content'] ) ) {
			$content = is_array( $json['choices'][0]['message']['content'] )
				? wp_json_encode( $json['choices'][0]['message']['content'] )
				: (string) $json['choices'][0]['message']['content'];
		}

		return array(
			'content'     => $content,
			'raw'         => $json,
			'model'       => $model,
			'provider'    => $p->id,
			'tokens_in'   => isset( $json['usage']['prompt_tokens'] ) ? (int) $json['usage']['prompt_tokens'] : 0,
			'tokens_out'  => isset( $json['usage']['completion_tokens'] ) ? (int) $json['usage']['completion_tokens'] : 0,
		);
	}

	/**
	 * Anthropic Messages API.
	 */
	private static function chat_anthropic( AI_Hub_Provider $p, array $messages, $model, $temperature, $max_tokens ) {
		$base = rtrim( $p->base_url, '/' );
		$url  = $base . '/messages';

		// Anthropic требует отдельно system, отдельно messages без system.
		$system = '';
		$clean  = array();
		foreach ( $messages as $m ) {
			if ( 'system' === $m['role'] ) {
				$system .= ( $system ? "\n" : '' ) . $m['content'];
			} else {
				$clean[] = $m;
			}
		}

		$body = array(
			'model'       => $model,
			'messages'    => $clean,
			'max_tokens'  => $max_tokens > 0 ? $max_tokens : 2048,
			'temperature' => $temperature,
		);
		if ( $system ) {
			$body['system'] = $system;
		}

		$resp = wp_remote_post( $url, array(
			'timeout' => 60,
			'headers' => array(
				'x-api-key'         => $p->api_key,
				'anthropic-version' => '2023-06-01',
				'Content-Type'      => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		) );

		if ( is_wp_error( $resp ) ) {
			return $resp;
		}

		$code = wp_remote_retrieve_response_code( $resp );
		$raw  = wp_remote_retrieve_body( $resp );
		$json = json_decode( $raw, true );

		if ( $code < 200 || $code >= 300 ) {
			$err_msg = isset( $json['error']['message'] ) ? $json['error']['message'] : sprintf( 'HTTP %d: %s', $code, $raw );
			return new WP_Error( 'ai_hub_http_error', $err_msg, array( 'status' => $code ) );
		}

		$content = '';
		if ( isset( $json['content'][0]['text'] ) ) {
			$content = (string) $json['content'][0]['text'];
		}

		return array(
			'content'     => $content,
			'raw'         => $json,
			'model'       => $model,
			'provider'    => $p->id,
			'tokens_in'   => isset( $json['usage']['input_tokens'] ) ? (int) $json['usage']['input_tokens'] : 0,
			'tokens_out'  => isset( $json['usage']['output_tokens'] ) ? (int) $json['usage']['output_tokens'] : 0,
		);
	}

	/**
	 * Google Gemini generateContent.
	 */
	private static function chat_gemini( AI_Hub_Provider $p, array $messages, $model, $temperature, $max_tokens ) {
		$base = rtrim( $p->base_url, '/' );
		$url  = $base . '/' . $model . ':generateContent?key=' . $p->api_key;

		$system = '';
		$contents = array();
		foreach ( $messages as $m ) {
			if ( 'system' === $m['role'] ) {
				$system .= ( $system ? "\n" : '' ) . $m['content'];
				continue;
			}
			$role = 'assistant' === $m['role'] ? 'model' : 'user';
			$contents[] = array(
				'role'  => $role,
				'parts' => array( array( 'text' => $m['content'] ) ),
			);
		}

		$body = array(
			'contents'          => $contents,
			'generationConfig'  => array(
				'temperature'     => $temperature,
				'maxOutputTokens' => $max_tokens > 0 ? $max_tokens : 2048,
			),
		);
		if ( $system ) {
			$body['systemInstruction'] = array( 'parts' => array( array( 'text' => $system ) ) );
		}

		$resp = wp_remote_post( $url, array(
			'timeout' => 60,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( $body ),
		) );

		if ( is_wp_error( $resp ) ) {
			return $resp;
		}

		$code = wp_remote_retrieve_response_code( $resp );
		$raw  = wp_remote_retrieve_body( $resp );
		$json = json_decode( $raw, true );

		if ( $code < 200 || $code >= 300 ) {
			$err_msg = isset( $json['error']['message'] ) ? $json['error']['message'] : sprintf( 'HTTP %d: %s', $code, $raw );
			return new WP_Error( 'ai_hub_http_error', $err_msg, array( 'status' => $code ) );
		}

		$content = '';
		if ( isset( $json['candidates'][0]['content']['parts'][0]['text'] ) ) {
			$content = (string) $json['candidates'][0]['content']['parts'][0]['text'];
		}

		return array(
			'content'     => $content,
			'raw'         => $json,
			'model'       => $model,
			'provider'    => $p->id,
			'tokens_in'   => 0,
			'tokens_out'  => 0,
		);
	}

	/**
	 * Тест соединения. Отправляет короткий запрос "ping".
	 *
	 * @param AI_Hub_Provider $p Провайдер.
	 * @return array|WP_Error ['ok' => bool, 'message' => string]
	 */
	public static function test( AI_Hub_Provider $p ) {
		$messages = array(
			array( 'role' => 'user', 'content' => 'Ответь одним словом: pong' ),
		);
		$result = self::chat( $p, $messages, array( 'max_tokens' => 20 ) );
		if ( is_wp_error( $result ) ) {
			return array( 'ok' => false, 'message' => $result->get_error_message() );
		}
		$preview = mb_substr( $result['content'], 0, 80 );
		return array( 'ok' => true, 'message' => sprintf( 'OK. Ответ: %s', $preview ) );
	}
}
