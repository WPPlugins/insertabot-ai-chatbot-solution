<?php
/**
 * Tests for display rules: sanitizers, the display decision, and how the
 * main plugin class applies them to the widget script and the shortcode.
 *
 * @package Insertabot\Tests
 */

use PHPUnit\Framework\TestCase;

final class TestDisplayRules extends TestCase {

    private const VALID_KEY = 'ib_sk_display_rules_test_key_abcdefgh123456';

    protected function setUp(): void {
        insertabot_test_reset();

        if ( ! class_exists( 'Insertabot_Display_Rules' ) ) {
            $this->markTestSkipped( 'Insertabot_Display_Rules class not loaded.' );
        }

        // The plugin class is a singleton; clear its per-request shortcode flag.
        $flag = new ReflectionProperty( Insertabot_Plugin::class, 'shortcode_rendered' );
        if ( PHP_VERSION_ID < 80100 ) {
            $flag->setAccessible( true );
        }
        $flag->setValue( Insertabot_Plugin::get_instance(), false );
    }

    /**
     * Describe the simulated front-end request.
     */
    private function request( array $context ): void {
        global $_insertabot_test_request;
        $_insertabot_test_request = $context;
    }

    private function enable_plugin(): void {
        $this->assertTrue( Insertabot_Security::store_api_key( self::VALID_KEY ), 'Test key must be storable.' );
        update_option( 'insertabot_enabled', true );
    }

    private function bridge_enqueued(): bool {
        global $_insertabot_test_enqueued;
        return in_array( 'insertabot-bridge', $_insertabot_test_enqueued, true );
    }

    // ── Sanitizers ─────────────────────────────────────────────────────────

    public function test_sanitize_scope_accepts_only_known_values(): void {
        $this->assertSame( 'selected', Insertabot_Display_Rules::sanitize_scope( 'selected' ) );
        $this->assertSame( 'all', Insertabot_Display_Rules::sanitize_scope( 'all' ) );
        $this->assertSame( 'all', Insertabot_Display_Rules::sanitize_scope( 'everything' ) );
        $this->assertSame( 'all', Insertabot_Display_Rules::sanitize_scope( null ) );
        $this->assertSame( 'all', Insertabot_Display_Rules::sanitize_scope( array( 'selected' ) ) );
    }

    public function test_sanitize_locations_keeps_valid_tokens_only(): void {
        $result = Insertabot_Display_Rules::sanitize_locations(
            array(
                'front_page',
                'post_type:page',
                'post_type:my-product_2',
                'post_type:page',                 // duplicate
                'post_type:Bad Type',             // invalid characters
                'post_type:',                     // empty slug
                '<script>alert(1)</script>',
                array( 'nested' ),
                42,
                'archives',
            )
        );

        $this->assertSame(
            array( 'front_page', 'post_type:page', 'post_type:my-product_2', 'archives' ),
            $result
        );
    }

    public function test_sanitize_locations_handles_unchecked_form(): void {
        // options.php passes null when no checkbox in the group is ticked.
        $this->assertSame( array(), Insertabot_Display_Rules::sanitize_locations( null ) );
        $this->assertSame( array(), Insertabot_Display_Rules::sanitize_locations( '' ) );
    }

    public function test_sanitize_exclude_ids_normalises_input(): void {
        $this->assertSame( '12,345,7', Insertabot_Display_Rules::sanitize_exclude_ids( ' 12, 345 ,,7 12 ' ) );
        $this->assertSame( '5', Insertabot_Display_Rules::sanitize_exclude_ids( "abc, -3, 0, 5, 1.5, 9x" ) );
        $this->assertSame( '', Insertabot_Display_Rules::sanitize_exclude_ids( '' ) );
        $this->assertSame( '', Insertabot_Display_Rules::sanitize_exclude_ids( null ) );
    }

    public function test_sanitize_hide_logged_in(): void {
        $this->assertTrue( Insertabot_Display_Rules::sanitize_hide_logged_in( '1' ) );
        $this->assertFalse( Insertabot_Display_Rules::sanitize_hide_logged_in( null ) );
        $this->assertFalse( Insertabot_Display_Rules::sanitize_hide_logged_in( '' ) );
    }

    // ── Defaults ───────────────────────────────────────────────────────────

    public function test_defaults_show_everywhere_to_everyone(): void {
        // No display options stored at all — the state of every existing install.
        foreach (
            array(
                array( 'is_front_page' => true ),
                array( 'is_singular' => true, 'post_type' => 'post', 'object_id' => 7 ),
                array( 'is_home' => true ),
                array(),
                array( 'logged_in' => true, 'is_singular' => true, 'post_type' => 'page', 'object_id' => 2 ),
            ) as $context
        ) {
            $this->request( $context );
            $this->assertTrue( Insertabot_Display_Rules::should_display(), 'Context: ' . json_encode( $context ) );
        }
    }

    // ── Audience rule ──────────────────────────────────────────────────────

    public function test_hide_logged_in_hides_only_logged_in_visitors(): void {
        update_option( Insertabot_Display_Rules::OPTION_HIDE_LOGGED_IN, true );

        $this->request( array( 'logged_in' => true, 'is_front_page' => true ) );
        $this->assertFalse( Insertabot_Display_Rules::should_display() );

        $this->request( array( 'logged_in' => false, 'is_front_page' => true ) );
        $this->assertTrue( Insertabot_Display_Rules::should_display() );
    }

    // ── Location rules ─────────────────────────────────────────────────────

    public function test_selected_scope_with_nothing_ticked_shows_nowhere(): void {
        update_option( Insertabot_Display_Rules::OPTION_SCOPE, 'selected' );

        $this->request( array( 'is_front_page' => true ) );
        $this->assertFalse( Insertabot_Display_Rules::should_display() );

        $this->request( array( 'is_singular' => true, 'post_type' => 'page', 'object_id' => 2 ) );
        $this->assertFalse( Insertabot_Display_Rules::should_display() );

        $this->request( array() );
        $this->assertFalse( Insertabot_Display_Rules::should_display() );
    }

    public function test_selected_scope_matches_post_type(): void {
        update_option( Insertabot_Display_Rules::OPTION_SCOPE, 'selected' );
        update_option( Insertabot_Display_Rules::OPTION_LOCATIONS, array( 'post_type:page' ) );

        $this->request( array( 'is_singular' => true, 'post_type' => 'page', 'object_id' => 2 ) );
        $this->assertTrue( Insertabot_Display_Rules::should_display(), 'Pages are ticked.' );

        $this->request( array( 'is_singular' => true, 'post_type' => 'post', 'object_id' => 7 ) );
        $this->assertFalse( Insertabot_Display_Rules::should_display(), 'Posts are not ticked.' );

        $this->request( array( 'is_home' => true ) );
        $this->assertFalse( Insertabot_Display_Rules::should_display(), 'Archives are not ticked.' );
    }

    public function test_front_page_is_governed_by_front_page_choice_not_post_type(): void {
        update_option( Insertabot_Display_Rules::OPTION_SCOPE, 'selected' );

        // A static front page is also a singular page.
        $static_front = array( 'is_front_page' => true, 'is_singular' => true, 'post_type' => 'page', 'object_id' => 2 );

        update_option( Insertabot_Display_Rules::OPTION_LOCATIONS, array( 'post_type:page' ) );
        $this->request( $static_front );
        $this->assertFalse( Insertabot_Display_Rules::should_display(), 'Front page not ticked.' );

        update_option( Insertabot_Display_Rules::OPTION_LOCATIONS, array( 'front_page' ) );
        $this->request( $static_front );
        $this->assertTrue( Insertabot_Display_Rules::should_display(), 'Front page ticked.' );

        $this->request( array( 'is_singular' => true, 'post_type' => 'page', 'object_id' => 3 ) );
        $this->assertFalse( Insertabot_Display_Rules::should_display(), 'Other pages not ticked.' );
    }

    public function test_archives_choice_covers_non_singular_requests(): void {
        update_option( Insertabot_Display_Rules::OPTION_SCOPE, 'selected' );
        update_option( Insertabot_Display_Rules::OPTION_LOCATIONS, array( 'archives' ) );

        $this->request( array( 'is_home' => true, 'object_id' => 9 ) ); // posts page
        $this->assertTrue( Insertabot_Display_Rules::should_display() );

        $this->request( array() ); // category archive, search, 404 …
        $this->assertTrue( Insertabot_Display_Rules::should_display() );

        $this->request( array( 'is_singular' => true, 'post_type' => 'post', 'object_id' => 7 ) );
        $this->assertFalse( Insertabot_Display_Rules::should_display() );
    }

    public function test_singular_request_with_unknown_post_type_is_not_shown(): void {
        update_option( Insertabot_Display_Rules::OPTION_SCOPE, 'selected' );
        update_option( Insertabot_Display_Rules::OPTION_LOCATIONS, array( 'post_type:page', 'archives' ) );

        $this->request( array( 'is_singular' => true, 'post_type' => false, 'object_id' => 0 ) );
        $this->assertFalse( Insertabot_Display_Rules::should_display() );
    }

    public function test_excluded_ids_apply_in_both_scopes(): void {
        update_option( Insertabot_Display_Rules::OPTION_EXCLUDE_IDS, '2,9' );

        // Scope "all".
        $this->request( array( 'is_singular' => true, 'post_type' => 'page', 'object_id' => 2 ) );
        $this->assertFalse( Insertabot_Display_Rules::should_display(), 'Excluded page, scope all.' );

        $this->request( array( 'is_singular' => true, 'post_type' => 'page', 'object_id' => 3 ) );
        $this->assertTrue( Insertabot_Display_Rules::should_display(), 'Other page, scope all.' );

        $this->request( array( 'is_home' => true, 'object_id' => 9 ) );
        $this->assertFalse( Insertabot_Display_Rules::should_display(), 'Excluded posts page.' );

        // Scope "selected" with pages ticked.
        update_option( Insertabot_Display_Rules::OPTION_SCOPE, 'selected' );
        update_option( Insertabot_Display_Rules::OPTION_LOCATIONS, array( 'post_type:page' ) );

        $this->request( array( 'is_singular' => true, 'post_type' => 'page', 'object_id' => 2 ) );
        $this->assertFalse( Insertabot_Display_Rules::should_display(), 'Excluded page, scope selected.' );
    }

    public function test_excluded_ids_do_not_match_term_archives(): void {
        update_option( Insertabot_Display_Rules::OPTION_EXCLUDE_IDS, '2' );

        // A category archive whose term ID happens to be 2.
        $this->request( array( 'object_id' => 2 ) );
        $this->assertTrue( Insertabot_Display_Rules::should_display() );
    }

    public function test_corrupt_stored_options_fall_back_safely(): void {
        update_option( Insertabot_Display_Rules::OPTION_SCOPE, array( 'weird' ) );
        update_option( Insertabot_Display_Rules::OPTION_LOCATIONS, 'not-an-array' );
        update_option( Insertabot_Display_Rules::OPTION_EXCLUDE_IDS, array( 'x', 4 ) );

        $this->assertSame( 'all', Insertabot_Display_Rules::get_scope() );
        $this->assertSame( array(), Insertabot_Display_Rules::get_locations() );
        $this->assertSame( array( 4 ), Insertabot_Display_Rules::get_excluded_ids() );

        $this->request( array( 'is_singular' => true, 'post_type' => 'post', 'object_id' => 7 ) );
        $this->assertTrue( Insertabot_Display_Rules::should_display() );
    }

    // ── Main plugin class: widget script ───────────────────────────────────

    public function test_widget_script_loads_by_default(): void {
        $this->enable_plugin();
        $this->request( array( 'is_singular' => true, 'post_type' => 'post', 'object_id' => 7 ) );

        Insertabot_Plugin::get_instance()->add_widget_script();

        $this->assertTrue( $this->bridge_enqueued() );
    }

    public function test_widget_script_skipped_when_rules_say_no(): void {
        $this->enable_plugin();
        update_option( Insertabot_Display_Rules::OPTION_SCOPE, 'selected' );
        update_option( Insertabot_Display_Rules::OPTION_LOCATIONS, array( 'post_type:page' ) );
        $this->request( array( 'is_singular' => true, 'post_type' => 'post', 'object_id' => 7 ) );

        Insertabot_Plugin::get_instance()->add_widget_script();

        $this->assertFalse( $this->bridge_enqueued() );
    }

    public function test_widget_script_not_loaded_when_plugin_disabled(): void {
        Insertabot_Security::store_api_key( self::VALID_KEY );
        update_option( 'insertabot_enabled', false );
        $this->request( array( 'is_front_page' => true ) );

        Insertabot_Plugin::get_instance()->add_widget_script();

        $this->assertFalse( $this->bridge_enqueued() );
    }

    // ── Main plugin class: shortcode ───────────────────────────────────────

    public function test_shortcode_renders_launch_button_and_forces_widget_load(): void {
        $this->enable_plugin();
        // Location rules would hide the widget on this post …
        update_option( Insertabot_Display_Rules::OPTION_SCOPE, 'selected' );
        update_option( Insertabot_Display_Rules::OPTION_EXCLUDE_IDS, '7' );
        $this->request( array( 'is_singular' => true, 'post_type' => 'post', 'object_id' => 7 ) );

        $plugin = Insertabot_Plugin::get_instance();
        $html   = $plugin->shortcode_handler( array( 'label' => 'Sales & <b>Support</b>' ) );

        $this->assertStringContainsString( 'data-insertabot-launch', $html );
        $this->assertStringContainsString( '>Sales &amp; Support</button>', $html, 'Label must be stripped of tags and escaped.' );

        // … but the shortcode on the page makes it load.
        $plugin->add_widget_script();
        $this->assertTrue( $this->bridge_enqueued() );
    }

    public function test_shortcode_respects_hide_logged_in(): void {
        $this->enable_plugin();
        update_option( Insertabot_Display_Rules::OPTION_HIDE_LOGGED_IN, true );
        $this->request( array( 'logged_in' => true, 'is_singular' => true, 'post_type' => 'page', 'object_id' => 2 ) );

        $plugin = Insertabot_Plugin::get_instance();

        $this->assertSame( '', $plugin->shortcode_handler( array() ), 'No button for a hidden visitor.' );

        $plugin->add_widget_script();
        $this->assertFalse( $this->bridge_enqueued(), 'No widget for a hidden visitor.' );
    }

    public function test_shortcode_renders_nothing_when_plugin_disabled(): void {
        Insertabot_Security::store_api_key( self::VALID_KEY );
        update_option( 'insertabot_enabled', false );

        $plugin = Insertabot_Plugin::get_instance();

        $this->assertSame( '', $plugin->shortcode_handler( array() ) );

        // A disabled plugin must not be switched on by a stray shortcode.
        $this->request( array( 'is_front_page' => true ) );
        $plugin->add_widget_script();
        $this->assertFalse( $this->bridge_enqueued() );
    }
}
