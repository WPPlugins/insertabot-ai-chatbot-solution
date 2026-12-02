<?php
/**
 * Tests for Insertabot_Security: encryption, decryption, key storage, validation.
 *
 * @package Insertabot\Tests
 */

use PHPUnit\Framework\TestCase;

final class TestSecurity extends TestCase {

    protected function setUp(): void {
        insertabot_test_reset();
    }

    // ── Encryption / Decryption round-trip ─────────────────────────────────

    public function test_encrypt_decrypt_roundtrip_simple_string(): void {
        $plaintext = 'ib_sk_abcdefghijklmnopqrstuvwxyz123456';
        $encrypted = Insertabot_Security::encrypt( $plaintext );

        $this->assertNotFalse( $encrypted, 'Encryption should succeed.' );
        $this->assertNotSame( $plaintext, $encrypted, 'Encrypted value must differ from plaintext.' );

        $decrypted = Insertabot_Security::decrypt( $encrypted );
        $this->assertSame( $plaintext, $decrypted, 'Round-trip should preserve original value.' );
    }

    public function test_encrypt_decrypt_empty_string(): void {
        $result = Insertabot_Security::encrypt( '' );
        $this->assertSame( '', $result, 'Encrypting empty string returns empty string.' );

        $result = Insertabot_Security::decrypt( '' );
        $this->assertSame( '', $result, 'Decrypting empty string returns empty string.' );
    }

    public function test_encrypt_decrypt_special_characters(): void {
        $plaintext = 'ib_sk_test_<>&"\'`' . "\x00\x01\x02" . 'unicode_✓🚀';
        $encrypted = Insertabot_Security::encrypt( $plaintext );

        $this->assertNotFalse( $encrypted );
        $decrypted = Insertabot_Security::decrypt( $encrypted );
        $this->assertSame( $plaintext, $decrypted );
    }

    public function test_encrypt_decrypt_long_string(): void {
        $plaintext = 'ib_sk_' . str_repeat( 'ABCDEFGHIJabcdefghij0123456789', 100 );
        $encrypted = Insertabot_Security::encrypt( $plaintext );

        $this->assertNotFalse( $encrypted );
        $decrypted = Insertabot_Security::decrypt( $encrypted );
        $this->assertSame( $plaintext, $decrypted );
    }

    public function test_encryption_is_nondeterministic(): void {
        $plaintext = 'ib_sk_test_nondeterministic_key_data_42';
        $enc1      = Insertabot_Security::encrypt( $plaintext );
        $enc2      = Insertabot_Security::encrypt( $plaintext );

        $this->assertNotFalse( $enc1 );
        $this->assertNotFalse( $enc2 );
        $this->assertNotSame( $enc1, $enc2, 'Two encryptions of same plaintext must produce different ciphertexts (unique nonce).' );

        // Both must decrypt to the same value.
        $this->assertSame( $plaintext, Insertabot_Security::decrypt( $enc1 ) );
        $this->assertSame( $plaintext, Insertabot_Security::decrypt( $enc2 ) );
    }

    public function test_decrypt_tampered_data_returns_false(): void {
        $plaintext = 'ib_sk_sensitive_data_here_123456789012';
        $encrypted = Insertabot_Security::encrypt( $plaintext );
        $this->assertNotFalse( $encrypted );

        // Flip a byte in the middle.
        $pos            = (int) ( strlen( $encrypted ) / 2 );
        $tampered       = $encrypted;
        $tampered[ $pos ] = $tampered[ $pos ] === 'A' ? 'B' : 'A';

        $decrypted = Insertabot_Security::decrypt( $tampered );
        $this->assertFalse( $decrypted, 'Tampered ciphertext must fail decryption.' );
    }

    public function test_decrypt_garbage_data_returns_false(): void {
        $this->assertFalse( Insertabot_Security::decrypt( 'not-valid-base64!!!' ) );
        $this->assertFalse( Insertabot_Security::decrypt( 'c29kaXVtOnRoaXNpc25vdHZhbGlk' ) );
    }

    // ── Sodium prefix detection ────────────────────────────────────────────

    public function test_sodium_encryption_includes_prefix(): void {
        if ( ! extension_loaded( 'sodium' ) || ! function_exists( 'sodium_crypto_secretbox' ) ) {
            $this->markTestSkipped( 'Sodium extension not available.' );
        }

        $plaintext = 'ib_sk_sodium_prefix_test_abcdefghijklmnop';
        $encrypted = Insertabot_Security::encrypt( $plaintext );

        $this->assertNotFalse( $encrypted );
        $this->assertStringStartsWith( 'sodium:', $encrypted, 'Sodium-encrypted data must have sodium: prefix.' );
    }

    // ── API Key Storage ────────────────────────────────────────────────────

    public function test_store_and_retrieve_api_key(): void {
        $key = 'ib_sk_store_retrieve_test_key_abcdefgh';
        $this->assertTrue( Insertabot_Security::store_api_key( $key ) );

        $retrieved = Insertabot_Security::get_api_key();
        $this->assertSame( $key, $retrieved );
    }

    public function test_store_empty_key_clears_storage(): void {
        // First store a key.
        Insertabot_Security::store_api_key( 'ib_sk_temporary_key_for_clear_test_12' );
        $this->assertNotEmpty( Insertabot_Security::get_api_key() );

        // Then clear it.
        $this->assertTrue( Insertabot_Security::store_api_key( '' ) );
        $this->assertSame( '', Insertabot_Security::get_api_key() );
    }

    public function test_get_api_key_when_none_stored(): void {
        insertabot_test_reset();
        $this->assertSame( '', Insertabot_Security::get_api_key() );
    }

    // ── API Key Validation ─────────────────────────────────────────────────

    public function test_validate_valid_key(): void {
        $result = Insertabot_Security::validate_api_key( 'ib_sk_abcdefghijklmnopqrstuvwxyz123456' );
        $this->assertNotInstanceOf( WP_Error::class, $result );
        $this->assertIsString( $result );
    }

    public function test_validate_key_missing_prefix(): void {
        $result = Insertabot_Security::validate_api_key( 'sk_abcdefghijklmnopqrstuvwxyz123456' );
        $this->assertInstanceOf( WP_Error::class, $result );
        $this->assertSame( 'invalid_api_key', $result->code );
    }

    public function test_validate_key_too_short(): void {
        $result = Insertabot_Security::validate_api_key( 'ib_sk_short' );
        $this->assertInstanceOf( WP_Error::class, $result );
    }

    public function test_validate_key_empty(): void {
        // Empty string passes sanitize_text_field — validate_api_key allows it through
        // because empty means "no key" (handled by caller).
        $result = Insertabot_Security::validate_api_key( '' );
        $this->assertNotInstanceOf( WP_Error::class, $result );
        $this->assertSame( '', $result );
    }

    public function test_validate_key_with_whitespace(): void {
        $result = Insertabot_Security::validate_api_key( '  ib_sk_abcdefghijklmnopqrstuvwxyz123456  ' );
        $this->assertNotInstanceOf( WP_Error::class, $result );
        $this->assertSame( 'ib_sk_abcdefghijklmnopqrstuvwxyz123456', $result, 'Whitespace should be trimmed.' );
    }

    // ── API Key Hashing for Logs ───────────────────────────────────────────

    public function test_hash_api_key_for_log(): void {
        $key  = 'ib_sk_abcdefghijklmnopqrstuvwxyz123456';
        $hash = Insertabot_Security::hash_api_key_for_log( $key );

        $this->assertIsString( $hash );
        $this->assertStringStartsWith( 'ib_s', $hash, 'Hash should preserve prefix for identification.' );
        $this->assertStringContainsString( '...', $hash );
        $this->assertLessThan( 30, strlen( $hash ), 'Log hash should be short.' );
    }

    public function test_hash_short_key(): void {
        $this->assertSame( '***', Insertabot_Security::hash_api_key_for_log( 'short' ) );
    }

    // ── Nonce verification ─────────────────────────────────────────────────

    public function test_verify_valid_nonce(): void {
        $this->assertTrue( Insertabot_Security::verify_nonce( 'valid_test_nonce' ) );
    }

    public function test_verify_invalid_nonce(): void {
        $this->assertFalse( Insertabot_Security::verify_nonce( 'bad_nonce' ) );
    }

    public function test_verify_empty_nonce(): void {
        $this->assertFalse( Insertabot_Security::verify_nonce( '' ) );
    }

    public function test_create_nonce(): void {
        $nonce = Insertabot_Security::create_nonce();
        $this->assertSame( 'valid_test_nonce', $nonce );
    }

    // ── Widget Config Sanitization ─────────────────────────────────────────

    public function test_sanitize_widget_config_valid(): void {
        $input = array(
            'primary_color'    => '#ff6600',
            'position'         => 'bottom-left',
            'bot_name'         => 'TestBot',
            'bot_avatar_url'   => 'https://example.com/avatar.png',
            'greeting_message' => 'Hello!',
            'placeholder_text' => 'Ask me...',
            'system_prompt'    => 'You are helpful.',
        );

        $sanitized = Insertabot_Security::sanitize_widget_config( $input );

        $this->assertSame( '#ff6600', $sanitized['primary_color'] );
        $this->assertSame( 'bottom-left', $sanitized['position'] );
        $this->assertSame( 'TestBot', $sanitized['bot_name'] );
        $this->assertSame( 'https://example.com/avatar.png', $sanitized['bot_avatar_url'] );
        $this->assertSame( 'Hello!', $sanitized['greeting_message'] );
        $this->assertSame( 'Ask me...', $sanitized['placeholder_text'] );
        $this->assertSame( 'You are helpful.', $sanitized['system_prompt'] );
    }

    public function test_sanitize_widget_config_invalid_color(): void {
        $sanitized = Insertabot_Security::sanitize_widget_config( array( 'primary_color' => 'not-a-color' ) );
        $this->assertArrayNotHasKey( 'primary_color', $sanitized );
    }

    public function test_sanitize_widget_config_invalid_position(): void {
        $sanitized = Insertabot_Security::sanitize_widget_config( array( 'position' => 'middle' ) );
        $this->assertSame( 'bottom-right', $sanitized['position'], 'Invalid position defaults to bottom-right.' );
    }

    public function test_sanitize_widget_config_invalid_url(): void {
        $sanitized = Insertabot_Security::sanitize_widget_config( array( 'bot_avatar_url' => 'not-a-url' ) );
        $this->assertArrayNotHasKey( 'bot_avatar_url', $sanitized );
    }

    public function test_sanitize_widget_config_empty_input(): void {
        $sanitized = Insertabot_Security::sanitize_widget_config( array() );
        $this->assertEmpty( $sanitized );
    }

    public function test_sanitize_widget_config_xss_in_bot_name(): void {
        $sanitized = Insertabot_Security::sanitize_widget_config( array( 'bot_name' => '<script>alert("xss")</script>' ) );
        $this->assertStringNotContainsString( '<script>', $sanitized['bot_name'] ?? '' );
    }

    // ── IP Anonymization ───────────────────────────────────────────────────

    public function test_get_client_ip_anonymized_ipv4(): void {
        $_SERVER['REMOTE_ADDR'] = '192.168.1.55';
        $ip = Insertabot_Security::get_client_ip( true );
        $this->assertSame( '192.168.1.0', $ip, 'Last octet of IPv4 must be zeroed.' );
    }

    public function test_get_client_ip_not_anonymized(): void {
        $_SERVER['REMOTE_ADDR'] = '10.0.0.99';
        $ip = Insertabot_Security::get_client_ip( false );
        $this->assertSame( '10.0.0.99', $ip );
    }

    public function test_get_client_ip_invalid(): void {
        $_SERVER['REMOTE_ADDR'] = 'not-an-ip';
        $ip = Insertabot_Security::get_client_ip();
        $this->assertSame( '0.0.0.0', $ip );
    }

    // ── Key Rotation (rekey) ───────────────────────────────────────────────

    public function test_rekey_preserves_data(): void {
        $original_key = 'ib_sk_rekey_test_original_data_abcdefgh';
        Insertabot_Security::store_api_key( $original_key );

        // Verify original key is stored and retrievable.
        $this->assertSame( $original_key, Insertabot_Security::get_api_key() );

        // Rotate the encryption key.
        $result = Insertabot_Security::rekey();
        $this->assertTrue( $result, 'Rekey should succeed.' );

        // After rotation, the stored API key should still be retrievable.
        $this->assertSame( $original_key, Insertabot_Security::get_api_key(),
            'API key must survive encryption key rotation.' );
    }

    public function test_rekey_with_no_stored_key(): void {
        insertabot_test_reset();
        // No key stored — rekey should still succeed (no-op).
        $result = Insertabot_Security::rekey();
        $this->assertTrue( $result );
    }

    // ── Logging ────────────────────────────────────────────────────────────

    public function test_log_event_stores_entry(): void {
        Insertabot_Security::log_event( 'test_event', array( 'foo' => 'bar' ) );

        $logs = get_option( 'insertabot_security_logs', array() );
        $this->assertCount( 1, $logs );
        $this->assertSame( 'test_event', $logs[0]['event'] );
        $this->assertSame( array( 'foo' => 'bar' ), $logs[0]['context'] );
    }

    public function test_log_event_caps_at_100(): void {
        // Fill to 100 entries.
        for ( $i = 0; $i < 110; $i++ ) {
            Insertabot_Security::log_event( "event_$i" );
        }

        $logs = get_option( 'insertabot_security_logs', array() );
        $this->assertCount( 100, $logs, 'Log should be capped at 100 entries.' );
        // The oldest 10 should have been evicted — first entry should be event_10.
        $this->assertSame( 'event_10', $logs[0]['event'] );
    }
}
