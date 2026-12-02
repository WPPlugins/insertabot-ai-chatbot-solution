<?php
/**
 * Insertabot WP-CLI Commands
 *
 * @package Insertabot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

/**
 * Insertabot CLI commands for managing the chatbot from the command line.
 *
 * ## EXAMPLES
 *
 *     # Check plugin status
 *     $ wp insertabot status
 *
 *     # Enable the chatbot
 *     $ wp insertabot enable
 *
 *     # Disable the chatbot
 *     $ wp insertabot disable
 *
 *     # Rotate the encryption key
 *     $ wp insertabot rekey
 *
 *     # Flush cached customer ID
 *     $ wp insertabot flush-customer-id
 *
 *     # View recent security logs
 *     $ wp insertabot logs
 *
 *     # Clear security logs
 *     $ wp insertabot clear-logs
 */
class Insertabot_CLI_Command {

    /**
     * Show the current plugin status.
     *
     * ## EXAMPLES
     *
     *     wp insertabot status
     *
     * @subcommand status
     */
    public function status( $args, $assoc_args ) {
        $enabled     = (bool) get_option( 'insertabot_enabled', false );
        $api_base    = (string) get_option( 'insertabot_api_base', INSERTABOT_API_URL );
        $customer_id = (string) get_option( 'insertabot_customer_id', '' );
        $has_key     = class_exists( 'Insertabot_Security' ) && Insertabot_Security::get_api_key() !== '';
        $has_sodium  = extension_loaded( 'sodium' ) && function_exists( 'sodium_crypto_secretbox' );
        $token_fmt   = ! empty( $customer_id ) ? 'v2 (O(1))' : 'v1 (O(N) fallback)';
        $log_count   = count( (array) get_option( 'insertabot_security_logs', array() ) );

        WP_CLI::line( '' );
        WP_CLI::line( '  Insertabot v' . INSERTABOT_VERSION );
        WP_CLI::line( '  ─────────────────────────────' );
        WP_CLI::line( sprintf( '  Chatbot:      %s', $enabled ? '%GEnabled%n' : '%YDisabled%n' ) );
        WP_CLI::line( sprintf( '  API Key:      %s', $has_key ? '%GConfigured%n' : '%RNot set%n' ) );
        WP_CLI::line( sprintf( '  API Base:     %s', $api_base ) );
        WP_CLI::line( sprintf( '  Customer ID:  %s', $customer_id ?: '(not cached)' ) );
        WP_CLI::line( sprintf( '  Token Format: %s', $token_fmt ) );
        WP_CLI::line( sprintf( '  Encryption:   %s', $has_sodium ? '%GSodium (XSalsa20-Poly1305)%n' : '%YAES-256-CBC (legacy)%n' ) );
        WP_CLI::line( sprintf( '  Security Logs:%d entries', $log_count ) );
        WP_CLI::line( '' );
    }

    /**
     * Enable the chatbot.
     *
     * ## EXAMPLES
     *
     *     wp insertabot enable
     *
     * @subcommand enable
     */
    public function enable( $args, $assoc_args ) {
        if ( ! class_exists( 'Insertabot_Security' ) || Insertabot_Security::get_api_key() === '' ) {
            WP_CLI::error( 'Cannot enable: no API key configured. Set one via Settings → Insertabot in the admin.' );
        }

        update_option( 'insertabot_enabled', true );
        WP_CLI::success( 'Chatbot enabled.' );
    }

    /**
     * Disable the chatbot.
     *
     * ## EXAMPLES
     *
     *     wp insertabot disable
     *
     * @subcommand disable
     */
    public function disable( $args, $assoc_args ) {
        update_option( 'insertabot_enabled', false );
        WP_CLI::success( 'Chatbot disabled.' );
    }

    /**
     * Rotate the encryption key used to protect the stored API key.
     *
     * Decrypts the API key with the old key, generates a new key,
     * and re-encrypts. Safe to run at any time.
     *
     * ## EXAMPLES
     *
     *     wp insertabot rekey
     *
     * @subcommand rekey
     */
    public function rekey( $args, $assoc_args ) {
        if ( ! class_exists( 'Insertabot_Security' ) ) {
            WP_CLI::error( 'Security class not available.' );
        }

        $result = Insertabot_Security::rekey();

        if ( $result ) {
            WP_CLI::success( 'Encryption key rotated successfully.' );
        } else {
            WP_CLI::error( 'Key rotation failed. The original key has been preserved.' );
        }
    }

    /**
     * Flush the cached customer ID so the next token request uses v1 fallback.
     *
     * The customer ID is re-resolved on the next API key save.
     *
     * ## EXAMPLES
     *
     *     wp insertabot flush-customer-id
     *
     * @subcommand flush-customer-id
     */
    public function flush_customer_id( $args, $assoc_args ) {
        delete_option( 'insertabot_customer_id' );
        WP_CLI::success( 'Customer ID cache flushed. It will be re-resolved on the next API key save.' );
    }

    /**
     * Display recent security log entries.
     *
     * ## OPTIONS
     *
     * [--count=<n>]
     * : Number of entries to show. Default: 10.
     *
     * ## EXAMPLES
     *
     *     wp insertabot logs
     *     wp insertabot logs --count=25
     *
     * @subcommand logs
     */
    public function logs( $args, $assoc_args ) {
        $count = isset( $assoc_args['count'] ) ? max( 1, (int) $assoc_args['count'] ) : 10;
        $logs  = (array) get_option( 'insertabot_security_logs', array() );

        if ( empty( $logs ) ) {
            WP_CLI::line( 'No security log entries.' );
            return;
        }

        // Show most recent first.
        $logs  = array_reverse( $logs );
        $logs  = array_slice( $logs, 0, $count );

        WP_CLI::line( '' );
        foreach ( $logs as $entry ) {
            $time    = $entry['timestamp'] ?? '?';
            $event   = $entry['event'] ?? 'unknown';
            $ip      = $entry['ip'] ?? '0.0.0.0';
            $user_id = $entry['user_id'] ?? 0;

            WP_CLI::line( sprintf(
                '  %s  %-30s  user=%d  ip=%s',
                $time,
                $event,
                $user_id,
                $ip
            ) );
        }
        WP_CLI::line( '' );
    }

    /**
     * Clear all security log entries.
     *
     * ## EXAMPLES
     *
     *     wp insertabot clear-logs
     *
     * @subcommand clear-logs
     */
    public function clear_logs( $args, $assoc_args ) {
        delete_option( 'insertabot_security_logs' );
        WP_CLI::success( 'Security logs cleared.' );
    }
}

WP_CLI::add_command( 'insertabot', 'Insertabot_CLI_Command' );
