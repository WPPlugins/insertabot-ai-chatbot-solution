<?php
/**
 * Insertabot Uninstall Handler
 *
 * Cleans up all plugin options and stored data when the plugin is uninstalled.
 *
 * @package Insertabot
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    wp_die( 'Uninstall not called from WordPress.' );
}

// Remove plugin options and sensitive stored data
delete_option( 'insertabot_enabled' );
delete_option( 'insertabot_api_key' );
delete_option( 'insertabot_api_base' );
delete_option( 'insertabot_api_key_encrypted' );
delete_option( 'insertabot_encryption_key' );
delete_option( 'insertabot_customer_id' );
delete_option( 'insertabot_security_logs' );
