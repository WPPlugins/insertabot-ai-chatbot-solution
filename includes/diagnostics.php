<?php
/**
 * Insertabot Diagnostics
 *
 * Add ?insertabot_debug=1 to any page to see diagnostic info (admin only).
 * Restored in 1.0.10 — accidentally dropped from trunk in 1.0.9.
 *
 * @package Insertabot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_footer', 'insertabot_show_diagnostics' );

/**
 * Render a diagnostic panel in the footer when ?insertabot_debug=1 is present
 * and the current user has manage_options capability.
 */
function insertabot_show_diagnostics() {
    if ( ! isset( $_GET['insertabot_debug'] ) || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $api_key     = class_exists( 'Insertabot_Security' ) ? Insertabot_Security::get_api_key() : '';
    $customer_id = get_option( 'insertabot_customer_id', '' );
    $api_base    = get_option( 'insertabot_api_base', '' );
    $enabled     = (bool) get_option( 'insertabot_enabled', false );
    $has_sodium  = extension_loaded( 'sodium' ) && function_exists( 'sodium_crypto_secretbox' );

    ?>
    <div style="position:fixed;bottom:0;left:0;right:0;background:#1a1a2e;color:#e0e0e0;padding:20px;font-family:monospace;font-size:13px;z-index:999999;max-height:350px;overflow:auto;border-top:2px solid #667eea;box-shadow:0 -4px 20px rgba(0,0,0,0.5);">
        <h3 style="color:#667eea;margin:0 0 12px 0;font-size:16px;">
            <span style="margin-right:6px;">&#128269;</span> Insertabot Diagnostics
            <span style="float:right;font-size:11px;opacity:0.6;">v<?php echo esc_html( defined( 'INSERTABOT_VERSION' ) ? INSERTABOT_VERSION : '?' ); ?></span>
        </h3>
        <table style="color:#e0e0e0;width:100%;border-collapse:collapse;">
            <tr style="border-bottom:1px solid rgba(255,255,255,0.08);">
                <td style="padding:4px 8px;"><strong>Enabled:</strong></td>
                <td style="padding:4px 8px;"><?php echo $enabled ? '&#x2705; Yes' : '&#x274C; No'; ?></td>
            </tr>
            <tr style="border-bottom:1px solid rgba(255,255,255,0.08);">
                <td style="padding:4px 8px;"><strong>API Key:</strong></td>
                <td style="padding:4px 8px;"><?php echo ! empty( $api_key ) ? '&#x2705; Set (' . esc_html( substr( $api_key, 0, 12 ) ) . '...)' : '&#x274C; Not set'; ?></td>
            </tr>
            <tr style="border-bottom:1px solid rgba(255,255,255,0.08);">
                <td style="padding:4px 8px;"><strong>Customer ID:</strong></td>
                <td style="padding:4px 8px;"><?php echo ! empty( $customer_id ) ? '&#x2705; ' . esc_html( $customer_id ) : '&#x26A0;&#xFE0F; Not cached (will use slower v1 tokens)'; ?></td>
            </tr>
            <tr style="border-bottom:1px solid rgba(255,255,255,0.08);">
                <td style="padding:4px 8px;"><strong>API Base:</strong></td>
                <td style="padding:4px 8px;"><?php echo esc_html( $api_base ?: '(default)' ); ?></td>
            </tr>
            <tr style="border-bottom:1px solid rgba(255,255,255,0.08);">
                <td style="padding:4px 8px;"><strong>Token Endpoint:</strong></td>
                <td style="padding:4px 8px;"><?php echo esc_url( rest_url( 'insertabot/v1/widget-token' ) ); ?></td>
            </tr>
            <tr style="border-bottom:1px solid rgba(255,255,255,0.08);">
                <td style="padding:4px 8px;"><strong>Security Class:</strong></td>
                <td style="padding:4px 8px;"><?php echo class_exists( 'Insertabot_Security' ) ? '&#x2705; Loaded' : '&#x274C; Missing'; ?></td>
            </tr>
            <tr style="border-bottom:1px solid rgba(255,255,255,0.08);">
                <td style="padding:4px 8px;"><strong>Sodium Available:</strong></td>
                <td style="padding:4px 8px;"><?php echo $has_sodium ? '&#x2705; Yes (modern encryption)' : '&#x26A0;&#xFE0F; No (legacy AES-256-CBC fallback)'; ?></td>
            </tr>
            <tr>
                <td style="padding:4px 8px;"><strong>Token Format:</strong></td>
                <td style="padding:4px 8px;"><?php echo ! empty( $customer_id ) ? 'v2 (O(1) lookup)' : 'v1 (O(N) scan fallback)'; ?></td>
            </tr>
        </table>
        <p style="margin:12px 0 0 0;font-size:10px;opacity:0.5;">Check browser console for widget loading errors. Remove <code>?insertabot_debug=1</code> to hide this panel.</p>
    </div>
    <?php
}
