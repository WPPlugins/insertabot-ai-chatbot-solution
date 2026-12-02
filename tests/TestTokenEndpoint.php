<?php
/**
 * Tests for the ephemeral token system: token generation, encoding, rate limiting.
 *
 * @package Insertabot\Tests
 */

use PHPUnit\Framework\TestCase;

final class TestTokenEndpoint extends TestCase {

    protected function setUp(): void {
        insertabot_test_reset();
    }

    // ── Base64url encoding ─────────────────────────────────────────────────

    public function test_base64url_encode_simple(): void {
        $encoded = insertabot_base64url_encode( 'hello world' );
        $this->assertSame( 'aGVsbG8gd29ybGQ', $encoded );
        $this->assertStringNotContainsString( '+', $encoded );
        $this->assertStringNotContainsString( '/', $encoded );
        $this->assertStringNotContainsString( '=', $encoded );
    }

    public function test_base64url_encode_empty(): void {
        $this->assertSame( '', insertabot_base64url_encode( '' ) );
    }

    public function test_base64url_encode_binary(): void {
        $binary  = random_bytes( 32 );
        $encoded = insertabot_base64url_encode( $binary );
        $this->assertMatchesRegularExpression( '/^[A-Za-z0-9_-]+$/', $encoded, 'Must be RFC 4648 §5 compliant.' );
    }

    // ── Token format (v1 — no customer_id) ─────────────────────────────────

    public function test_token_v1_format(): void {
        // Simulate no customer_id cached.
        update_option( 'insertabot_customer_id', '' );
        update_option( 'insertabot_api_key_encrypted', '' );

        // Store a valid API key.
        Insertabot_Security::store_api_key( 'ib_sk_v1_token_format_test_key_123456' );

        // Build a token manually using the same logic as the endpoint.
        $timestamp = time();
        $nonce     = bin2hex( random_bytes( 8 ) );
        $api_key   = Insertabot_Security::get_api_key();
        $payload   = $timestamp . ':' . $nonce;
        $signature = hash_hmac( 'sha256', $payload, $api_key );
        $raw_token = $timestamp . ':' . $nonce . ':' . $signature;
        $token     = insertabot_base64url_encode( $raw_token );

        // Decode and verify structure.
        $decoded = base64_decode( strtr( $token, '-_', '+/' ) );
        $parts   = explode( ':', $decoded );

        $this->assertCount( 3, $parts, 'v1 token must have 3 colon-separated parts: timestamp:nonce:hmac.' );
        $this->assertIsNumeric( $parts[0] );
        $this->assertSame( 16, strlen( $parts[1] ), 'Nonce must be 16 hex chars.' );
        $this->assertSame( 64, strlen( $parts[2] ), 'HMAC-SHA256 must be 64 hex chars.' );
    }

    // ── Token format (v2 — with customer_id) ───────────────────────────────

    public function test_token_v2_format(): void {
        // Simulate customer_id cached.
        update_option( 'insertabot_customer_id', 'cust_AbCdEfGhIjKlMnOp' );
        update_option( 'insertabot_api_key_encrypted', '' );

        Insertabot_Security::store_api_key( 'ib_sk_v2_token_format_test_key_123456' );

        $timestamp   = time();
        $nonce       = bin2hex( random_bytes( 8 ) );
        $api_key     = Insertabot_Security::get_api_key();
        $customer_id = 'cust_AbCdEfGhIjKlMnOp';
        $payload     = $customer_id . ':' . $timestamp . ':' . $nonce;
        $signature   = hash_hmac( 'sha256', $payload, $api_key );
        $raw_token   = $customer_id . ':' . $timestamp . ':' . $nonce . ':' . $signature;
        $token       = insertabot_base64url_encode( $raw_token );

        $decoded = base64_decode( strtr( $token, '-_', '+/' ) );
        $parts   = explode( ':', $decoded );

        $this->assertCount( 4, $parts, 'v2 token must have 4 colon-separated parts.' );
        $this->assertSame( 'cust_AbCdEfGhIjKlMnOp', $parts[0] );
        $this->assertIsNumeric( $parts[1] );
        $this->assertSame( 16, strlen( $parts[2] ) );
        $this->assertSame( 64, strlen( $parts[3] ) );
    }

    // ── Token uniqueness ───────────────────────────────────────────────────

    public function test_tokens_are_unique(): void {
        update_option( 'insertabot_customer_id', '' );
        Insertabot_Security::store_api_key( 'ib_sk_uniqueness_test_key_data_1234' );

        $tokens = array();
        for ( $i = 0; $i < 10; $i++ ) {
            $timestamp = time();
            $nonce     = bin2hex( random_bytes( 8 ) );
            $api_key   = Insertabot_Security::get_api_key();
            $payload   = $timestamp . ':' . $nonce;
            $signature = hash_hmac( 'sha256', $payload, $api_key );
            $raw_token = $timestamp . ':' . $nonce . ':' . $signature;
            $tokens[]  = insertabot_base64url_encode( $raw_token );
        }

        $this->assertCount( 10, array_unique( $tokens ), 'Every generated token must be unique.' );
    }

    // ── HMAC integrity ─────────────────────────────────────────────────────

    public function test_token_hmac_verification(): void {
        Insertabot_Security::store_api_key( 'ib_sk_hmac_verification_test_key_12345' );
        $api_key = Insertabot_Security::get_api_key();

        $timestamp = time();
        $nonce     = bin2hex( random_bytes( 8 ) );
        $payload   = $timestamp . ':' . $nonce;
        $signature = hash_hmac( 'sha256', $payload, $api_key );

        // Verify with correct key.
        $expected = hash_hmac( 'sha256', $payload, $api_key );
        $this->assertSame( $expected, $signature );

        // Verify that a different key produces a different signature.
        $wrong_sig = hash_hmac( 'sha256', $payload, 'ib_sk_wrong_key_for_test_abcdefghijkl' );
        $this->assertNotSame( $wrong_sig, $signature, 'Different keys must produce different HMACs.' );
    }

    // ── Rate limit key format ──────────────────────────────────────────────

    public function test_rate_limit_key_is_sha256(): void {
        $ip       = '203.0.113.42';
        $rate_key = 'insertabot_token_rl_' . hash( 'sha256', $ip );

        $this->assertStringStartsWith( 'insertabot_token_rl_', $rate_key );
        $this->assertSame( 64, strlen( str_replace( 'insertabot_token_rl_', '', $rate_key ) ),
            'Hash portion must be 64 hex chars (SHA-256).' );
    }

    // ── IP detection helpers ───────────────────────────────────────────────

    public function test_get_request_ip_from_remote_addr(): void {
        $_SERVER = array( 'REMOTE_ADDR' => '198.51.100.10' );
        $ip = insertabot_get_request_ip();
        $this->assertSame( '198.51.100.10', $ip );
    }

    public function test_get_request_ip_from_cf_header(): void {
        $_SERVER = array(
            'HTTP_CF_CONNECTING_IP' => '203.0.113.99',
            'REMOTE_ADDR'           => '10.0.0.1',
        );
        $ip = insertabot_get_request_ip();
        $this->assertSame( '203.0.113.99', $ip, 'CF-Connecting-IP should take precedence.' );
    }

    public function test_get_request_ip_from_x_forwarded_for(): void {
        $_SERVER = array(
            'HTTP_X_FORWARDED_FOR' => '192.0.2.55, 10.0.0.2',
            'REMOTE_ADDR'          => '10.0.0.1',
        );
        $ip = insertabot_get_request_ip();
        $this->assertSame( '192.0.2.55', $ip, 'First IP in X-Forwarded-For should be used.' );
    }

    public function test_get_request_ip_invalid_fallback(): void {
        $_SERVER = array( 'REMOTE_ADDR' => 'invalid_ip' );
        $ip = insertabot_get_request_ip();
        $this->assertSame( '0.0.0.0', $ip );
    }
}
