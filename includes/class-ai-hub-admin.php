<?php
/**
 * Admin settings page: Settings → AI Hub.
 *
 * @package AI_Hub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AI_Hub_Admin {

	public static function instance() {
		static $inst = null;
		if ( null === $inst ) {
			$inst = new self();
		}
		return $inst;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_post' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_ai_hub_test_provider', array( $this, 'ajax_test' ) );
	}

	public function add_menu() {
		add_options_page(
			__( 'AI Hub', 'ai-hub' ),
			__( 'AI Hub', 'ai-hub' ),
			'manage_options',
			'ai-hub',
			array( $this, 'render_page' )
		);
	}

	public function enqueue( $hook ) {
		if ( 'settings_page_ai-hub' !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'ai-hub-admin',
			AI_HUB_URL . 'assets/css/admin.css',
			array(),
			AI_HUB_VERSION
		);
		wp_enqueue_script(
			'ai-hub-admin',
			AI_HUB_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			AI_HUB_VERSION,
			true
		);
		wp_localize_script( 'ai-hub-admin', 'AI_Hub_Admin', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'ai_hub_admin' ),
		) );
	}

	public function handle_post() {
		if ( ! isset( $_POST['ai_hub_action'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Недостаточно прав.' );
		}
		check_admin_referer( 'ai_hub_save' );

		$action = sanitize_key( $_POST['ai_hub_action'] );

		if ( 'save_settings' === $action ) {
			$settings = AI_Hub::instance()->get_settings();
			$settings['default_provider'] = isset( $_POST['default_provider'] ) ? sanitize_key( $_POST['default_provider'] ) : '';
			$settings['temperature']      = isset( $_POST['temperature'] ) ? floatval( $_POST['temperature'] ) : 0.7;
			$settings['max_tokens']       = isset( $_POST['max_tokens'] ) ? intval( $_POST['max_tokens'] ) : 2048;
			$settings['system_prompt']    = isset( $_POST['system_prompt'] ) ? wp_kses_post( wp_unslash( $_POST['system_prompt'] ) ) : '';
			$settings['allow_guest']      = isset( $_POST['allow_guest'] ) ? 1 : 0;
			AI_Hub::instance()->save_settings( $settings );
			add_settings_error( 'ai_hub', 'saved', __( 'Настройки сохранены.', 'ai-hub' ), 'updated' );
		}

		if ( 'save_providers' === $action ) {
			$providers = array();
			if ( isset( $_POST['providers'] ) && is_array( $_POST['providers'] ) ) {
				foreach ( $_POST['providers'] as $p ) {
					$p = wp_unslash( $p );
					$providers[] = array(
						'id'            => isset( $p['id'] ) ? sanitize_key( $p['id'] ) : '',
						'name'          => isset( $p['name'] ) ? sanitize_text_field( $p['name'] ) : '',
						'type'          => isset( $p['type'] ) ? sanitize_key( $p['type'] ) : 'openai',
						'base_url'      => isset( $p['base_url'] ) ? esc_url_raw( $p['base_url'] ) : '',
						'api_key'       => isset( $p['api_key'] ) ? trim( $p['api_key'] ) : '',
						'default_model' => isset( $p['default_model'] ) ? sanitize_text_field( $p['default_model'] ) : '',
						'models'        => isset( $p['models'] ) ? sanitize_textarea_field( $p['models'] ) : '',
						'enabled'       => isset( $p['enabled'] ) ? 1 : 0,
					);
				}
			}
			AI_Hub::instance()->save_providers( $providers );
			add_settings_error( 'ai_hub', 'saved', __( 'Провайдеры сохранены.', 'ai-hub' ), 'updated' );
		}

		if ( 'add_provider' === $action ) {
			$providers = AI_Hub::instance()->get_providers();
			$new = array(
				'id'            => 'provider_' . wp_generate_password( 6, false, false ),
				'name'          => 'Новый провайдер',
				'type'          => 'openai',
				'base_url'      => 'https://api.openai.com/v1',
				'api_key'       => '',
				'default_model' => '',
				'models'        => '',
				'enabled'       => 0,
			);
			$providers[] = new AI_Hub_Provider( $new );
			$arr = array();
			foreach ( $providers as $pr ) {
				$arr[] = $pr->to_array();
			}
			AI_Hub::instance()->save_providers( $arr );
			add_settings_error( 'ai_hub', 'added', __( 'Провайдер добавлен.', 'ai-hub' ), 'updated' );
		}

		if ( 'delete_provider' === $action && isset( $_POST['delete_id'] ) ) {
			$delete_id = sanitize_key( $_POST['delete_id'] );
			$providers = AI_Hub::instance()->get_providers();
			$arr = array();
			foreach ( $providers as $pr ) {
				if ( $pr->id !== $delete_id ) {
					$arr[] = $pr->to_array();
				}
			}
			AI_Hub::instance()->save_providers( $arr );
			add_settings_error( 'ai_hub', 'deleted', __( 'Провайдер удалён.', 'ai-hub' ), 'updated' );
		}

		// Сохраним сообщения об ошибках/успехе в transient, чтобы показать после редиректа.
		set_transient( 'ai_hub_admin_notices', get_settings_errors( 'ai_hub', false ), 30 );
		wp_safe_redirect( add_query_arg( 'page', 'ai-hub', admin_url( 'options-general.php' ) ) );
		exit;
	}

	public function ajax_test() {
		check_ajax_referer( 'ai_hub_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Недостаточно прав.' ), 403 );
		}
		$id = isset( $_POST['provider_id'] ) ? sanitize_key( $_POST['provider_id'] ) : '';
		$p  = AI_Hub::instance()->get_provider( $id );
		if ( ! $p ) {
			wp_send_json_error( array( 'message' => 'Провайдер не найден.' ), 404 );
		}
		$result = AI_Hub_API::test( $p );
		if ( ! empty( $result['ok'] ) ) {
			wp_send_json_success( $result );
		} else {
			wp_send_json_error( $result );
		}
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$providers = AI_Hub::instance()->get_providers();
		$settings  = AI_Hub::instance()->get_settings();
		$notices   = get_transient( 'ai_hub_admin_notices' );
		if ( ! empty( $notices ) ) {
			delete_transient( 'ai_hub_admin_notices' );
			foreach ( $notices as $n ) {
				echo '<div class="notice notice-' . esc_attr( $n['type'] ) . '"><p>' . esc_html( $n['message'] ) . '</p></div>';
			}
		}
		?>
		<div class="wrap ai-hub-admin">
			<h1><?php echo esc_html__( 'AI Hub — провайдеры', 'ai-hub' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Подключение нескольких AI-провайдеров (OpenAI, Mimo, DeepSeek, Z.ai, Mistral, Anthropic, Google Gemini, любой OpenAI-совместимый). Используйте шорткоды [ai_text] и [ai_chat] в постах/страницах.', 'ai-hub' ); ?></p>

			<!-- Providers list -->
			<h2><?php esc_html_e( 'Провайдеры', 'ai-hub' ); ?></h2>
			<form method="post" action="">
				<?php wp_nonce_field( 'ai_hub_save' ); ?>
				<input type="hidden" name="ai_hub_action" value="save_providers" />
				<table class="widefat striped ai-hub-providers-table">
					<thead>
						<tr>
							<th style="width:40px;">Вкл</th>
							<th>Название</th>
							<th>Тип</th>
							<th>Base URL</th>
							<th>API Key</th>
							<th>Модель по умолчанию</th>
							<th>Модели (по строкам)</th>
							<th style="width:120px;">Действия</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $providers as $i => $p ) : ?>
						<tr class="ai-hub-provider-row" data-id="<?php echo esc_attr( $p->id ); ?>">
							<td>
								<label class="screen-reader-text" for="prov_enabled_<?php echo esc_attr( $p->id ); ?>">Включить</label>
								<input type="checkbox" name="providers[<?php echo esc_attr( $i ); ?>][enabled]" id="prov_enabled_<?php echo esc_attr( $p->id ); ?>" value="1" <?php checked( $p->enabled, 1 ); ?> />
							</td>
							<td>
								<input type="text" name="providers[<?php echo esc_attr( $i ); ?>][name]" value="<?php echo esc_attr( $p->name ); ?>" class="regular-text" />
								<input type="hidden" name="providers[<?php echo esc_attr( $i ); ?>][id]" value="<?php echo esc_attr( $p->id ); ?>" />
							</td>
							<td>
								<select name="providers[<?php echo esc_attr( $i ); ?>][type]">
									<option value="openai" <?php selected( $p->type, 'openai' ); ?>>OpenAI-совместимый</option>
									<option value="anthropic" <?php selected( $p->type, 'anthropic' ); ?>>Anthropic</option>
									<option value="gemini" <?php selected( $p->type, 'gemini' ); ?>>Google Gemini</option>
								</select>
							</td>
							<td>
								<input type="url" name="providers[<?php echo esc_attr( $i ); ?>][base_url]" value="<?php echo esc_attr( $p->base_url ); ?>" class="regular-text" style="min-width:280px;" />
							</td>
							<td>
								<input type="password" name="providers[<?php echo esc_attr( $i ); ?>][api_key]" value="<?php echo esc_attr( $p->api_key ); ?>" class="regular-text" />
							</td>
							<td>
								<input type="text" name="providers[<?php echo esc_attr( $i ); ?>][default_model]" value="<?php echo esc_attr( $p->default_model ); ?>" />
							</td>
							<td>
								<textarea name="providers[<?php echo esc_attr( $i ); ?>][models]" rows="3" cols="20"><?php echo esc_textarea( $p->models ); ?></textarea>
							</td>
							<td>
								<button type="button" class="button button-secondary ai-hub-test-btn" data-id="<?php echo esc_attr( $p->id ); ?>"><?php esc_html_e( 'Тест', 'ai-hub' ); ?></button>
							</td>
						</tr>
						<tr class="ai-hub-test-result" data-id="<?php echo esc_attr( $p->id ); ?>" hidden>
							<td colspan="8"><div class="ai-hub-test-output"></div></td>
						</tr>
					<?php endforeach; ?>
					<?php if ( empty( $providers ) ) : ?>
						<tr><td colspan="8"><?php esc_html_e( 'Нет провайдеров. Добавьте ниже.', 'ai-hub' ); ?></td></tr>
					<?php endif; ?>
					</tbody>
				</table>
				<p>
					<?php submit_button( __( 'Сохранить провайдеров', 'ai-hub' ), 'primary', 'submit_providers', false ); ?>
				</p>
			</form>

			<form method="post" action="" style="display:inline;">
				<?php wp_nonce_field( 'ai_hub_save' ); ?>
				<input type="hidden" name="ai_hub_action" value="add_provider" />
				<?php submit_button( __( '+ Добавить провайдера', 'ai-hub' ), 'secondary', 'submit_add', false ); ?>
			</form>

			<?php foreach ( $providers as $p ) : ?>
				<form method="post" action="" style="display:inline; margin-left:8px;">
					<?php wp_nonce_field( 'ai_hub_save' ); ?>
					<input type="hidden" name="ai_hub_action" value="delete_provider" />
					<input type="hidden" name="delete_id" value="<?php echo esc_attr( $p->id ); ?>" />
					<?php submit_button( sprintf( __( 'Удалить: %s', 'ai-hub' ), $p->name ), 'delete small', 'submit_del_' . esc_attr( $p->id ), false, array( 'onclick' => 'return confirm("Удалить провайдера?");' ) ); ?>
				</form>
			<?php endforeach; ?>

			<hr style="margin:30px 0;" />

			<!-- Settings -->
			<h2><?php esc_html_e( 'Глобальные настройки', 'ai-hub' ); ?></h2>
			<form method="post" action="">
				<?php wp_nonce_field( 'ai_hub_save' ); ?>
				<input type="hidden" name="ai_hub_action" value="save_settings" />
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="default_provider"><?php esc_html_e( 'Провайдер по умолчанию', 'ai-hub' ); ?></label></th>
						<td>
							<select name="default_provider" id="default_provider">
								<option value=""><?php esc_html_e( '— первый включённый —', 'ai-hub' ); ?></option>
								<?php foreach ( $providers as $p ) : ?>
									<option value="<?php echo esc_attr( $p->id ); ?>" <?php selected( $settings['default_provider'], $p->id ); ?>><?php echo esc_html( $p->name ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="temperature"><?php esc_html_e( 'Temperature', 'ai-hub' ); ?></label></th>
						<td>
							<input type="number" step="0.1" min="0" max="2" name="temperature" id="temperature" value="<?php echo esc_attr( $settings['temperature'] ); ?>" />
							<p class="description"><?php esc_html_e( '0 — строго, 2 — креативно. По умолчанию 0.7.', 'ai-hub' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="max_tokens"><?php esc_html_e( 'Max tokens', 'ai-hub' ); ?></label></th>
						<td>
							<input type="number" step="1" min="1" name="max_tokens" id="max_tokens" value="<?php echo esc_attr( $settings['max_tokens'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="system_prompt"><?php esc_html_e( 'Системный промпт', 'ai-hub' ); ?></label></th>
						<td>
							<textarea name="system_prompt" id="system_prompt" rows="3" cols="60" class="large-text"><?php echo esc_textarea( $settings['system_prompt'] ); ?></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Доступ для гостей', 'ai-hub' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="allow_guest" value="1" <?php checked( $settings['allow_guest'], 1 ); ?> />
								<?php esc_html_e( 'Разрешить неавторизованным пользователям использовать [ai_chat] и REST API', 'ai-hub' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Внимание: может привести к расходу токенов на ваш счёт. По умолчанию выключено.', 'ai-hub' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Сохранить настройки', 'ai-hub' ) ); ?>
			</form>

			<hr style="margin:30px 0;" />

			<h2><?php esc_html_e( 'Использование', 'ai-hub' ); ?></h2>
			<h3>Шорткод [ai_text]</h3>
			<p><?php esc_html_e( 'Разовая генерация текста по промпту. Результат кешируется на 1 час.', 'ai-hub' ); ?></p>
			<pre>[ai_text prompt="Напиши SEO-описание для статьи про диабет" model="mimo-v2.5-pro" temperature="0.8"]</pre>
			<pre>[ai_text provider="deepseek"]Сгенерируй 5 заголовков для блога о здоровье[/ai_text]</pre>

			<h3>Шорткод [ai_chat]</h3>
			<p><?php esc_html_e( 'Чат-виджет с историей сообщений в текущей сессии.', 'ai-hub' ); ?></p>
			<pre>[ai_chat title="AI Ассистент" placeholder="Спросите что-нибудь..." provider="mimo" model="mimo-v2.5-pro"]</pre>

			<h3>REST API</h3>
			<p><?php esc_html_e( 'POST /wp-json/ai-hub/v1/chat', 'ai-hub' ); ?></p>
			<pre>{
  "provider": "mimo",
  "model": "mimo-v2.5-pro",
  "messages": [
    {"role": "user", "content": "Привет!"}
  ],
  "temperature": 0.7,
  "max_tokens": 1024
}</pre>
		</div>
		<?php
	}
}
