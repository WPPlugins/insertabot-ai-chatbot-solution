<?php
/**
 * Insertabot Admin Settings (Settings API)
 *
 * Drop-in file. Include from main plugin bootstrap.
 *
 * @package Insertabot
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

/**
 * Insertabot Admin Settings Class
 */
final class Insertabot_Admin_Settings {
	public const PAGE_SLUG        = 'insertabot-settings';
	public const OPTION_KEY       = 'insertabot_api_key';
	public const OPTION_EN        = 'insertabot_enabled';
	public const OPTION_BASE      = 'insertabot_api_base';
	public const OPTION_CUST_ID   = 'insertabot_customer_id';

	/**
	 * Register admin hooks
	 */
	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Add admin menu
	 */
	public static function add_menu() {
		add_options_page(
			esc_html__( 'Insertabot Settings', 'insertabot-ai-chatbot-solution' ),
			esc_html__( 'Insertabot', 'insertabot-ai-chatbot-solution' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register settings
	 */
	public static function register_settings() {
		register_setting(
			'insertabot_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_api_key' ),
				'default'           => '',
			)
		);

		register_setting(
			'insertabot_settings_group',
			self::OPTION_BASE,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_api_base' ),
				'default'           => defined( 'INSERTABOT_API_URL' ) ? INSERTABOT_API_URL : '',
			)
		);

		register_setting(
			'insertabot_settings_group',
			self::OPTION_EN,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => array( __CLASS__, 'sanitize_enabled' ),
				'default'           => false,
			)
		);

		add_settings_section(
			'insertabot_main_section',
			'',
			'__return_null',
			self::PAGE_SLUG
		);

		add_settings_field(
			self::OPTION_KEY,
			esc_html__( 'API Key', 'insertabot-ai-chatbot-solution' ),
			array( __CLASS__, 'field_api_key' ),
			self::PAGE_SLUG,
			'insertabot_main_section'
		);

		add_settings_field(
			self::OPTION_EN,
			esc_html__( 'Enable Chatbot', 'insertabot-ai-chatbot-solution' ),
			array( __CLASS__, 'field_enabled' ),
			self::PAGE_SLUG,
			'insertabot_main_section'
		);

		add_settings_field(
			self::OPTION_BASE,
			esc_html__( 'API Base URL', 'insertabot-ai-chatbot-solution' ),
			array( __CLASS__, 'field_api_base' ),
			self::PAGE_SLUG,
			'insertabot_main_section'
		);

		self::register_display_settings();
	}

	/**
	 * Register the display-rule settings, section and fields.
	 */
	private static function register_display_settings(): void {
		if ( ! class_exists( 'Insertabot_Display_Rules' ) ) {
			return;
		}

		register_setting(
			'insertabot_settings_group',
			Insertabot_Display_Rules::OPTION_SCOPE,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( 'Insertabot_Display_Rules', 'sanitize_scope' ),
				'default'           => Insertabot_Display_Rules::SCOPE_ALL,
			)
		);

		register_setting(
			'insertabot_settings_group',
			Insertabot_Display_Rules::OPTION_LOCATIONS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Insertabot_Display_Rules', 'sanitize_locations' ),
				'default'           => array(),
			)
		);

		register_setting(
			'insertabot_settings_group',
			Insertabot_Display_Rules::OPTION_EXCLUDE_IDS,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( 'Insertabot_Display_Rules', 'sanitize_exclude_ids' ),
				'default'           => '',
			)
		);

		register_setting(
			'insertabot_settings_group',
			Insertabot_Display_Rules::OPTION_HIDE_LOGGED_IN,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => array( 'Insertabot_Display_Rules', 'sanitize_hide_logged_in' ),
				'default'           => false,
			)
		);

		add_settings_section(
			'insertabot_display_section',
			esc_html__( 'Where the Chatbot Appears', 'insertabot-ai-chatbot-solution' ),
			array( __CLASS__, 'section_display' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			Insertabot_Display_Rules::OPTION_SCOPE,
			esc_html__( 'Show on', 'insertabot-ai-chatbot-solution' ),
			array( __CLASS__, 'field_display_scope' ),
			self::PAGE_SLUG,
			'insertabot_display_section'
		);

		add_settings_field(
			Insertabot_Display_Rules::OPTION_EXCLUDE_IDS,
			esc_html__( 'Never show on', 'insertabot-ai-chatbot-solution' ),
			array( __CLASS__, 'field_exclude_ids' ),
			self::PAGE_SLUG,
			'insertabot_display_section',
			array( 'label_for' => 'insertabot_exclude_ids' )
		);

		add_settings_field(
			Insertabot_Display_Rules::OPTION_HIDE_LOGGED_IN,
			esc_html__( 'Logged-in users', 'insertabot-ai-chatbot-solution' ),
			array( __CLASS__, 'field_hide_logged_in' ),
			self::PAGE_SLUG,
			'insertabot_display_section'
		);
	}

	/**
	 * Areas of the site the widget can be limited to.
	 *
	 * @return array<string, string> Location token => label.
	 */
	private static function get_location_choices(): array {
		$choices = array(
			Insertabot_Display_Rules::LOCATION_FRONT_PAGE => __( 'Front page', 'insertabot-ai-chatbot-solution' ),
		);

		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		foreach ( $post_types as $post_type ) {
			if ( 'attachment' === $post_type->name ) {
				continue;
			}
			$label = isset( $post_type->labels->name ) ? (string) $post_type->labels->name : (string) $post_type->name;
			$choices[ Insertabot_Display_Rules::POST_TYPE_PREFIX . $post_type->name ] = $label;
		}

		$choices[ Insertabot_Display_Rules::LOCATION_ARCHIVES ] = __( 'Blog index, archives and search results', 'insertabot-ai-chatbot-solution' );

		return $choices;
	}

	public static function section_display(): void {
		?>
		<p>
			<?php esc_html_e( 'The floating chat button appears on every page by default. Use these rules to limit where it shows.', 'insertabot-ai-chatbot-solution' ); ?>
			<?php
			printf(
				/* translators: %s: the [insertabot] shortcode */
				esc_html__( 'A page that contains the %s shortcode always loads the chatbot.', 'insertabot-ai-chatbot-solution' ),
				'<code>[insertabot]</code>'
			);
			?>
		</p>
		<?php
	}

	public static function field_display_scope(): void {
		$scope    = Insertabot_Display_Rules::get_scope();
		$selected = Insertabot_Display_Rules::get_locations();
		?>
		<fieldset>
			<legend class="screen-reader-text"><span><?php esc_html_e( 'Show on', 'insertabot-ai-chatbot-solution' ); ?></span></legend>
			<label>
				<input
					type="radio"
					name="<?php echo esc_attr( Insertabot_Display_Rules::OPTION_SCOPE ); ?>"
					value="<?php echo esc_attr( Insertabot_Display_Rules::SCOPE_ALL ); ?>"
					<?php checked( $scope, Insertabot_Display_Rules::SCOPE_ALL ); ?>
				/>
				<?php esc_html_e( 'Entire site', 'insertabot-ai-chatbot-solution' ); ?>
			</label>
			<br />
			<label>
				<input
					type="radio"
					name="<?php echo esc_attr( Insertabot_Display_Rules::OPTION_SCOPE ); ?>"
					value="<?php echo esc_attr( Insertabot_Display_Rules::SCOPE_SELECTED ); ?>"
					<?php checked( $scope, Insertabot_Display_Rules::SCOPE_SELECTED ); ?>
				/>
				<?php esc_html_e( 'Only the areas ticked below', 'insertabot-ai-chatbot-solution' ); ?>
			</label>
		</fieldset>
		<fieldset class="insertabot-display-locations">
			<legend class="screen-reader-text"><span><?php esc_html_e( 'Areas', 'insertabot-ai-chatbot-solution' ); ?></span></legend>
			<?php foreach ( self::get_location_choices() as $token => $label ) : ?>
				<label>
					<input
						type="checkbox"
						name="<?php echo esc_attr( Insertabot_Display_Rules::OPTION_LOCATIONS ); ?>[]"
						value="<?php echo esc_attr( $token ); ?>"
						<?php checked( in_array( $token, $selected, true ) ); ?>
					/>
					<?php echo esc_html( $label ); ?>
				</label>
				<br />
			<?php endforeach; ?>
		</fieldset>
		<p class="description"><?php esc_html_e( 'The ticked areas only apply when "Only the areas ticked below" is selected.', 'insertabot-ai-chatbot-solution' ); ?></p>
		<?php
	}

	public static function field_exclude_ids(): void {
		$ids = Insertabot_Display_Rules::get_excluded_ids();
		?>
		<input
			type="text"
			id="insertabot_exclude_ids"
			name="<?php echo esc_attr( Insertabot_Display_Rules::OPTION_EXCLUDE_IDS ); ?>"
			value="<?php echo esc_attr( implode( ', ', $ids ) ); ?>"
			class="regular-text code"
			placeholder="12, 345"
			autocomplete="off"
		/>
		<p class="description"><?php esc_html_e( 'Comma-separated post or page IDs. The floating chat button is not shown on these, whatever is selected above.', 'insertabot-ai-chatbot-solution' ); ?></p>
		<?php
	}

	public static function field_hide_logged_in(): void {
		?>
		<label>
			<input
				type="checkbox"
				id="insertabot_hide_logged_in"
				name="<?php echo esc_attr( Insertabot_Display_Rules::OPTION_HIDE_LOGGED_IN ); ?>"
				value="1"
				<?php checked( Insertabot_Display_Rules::hides_logged_in() ); ?>
			/>
			<?php esc_html_e( 'Hide the chatbot from logged-in users', 'insertabot-ai-chatbot-solution' ); ?>
		</label>
		<p class="description"><?php esc_html_e( 'Applies everywhere, including the shortcode. While this is on you will not see the chatbot yourself unless you log out.', 'insertabot-ai-chatbot-solution' ); ?></p>
		<?php
	}

	public static function sanitize_api_key($value): string {
		$value = is_string($value) ? sanitize_text_field($value) : '';

		// Check if the "clear key" checkbox was submitted alongside a blank field.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by Settings API
		$clear_key = isset( $_POST['insertabot_clear_key'] ) && '1' === $_POST['insertabot_clear_key'];

		// Empty submission — the field is always blank by design (key is never pre-filled).
		if ($value === '') {
			if ( $clear_key ) {
				// Admin explicitly requested to clear the stored key.
				if ( class_exists( 'Insertabot_Security' ) ) {
					Insertabot_Security::store_api_key( '' );
				}
				delete_option( self::OPTION_CUST_ID );
				add_settings_error(
					'insertabot_settings_messages',
					'insertabot_key_cleared',
					esc_html__( 'API key and cached customer ID have been cleared.', 'insertabot-ai-chatbot-solution' ),
					'success'
				);
				return '';
			}

			if (class_exists('Insertabot_Security') && Insertabot_Security::get_api_key() !== '') {
				// Key already stored — blank field without clear checkbox means "leave it alone".
				return '';
			}
			// No key stored yet — nothing to clear.
			return '';
		}

		// Validate format
		$validated = null;
		if (class_exists('Insertabot_Security')) {
			$validated = Insertabot_Security::validate_api_key($value);
  // amazonq-ignore-next-line
		} else {
			add_settings_error(
				'insertabot_settings_messages',
				'insertabot_security_missing',
				esc_html__('Security component missing. Cannot process API key.', 'insertabot-ai-chatbot-solution'),
				'error'
			);
			return '';
		}

		if (is_wp_error($validated)) {
			add_settings_error(
				'insertabot_settings_messages',
				'insertabot_invalid_key',
				esc_html__('Invalid API key format.', 'insertabot-ai-chatbot-solution'),
				'error'
			);
			return '';
		}

		// Store encrypted key and avoid persisting plaintext option
		if (class_exists('Insertabot_Security')) {
			$stored = Insertabot_Security::store_api_key($value);
			if ($stored === false) {
				add_settings_error(
					'insertabot_settings_messages',
					'insertabot_store_failed',
					esc_html__('Failed to securely store API key.', 'insertabot-ai-chatbot-solution'),
					'error'
				);
				return '';
			}
		}

		// Resolve and cache the customer_id asynchronously on shutdown so the
		// admin settings page renders immediately. A failure is non-fatal —
		// the plugin falls back to the v1 O(N) token format until the next save.
		$api_base = self::get_api_base();
		if ( ! empty( $api_base ) ) {
			add_action(
				'shutdown',
				function () use ( $value, $api_base ) {
					$customer_id = self::resolve_customer_id( $value, $api_base );
					if ( $customer_id ) {
						update_option( self::OPTION_CUST_ID, $customer_id );
					} else {
						delete_option( self::OPTION_CUST_ID );
					}
				},
				100
			);
		}

		// Return empty to avoid saving plaintext in options
		return '';
	}

	public static function sanitize_enabled($value): bool {
		$enabled = !empty($value);

		// Prevent enabling without API key.
		if ($enabled && !self::has_api_key()) {
			add_settings_error(
				'insertabot_settings_messages',
				'insertabot_enabled_no_key',
				esc_html__('API key required before enabling chatbot.', 'insertabot-ai-chatbot-solution'),
				'error'
			);
			return false;
		}

		return $enabled;
	}

	/**
	 * Call the Worker's /api/auth/key-info endpoint to resolve the customer_id
	 * for the given api_key.  Returns the validated customer_id string or null
	 * on any error (network failure, invalid key, unexpected format).
	 *
	 * This is called once at key-save time so that subsequent ephemeral tokens
	 * can use the O(1) v2 format (customer_id:timestamp:nonce:hmac_hex).
	 *
	 * @param string $api_key  The raw API key entered by the admin.
	 * @param string $api_base The Worker base URL stored in settings.
	 * @return string|null     Validated customer_id or null.
	 */
	private static function resolve_customer_id(string $api_key, string $api_base): ?string {
		$url = trailingslashit(esc_url_raw($api_base)) . 'api/auth/key-info';

		$response = wp_remote_post($url, array(
			'body'    => wp_json_encode(array('api_key' => $api_key)),
			'headers' => array('Content-Type' => 'application/json'),
			'timeout' => 5,
		));

		if (is_wp_error($response)) {
			return null;
		}

		if ((int) wp_remote_retrieve_response_code($response) !== 200) {
			return null;
		}

		$body        = json_decode(wp_remote_retrieve_body($response), true);
		$customer_id = isset($body['customer_id']) && is_string($body['customer_id'])
			? $body['customer_id']
			: '';

		// Validate the format matches the known customer_id pattern.
		if (!preg_match('/^cust_[a-zA-Z0-9]{16}$/', $customer_id)) {
			return null;
		}

		return $customer_id;
	}

	private static function get_api_key(): string {
		if (class_exists('Insertabot_Security')) {
			return (string) Insertabot_Security::get_api_key();
		}
		return (string) get_option(self::OPTION_KEY, '');
	}

	private static function get_enabled(): bool {
		return (bool) get_option(self::OPTION_EN, false);
	}

	private static function get_api_base(): string {
		$default = defined('INSERTABOT_API_URL') ? INSERTABOT_API_URL : '';
		return (string) get_option(self::OPTION_BASE, $default);
	}

	private static function has_api_key(): bool {
		return self::get_api_key() !== '';
	}

	public static function field_api_key(): void {
		$api_key = self::get_api_key();
		$has_key = self::has_api_key();

		$site_url = defined('INSERTABOT_WEBSITE_URL') ? INSERTABOT_WEBSITE_URL : '';
		$signup   = $site_url ? $site_url . '/signup' : '';
		$dash     = $site_url ? $site_url . '/dashboard' : '';

		// For security, do NOT pre-fill the field with the raw key. Let users paste a new key.
		$masked = '';
		if ($has_key && is_string($api_key) && strlen($api_key) > 12) {
			$masked = substr($api_key, 0, 8) . '...' . substr($api_key, -4);
		} elseif ($has_key && is_string($api_key) && $api_key !== '') {
			$masked = '***';
		}

		?>
		<input
			type="text"
			id="insertabot_api_key"
			name="<?php echo esc_attr(self::OPTION_KEY); ?>"
			value=""
			class="regular-text code"
			placeholder="ib_sk_your_api_key_here"
			autocomplete="off"
			spellcheck="false"
			inputmode="text"
		/>
		<?php if (!$has_key) : ?>
			<p class="description">
				<?php if ($signup) : ?>
					<a href="<?php echo esc_url($signup); ?>" target="_blank" rel="noopener noreferrer">
						<strong><?php esc_html_e('Get a free API key →', 'insertabot-ai-chatbot-solution'); ?></strong>
					</a>
				<?php else : ?>
					<strong><?php esc_html_e('Insertabot website URL not configured.', 'insertabot-ai-chatbot-solution'); ?></strong>
				<?php endif; ?>
			</p>
		<?php else : ?>
			<p class="description">
				<?php esc_html_e('API key connected.', 'insertabot-ai-chatbot-solution'); ?> <code><?php echo esc_html($masked); ?></code>
				<?php if ($dash) : ?>
					<a href="<?php echo esc_url($dash); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('View dashboard →', 'insertabot-ai-chatbot-solution'); ?></a>
				<?php endif; ?>
			</p>
			<p>
				<label style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;">
					<input
						type="checkbox"
						name="insertabot_clear_key"
						value="1"
					/>
					<?php esc_html_e('Clear stored API key (disconnects the chatbot)', 'insertabot-ai-chatbot-solution'); ?>
				</label>
			</p>
		<?php endif; ?>
	<?php
	}

	public static function field_enabled(): void {
		$enabled = self::get_enabled();
		$has_key = self::has_api_key();
		?>
		<label class="insertabot-toggle">
			<input
				type="checkbox"
				id="insertabot_enabled"
				name="<?php echo esc_attr(self::OPTION_EN); ?>"
				value="1"
				<?php checked($enabled, true); ?>
				<?php disabled(!$has_key); ?>
			/>
			<span class="insertabot-toggle-slider" aria-hidden="true"></span>
		</label>
		<p class="description">
			<?php
			if ( $has_key ) {
				esc_html_e( 'Toggle to show/hide the chatbot on the website.', 'insertabot-ai-chatbot-solution' );
			} else {
				esc_html_e( 'Enter API key above to enable the chatbot.', 'insertabot-ai-chatbot-solution' );
			}
			?>
		</p>
		<?php
	}

	public static function field_api_base(): void {
		$api_base = self::get_api_base();
		?>
		<input
			type="url"
			id="insertabot_api_base"
			name="<?php echo esc_attr(self::OPTION_BASE); ?>"
			value="<?php echo esc_attr($api_base); ?>"
			class="regular-text code"
			placeholder="https://api.example.com"
		/>
		<p class="description"><?php esc_html_e('Advanced: Change only when using a custom API endpoint.', 'insertabot-ai-chatbot-solution'); ?></p>
		<?php
	}

	public static function render_page(): void {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('Insufficient permissions.', 'insertabot-ai-chatbot-solution'));
		}

		$api_key = self::get_api_key();
		$has_key = ($api_key !== '');

		$plugin_url = defined('INSERTABOT_PLUGIN_URL') ? INSERTABOT_PLUGIN_URL : '';
		$welcome_img = $plugin_url ? $plugin_url . 'assets/welcome-mascot.png' : '';

		$site_url = defined('INSERTABOT_WEBSITE_URL') ? INSERTABOT_WEBSITE_URL : '';
		$signup   = $site_url ? $site_url . '/signup' : '';
		$pricing  = $site_url ? $site_url . '/dashboard' : '';
		$docs     = $site_url ? $site_url . '/docs' : '';
		$dash     = $site_url ? $site_url . '/dashboard' : '';

		?>
		<div class="wrap insertabot-admin-wrap">
			<h1>
				<span class="dashicons dashicons-format-chat" style="font-size: 32px; margin-inline-end: 8px; vertical-align: middle;"></span>
				<?php echo esc_html__('Insertabot Settings', 'insertabot-ai-chatbot-solution'); ?>
			</h1>

			<?php settings_errors('insertabot_settings_messages'); ?>

			<?php if (!$has_key) : ?>
				<div class="insertabot-welcome-card">
					<div class="insertabot-welcome-content">
						<h2><span class="dashicons dashicons-rocket" style="font-size: 1.2em; vertical-align: middle;"></span> Welcome to Insertabot!</h2>
						<p class="insertabot-subtitle">Add AI chat to a WordPress site in 3 simple steps:</p>

						<div class="insertabot-steps">
							<div class="insertabot-step">
								<div class="insertabot-step-number">1</div>
								<div class="insertabot-step-content">
									<h3>Get Free API Key</h3>
									<p>Sign up and get <strong>20 free messages per day</strong></p>
									<?php if ($signup) : ?>
										<a href="<?php echo esc_url($signup); ?>" class="button button-primary button-hero" target="_blank" rel="noopener noreferrer">
											Get Free API Key →
										</a>
									<?php endif; ?>
								</div>
							</div>

							<div class="insertabot-step">
								<div class="insertabot-step-number">2</div>
								<div class="insertabot-step-content">
									<h3>Paste API Key Below</h3>
									<p>Copy API key from dashboard and paste here</p>
								</div>
							</div>

							<div class="insertabot-step">
								<div class="insertabot-step-number">3</div>
								<div class="insertabot-step-content">
									<h3>Enable Chatbot</h3>
									<p>Toggle "Enable Chatbot" and save.</p>
								</div>
							</div>
						</div>

						<div class="insertabot-features">
							<h3><span class="dashicons dashicons-star-filled" style="font-size: 1.2em; vertical-align: middle;"></span> What Free Tier Includes:</h3>
							<ul>
								<li><span class="dashicons dashicons-admin-users"></span> <strong>20 AI messages per day</strong></li>
								<li><span class="dashicons dashicons-search"></span> <strong>Real-time web search</strong></li>
								<li><span class="dashicons dashicons-art"></span> Customizable colors and branding</li>
								<li><span class="dashicons dashicons-smartphone"></span> Mobile-friendly chat widget</li>
								<li><span class="dashicons dashicons-performance"></span> Setup in minutes</li>
							</ul>
						</div>
					</div>

					<div class="insertabot-welcome-image">
						<?php if ($welcome_img) : ?>
							<img src="<?php echo esc_url($welcome_img); ?>" alt="<?php echo esc_attr__('Insertabot mascot', 'insertabot-ai-chatbot-solution'); ?>" />
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<div class="insertabot-settings-card<?php echo $has_key ? ' insertabot-has-key' : ''; ?>">
				<form method="post" action="options.php">
					<?php
						settings_fields('insertabot_settings_group');
						do_settings_sections(self::PAGE_SLUG);
						submit_button('Save Settings', 'primary', 'submit', true, ['class' => 'button-large']);
					?>
				</form>
			</div>

			<?php if ($has_key) : ?>
				<div class="insertabot-upgrade-card">
					<div class="insertabot-upgrade-content">
						<div class="insertabot-upgrade-icon"><span class="dashicons dashicons-performance"></span></div>
						<h2>Upgrade to Pro - $9.99/month</h2>
						<p class="insertabot-upgrade-subtitle">Get 500 messages per day + real-time web search</p>

						<div class="insertabot-upgrade-features">
							<div class="insertabot-upgrade-col">
								<h3>Free (Current)</h3>
								<ul>
									<li><span class="dashicons dashicons-yes"></span> 20 messages/day</li>
									<li><span class="dashicons dashicons-yes"></span> Basic customization</li>
								</ul>
							</div>

							<div class="insertabot-upgrade-col insertabot-upgrade-col-pro">
								<h3>Pro ($9.99/mo)</h3>
								<ul>
									<li><span class="dashicons dashicons-star-filled"></span> <strong>500</strong> messages/day</li>
									<li><span class="dashicons dashicons-star-filled"></span> <strong>Priority support</strong></li>
							</ul>
						</div>
					</div>

					<?php if ($pricing) : ?>
						<a href="<?php echo esc_url($pricing); ?>" class="button button-primary button-large" target="_blank" rel="noopener noreferrer">
							Upgrade to Pro
						</a>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ($docs) : ?>
			<div class="insertabot-help-card">
				<h3><span class="dashicons dashicons-book"></span> Need Help?</h3>
				<p>Check out the <a href="<?php echo esc_url($docs); ?>" target="_blank" rel="noopener noreferrer"><strong>Help &amp; Documentation</strong></a> page for setup guides and common issues. For anything else, visit <a href="<?php echo esc_url($site_url); ?>" target="_blank" rel="noopener noreferrer"><strong>insertabot.io</strong></a> and use the chat widget — our AI assistant is available 24/7.</p>
			</div>
		<?php endif; ?>
	</div>
	<?php
	}

	public static function sanitize_api_base($value): string {
		$value = is_string($value) ? trim($value) : '';
		
		// If empty, use default
		if ($value === '') {
			return defined('INSERTABOT_API_URL') ? INSERTABOT_API_URL : '';
		}
		
		// Validate URL format
		if (!filter_var($value, FILTER_VALIDATE_URL)) {
			add_settings_error(
				'insertabot_settings_messages',
				'insertabot_invalid_api_base',
				esc_html__('Invalid API Base URL format.', 'insertabot-ai-chatbot-solution'),
				'error'
			);
			return defined('INSERTABOT_API_URL') ? INSERTABOT_API_URL : '';
		}
		
		$sanitized = esc_url_raw($value);
		if (empty($sanitized)) {
			add_settings_error(
				'insertabot_settings_messages',
				'insertabot_sanitize_api_base_failed',
				esc_html__('Failed to sanitize API Base URL.', 'insertabot-ai-chatbot-solution'),
				'error'
			);
			return defined('INSERTABOT_API_URL') ? INSERTABOT_API_URL : '';
		}

		return $sanitized;
	}

}