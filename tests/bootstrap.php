<?php
/**
 * PHPUnit bootstrap for Insertabot tests.
 *
 * Mocks WordPress core functions so tests can run without a WP installation.
 *
 * @package Insertabot\Tests
 */

// Prevent direct access in WordPress context — only relevant when bootstrapped
// inside WP-CLI test scaffold, which this file does not require.

// ---------------------------------------------------------------------------
// 1. Define ABSPATH before anything is loaded
// ---------------------------------------------------------------------------
// Every plugin file bails out (some with exit) when ABSPATH is undefined, so
// this has to come first. Previously the includes were loaded before ABSPATH
// and before the mocks below existed, which ended the PHP process silently
// and PHPUnit reported success without running a single test.
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', true );
}

// ---------------------------------------------------------------------------
// 2. Mock WordPress functions used by the plugin
// ---------------------------------------------------------------------------

if ( ! function_exists( 'get_option' ) ) {
    /**
     * In-memory option store for tests.
     *
     * @var array<string, mixed>
     */
    $_insertabot_test_options = array();

    function get_option( $key, $default = false ) {
        global $_insertabot_test_options;
        return $_insertabot_test_options[ $key ] ?? $default;
    }

    function update_option( $key, $value, $autoload = null ) {
        global $_insertabot_test_options;
        $_insertabot_test_options[ $key ] = $value;
        return true;
    }

    function delete_option( $key ) {
        global $_insertabot_test_options;
        unset( $_insertabot_test_options[ $key ] );
        return true;
    }

    function add_option( $key, $value ) {
        global $_insertabot_test_options;
        if ( ! isset( $_insertabot_test_options[ $key ] ) ) {
            $_insertabot_test_options[ $key ] = $value;
        }
        return true;
    }
}

if ( ! function_exists( 'wp_generate_password' ) ) {
    function wp_generate_password( $length = 64, $special = true, $extra = true ) {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()';
        $pass  = '';
        for ( $i = 0; $i < $length; $i++ ) {
            $pass .= $chars[ random_int( 0, strlen( $chars ) - 1 ) ];
        }
        return $pass;
    }
}

if ( ! function_exists( 'wp_json_encode' ) ) {
    function wp_json_encode( $data, $options = 0, $depth = 512 ) {
        return json_encode( $data, $options, $depth );
    }
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
    function sanitize_text_field( $value ) {
        return trim( strip_tags( (string) $value ) );
    }
}

if ( ! function_exists( 'sanitize_textarea_field' ) ) {
    function sanitize_textarea_field( $value ) {
        return sanitize_text_field( $value );
    }
}

if ( ! function_exists( 'esc_url_raw' ) ) {
    function esc_url_raw( $url ) {
        return filter_var( $url, FILTER_VALIDATE_URL ) ? $url : '';
    }
}

if ( ! function_exists( 'esc_url' ) ) {
    function esc_url( $url ) {
        return esc_url_raw( $url );
    }
}

if ( ! function_exists( 'esc_html' ) ) {
    function esc_html( $text ) {
        return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
    }
}

if ( ! function_exists( 'esc_html__' ) ) {
    function esc_html__( $text, $domain = '' ) {
        return esc_html( $text );
    }
}

if ( ! function_exists( 'esc_attr' ) ) {
    function esc_attr( $text ) {
        return esc_html( $text );
    }
}

if ( ! function_exists( '__' ) ) {
    function __( $text, $domain = '' ) {
        return $text;
    }
}

if ( ! function_exists( '_n' ) ) {
    function _n( $single, $plural, $number, $domain = '' ) {
        return $number === 1 ? $single : $plural;
    }
}

if ( ! function_exists( 'wp_verify_nonce' ) ) {
    function wp_verify_nonce( $nonce, $action = -1 ) {
        return $nonce === 'valid_test_nonce';
    }
}

if ( ! function_exists( 'wp_create_nonce' ) ) {
    function wp_create_nonce( $action = -1 ) {
        return 'valid_test_nonce';
    }
}

if ( ! function_exists( 'current_user_can' ) ) {
    function current_user_can( $capability ) {
        return true; // Tests run with full permissions by default.
    }
}

if ( ! function_exists( 'get_current_user_id' ) ) {
    function get_current_user_id() {
        return 1;
    }
}

if ( ! function_exists( 'current_time' ) ) {
    function current_time( $type = 'mysql' ) {
        return $type === 'mysql' ? date( 'Y-m-d H:i:s' ) : time();
    }
}

if ( ! function_exists( 'apply_filters' ) ) {
    function apply_filters( $hook, $value, ...$args ) {
        return $value; // No-op filter — tests can override via filter array if needed.
    }
}

if ( ! function_exists( 'wp_die' ) ) {
    function wp_die( $message = '' ) {
        throw new RuntimeException( 'wp_die called: ' . ( is_string( $message ) ? $message : print_r( $message, true ) ) );
    }
}

if ( ! function_exists( 'add_action' ) ) {
    function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
        // No-op for tests.
    }
}

if ( ! function_exists( 'add_filter' ) ) {
    function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
        // No-op for tests.
    }
}

if ( ! function_exists( 'plugin_basename' ) ) {
    function plugin_basename( $file ) {
        return 'insertabot-ai-chatbot-solution/insertabot-ai-chatbot-solution.php';
    }
}

if ( ! function_exists( 'plugin_dir_path' ) ) {
    function plugin_dir_path( $file ) {
        return dirname( $file ) . '/';
    }
}

if ( ! function_exists( 'plugin_dir_url' ) ) {
    function plugin_dir_url( $file ) {
        return 'https://example.com/wp-content/plugins/insertabot-ai-chatbot-solution/';
    }
}

if ( ! function_exists( 'rest_url' ) ) {
    function rest_url( $path = '' ) {
        return 'https://example.com/wp-json/' . ltrim( $path, '/' );
    }
}

if ( ! function_exists( 'admin_url' ) ) {
    function admin_url( $path = '' ) {
        return 'https://example.com/wp-admin/' . ltrim( $path, '/' );
    }
}

if ( ! function_exists( 'wp_unslash' ) ) {
    function wp_unslash( $value ) {
        if ( is_array( $value ) ) {
            return array_map( 'wp_unslash', $value );
        }
        return is_string( $value ) ? stripslashes( $value ) : $value;
    }
}

if ( ! function_exists( 'get_transient' ) ) {
    /**
     * @var array<string, mixed>
     */
    $_insertabot_test_transients = array();

    function get_transient( $key ) {
        global $_insertabot_test_transients;
        return $_insertabot_test_transients[ $key ] ?? false;
    }

    function set_transient( $key, $value, $expiration = 0 ) {
        global $_insertabot_test_transients;
        $_insertabot_test_transients[ $key ] = $value;
        return true;
    }

    function delete_transient( $key ) {
        global $_insertabot_test_transients;
        unset( $_insertabot_test_transients[ $key ] );
        return true;
    }
}

if ( ! function_exists( 'trailingslashit' ) ) {
    function trailingslashit( $string ) {
        return rtrim( $string, '/\\' ) . '/';
    }
}

if ( ! function_exists( 'wp_remote_post' ) ) {
    function wp_remote_post( $url, $args = array() ) {
        // Mock HTTP — tests can hook into this via a test helper.
        global $_insertabot_http_response;
        return $_insertabot_http_response ?? array(
            'response' => array( 'code' => 200 ),
            'body'     => '{}',
        );
    }
}

if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
    function wp_remote_retrieve_response_code( $response ) {
        return isset( $response['response']['code'] ) ? (int) $response['response']['code'] : 0;
    }
}

if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
    function wp_remote_retrieve_body( $response ) {
        return $response['body'] ?? '';
    }
}

if ( ! function_exists( 'is_wp_error' ) ) {
    function is_wp_error( $thing ) {
        return $thing instanceof WP_Error;
    }
}

if ( ! class_exists( 'WP_Error' ) ) {
    class WP_Error {
        /** @var string */
        public $code;
        /** @var string */
        public $message;
        /** @var array */
        public $data;

        public function __construct( $code = '', $message = '', $data = array() ) {
            $this->code    = $code;
            $this->message = $message;
            $this->data    = $data;
        }
    }
}

if ( ! function_exists( 'add_settings_error' ) ) {
    function add_settings_error( $setting, $code, $message, $type = 'error' ) {
        // No-op for tests — tests inspect return values directly.
    }
}

if ( ! function_exists( 'register_activation_hook' ) ) {
    function register_activation_hook( $file, $callback ) {
        // No-op.
    }
}

if ( ! function_exists( 'register_deactivation_hook' ) ) {
    function register_deactivation_hook( $file, $callback ) {
        // No-op.
    }
}

if ( ! function_exists( 'wp_enqueue_script' ) ) {
    function wp_enqueue_script( $handle, $src = '', $deps = array(), $ver = false, $in_footer = false ) {
        global $_insertabot_test_enqueued;
        $_insertabot_test_enqueued[] = $handle;
    }
}

if ( ! function_exists( 'wp_enqueue_style' ) ) {
    function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false, $media = 'all' ) {
        // No-op.
    }
}

if ( ! function_exists( 'wp_localize_script' ) ) {
    function wp_localize_script( $handle, $name, $data ) {
        // No-op.
    }
}

if ( ! function_exists( 'add_shortcode' ) ) {
    function add_shortcode( $tag, $callback ) {
        // No-op.
    }
}

if ( ! function_exists( 'do_action' ) ) {
    function do_action( $hook, ...$args ) {
        // No-op.
    }
}

if ( ! function_exists( 'register_rest_route' ) ) {
    function register_rest_route( $namespace, $route, $args = array() ) {
        // No-op.
    }
}

if ( ! function_exists( 'rest_ensure_response' ) ) {
    function rest_ensure_response( $data ) {
        return $data;
    }
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
    class WP_REST_Request {
        // Stub.
    }
}

if ( ! class_exists( 'WP_REST_Response' ) ) {
    class WP_REST_Response {
        // Stub.
    }
}

// -- Request context (conditional tags) and asset recording ------------------
//
// Tests describe the current front-end request by writing to
// $_insertabot_test_request, e.g. array( 'is_singular' => true, 'post_type' => 'page' ).

$_insertabot_test_request  = array();
$_insertabot_test_enqueued = array();

/**
 * Read one value describing the simulated front-end request.
 *
 * @param string $key     Request property.
 * @param mixed  $default Value when the test did not set it.
 * @return mixed
 */
function insertabot_test_request_value( $key, $default = false ) {
    global $_insertabot_test_request;
    return array_key_exists( $key, (array) $_insertabot_test_request ) ? $_insertabot_test_request[ $key ] : $default;
}

if ( ! function_exists( 'is_user_logged_in' ) ) {
    function is_user_logged_in() {
        return (bool) insertabot_test_request_value( 'logged_in' );
    }
}

if ( ! function_exists( 'is_front_page' ) ) {
    function is_front_page() {
        return (bool) insertabot_test_request_value( 'is_front_page' );
    }
}

if ( ! function_exists( 'is_home' ) ) {
    function is_home() {
        return (bool) insertabot_test_request_value( 'is_home' );
    }
}

if ( ! function_exists( 'is_singular' ) ) {
    function is_singular( $post_types = '' ) {
        return (bool) insertabot_test_request_value( 'is_singular' );
    }
}

if ( ! function_exists( 'get_queried_object_id' ) ) {
    function get_queried_object_id() {
        return (int) insertabot_test_request_value( 'object_id', 0 );
    }
}

if ( ! function_exists( 'get_post_type' ) ) {
    function get_post_type( $post = null ) {
        return insertabot_test_request_value( 'post_type', false );
    }
}

if ( ! function_exists( 'shortcode_atts' ) ) {
    function shortcode_atts( $pairs, $atts, $shortcode = '' ) {
        $atts = (array) $atts;
        $out  = array();
        foreach ( $pairs as $name => $default ) {
            $out[ $name ] = array_key_exists( $name, $atts ) ? $atts[ $name ] : $default;
        }
        return $out;
    }
}

if ( ! function_exists( 'absint' ) ) {
    function absint( $value ) {
        return abs( (int) $value );
    }
}

if ( ! function_exists( 'esc_attr__' ) ) {
    function esc_attr__( $text, $domain = '' ) {
        return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
    }
}

// ---------------------------------------------------------------------------
// 3. Load the plugin (includes/ classmap, then the main file)
// ---------------------------------------------------------------------------
$plugin_dir = dirname( __DIR__ );
$classmap   = $plugin_dir . '/includes/';

$files = glob( $classmap . '*.php' );
if ( $files ) {
    foreach ( $files as $file ) {
        require_once $file;
    }
}

// Also load the main plugin file (defines constants and the main class)
$main_file = $plugin_dir . '/insertabot-ai-chatbot-solution.php';
if ( file_exists( $main_file ) ) {
    require_once $main_file;
}

// ---------------------------------------------------------------------------
// 4. Helper: reset test state between tests
// ---------------------------------------------------------------------------

/**
 * Reset all test option, transient, request-context and enqueue stores.
 */
function insertabot_test_reset() {
    global $_insertabot_test_options, $_insertabot_test_transients, $_insertabot_http_response;
    global $_insertabot_test_request, $_insertabot_test_enqueued;
    $_insertabot_test_options    = array();
    $_insertabot_test_transients = array();
    $_insertabot_http_response   = null;
    $_insertabot_test_request    = array();
    $_insertabot_test_enqueued   = array();

    // Re-seed the encryption key so tests don't collide.
    $_insertabot_test_options['insertabot_encryption_key'] = wp_generate_password( 64, true, true );
}
