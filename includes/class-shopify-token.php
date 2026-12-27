<?php
/**
 * Shopify Access Token Manager
 *
 * Stores, renews, and monitors the Shopify Admin API access token.
 *
 * Shopify apps created on or after December 1, 2026 must use expiring
 * offline access tokens: the access token lasts about an hour and is renewed
 * with a refresh token that is replaced on every use. Stores connected
 * through an older app keep their non-expiring token and never enter the
 * renewal path.
 *
 * @package ProductsShowcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PRODSHOW_Shopify_Token class
 */
class PRODSHOW_Shopify_Token {

	/**
	 * Option storing the access token.
	 */
	const OPTION_ACCESS_TOKEN = 'prodshow_shopify_access_token';

	/**
	 * Option storing the refresh token and expiry times (expiring tokens only).
	 */
	const OPTION_META = 'prodshow_shopify_token_meta';

	/**
	 * Option set while the store has to be reconnected by an administrator.
	 */
	const OPTION_NEEDS_RECONNECT = 'prodshow_shopify_needs_reconnect';

	/**
	 * Option used as a lock so only one process renews the token at a time.
	 */
	const OPTION_LOCK = 'prodshow_token_refresh_lock';

	/**
	 * Transient that pauses renewal attempts after a temporary failure.
	 */
	const BACKOFF_TRANSIENT = 'prodshow_shopify_refresh_backoff';

	/**
	 * Cron hook that keeps the 90-day refresh token alive on quiet sites.
	 */
	const CRON_HOOK = 'prodshow_keep_token_alive';

	/**
	 * Renew the access token this many seconds before it expires.
	 */
	const EXPIRY_MARGIN = 5 * MINUTE_IN_SECONDS;

	/**
	 * Seconds after which a lock left behind by a crashed process is ignored.
	 */
	const LOCK_TIMEOUT = MINUTE_IN_SECONDS;

	/**
	 * Phrase Shopify returns when it rejects a non-expiring token.
	 */
	const NON_EXPIRING_REJECTED = 'Non-expiring access tokens are no longer accepted';

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'maybe_schedule_keep_alive' ) );
		add_action( self::CRON_HOOK, array( $this, 'keep_alive' ) );
		add_action( 'admin_notices', array( $this, 'maybe_render_reconnect_notice' ) );
	}

	/**
	 * Request a token from Shopify's OAuth token endpoint
	 *
	 * @param string $shop_url The store's myshopify.com domain.
	 * @param array  $params   Grant parameters, including the app credentials.
	 * @return array|WP_Error Token response, or WP_Error with the HTTP status as its data.
	 */
	public static function request_token( $shop_url, $params ) {
		$response = wp_remote_post(
			"https://{$shop_url}/admin/oauth/access_token",
			array(
				'headers' => array( 'Accept' => 'application/json' ),
				'body'    => $params,
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'request_failed',
				sprintf(
					/* translators: %s: Error message */
					__( 'Failed to connect to Shopify: %s', 'products-showcase' ),
					$response->get_error_message()
				),
				0
			);
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $status ) {
			$message = $body['error_description'] ?? $body['error'] ?? __( 'Unknown error from Shopify', 'products-showcase' );
			return new WP_Error( 'token_error', $message, $status );
		}

		if ( empty( $body['access_token'] ) ) {
			return new WP_Error( 'no_token', __( 'No access token received from Shopify.', 'products-showcase' ), $status );
		}

		return $body;
	}

	/**
	 * Store a token response from Shopify
	 *
	 * @param array $token Token response from request_token().
	 */
	public static function store( $token ) {
		if ( ! empty( $token['refresh_token'] ) && ! empty( $token['expires_in'] ) ) {
			update_option(
				self::OPTION_META,
				array(
					'refresh_token' => $token['refresh_token'],
					'expires_at'    => time() + (int) $token['expires_in'],
				),
				false
			);
		} else {
			delete_option( self::OPTION_META );
		}

		update_option( self::OPTION_ACCESS_TOKEN, $token['access_token'] );
		delete_option( self::OPTION_NEEDS_RECONNECT );
		delete_transient( self::BACKOFF_TRANSIENT );
	}

	/**
	 * Remove the stored tokens and everything that depends on them
	 */
	public static function delete() {
		delete_option( self::OPTION_ACCESS_TOKEN );
		delete_option( self::OPTION_META );
		delete_option( self::OPTION_NEEDS_RECONNECT );
		delete_transient( self::BACKOFF_TRANSIENT );
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Get an access token that is ready to use, renewing it when needed
	 *
	 * @param bool $force Retry even when an earlier renewal failed.
	 * @return string|WP_Error Access token or WP_Error.
	 */
	public static function get_access_token( $force = false ) {
		$token = get_option( self::OPTION_ACCESS_TOKEN, '' );

		if ( empty( $token ) ) {
			return new WP_Error( 'missing_credentials', __( 'Shopify API credentials not configured', 'products-showcase' ) );
		}

		$meta = self::get_meta();

		if ( ! self::is_due_for_renewal( $meta ) ) {
			return $token;
		}

		$expired = time() >= $meta['expires_at'];
		$renewed = self::refresh( $token, $expired, $force );

		// Renewal starts before the token expires, so a failed attempt can
		// fall back to the current token while it still works.
		if ( is_wp_error( $renewed ) && ! $expired ) {
			return $token;
		}

		return $renewed;
	}

	/**
	 * Send a GraphQL request to the Admin API with a valid access token
	 *
	 * @param array $payload GraphQL payload (query and optional variables).
	 * @param int   $timeout Request timeout in seconds.
	 * @param bool  $force   Retry even when an earlier token renewal failed.
	 * @return array|WP_Error HTTP response, or WP_Error when the request failed
	 *                        or Shopify rejected the access token.
	 */
	public static function admin_request( $payload, $timeout = 30, $force = false ) {
		$token = self::get_access_token( $force );
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$response = self::post_graphql( $token, $payload, $timeout );
		$status   = (int) wp_remote_retrieve_response_code( $response );

		// An expiring token can be retired before its time, for example when
		// another process has just renewed it. Renew once and try again.
		if ( 401 === $status && self::get_meta() ) {
			$token = self::refresh( $token, true, $force );
			if ( is_wp_error( $token ) ) {
				return $token;
			}

			$response = self::post_graphql( $token, $payload, $timeout );
			$status   = (int) wp_remote_retrieve_response_code( $response );
		}

		$rejected = 401 === $status
			|| ( 403 === $status && false !== strpos( wp_remote_retrieve_body( $response ), self::NON_EXPIRING_REJECTED ) );

		if ( $rejected ) {
			self::flag_reconnect();
			return self::reconnect_error();
		}

		if ( 200 === $status ) {
			self::clear_reconnect();
		}

		return $response;
	}

	/**
	 * Whether an administrator has to reconnect the store
	 *
	 * @return bool
	 */
	public static function needs_reconnect() {
		return (bool) get_option( self::OPTION_NEEDS_RECONNECT );
	}

	/**
	 * Record that the store has to be reconnected
	 */
	public static function flag_reconnect() {
		if ( self::needs_reconnect() ) {
			return;
		}

		update_option( self::OPTION_NEEDS_RECONNECT, time() );

		// Make the settings page re-test instead of showing a cached success.
		delete_transient( 'prodshow_shopify_connection_status' );
	}

	/**
	 * Record that the connection works again
	 */
	public static function clear_reconnect() {
		if ( self::needs_reconnect() ) {
			delete_option( self::OPTION_NEEDS_RECONNECT );
		}
	}

	/**
	 * Schedule the weekly renewal for stores that use an expiring token
	 */
	public function maybe_schedule_keep_alive() {
		if ( self::get_meta() && ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + WEEK_IN_SECONDS, 'weekly', self::CRON_HOOK );
		}
	}

	/**
	 * Renew the token from cron
	 *
	 * Normal traffic renews the token as needed. This covers sites that make
	 * no API calls for a long time, whose refresh token would otherwise
	 * expire after 90 days.
	 */
	public function keep_alive() {
		self::get_access_token( true );
	}

	/**
	 * Tell administrators when the store has to be reconnected
	 *
	 * Not shown on the plugin's own settings page, which already displays
	 * the failed connection and the reconnect form.
	 */
	public function maybe_render_reconnect_notice() {
		if ( ! current_user_can( 'manage_options' ) || ! self::needs_reconnect() ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		?>
		<div class="notice notice-error">
			<p>
				<strong><?php esc_html_e( 'Products Showcase needs to be reconnected to Shopify.', 'products-showcase' ); ?></strong>
				<?php esc_html_e( 'Shopify no longer accepts the current connection, so your products may stop showing on this site. This also happens when another site connects with the same Shopify app, so use a separate app for each site.', 'products-showcase' ); ?>
			</p>
			<p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=products-showcase' ) ); ?>" class="button button-primary">
					<?php esc_html_e( 'Reconnect your store', 'products-showcase' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Get the refresh token and expiry time
	 *
	 * @return array|null Token details, or null for a non-expiring token.
	 */
	private static function get_meta() {
		$meta = get_option( self::OPTION_META );

		return is_array( $meta ) && ! empty( $meta['refresh_token'] ) && ! empty( $meta['expires_at'] ) ? $meta : null;
	}

	/**
	 * Whether the access token has expired or is about to
	 *
	 * @param array|null $meta Token details from get_meta().
	 * @return bool
	 */
	private static function is_due_for_renewal( $meta ) {
		return $meta && time() >= $meta['expires_at'] - self::EXPIRY_MARGIN;
	}

	/**
	 * Exchange the refresh token for a new access token
	 *
	 * Shopify replaces the refresh token on every use, so two processes must
	 * never renew at the same time: the lock lets one do it while the others
	 * reuse its result.
	 *
	 * @param string $stale_token The access token that needs replacing.
	 * @param bool   $wait        Wait for a renewal that is already running.
	 * @param bool   $force       Retry even when an earlier renewal failed.
	 * @return string|WP_Error New access token or WP_Error.
	 */
	private static function refresh( $stale_token, $wait, $force ) {
		if ( ! $force ) {
			if ( self::needs_reconnect() ) {
				return self::reconnect_error();
			}
			if ( get_transient( self::BACKOFF_TRANSIENT ) ) {
				return self::temporary_error();
			}
		}

		$lock = self::acquire_lock();
		if ( ! $lock ) {
			return $wait ? self::wait_for_renewal( $stale_token ) : self::temporary_error();
		}

		try {
			// Another process may have finished renewing just before this one
			// got the lock.
			$renewed = self::get_renewed_token( $stale_token );
			if ( $renewed ) {
				return $renewed;
			}

			$meta = self::get_meta();
			if ( ! $meta ) {
				return self::reconnect_error();
			}

			$result = self::request_token(
				get_option( 'prodshow_shopify_url', '' ),
				array(
					'client_id'     => get_option( 'prodshow_shopify_client_id', '' ),
					'client_secret' => get_option( 'prodshow_shopify_client_secret', '' ),
					'grant_type'    => 'refresh_token',
					'refresh_token' => $meta['refresh_token'],
				)
			);

			// The store may have been disconnected or reconnected while the
			// request was running; that newer state wins.
			self::flush_option_cache();
			$current = self::get_meta();
			if ( ! $current || $current['refresh_token'] !== $meta['refresh_token'] ) {
				return self::get_renewed_token( $stale_token ) ?: self::temporary_error();
			}

			if ( ! is_wp_error( $result ) ) {
				self::store( $result );
				return $result['access_token'];
			}

			// 400 and 401 are final: the refresh token or the app credentials
			// are no longer valid. Anything else is safe to retry later.
			if ( in_array( (int) $result->get_error_data(), array( 400, 401 ), true ) ) {
				self::flag_reconnect();
				return self::reconnect_error();
			}

			set_transient( self::BACKOFF_TRANSIENT, 1, MINUTE_IN_SECONDS );
			return self::temporary_error();
		} finally {
			self::release_lock( $lock );
		}
	}

	/**
	 * Wait briefly for another process to finish renewing the token
	 *
	 * @param string $stale_token The access token that needs replacing.
	 * @return string|WP_Error New access token or WP_Error.
	 */
	private static function wait_for_renewal( $stale_token ) {
		for ( $i = 0; $i < 10; $i++ ) {
			usleep( 500000 );

			// Read the lock first: once it is gone, the result is stored.
			$running = null !== self::read_lock();
			$renewed = self::get_renewed_token( $stale_token );

			if ( $renewed ) {
				return $renewed;
			}
			if ( ! $running ) {
				break;
			}
		}

		return self::needs_reconnect() ? self::reconnect_error() : self::temporary_error();
	}

	/**
	 * Get the token another process stored in the meantime, if any
	 *
	 * @param string $stale_token The access token that needs replacing.
	 * @return string New access token, or an empty string when there is none.
	 */
	private static function get_renewed_token( $stale_token ) {
		self::flush_option_cache();

		$token = get_option( self::OPTION_ACCESS_TOKEN, '' );

		return $token !== $stale_token && ! self::is_due_for_renewal( self::get_meta() ) ? $token : '';
	}

	/**
	 * Drop cached options so the next read sees other processes' changes
	 */
	private static function flush_option_cache() {
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		wp_cache_delete( self::OPTION_ACCESS_TOKEN, 'options' );
		wp_cache_delete( self::OPTION_META, 'options' );
		wp_cache_delete( self::OPTION_NEEDS_RECONNECT, 'options' );
	}

	/**
	 * Try to take the renewal lock
	 *
	 * Uses direct queries because the lock depends on the database's unique
	 * option_name key; get_option() and add_option() go through a cache that
	 * two processes can both read as empty.
	 *
	 * @return string|false Lock value to pass to release_lock(), false when taken.
	 */
	private static function acquire_lock() {
		global $wpdb;

		$value = time() . ':' . wp_generate_password( 12, false );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic lock, must bypass the cache.
		$inserted = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", self::OPTION_LOCK, $value ) );
		if ( $inserted ) {
			return $value;
		}

		$existing = self::read_lock();
		if ( null === $existing || (int) $existing > time() - self::LOCK_TIMEOUT ) {
			return false;
		}

		// Take over an abandoned lock. Matching the old value means only one
		// of several waiting processes can succeed.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic lock, must bypass the cache.
		$taken = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", $value, self::OPTION_LOCK, $existing ) );

		return $taken ? $value : false;
	}

	/**
	 * Read the current lock value
	 *
	 * @return string|null Lock value, null when unlocked.
	 */
	private static function read_lock() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic lock, must bypass the cache.
		return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::OPTION_LOCK ) );
	}

	/**
	 * Release the renewal lock
	 *
	 * @param string $value Lock value returned by acquire_lock().
	 */
	private static function release_lock( $value ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic lock, must bypass the cache.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::OPTION_LOCK, $value ) );
	}

	/**
	 * Send one GraphQL request to the Admin API
	 *
	 * @param string $token   Access token.
	 * @param array  $payload GraphQL payload.
	 * @param int    $timeout Request timeout in seconds.
	 * @return array|WP_Error HTTP response or WP_Error.
	 */
	private static function post_graphql( $token, $payload, $timeout ) {
		$shop_url = trim( get_option( 'prodshow_shopify_url', '' ) );

		return wp_remote_post(
			"https://{$shop_url}/admin/api/" . PRODSHOW_SHOPIFY_API_VERSION . '/graphql.json',
			array(
				'headers' => array(
					'X-Shopify-Access-Token' => $token,
					'Content-Type'           => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
				'timeout' => $timeout,
			)
		);
	}

	/**
	 * Error for a connection only an administrator can restore
	 *
	 * @return WP_Error
	 */
	private static function reconnect_error() {
		return new WP_Error(
			'reconnect_required',
			__( 'Shopify no longer accepts this connection. This also happens when another site connects with the same Shopify app. Go to the Shopify Products settings page to connect your store again.', 'products-showcase' )
		);
	}

	/**
	 * Error for a renewal that can be retried
	 *
	 * @return WP_Error
	 */
	private static function temporary_error() {
		return new WP_Error(
			'token_refresh_failed',
			__( 'Could not renew the Shopify connection right now. The plugin will try again automatically.', 'products-showcase' )
		);
	}
}
