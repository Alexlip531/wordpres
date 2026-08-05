<?php
/**
 * Uninstall: удаляем опции плагина при удалении.
 *
 * @package AI_Hub
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'ai_hub_providers' );
delete_option( 'ai_hub_settings' );

// Также удалим transient-ы кеша шорткода ai_text.
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_aihub\_text\_%'" );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_timeout\_aihub\_text\_%'" );
