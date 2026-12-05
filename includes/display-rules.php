<?php
/**
 * Insertabot Display Rules
 *
 * Decides on which front-end requests the chat widget is loaded.
 *
 * Two kinds of rule exist:
 *
 *  - Audience rule ("hide from logged-in users"). Applies everywhere,
 *    including pages that use the [insertabot] shortcode.
 *  - Location rules (scope, selected areas, excluded IDs). Control where the
 *    floating widget appears automatically. A page that contains the
 *    [insertabot] shortcode always loads the widget, regardless of these.
 *
 * @package Insertabot
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

/**
 * Insertabot Display Rules Class
 */
final class Insertabot_Display_Rules {
	public const OPTION_SCOPE          = 'insertabot_display_scope';
	public const OPTION_LOCATIONS      = 'insertabot_display_locations';
	public const OPTION_EXCLUDE_IDS    = 'insertabot_exclude_ids';
	public const OPTION_HIDE_LOGGED_IN = 'insertabot_hide_logged_in';

	public const SCOPE_ALL      = 'all';
	public const SCOPE_SELECTED = 'selected';

	public const LOCATION_FRONT_PAGE = 'front_page';
	public const LOCATION_ARCHIVES   = 'archives';
	public const POST_TYPE_PREFIX    = 'post_type:';

	// ── Sanitizers (Settings API callbacks) ────────────────────────────────

	/**
	 * Sanitize the display scope. Anything unrecognised falls back to "all".
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_scope( $value ): string {
		return self::SCOPE_SELECTED === $value ? self::SCOPE_SELECTED : self::SCOPE_ALL;
	}

	/**
	 * Sanitize the list of selected locations.
	 *
	 * Accepts "front_page", "archives" and "post_type:{slug}" tokens; everything
	 * else is dropped. An unchecked form submits nothing, which arrives as null.
	 *
	 * @param mixed $value Submitted value.
	 * @return string[]
	 */
	public static function sanitize_locations( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$clean = array();
		foreach ( $value as $token ) {
			if ( ! is_string( $token ) ) {
				continue;
			}
			if ( self::LOCATION_FRONT_PAGE === $token || self::LOCATION_ARCHIVES === $token ) {
				$clean[] = $token;
				continue;
			}
			if ( preg_match( '/^post_type:[a-z0-9_-]{1,20}$/', $token ) ) {
				$clean[] = $token;
			}
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * Sanitize the excluded post/page IDs into a normalised "12,34" string.
	 *
	 * @param mixed $value Submitted value (comma- or space-separated IDs).
	 * @return string
	 */
	public static function sanitize_exclude_ids( $value ): string {
		return implode( ',', self::parse_ids( $value ) );
	}

	/**
	 * Sanitize the "hide from logged-in users" checkbox.
	 *
	 * @param mixed $value Submitted value.
	 * @return bool
	 */
	public static function sanitize_hide_logged_in( $value ): bool {
		return ! empty( $value );
	}

	// ── Getters ────────────────────────────────────────────────────────────

	/**
	 * @return string One of the SCOPE_* constants.
	 */
	public static function get_scope(): string {
		return self::sanitize_scope( get_option( self::OPTION_SCOPE, self::SCOPE_ALL ) );
	}

	/**
	 * @return string[] Selected location tokens.
	 */
	public static function get_locations(): array {
		return self::sanitize_locations( get_option( self::OPTION_LOCATIONS, array() ) );
	}

	/**
	 * @return int[] Excluded post/page IDs.
	 */
	public static function get_excluded_ids(): array {
		return self::parse_ids( get_option( self::OPTION_EXCLUDE_IDS, '' ) );
	}

	/**
	 * @return bool Whether the widget is hidden from logged-in users.
	 */
	public static function hides_logged_in(): bool {
		return (bool) get_option( self::OPTION_HIDE_LOGGED_IN, false );
	}

	// ── Decisions ──────────────────────────────────────────────────────────

	/**
	 * Audience rule: may the current visitor see the widget at all?
	 *
	 * @return bool
	 */
	public static function is_visitor_allowed(): bool {
		if ( self::hides_logged_in() && is_user_logged_in() ) {
			return false;
		}
		return true;
	}

	/**
	 * Location rules: does the floating widget auto-appear on this request?
	 *
	 * Must be called once the main query is set up (e.g. on wp_footer).
	 *
	 * @return bool
	 */
	public static function is_location_allowed(): bool {
		// Explicit exclusions apply in both scopes.
		$excluded = self::get_excluded_ids();
		if ( ! empty( $excluded ) ) {
			$current_id = self::current_object_id();
			if ( $current_id > 0 && in_array( $current_id, $excluded, true ) ) {
				return false;
			}
		}

		if ( self::SCOPE_SELECTED !== self::get_scope() ) {
			return true;
		}

		$locations = self::get_locations();

		if ( is_front_page() ) {
			return in_array( self::LOCATION_FRONT_PAGE, $locations, true );
		}

		if ( is_singular() ) {
			// Use the queried object rather than the global $post, which
			// secondary loops in sidebars and footers can leave pointing elsewhere.
			$post_type = get_post_type( get_queried_object_id() );
			return is_string( $post_type )
				&& in_array( self::POST_TYPE_PREFIX . $post_type, $locations, true );
		}

		// Blog index, archives, search results, 404 and anything else.
		return in_array( self::LOCATION_ARCHIVES, $locations, true );
	}

	/**
	 * Should the floating widget load automatically on the current request?
	 *
	 * @return bool
	 */
	public static function should_display(): bool {
		$show = self::is_visitor_allowed() && self::is_location_allowed();

		/**
		 * Filters whether the Insertabot widget loads automatically on the
		 * current front-end request.
		 *
		 * @param bool $show Result of the display rules configured in settings.
		 */
		return (bool) apply_filters( 'insertabot_should_display', $show );
	}

	// ── Helpers ────────────────────────────────────────────────────────────

	/**
	 * ID of the post or page the current request is for, or 0.
	 *
	 * Covers single posts/pages and the page assigned as the posts page.
	 * Term and author archives are deliberately ignored: their IDs live in
	 * different tables and can collide with post IDs.
	 *
	 * @return int
	 */
	private static function current_object_id(): int {
		if ( is_singular() || is_home() ) {
			return (int) get_queried_object_id();
		}
		return 0;
	}

	/**
	 * Parse a list of positive integer IDs from a string or array.
	 *
	 * @param mixed $value Comma/space-separated string, or array of IDs.
	 * @return int[] Unique, positive IDs in the order given.
	 */
	private static function parse_ids( $value ): array {
		if ( is_array( $value ) ) {
			$parts = $value;
		} elseif ( is_string( $value ) || is_int( $value ) ) {
			$parts = preg_split( '/[\s,]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY );
		} else {
			return array();
		}

		$ids = array();
		foreach ( (array) $parts as $part ) {
			if ( ! is_scalar( $part ) || ! ctype_digit( (string) $part ) ) {
				continue;
			}
			$id = (int) $part;
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}

		return array_values( array_unique( $ids ) );
	}
}
