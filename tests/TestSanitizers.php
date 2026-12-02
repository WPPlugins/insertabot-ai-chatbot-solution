<?php
/**
 * Tests for admin settings sanitizers and option handling edge cases.
 *
 * @package Insertabot\Tests
 */

use PHPUnit\Framework\TestCase;

final class TestSanitizers extends TestCase {

    protected function setUp(): void {
        insertabot_test_reset();

        // Ensure the Insertabot_Admin_Settings class is available.
        if ( ! class_exists( 'Insertabot_Admin_Settings' ) ) {
            $this->markTestSkipped( 'Insertabot_Admin_Settings class not loaded.' );
        }
    }

    // ── sanitize_api_key ───────────────────────────────────────────────────

    public function test_sanitize_api_key_valid_new_key(): void {
        // Simulate POST with a valid key.
        $_POST = array();
        $key   = 'ib_sk_valid_sanitizer_test_key_12345678';

        // The sanitizer stores the key via Insertabot_Security, then returns ''.
        $result = Insertabot_Admin_Settings::sanitize_api_key( $key );

        $this->assertSame( '', $result, 'sanitize_api_key returns empty string (key stored separately).' );
        $this->assertSame( $key, Insertabot_Security::get_api_key(), 'Key should be stored via security class.' );
    }

    public function test_sanitize_api_key_invalid_format(): void {
        $_POST = array();
        $result = Insertabot_Admin_Settings::sanitize_api_key( 'not-a-valid-key' );
        $this->assertSame( '', $result );
        // No key should be stored.
        $this->assertSame( '', Insertabot_Security::get_api_key() );
    }

    public function test_sanitize_api_key_blank_with_existing_key_no_clear(): void {
        // Store a key first.
        Insertabot_Security::store_api_key( 'ib_sk_existing_key_for_nochange_test1234' );

        // Submit blank without clear checkbox — key should be preserved.
        $_POST = array();
        $result = Insertabot_Admin_Settings::sanitize_api_key( '' );

        $this->assertSame( '', $result );
        $this->assertNotEmpty( Insertabot_Security::get_api_key(), 'Existing key must be preserved.' );
    }

    public function test_sanitize_api_key_blank_with_clear_checkbox(): void {
        // Store a key first.
        Insertabot_Security::store_api_key( 'ib_sk_key_to_be_cleared_test_abcdefgh' );
        update_option( 'insertabot_customer_id', 'cust_TestCustomerId1234' );

        // Submit blank WITH clear checkbox.
        $_POST = array( 'insertabot_clear_key' => '1' );
        $result = Insertabot_Admin_Settings::sanitize_api_key( '' );

        $this->assertSame( '', $result );
        $this->assertSame( '', Insertabot_Security::get_api_key(), 'Key should be cleared.' );
        $this->assertSame( '', get_option( 'insertabot_customer_id', '' ), 'Customer ID should also be cleared.' );
    }

    public function test_sanitize_api_key_blank_no_existing_key(): void {
        $_POST = array();
        $result = Insertabot_Admin_Settings::sanitize_api_key( '' );
        $this->assertSame( '', $result );
    }

    public function test_sanitize_api_key_trims_whitespace(): void {
        $_POST = array();
        // The key with surrounding whitespace should be trimmed and validated.
        $result = Insertabot_Admin_Settings::sanitize_api_key( '  ib_sk_whitespace_trim_test_key_data12  ' );
        $this->assertSame( '', $result );
        $this->assertSame(
            'ib_sk_whitespace_trim_test_key_data12',
            Insertabot_Security::get_api_key(),
            'Whitespace-trimmed key should be stored.'
        );
    }

    // ── sanitize_enabled ───────────────────────────────────────────────────

    public function test_sanitize_enabled_with_key(): void {
        Insertabot_Security::store_api_key( 'ib_sk_enable_test_key_data_abcdefghij' );
        $result = Insertabot_Admin_Settings::sanitize_enabled( '1' );
        $this->assertTrue( $result );
    }

    public function test_sanitize_enabled_without_key(): void {
        insertabot_test_reset();
        $result = Insertabot_Admin_Settings::sanitize_enabled( '1' );
        $this->assertFalse( $result, 'Cannot enable without an API key.' );
    }

    public function test_sanitize_enabled_false(): void {
        Insertabot_Security::store_api_key( 'ib_sk_disable_test_key_abcdefghijklmnop' );
        $result = Insertabot_Admin_Settings::sanitize_enabled( '' );
        $this->assertFalse( $result );
    }

    // ── sanitize_api_base ──────────────────────────────────────────────────

    public function test_sanitize_api_base_valid_url(): void {
        $result = Insertabot_Admin_Settings::sanitize_api_base( 'https://api.example.com' );
        $this->assertSame( 'https://api.example.com', $result );
    }

    public function test_sanitize_api_base_empty_uses_default(): void {
        $result = Insertabot_Admin_Settings::sanitize_api_base( '' );
        $this->assertSame( INSERTABOT_API_URL, $result );
    }

    public function test_sanitize_api_base_invalid_url(): void {
        $result = Insertabot_Admin_Settings::sanitize_api_base( 'not-a-url' );
        $this->assertSame( INSERTABOT_API_URL, $result, 'Invalid URL should fall back to default.' );
    }

    public function test_sanitize_api_base_trailing_slash_handled(): void {
        // The sanitizer uses esc_url_raw which may or may not preserve trailing slash.
        $result = Insertabot_Admin_Settings::sanitize_api_base( 'https://api.example.com/' );
        $this->assertNotEmpty( $result );
        $this->assertStringStartsWith( 'https://', $result );
    }

    // ── resolve_customer_id ────────────────────────────────────────────────

    public function test_resolve_customer_id_success(): void {
        global $_insertabot_http_response;
        $_insertabot_http_response = array(
            'response' => array( 'code' => 200 ),
            'body'     => wp_json_encode( array( 'customer_id' => 'cust_ValidCustId1234' ) ),
        );

        // Use reflection to call the private method.
        $reflection = new ReflectionMethod( 'Insertabot_Admin_Settings', 'resolve_customer_id' );
        $reflection->setAccessible( true );

        $result = $reflection->invoke( null, 'ib_sk_test_resolve_customer_key_12', 'https://insertabot.io' );
        $this->assertSame( 'cust_ValidCustId1234', $result );
    }

    public function test_resolve_customer_id_invalid_pattern(): void {
        global $_insertabot_http_response;
        $_insertabot_http_response = array(
            'response' => array( 'code' => 200 ),
            'body'     => wp_json_encode( array( 'customer_id' => 'not-a-valid-cust-id' ) ),
        );

        $reflection = new ReflectionMethod( 'Insertabot_Admin_Settings', 'resolve_customer_id' );
        $reflection->setAccessible( true );

        $result = $reflection->invoke( null, 'ib_sk_test_resolve_customer_key_12', 'https://insertabot.io' );
        $this->assertNull( $result, 'Invalid customer_id pattern should return null.' );
    }

    public function test_resolve_customer_id_http_error(): void {
        global $_insertabot_http_response;
        $_insertabot_http_response = array(
            'response' => array( 'code' => 500 ),
            'body'     => 'Internal Server Error',
        );

        $reflection = new ReflectionMethod( 'Insertabot_Admin_Settings', 'resolve_customer_id' );
        $reflection->setAccessible( true );

        $result = $reflection->invoke( null, 'ib_sk_test_resolve_customer_key_12', 'https://insertabot.io' );
        $this->assertNull( $result );
    }
}
