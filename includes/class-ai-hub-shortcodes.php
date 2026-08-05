<?php
/**
 * Shortcodes: [ai_text] для разовой генерации и [ai_chat] для чат-виджета.
 *
 * @package AI_Hub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AI_Hub_Shortcodes {

	public static function instance() {
		static $inst = null;
		if ( null === $inst ) {
			$inst = new self();
		}
		return $inst;
	}

	private function __construct() {
		add_shortcode( 'ai_text', array( $this, 'shortcode_ai_text' ) );
		add_shortcode( 'ai_chat', array( $this, 'shortcode_ai_chat' ) );
	}

	/**
	 * [ai_text prompt="Напиши заголовок" model="" provider="" temperature="" max_tokens=""]
	 * Содержимое шорткода используется как prompt, если атрибут prompt пустой.
	 */
	public function shortcode_ai_text( $atts, $content = '' ) {
		$atts = shortcode_atts( array(
			'prompt'      => '',
			'provider'    => '',
			'model'       => '',
			'temperature' => '',
			'max_tokens'  => '',
			'cache'       => '1', // кешировать результат на 1 час по умолчанию
		), $atts, 'ai_text' );

		$prompt = trim( $atts['prompt'] ) ? trim( $atts['prompt'] ) : trim( $content );
		if ( '' === $prompt ) {
			return '';
		}

		$cache_key = 'aihub_text_' . md5( wp_json_encode( $atts ) . $prompt );
		if ( ! empty( $atts['cache'] ) ) {
			$cached = get_transient( $cache_key );
			if ( false !== $cached ) {
				return wp_kses_post( $cached );
			}
		}

		$provider = AI_Hub::instance()->get_active_provider( $atts['provider'] );
		if ( ! $provider ) {
			return '<!-- AI Hub: нет активного провайдера -->';
		}

		$settings  = AI_Hub::instance()->get_settings();
		$messages  = array(
			array( 'role' => 'system', 'content' => $settings['system_prompt'] ),
			array( 'role' => 'user',   'content' => $prompt ),
		);
		$args = array(
			'model'       => $atts['model'],
			'temperature' => '' !== $atts['temperature'] ? (float) $atts['temperature'] : null,
			'max_tokens'  => '' !== $atts['max_tokens'] ? (int) $atts['max_tokens'] : null,
		);

		$result = AI_Hub_API::chat( $provider, $messages, $args );
		if ( is_wp_error( $result ) ) {
			return '<!-- AI Hub error: ' . esc_html( $result->get_error_message() ) . ' -->';
		}

		$text = $result['content'];
		if ( ! empty( $atts['cache'] ) ) {
			set_transient( $cache_key, $text, HOUR_IN_SECONDS );
		}
		return wp_kses_post( $text );
	}

	/**
	 * [ai_chat provider="" model="" placeholder="Спросите что-нибудь..."]
	 * Рендерит чат-виджет с обращением к REST API.
	 */
	public function shortcode_ai_chat( $atts ) {
		$atts = shortcode_atts( array(
			'provider'   => '',
			'model'      => '',
			'placeholder'=> 'Спросите что-нибудь...',
			'title'      => 'AI Ассистент',
		), $atts, 'ai_chat' );

		wp_enqueue_style( 'ai-hub-front' );
		wp_enqueue_script( 'ai-hub-front' );

		$data = array(
			'provider'    => $atts['provider'],
			'model'       => $atts['model'],
			'placeholder' => $atts['placeholder'],
			'title'       => $atts['title'],
		);

		ob_start();
		?>
		<div class="aihub-chat" data-config="<?php echo esc_attr( wp_json_encode( $data ) ); ?>">
			<div class="aihub-chat__header"><?php echo esc_html( $atts['title'] ); ?></div>
			<div class="aihub-chat__messages" role="log" aria-live="polite"></div>
			<form class="aihub-chat__form" autocomplete="off">
				<textarea class="aihub-chat__input" rows="2" placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>"></textarea>
				<button type="submit" class="aihub-chat__send"><?php esc_html_e( 'Отправить', 'ai-hub' ); ?></button>
			</form>
			<div class="aihub-chat__error" hidden></div>
		</div>
		<?php
		return ob_get_clean();
	}
}
