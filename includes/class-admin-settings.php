<?php
/**
 * Admin Settings Page
 *
 * Handles the WordPress admin settings page for Shopify API configuration
 *
 * @package ProductsShowcase
 */

// Prevent direct access.
if (!defined('ABSPATH')) {
	exit;
}

/**
 * PRODSHOW_Admin_Settings class
 */
class PRODSHOW_Admin_Settings
{
	/**
	 * Plugin website / landing page URL.
	 */
	const SITE_URL = 'https://prodshowcase.com/';

	/**
	 * Author website URL (linked from the hero and the admin footer).
	 */
	const AUTHOR_URL = 'https://hosseinkarami.com/';

	/**
	 * Support / contact form URL used throughout the plugin.
	 */
	const SUPPORT_URL = 'https://hosseinkarami.com/contact';

	/**
	 * GitHub issues URL for bug reports.
	 */
	const GITHUB_ISSUES_URL = 'https://github.com/HosseinKarami/products-showcase/issues';

	/**
	 * Constructor
	 */
	public function __construct()
	{
		add_action('admin_menu', array($this, 'add_settings_page'));
		add_action('admin_init', array($this, 'register_settings'));
		add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
		add_action('current_screen', array($this, 'maybe_setup_screen'));
	}

	/**
	 * Build a Buy Me a Coffee donate URL with location-specific UTM tracking.
	 *
	 * @param string $content utm_content tag identifying the click source.
	 * @return string
	 */
	public static function donate_url($content = 'admin')
	{
		return add_query_arg(
			array(
				'utm_source'   => 'products-showcase',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'donate',
				'utm_content'  => $content,
			),
			'https://buymeacoffee.com/hosseinkarami'
		);
	}

	/**
	 * Build a plugin website URL with location-specific UTM tracking.
	 *
	 * @param string $content utm_content tag identifying the click source.
	 * @return string
	 */
	public static function site_url($content = 'admin')
	{
		return add_query_arg(
			array(
				'utm_source'   => 'products-showcase',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'website',
				'utm_content'  => $content,
			),
			self::SITE_URL
		);
	}

	/**
	 * Build a support / contact URL with location-specific UTM tracking.
	 *
	 * @param string $content utm_content tag identifying the click source.
	 * @return string
	 */
	public static function support_url($content = 'admin')
	{
		return add_query_arg(
			array(
				'utm_source'   => 'products-showcase',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'support',
				'utm_content'  => $content,
			),
			self::SUPPORT_URL
		);
	}

	/**
	 * On plugin admin screens: rebrand the admin footer, override the version
	 * string, add a body class for scoped CSS, and register the contextual
	 * Help tabs (Overview / FAQ / Support).
	 */
	public function maybe_setup_screen()
	{
		$screen = get_current_screen();

		if (!$screen || strpos((string) $screen->id, 'products-showcase') === false) {
			return;
		}

		add_filter('admin_footer_text', array($this, 'footer_text'));
		add_filter('update_footer', array($this, 'footer_version'), 11);
		add_filter('admin_body_class', array($this, 'add_body_class'));

		$this->register_help_tabs($screen);
	}

	/**
	 * Add a scoping class to <body> on plugin pages so our CSS can safely
	 * apply layout / footer / Help-bar rules without touching other screens.
	 *
	 * @param string $classes Existing body classes.
	 * @return string
	 */
	public function add_body_class($classes)
	{
		return $classes . ' prodshow-active';
	}

	/**
	 * Register WP Help tabs (the slide-down "Help" panel under the screen
	 * title) — Overview / FAQ / Support, plus a sidebar of useful links.
	 *
	 * @param WP_Screen $screen Current admin screen.
	 */
	private function register_help_tabs($screen)
	{
		$support_url  = self::support_url('help-tab-support');

		$screen->add_help_tab(
			array(
				'id'      => 'prodshow-overview',
				'title'   => __('Overview', 'products-showcase'),
				'content' =>
					'<p>' . esc_html__('Products Showcase displays your Shopify products and collections on WordPress in carousels or grids. Use the "Products Showcase" block, the "Shopify Products" widget in Elementor, or the [products_showcase] shortcode.', 'products-showcase') . '</p>' .
					'<p><strong>' . esc_html__('Quick Connect', 'products-showcase') . '</strong><br>' .
					esc_html__('Enter your store address and click "Connect". This shows the products published in your online store and needs no Shopify app.', 'products-showcase') . '</p>' .
					'<p><strong>' . esc_html__('Shopify app', 'products-showcase') . '</strong><br>' .
					esc_html__('Use this for password-protected stores and for products that are not published in your online store. Open "Connect with a Shopify app instead" on this page and follow the steps.', 'products-showcase') . '</p>',
			)
		);

		$screen->add_help_tab(
			array(
				'id'      => 'prodshow-faq',
				'title'   => __('FAQ', 'products-showcase'),
				'content' =>
					'<p><strong>' . esc_html__('Where do I find my Client ID and Secret?', 'products-showcase') . '</strong><br>' .
					esc_html__('In your Shopify Dev Dashboard app under Settings → Credentials.', 'products-showcase') . '</p>' .
					'<p><strong>' . esc_html__('How long is product data cached?', 'products-showcase') . '</strong><br>' .
					esc_html__('Set the cache duration under General Settings. Lower values mean fresher data but more API calls. Use "Clear Cache Now" to refresh immediately.', 'products-showcase') . '</p>' .
					'<p><strong>' . esc_html__('How do UTM parameters work?', 'products-showcase') . '</strong><br>' .
					esc_html__('Any UTM source / medium / campaign you set is appended automatically to every product link, so clicks show up in your store analytics.', 'products-showcase') . '</p>' .
					'<p><strong>' . esc_html__('Will uninstalling delete my settings?', 'products-showcase') . '</strong><br>' .
					esc_html__('Uninstalling removes the plugin options and cached data. Your Shopify store is never modified.', 'products-showcase') . '</p>',
			)
		);

		$screen->add_help_tab(
			array(
				'id'      => 'prodshow-support',
				'title'   => __('Support', 'products-showcase'),
				'content' =>
					'<p>' . esc_html__('Found a bug, have a feature request, or need a hand? Here is how to reach us:', 'products-showcase') . '</p>' .
					'<ul style="list-style:disc;padding-left:20px;">' .
					'<li>' . sprintf(
						/* translators: 1: opening <a>, 2: closing </a> */
						esc_html__('%1$sReport a bug on GitHub%2$s', 'products-showcase'),
						'<a href="' . esc_url(self::GITHUB_ISSUES_URL) . '" target="_blank" rel="noopener noreferrer">',
						'</a>'
					) . '</li>' .
					'<li>' . sprintf(
						/* translators: 1: opening <a>, 2: closing </a> */
						esc_html__('%1$sContact the author%2$s', 'products-showcase'),
						'<a href="' . esc_url($support_url) . '" target="_blank" rel="noopener noreferrer">',
						'</a>'
					) . '</li>' .
					'</ul>',
			)
		);

		$screen->set_help_sidebar(
			'<p><strong>' . esc_html__('For more information', 'products-showcase') . '</strong></p>' .
			'<p><a href="' . esc_url(self::site_url('help-sidebar-website')) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Plugin website', 'products-showcase') . '</a></p>' .
			'<p><a href="https://wordpress.org/plugins/products-showcase/" target="_blank" rel="noopener noreferrer">' . esc_html__('WordPress.org listing', 'products-showcase') . '</a></p>' .
			'<p><a href="https://wordpress.org/support/plugin/products-showcase/" target="_blank" rel="noopener noreferrer">' . esc_html__('Community forum', 'products-showcase') . '</a></p>' .
			'<p><a href="https://github.com/HosseinKarami/products-showcase" target="_blank" rel="noopener noreferrer">' . esc_html__('GitHub repository', 'products-showcase') . '</a></p>' .
			'<p><a href="' . esc_url(self::support_url('help-sidebar-support')) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Contact support', 'products-showcase') . '</a></p>'
		);
	}

	/**
	 * Add settings page to WordPress admin
	 */
	public function add_settings_page()
	{
		// Custom Shopify icon as SVG data URI.
		$icon_svg = $this->get_menu_icon();

		// Add top-level menu item positioned below Settings (position 81).
		add_menu_page(
			__('Products Showcase', 'products-showcase'), // Page title.
			__('Shopify Products', 'products-showcase'), // Menu title.
			'manage_options', // Capability.
			'products-showcase', // Menu slug.
			array($this, 'render_settings_page'), // Callback function.
			$icon_svg, // Custom Shopify icon.
			81 // Position (right after Settings which is at 80).
		);
	}

	/**
	 * Register plugin settings
	 */
	public function register_settings()
	{
		// The connection options (store, credentials, access token) are
		// deliberately NOT registered here. They are written only while
		// connecting or disconnecting. Registering them would let options.php
		// blank them whenever the settings form is saved without the fields.

		register_setting(
			'prodshow_settings',
			'prodshow_cache_duration',
			array(
				'type' => 'integer',
				'sanitize_callback' => array($this, 'sanitize_cache_duration'),
				'default' => HOUR_IN_SECONDS,
				'show_in_rest' => false,
			)
		);

		// UTM Parameters
		register_setting(
			'prodshow_settings',
			'prodshow_utm_source',
			array(
				'type' => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default' => '',
				'show_in_rest' => false,
			)
		);

		register_setting(
			'prodshow_settings',
			'prodshow_utm_medium',
			array(
				'type' => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default' => '',
				'show_in_rest' => false,
			)
		);

		register_setting(
			'prodshow_settings',
			'prodshow_utm_campaign',
			array(
				'type' => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default' => '',
				'show_in_rest' => false,
			)
		);
	}

	/**
	 * Enqueue admin assets
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets($hook)
	{
		// Updated hook for top-level menu page.
		if ('toplevel_page_products-showcase' !== $hook) {
			return;
		}

		wp_enqueue_style(
			'prodshow-admin',
			PRODSHOW_PLUGIN_URL . 'assets/admin/admin.css',
			array(),
			PRODSHOW_VERSION
		);

		wp_enqueue_script(
			'prodshow-admin',
			PRODSHOW_PLUGIN_URL . 'assets/admin/admin.js',
			array('jquery'),
			PRODSHOW_VERSION,
			true
		);

		wp_localize_script(
			'prodshow-admin',
			'prodshowAdmin',
			array(
				'requestFailed' => __('The request did not go through. Please try again.', 'products-showcase'),
			)
		);
	}

	/**
	 * Sanitize the cache duration option
	 *
	 * Keeps the value inside the range offered by the settings UI so a 0 or
	 * garbage value can never create a non-expiring product cache.
	 *
	 * @param mixed $value Raw option value.
	 * @return int Cache duration in seconds (15 minutes to 24 hours).
	 */
	public function sanitize_cache_duration($value)
	{
		$value = absint($value);

		if ($value < 15 * MINUTE_IN_SECONDS) {
			return 15 * MINUTE_IN_SECONDS;
		}

		return min($value, DAY_IN_SECONDS);
	}

	/**
	 * Render settings page
	 */
	public function render_settings_page()
	{
		if (!current_user_can('manage_options')) {
			return;
		}

		// Disable admin notices from other plugins on our settings page.
		$this->disable_admin_notices();

		// Buffer our notices so they render inside the content area (below the
		// hero) where the reconciled .notice styling applies, instead of
		// floating full-width above the hero.
		$prodshow_notices = '';

		// Handle cache clearing.
		if (isset($_POST['prodshow_clear_cache']) && check_admin_referer('prodshow_clear_cache')) {
			$this->clear_cache();
			$prodshow_notices .= '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Cache cleared successfully!', 'products-showcase') . '</p></div>';
		}

		// Show custom settings saved notice (and suppress WordPress default)
		if (isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true') {
			// Suppress WordPress core "Settings saved." notice
			global $wp_settings_errors;
			$wp_settings_errors = array();

			// Show our custom styled notice
			$prodshow_notices .= '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Settings saved successfully!', 'products-showcase') . '</p></div>';
		}

		// Show OAuth success/error notices
		if (isset($_GET['oauth_success'])) {
			$success = get_transient('prodshow_oauth_success');
			if ($success) {
				delete_transient('prodshow_oauth_success');
				$prodshow_notices .= '<div class="notice notice-success is-dismissible"><p>' . esc_html__('🎉 Successfully connected to Shopify! Your store is now linked.', 'products-showcase') . '</p></div>';
			}
		}

		if (isset($_GET['prodshow_connected'])) {
			$connected = get_transient(PRODSHOW_Shopify_Storefront::NOTICE_TRANSIENT);
			delete_transient(PRODSHOW_Shopify_Storefront::NOTICE_TRANSIENT);

			if ('connected' === $connected) {
				$prodshow_notices .= '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Your store is connected. To show your products, add the "Products Showcase" block to a page or post, or the "Shopify Products" widget in Elementor.', 'products-showcase') . '</p></div>';
			} elseif ('empty' === $connected) {
				$prodshow_notices .= '<div class="notice notice-warning is-dismissible"><p>' . esc_html__('Your store is connected, but no products are published in its online store yet. Publish products in Shopify to show them here.', 'products-showcase') . '</p></div>';
			}
		}

		if (isset($_GET['oauth_error'])) {
			$error = get_transient('prodshow_oauth_error');
			if ($error) {
				delete_transient('prodshow_oauth_error');
				$prodshow_notices .= '<div class="notice notice-error is-dismissible"><p>' . esc_html__('Connection failed: ', 'products-showcase') . esc_html($error) . '</p></div>';
			}
		}

		// Test connection (cached; the re-check link forces a fresh test).
		$force_recheck = false;
		if (isset($_GET['prodshow_recheck'], $_GET['_prodshow_recheck_nonce'])
			&& wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_prodshow_recheck_nonce'])), 'prodshow_recheck')) {
			$force_recheck = true;
		}

		$connection_status = $this->test_shopify_connection($force_recheck);
		$is_connected = $connection_status['success'];
		$is_quick_connect = PRODSHOW_Shopify_Storefront::is_active();

		$recheck_url = wp_nonce_url(
			add_query_arg('prodshow_recheck', '1', admin_url('admin.php?page=products-showcase')),
			'prodshow_recheck',
			'_prodshow_recheck_nonce'
		);

		// Auto-detect API version if connected with an app but not yet stored
		if ($is_connected && !$is_quick_connect) {
			$stored_version = get_option('prodshow_shopify_api_version', '');
			if (empty($stored_version)) {
				// Try to detect and store the API version now
				PRODSHOW_Shopify_OAuth::refresh_api_version();
			}
		}

		// Include the header.
		require_once PRODSHOW_PLUGIN_DIR . 'templates/admin/header.php';
		?>
				<div class="wrap prodshow-settings-wrap" id="prodshow-settings">
					<h1><?php echo esc_html(get_admin_page_title()); ?></h1>

					<?php
					// Render our buffered notices (each piece already escaped).
					echo wp_kses_post($prodshow_notices);

					// Only show settings_errors if NOT showing custom notice
					if (!isset($_GET['settings-updated'])) {
						settings_errors();
					}
					?>

					<?php if ($is_connected): ?>
							<div class="prodshow-connection-status-card success">
								<div class="prodshow-status-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
										<polyline points="22 4 12 14.01 9 11.01"></polyline>
									</svg>
								</div>
								<div class="prodshow-status-content">
									<div class="prodshow-status-header">
										<h3><?php esc_html_e('Connected to Shopify', 'products-showcase'); ?></h3>
										<span class="prodshow-status-badge"><?php esc_html_e('Active', 'products-showcase'); ?></span>
									</div>
									<div class="prodshow-status-details">
										<?php if (!empty($connection_status['shop_name'])): ?>
												<div class="prodshow-status-item">
													<span class="prodshow-status-label"><?php esc_html_e('Store Name:', 'products-showcase'); ?></span>
													<span class="prodshow-status-value"><?php echo esc_html($connection_status['shop_name']); ?></span>
												</div>
										<?php endif; ?>
										<div class="prodshow-status-item">
											<span class="prodshow-status-label"><?php esc_html_e('Store URL:', 'products-showcase'); ?></span>
											<span class="prodshow-status-value"><?php echo esc_html(get_option('prodshow_shopify_url')); ?></span>
										</div>
										<div class="prodshow-status-item">
											<span class="prodshow-status-label"><?php esc_html_e('Connected with:', 'products-showcase'); ?></span>
											<span class="prodshow-status-value"><?php echo $is_quick_connect ? esc_html__('Quick Connect', 'products-showcase') : esc_html__('Shopify app', 'products-showcase'); ?></span>
										</div>
										<?php if (!$is_quick_connect): ?>
										<div class="prodshow-status-item">
											<span class="prodshow-status-label"><?php esc_html_e('API Version:', 'products-showcase'); ?></span>
											<span class="prodshow-status-value prodshow-api-version-display">
												<?php 
												$current_api_version = prodshow_get_api_version();
												$stored_version = get_option('prodshow_shopify_api_version', '');
												echo esc_html($current_api_version);
												if (!empty($stored_version)) {
													echo ' <span class="prodshow-auto-detected">(' . esc_html__('auto-detected', 'products-showcase') . ')</span>';
												} else {
													echo ' <span class="prodshow-fallback-version">(' . esc_html__('fallback', 'products-showcase') . ')</span>';
												}
												?>
												<button type="button" id="prodshow-refresh-api-version" class="button button-small" title="<?php esc_attr_e('Refresh API Version', 'products-showcase'); ?>">
													<span class="dashicons dashicons-update"></span>
												</button>
												<input type="hidden" id="prodshow-api-version-nonce" value="<?php echo esc_attr(wp_create_nonce('prodshow_oauth_nonce')); ?>">
											</span>
										</div>
										<?php endif; ?>
										<div class="prodshow-status-item">
											<a href="<?php echo esc_url($recheck_url); ?>" class="button button-small"><?php esc_html_e('Re-check connection', 'products-showcase'); ?></a>
										</div>
									</div>
								</div>
							</div>
					<?php elseif (PRODSHOW_Shopify_API::is_configured()): ?>
							<div class="prodshow-connection-status-card error">
								<div class="prodshow-status-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<circle cx="12" cy="12" r="10"></circle>
										<line x1="12" y1="8" x2="12" y2="12"></line>
										<line x1="12" y1="16" x2="12.01" y2="16"></line>
									</svg>
								</div>
								<div class="prodshow-status-content">
									<div class="prodshow-status-header">
										<h3><?php esc_html_e('Connection Failed', 'products-showcase'); ?></h3>
										<span class="prodshow-status-badge error"><?php esc_html_e('Error', 'products-showcase'); ?></span>
									</div>
									<div class="prodshow-status-details">
										<div class="prodshow-status-item">
											<span class="prodshow-status-label"><?php esc_html_e('Error Message:', 'products-showcase'); ?></span>
											<span class="prodshow-status-value"><?php echo esc_html($connection_status['message']); ?></span>
										</div>
										<div class="prodshow-status-item">
											<span class="prodshow-status-label"><?php esc_html_e('Store URL:', 'products-showcase'); ?></span>
											<span class="prodshow-status-value"><?php echo esc_html(get_option('prodshow_shopify_url')); ?></span>
										</div>
										<div class="prodshow-status-item">
											<a href="<?php echo esc_url($recheck_url); ?>" class="button button-small"><?php esc_html_e('Re-check connection', 'products-showcase'); ?></a>
										</div>
									</div>
								</div>
							</div>
					<?php endif; ?>

					<?php $this->render_connection_section($is_connected, $is_quick_connect); ?>

					<form method="post" action="options.php" id="prodshow-settings-form">
						<?php settings_fields('prodshow_settings'); ?>

						<!-- General Settings Section -->
						<div class="prodshow-section">
							<div class="prodshow-section-header">
								<span class="prodshow-eyebrow"><?php esc_html_e('Configuration', 'products-showcase'); ?></span>
								<h2><?php esc_html_e('General Settings', 'products-showcase'); ?></h2>
								<p><?php esc_html_e('Configure caching and performance options for your Shopify product data.', 'products-showcase'); ?></p>
							</div>

							<table class="form-table" role="presentation">
								<tbody>
									<tr>
										<th scope="row">
											<label for="prodshow_cache_duration"><?php esc_html_e('Cache Duration', 'products-showcase'); ?></label>
										</th>
										<td>
											<select id="prodshow_cache_duration" name="prodshow_cache_duration">
												<?php
												$current_duration = get_option('prodshow_cache_duration', HOUR_IN_SECONDS);
												$durations = array(
													15 * MINUTE_IN_SECONDS => __('15 Minutes', 'products-showcase'),
													30 * MINUTE_IN_SECONDS => __('30 Minutes', 'products-showcase'),
													HOUR_IN_SECONDS => __('1 Hour', 'products-showcase'),
													2 * HOUR_IN_SECONDS => __('2 Hours', 'products-showcase'),
													6 * HOUR_IN_SECONDS => __('6 Hours', 'products-showcase'),
													12 * HOUR_IN_SECONDS => __('12 Hours', 'products-showcase'),
													DAY_IN_SECONDS => __('24 Hours', 'products-showcase'),
												);

												foreach ($durations as $seconds => $label) {
													printf(
														'<option value="%d" %s>%s</option>',
														esc_attr($seconds),
														selected($current_duration, $seconds, false),
														esc_html($label)
													);
												}
												?>
											</select>
											<p class="description">
												<?php esc_html_e('How long to cache product data from Shopify. Lower values = more API calls but fresher data.', 'products-showcase'); ?>
											</p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label><?php esc_html_e('Clear Cache', 'products-showcase'); ?></label>
										</th>
										<td>
											<button type="button" id="prodshow-clear-cache-btn" class="button">
												<?php esc_html_e('Clear Cache Now', 'products-showcase'); ?>
											</button>
											<input type="hidden" id="prodshow-clear-cache-nonce" value="<?php echo esc_attr(wp_create_nonce('prodshow_clear_cache')); ?>">
											<p class="description">
												<?php esc_html_e('Clear cached product data to fetch fresh data from your Shopify store immediately.', 'products-showcase'); ?>
											</p>
										</td>
									</tr>
								</tbody>
							</table>
						</div>

						<!-- UTM Parameters Section -->
						<div class="prodshow-section">
							<div class="prodshow-section-header">
								<span class="prodshow-eyebrow"><?php esc_html_e('Tracking', 'products-showcase'); ?></span>
								<h2><?php esc_html_e('UTM Parameters', 'products-showcase'); ?></h2>
								<p><?php esc_html_e('Add UTM parameters to track product link clicks in your analytics. These parameters will be automatically appended to all product URLs.', 'products-showcase'); ?></p>
							</div>

							<table class="form-table" role="presentation">
								<tbody>
									<tr>
										<th scope="row">
											<label for="prodshow_utm_source"><?php esc_html_e('UTM Source', 'products-showcase'); ?></label>
										</th>
										<td>
											<input type="text" 
													 id="prodshow_utm_source"
													 name="prodshow_utm_source"
													 value="<?php echo esc_attr(get_option('prodshow_utm_source')); ?>"
													 class="regular-text"
													 placeholder="wordpress">
											<p class="description">
												<?php esc_html_e('Identifies which site sent the traffic (e.g., wordpress, blog, website)', 'products-showcase'); ?>
											</p>
										</td>
									</tr>

									<tr>
										<th scope="row">
											<label for="prodshow_utm_medium"><?php esc_html_e('UTM Medium', 'products-showcase'); ?></label>
										</th>
										<td>
											<input type="text" 
													 id="prodshow_utm_medium"
													 name="prodshow_utm_medium"
													 value="<?php echo esc_attr(get_option('prodshow_utm_medium')); ?>"
													 class="regular-text"
													 placeholder="referral">
											<p class="description">
												<?php esc_html_e('Identifies the medium (e.g., referral, cpc, email, social)', 'products-showcase'); ?>
											</p>
										</td>
									</tr>

									<tr>
										<th scope="row">
											<label for="prodshow_utm_campaign"><?php esc_html_e('UTM Campaign', 'products-showcase'); ?></label>
										</th>
										<td>
											<input type="text" 
													 id="prodshow_utm_campaign"
													 name="prodshow_utm_campaign"
													 value="<?php echo esc_attr(get_option('prodshow_utm_campaign')); ?>"
													 class="regular-text"
													 placeholder="product-showcase">
											<p class="description">
												<?php esc_html_e('Identifies a specific campaign (e.g., product-showcase, summer-sale)', 'products-showcase'); ?>
											</p>
										</td>
									</tr>
								</tbody>
							</table>

							<div class="prodshow-info-box">
								<p class="prodshow-info-box__title"><strong><?php esc_html_e('Example URL with UTM parameters:', 'products-showcase'); ?></strong></p>
								<code class="prodshow-code-well">
									<?php
									$shop_url = get_option('prodshow_shopify_url', 'your-store.myshopify.com');
									if (empty($shop_url)) {
										$shop_url = 'your-store.myshopify.com';
									}
									echo esc_html("https://{$shop_url}/products/example-product?utm_source=wordpress&utm_medium=referral&utm_campaign=product-showcase");
									?>
								</code>

								<?php
								$current_utm = self::get_utm_parameters();
								if (!empty($current_utm)):
									?>
										<p class="prodshow-info-box__title"><strong><?php esc_html_e('Current UTM Parameters:', 'products-showcase'); ?></strong></p>
										<code class="prodshow-code-well prodshow-utm-active">
											<?php echo esc_html($current_utm); ?>
										</code>
								<?php else: ?>
										<p class="prodshow-utm-warning">
											<strong><?php esc_html_e('No UTM parameters are currently set. Fill in the fields above and save to activate tracking.', 'products-showcase'); ?></strong>
										</p>
								<?php endif; ?>
							</div>
						</div>

						<!-- Save Button -->
						<div class="prodshow-save-button-container">
							<?php submit_button(__('Save Settings', 'products-showcase'), 'primary large', 'submit', false); ?>
						</div>
					</form>
				</div>
				<?php
	}

	/**
	 * Render the section that connects, shows, or disconnects the store
	 *
	 * @param bool $is_connected     Whether the current connection works.
	 * @param bool $is_quick_connect Whether the store is connected through Quick Connect.
	 */
	private function render_connection_section($is_connected, $is_quick_connect)
	{
		?>
		<div class="prodshow-section" id="prodshow-connection-section">
			<div class="prodshow-section-header">
				<span class="prodshow-eyebrow"><?php esc_html_e('Connection', 'products-showcase'); ?></span>
				<?php if ($is_connected): ?>
					<h2><?php esc_html_e('Your store', 'products-showcase'); ?></h2>
					<?php if ($is_quick_connect): ?>
						<p><?php esc_html_e('The plugin shows the products that are published in your online store. It has no access to anything else in your Shopify account.', 'products-showcase'); ?></p>
					<?php else: ?>
						<p><?php esc_html_e('The plugin reads your products through your own Shopify app.', 'products-showcase'); ?></p>
					<?php endif; ?>
				<?php else: ?>
					<h2><?php esc_html_e('Connect your store', 'products-showcase'); ?></h2>
					<p><?php esc_html_e('Enter your store address to show its products. You do not need a Shopify app or an access token.', 'products-showcase'); ?></p>
				<?php endif; ?>
			</div>

			<?php if ($is_connected): ?>
				<div class="prodshow-oauth-connected-info">
					<p class="prodshow-oauth-status">
						<span class="dashicons dashicons-yes-alt"></span>
						<?php echo $is_quick_connect ? esc_html__('Connected with Quick Connect', 'products-showcase') : esc_html__('Connected with a Shopify app', 'products-showcase'); ?>
					</p>
					<button type="button" id="prodshow-disconnect-btn" class="button button-secondary">
						<?php esc_html_e('Disconnect', 'products-showcase'); ?>
					</button>
				</div>
				<input type="hidden" id="prodshow_shopify_url" value="<?php echo esc_attr(get_option('prodshow_shopify_url')); ?>">
			<?php else: ?>
				<form id="prodshow-quick-connect-form" class="prodshow-quick-connect">
					<label for="prodshow_shopify_url"><?php esc_html_e('Store address', 'products-showcase'); ?></label>
					<div class="prodshow-quick-connect__row">
						<input type="text"
							id="prodshow_shopify_url"
							value="<?php echo esc_attr(get_option('prodshow_shopify_url')); ?>"
							class="regular-text"
							placeholder="your-store.myshopify.com"
							autocomplete="off"
							autocapitalize="none"
							spellcheck="false"
							aria-describedby="prodshow-shop-url-help prodshow-quick-connect-error">
						<button type="submit" class="button button-primary"><?php esc_html_e('Connect', 'products-showcase'); ?></button>
						<span class="spinner"></span>
					</div>
					<p id="prodshow-quick-connect-error" class="prodshow-form-error" role="alert"></p>
					<p id="prodshow-shop-url-help" class="description"><?php esc_html_e('Your own domain works too, for example www.your-store.com.', 'products-showcase'); ?></p>
					<input type="hidden" id="prodshow-quick-connect-nonce" value="<?php echo esc_attr(wp_create_nonce(PRODSHOW_Shopify_Storefront::NONCE_ACTION)); ?>">
				</form>
			<?php endif; ?>

			<?php
			// An app connection that works needs no setup form.
			if (!$is_connected || !PRODSHOW_Shopify_OAuth::is_connected_via_oauth()) {
				$this->render_app_connection_form(!$is_connected && (PRODSHOW_Shopify_OAuth::has_oauth_credentials() || PRODSHOW_Shopify_Token::needs_reconnect()));
			}
			?>

			<input type="hidden" id="prodshow-oauth-nonce" value="<?php echo esc_attr(wp_create_nonce('prodshow_oauth_nonce')); ?>">
		</div>
		<?php
	}

	/**
	 * Render the collapsible form that connects through the user's own Shopify app
	 *
	 * @param bool $open Whether the form starts expanded.
	 */
	private function render_app_connection_form($open)
	{
		?>
		<details id="prodshow-app-connection" class="prodshow-app-connection" <?php echo $open ? 'open' : ''; ?>>
			<summary><?php esc_html_e('Connect with a Shopify app instead', 'products-showcase'); ?></summary>

			<div class="prodshow-banner-content">
				<p><?php esc_html_e('Use this when your store is password protected, or to show products that are not published in your online store.', 'products-showcase'); ?></p>

				<ol class="prodshow-steps">
					<li>
						<strong><?php esc_html_e('Create an App in Shopify Dev Dashboard', 'products-showcase'); ?></strong>
						<p>
							<?php esc_html_e('Go to Shopify Admin → Settings → Apps and sales channels → Develop apps → Build apps in Dev Dashboard', 'products-showcase'); ?><br>
							<?php esc_html_e('Click "Create app" → Use "Start from Dev Dashboard" section → Enter app name and click "Create"', 'products-showcase'); ?>
						</p>
					</li>
					<li>
						<strong><?php esc_html_e('Configure App Version', 'products-showcase'); ?></strong>
						<p>
							<?php esc_html_e('In the Versions section, click "New version"', 'products-showcase'); ?><br>
							• <?php esc_html_e('In the Access section, add "read_products" to Scopes', 'products-showcase'); ?><br>
							• <?php 
								echo wp_kses(
									sprintf(
										/* translators: %s: redirect URL */
										__('In Redirect URLs, paste: %s', 'products-showcase'),
										'<code>' . esc_html(PRODSHOW_Shopify_OAuth::get_redirect_uri()) . '</code>'
									),
									array('code' => array())
								);
							?><br>
							• <?php esc_html_e('Click "Release" and confirm in the popup', 'products-showcase'); ?>
						</p>
					</li>
					<li>
						<strong><?php esc_html_e('Install App & Get Credentials', 'products-showcase'); ?></strong>
						<p>
							<?php esc_html_e('Go to "Distribution" (right sidebar) → Enter your store domain → Generate link and install', 'products-showcase'); ?><br>
							<small><?php esc_html_e('Note: Apps created from a merchant store use "Custom distribution" by default — this is correct.', 'products-showcase'); ?></small><br>
							<?php esc_html_e('Go to "Settings" → Copy Client ID and Secret → Paste them below and click "Connect with app"', 'products-showcase'); ?>
						</p>
					</li>
				</ol>
				<div class="prodshow-banner-links">
					<a href="https://youtu.be/Ucg95zZiZwk" target="_blank" rel="noopener noreferrer" class="button prodshow-banner-link">
						<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<polygon points="5 3 19 12 5 21 5 3"></polygon>
						</svg>
						<?php esc_html_e('Watch Video Tutorial', 'products-showcase'); ?>
					</a>
					<a href="https://shopify.dev/docs/apps/build/authentication-authorization/access-tokens/" target="_blank" rel="noopener noreferrer" class="button prodshow-banner-link">
						<?php esc_html_e('Shopify Documentation', 'products-showcase'); ?>
					</a>
				</div>
			</div>

			<form id="prodshow-app-connect-form">
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="prodshow_shopify_client_id"><?php esc_html_e('Client ID', 'products-showcase'); ?></label>
							</th>
							<td>
								<input type="text" 
										 id="prodshow_shopify_client_id"
										 value="<?php echo esc_attr(get_option('prodshow_shopify_client_id')); ?>"
										 class="regular-text"
										 placeholder="e.g., 1234567890abcdef..."
										 autocomplete="off">
								<p class="description">
									<?php esc_html_e('Found in your Shopify Dev Dashboard app under "Settings" → "Credentials" → "Client ID"', 'products-showcase'); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="prodshow_shopify_client_secret"><?php esc_html_e('Client Secret', 'products-showcase'); ?></label>
							</th>
							<td>
								<input type="password" 
										 id="prodshow_shopify_client_secret"
										 value="<?php echo esc_attr(get_option('prodshow_shopify_client_secret')); ?>"
										 class="regular-text"
										 placeholder="e.g., shpss_..."
										 autocomplete="off">
								<p class="description">
									<?php esc_html_e('Found in your Shopify Dev Dashboard app under "Settings" → "Credentials" → "Secret"', 'products-showcase'); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label><?php esc_html_e('Redirect URL', 'products-showcase'); ?></label>
							</th>
							<td>
								<div class="prodshow-redirect-url-box">
									<code id="prodshow-redirect-url"><?php echo esc_html(PRODSHOW_Shopify_OAuth::get_redirect_uri()); ?></code>
									<button type="button" id="prodshow-copy-redirect-url" class="button button-small" title="<?php esc_attr_e('Copy to clipboard', 'products-showcase'); ?>">
										<span class="dashicons dashicons-clipboard"></span>
									</button>
								</div>
								<p class="description">
									<?php esc_html_e('Copy this URL and paste it in your Shopify app\'s "Redirect URLs" field when creating a new version.', 'products-showcase'); ?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>
				<div class="prodshow-oauth-actions">
					<button type="submit" id="prodshow-connect-btn" class="button button-primary"><?php esc_html_e('Connect with app', 'products-showcase'); ?></button>
					<span class="spinner"></span>
					<p id="prodshow-app-connect-error" class="prodshow-form-error" role="alert"></p>
				</div>
			</form>
		</details>
		<?php
	}

	/**
	 * Disable admin notices from other plugins on our settings pages
	 */
	private function disable_admin_notices()
	{
		$screen = get_current_screen();

		if (!$screen) {
			return;
		}

		// Check if we're on any of our settings pages.
		// NOTE: We don't remove admin_notices completely because we need to show
		// the settings-updated notice from WordPress when settings are saved.
		if (strpos($screen->id, 'products-showcase') !== false) {
			remove_all_actions('user_admin_notices');
			// Don't remove admin_notices - we need it for settings saved confirmation
		}
	}

	/**
	 * Test Shopify connection, serving a cached result when available
	 *
	 * The live request costs up to 15 seconds when the API is slow; caching
	 * keeps the settings page fast. Successes are kept longer than failures
	 * so a fixed connection shows up quickly again.
	 *
	 * @param bool $force Skip the cache and re-test now.
	 * @return array Connection status.
	 */
	private function test_shopify_connection($force = false)
	{
		$cache_key = 'prodshow_shopify_connection_status';

		if (!$force) {
			$cached = get_transient($cache_key);
			if (is_array($cached)) {
				return $cached;
			}
		}

		$status = PRODSHOW_Shopify_API::check_connection(15, $force);

		set_transient($cache_key, $status, $status['success'] ? 15 * MINUTE_IN_SECONDS : 2 * MINUTE_IN_SECONDS);

		return $status;
	}

	/**
	 * Clear all Shopify cache
	 */
	private function clear_cache()
	{
		PRODSHOW_Shopify_API::clear_cache();
	}

	/**
	 * Get menu icon as SVG data URI
	 *
	 * @return string SVG data URI for the Shopify icon.
	 */
	private function get_menu_icon()
	{
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="512" height="512" fill="none" viewBox="0 0 512 512"><path fill="#fff" d="M331.838 73.704s-5.357 1.532-14.158 4.214c-1.53-4.98-3.826-10.728-6.887-16.858-9.949-19.156-24.872-29.501-42.474-29.501-1.148 0-2.296 0-3.827.383-.382-.766-1.148-1.15-1.53-1.916-7.653-8.428-17.602-12.26-29.464-11.877-22.959.767-45.918 17.241-64.285 46.743-13.01 20.689-22.959 46.742-25.638 67.048-26.402 8.046-44.77 13.793-45.152 14.176-13.393 4.214-13.776 4.597-15.306 17.241C80.82 172.935 46 443.043 46 443.043l289.282 50.191V72.937c-1.53.383-2.678.383-3.444.767m-66.963 20.689c-15.306 4.597-32.143 9.961-48.596 14.942 4.591-18.007 13.775-36.014 24.489-47.892 4.209-4.214 9.949-9.195 16.454-12.26 6.505 13.793 8.036 32.566 7.653 45.21M233.88 33.475q8.036 0 13.776 3.448c-6.123 3.065-12.245 8.046-17.985 13.793-14.54 15.708-25.637 40.229-30.229 63.6-13.775 4.214-27.551 8.429-40.178 12.26 8.036-36.398 39.03-91.952 74.616-93.101m-44.769 210.723c1.53 24.52 66.198 29.884 70.024 87.737 2.679 45.593-24.107 76.626-62.754 78.925-46.683 3.065-72.321-24.52-72.321-24.52l9.949-42.145s25.638 19.54 46.301 18.007c13.392-.766 18.367-11.877 17.984-19.539-1.913-32.183-54.719-30.268-58.162-83.14-3.062-44.06 26.02-88.887 90.305-93.101 24.872-1.533 37.499 4.597 37.499 4.597l-14.541 55.171s-16.453-7.662-35.969-6.13c-28.316 1.916-28.698 19.923-28.315 24.138m91.07-154.403c0-11.494-1.531-27.968-6.888-41.761 17.602 3.448 26.02 22.988 29.847 34.865q-10.332 2.873-22.959 6.896m64.667 401.906L465 461.817s-51.658-349.8-52.04-352.099c-.383-2.299-2.296-3.831-4.209-3.831-1.914 0-35.587-.767-35.587-.767s-20.663-19.922-28.316-27.585z"/></svg>';

		// Encode as base64 data URI.
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		return 'data:image/svg+xml;base64,' . base64_encode($svg);
	}

	/**
	 * Build UTM parameters query string
	 *
	 * @return string UTM parameters query string (empty if no parameters set).
	 */
	public static function get_utm_parameters()
	{
		$utm_params = array();

		$utm_source = get_option('prodshow_utm_source', '');
		$utm_medium = get_option('prodshow_utm_medium', '');
		$utm_campaign = get_option('prodshow_utm_campaign', '');

		if (!empty($utm_source)) {
			$utm_params['utm_source'] = $utm_source;
		}
		if (!empty($utm_medium)) {
			$utm_params['utm_medium'] = $utm_medium;
		}
		if (!empty($utm_campaign)) {
			$utm_params['utm_campaign'] = $utm_campaign;
		}

		if (empty($utm_params)) {
			return '';
		}

		return '?' . http_build_query($utm_params);
	}

	/**
	 * Left-side admin footer text — attribution + support + donate.
	 *
	 * Hooked only on plugin screens via maybe_setup_screen().
	 *
	 * @param string $footer_text The existing footer text.
	 * @return string Modified footer text.
	 */
	public function footer_text($footer_text)
	{
		$site_link = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url(self::site_url('admin-footer-website')),
			esc_html__('Products Showcase', 'products-showcase')
		);
		$author_link = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url(self::AUTHOR_URL),
			esc_html__('Hossein Karami', 'products-showcase')
		);
		$support_link = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url(self::support_url('admin-footer-support')),
			esc_html__('Contact support', 'products-showcase')
		);
		$donate_link = sprintf(
			'<a class="prodshow-footer-donate" href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url(self::donate_url('admin-footer-donate')),
			esc_html__('Donate', 'products-showcase')
		);

		return sprintf(
			/* translators: 1: plugin website link, 2: author link, 3: support link, 4: donate link */
			__('%1$s developed by %2$s. Need help? %3$s. Enjoying the plugin? %4$s.', 'products-showcase'),
			$site_link,
			$author_link,
			$support_link,
			$donate_link
		);
	}

	/**
	 * Right-side admin footer text — plugin version (overrides WP version).
	 *
	 * @param string $text Default version text.
	 * @return string
	 */
	public function footer_version($text)
	{
		return sprintf(
			/* translators: %s: plugin version number */
			esc_html__('Version %s', 'products-showcase'),
			esc_html(PRODSHOW_VERSION)
		);
	}
}



