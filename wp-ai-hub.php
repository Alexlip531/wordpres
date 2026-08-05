<?php
/**
 * Plugin Name:       AI Hub for WordPress
 * Plugin URI:        https://github.com/Alexlip531/wordpres
 * Description:        Универсальный мост к нескольким AI-провайдерам (OpenAI, Mimo, DeepSeek, Z.ai, Mistral, любой OpenAI-совместимый). Шорткоды [ai_text] и [ai_chat], REST API, дашборд-виджет.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Alexlip531
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ai-hub
 * Domain Path:       /languages
 *
 * @package AI_Hub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

define( 'AI_HUB_VERSION', '1.0.0' );
define( 'AI_HUB_FILE', __FILE__ );
define( 'AI_HUB_DIR', plugin_dir_path( __FILE__ ) );
define( 'AI_HUB_URL', plugin_dir_url( __FILE__ ) );
define( 'AI_HUB_OPTION_KEY', 'ai_hub_providers' );
define( 'AI_HUB_SETTINGS_KEY', 'ai_hub_settings' );

require_once AI_HUB_DIR . 'includes/class-ai-hub.php';
require_once AI_HUB_DIR . 'includes/class-ai-hub-provider.php';
require_once AI_HUB_DIR . 'includes/class-ai-hub-api.php';
require_once AI_HUB_DIR . 'includes/class-ai-hub-shortcodes.php';
require_once AI_HUB_DIR . 'includes/class-ai-hub-rest.php';
require_once AI_HUB_DIR . 'includes/class-ai-hub-admin.php';

/**
 * Activation hook: предустановленные провайдеры из скриншота пользователя.
 */
function ai_hub_activate() {
	if ( false === get_option( AI_HUB_OPTION_KEY ) ) {
		$presets = array(
			array(
				'id'           => 'mimo',
				'name'         => 'Mimo (XiaoMi)',
				'type'         => 'openai',
				'base_url'     => 'https://token-plan-sgp.xiaomimimo.com/v1',
				'api_key'      => 'tp-sa4yti4vrzf2s82qb0o10mgjk6uq3fwyj9lzfpucp84t7mnq',
				'default_model'=> 'mimo-v2.5-pro',
				'models'       => "mimo-v2.5\nmimo-v2.5-pro\nmimo-v2.5-asr\nmimo-v2.5-tts\nmimo-v2.5-tts-voiceclone\nmimo-v2.5-tts-voicedesign",
				'enabled'      => 1,
			),
			array(
				'id'           => 'openai',
				'name'         => 'OpenAI',
				'type'         => 'openai',
				'base_url'     => 'https://api.openai.com/v1',
				'api_key'      => '',
				'default_model'=> 'gpt-4o-mini',
				'models'       => "gpt-4o\ngpt-4o-mini\ngpt-4-turbo\ngpt-3.5-turbo",
				'enabled'      => 0,
			),
			array(
				'id'           => 'deepseek',
				'name'         => 'DeepSeek',
				'type'         => 'openai',
				'base_url'     => 'https://api.deepseek.com/v1',
				'api_key'      => '',
				'default_model'=> 'deepseek-chat',
				'models'       => "deepseek-chat\ndeepseek-reasoner",
				'enabled'      => 0,
			),
			array(
				'id'           => 'zai',
				'name'         => 'Z.ai (GLM)',
				'type'         => 'openai',
				'base_url'     => 'https://api.z.ai/api/paas/v4',
				'api_key'      => '',
				'default_model'=> 'glm-4-flash',
				'models'       => "glm-4-plus\nglm-4-flash\nglm-4-air",
				'enabled'      => 0,
			),
			array(
				'id'           => 'mistral',
				'name'         => 'Mistral',
				'type'         => 'openai',
				'base_url'     => 'https://api.mistral.ai/v1',
				'api_key'      => '',
				'default_model'=> 'mistral-small-latest',
				'models'       => "mistral-large-latest\nmistral-small-latest\nmistral-tiny",
				'enabled'      => 0,
			),
		);
		update_option( AI_HUB_OPTION_KEY, $presets );
	}

	if ( false === get_option( AI_HUB_SETTINGS_KEY ) ) {
		update_option( AI_HUB_SETTINGS_KEY, array(
			'default_provider' => 'mimo',
			'temperature'      => 0.7,
			'max_tokens'       => 2048,
			'system_prompt'    => 'Ты полезный ассистент.',
			'allow_guest'      => 0,
		) );
	}
}
register_activation_hook( __FILE__, 'ai_hub_activate' );

/**
 * Запуск плагина.
 */
function ai_hub_init() {
	load_plugin_textdomain( 'ai-hub', false, dirname( plugin_basename( AI_HUB_FILE ) ) . '/languages' );
	AI_Hub::instance();
}
add_action( 'plugins_loaded', 'ai_hub_init' );
