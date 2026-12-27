<?php
/**
 * Shopify Quick Connect
 *
 * Reads products from Shopify's public Storefront API, which needs no app and
 * no access token. It only sees what a visitor of the online store sees, so
 * password-protected stores have to connect with a Shopify app instead.
 *
 * @package ProductsShowcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PRODSHOW_Shopify_Storefront class
 */
class PRODSHOW_Shopify_Storefront {

	/**
	 * Option set while the store is connected through Quick Connect.
	 */
	const OPTION_ACTIVE = 'prodshow_quick_connect';

	/**
	 * Transient that pauses requests after Shopify refused or failed one.
	 */
	const BACKOFF_TRANSIENT = 'prodshow_shopify_storefront_backoff';

	/**
	 * Transient carrying the result of a new connection to the settings page.
	 */
	const NOTICE_TRANSIENT = 'prodshow_quick_connect_notice';

	/**
	 * Nonce action for the settings page form.
	 */
	const NONCE_ACTION = 'prodshow_quick_connect';

	/**
	 * How many products to request per batched nodes() call.
	 */
	const BATCH_SIZE = 50;

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'wp_ajax_prodshow_quick_connect', array( $this, 'ajax_quick_connect' ) );
	}

	/**
	 * Whether products are read through Quick Connect
	 *
	 * An app connection always wins when both are present.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return get_option( self::OPTION_ACTIVE ) && ! get_option( 'prodshow_shopify_access_token' );
	}

	/**
	 * AJAX handler for the Quick Connect form
	 */
	public function ajax_quick_connect() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized access', 'products-showcase' ) ) );
		}

		$address = isset( $_POST['shop_url'] ) ? sanitize_text_field( wp_unslash( $_POST['shop_url'] ) ) : '';
		$result  = self::connect( $address );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'code'    => $result->get_error_code(),
					'message' => $result->get_error_message(),
				)
			);
		}

		set_transient( self::NOTICE_TRANSIENT, $result['has_products'] ? 'connected' : 'empty', MINUTE_IN_SECONDS );

		wp_send_json_success( array( 'redirect_url' => admin_url( 'admin.php?page=products-showcase&prodshow_connected=1' ) ) );
	}

	/**
	 * Connect to a store by its address
	 *
	 * Nothing is saved unless the store answers.
	 *
	 * @param string $address Store address as typed by the user.
	 * @return array|WP_Error Array with a has_products flag, or WP_Error.
	 */
	public static function connect( $address ) {
		$shop = self::resolve_shop_domain( $address );
		if ( is_wp_error( $shop ) ) {
			return $shop;
		}

		$response = self::send( $shop, array( 'query' => '{ shop { name } products(first: 1) { nodes { id } } }' ), 15 );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['data']['shop']['name'] ) ) {
			return new WP_Error(
				'unexpected_response',
				$body['errors'][0]['message'] ?? __( 'Shopify returned an unexpected answer. Please try again.', 'products-showcase' )
			);
		}

		// Quick Connect replaces an app connection that no longer works.
		PRODSHOW_Shopify_Token::delete();
		update_option( 'prodshow_shopify_url', $shop );
		update_option( self::OPTION_ACTIVE, 1 );
		delete_transient( self::BACKOFF_TRANSIENT );
		PRODSHOW_Shopify_API::clear_cache();
		PRODSHOW_Review_Request::record_first_connection();

		return array( 'has_products' => ! empty( $body['data']['products']['nodes'] ) );
	}

	/**
	 * Forget the Quick Connect store
	 */
	public static function delete() {
		delete_option( self::OPTION_ACTIVE );
		delete_transient( self::BACKOFF_TRANSIENT );
	}

	/**
	 * Find a store's myshopify.com domain from whatever address the user has
	 *
	 * Accepts the myshopify.com domain, the bare store name, the Shopify
	 * admin URL, and the store's own domain.
	 *
	 * @param string $address Store address as typed by the user.
	 * @return string|WP_Error The myshopify.com domain or WP_Error.
	 */
	public static function resolve_shop_domain( $address ) {
		$address = strtolower( trim( $address ) );

		if ( '' === $address ) {
			return new WP_Error( 'missing_address', __( 'Enter your store address first.', 'products-showcase' ) );
		}

		if ( preg_match( '#^(?:https?://)?admin\.shopify\.com/store/([a-z0-9][a-z0-9-]*)#', $address, $matches ) ) {
			return $matches[1] . '.myshopify.com';
		}

		$host = wp_parse_url( preg_match( '#^https?://#', $address ) ? $address : 'https://' . $address, PHP_URL_HOST );

		if ( $host && preg_match( '/^[a-z0-9][a-z0-9-]*$/', $host ) ) {
			$host .= '.myshopify.com';
		}

		if ( self::is_shop_domain( $host ) ) {
			return $host;
		}

		// Shopify serves every store's public details, including its
		// myshopify.com domain, at /meta.json. wp_safe_remote_get() refuses
		// addresses on the local network.
		if ( $host && preg_match( '/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z][a-z0-9-]*[a-z0-9]$/', $host ) ) {
			$response = wp_safe_remote_get( 'https://' . $host . '/meta.json', array( 'timeout' => 15 ) );
			$body     = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( isset( $body['myshopify_domain'] ) && self::is_shop_domain( $body['myshopify_domain'] ) ) {
				return $body['myshopify_domain'];
			}
		}

		return new WP_Error(
			'store_not_found',
			__( 'No Shopify store was found at this address. Try the address that ends in .myshopify.com. You can find it in Shopify under Settings → Domains.', 'products-showcase' )
		);
	}

	/**
	 * Send a GraphQL request to the connected store
	 *
	 * @param array $payload GraphQL payload (query and optional variables).
	 * @param int   $timeout Request timeout in seconds.
	 * @param bool  $force   Try even when an earlier request has just failed.
	 * @return array|WP_Error HTTP response or WP_Error.
	 */
	public static function request( $payload, $timeout = 30, $force = false ) {
		if ( ! $force && get_transient( self::BACKOFF_TRANSIENT ) ) {
			return self::unavailable_error();
		}

		$response = self::send( get_option( 'prodshow_shopify_url', '' ), $payload, $timeout );

		if ( ! is_wp_error( $response ) ) {
			PRODSHOW_Shopify_Token::clear_reconnect();
			if ( $force ) {
				delete_transient( self::BACKOFF_TRANSIENT );
			}
			return $response;
		}

		// Stop asking for a minute, so a page full of visitors does not turn
		// one failed request into hundreds.
		set_transient( self::BACKOFF_TRANSIENT, 1, MINUTE_IN_SECONDS );

		// Only an administrator can fix these two.
		if ( in_array( $response->get_error_code(), array( 'store_locked', 'store_not_found' ), true ) ) {
			PRODSHOW_Shopify_Token::flag_reconnect();
		}

		return $response;
	}

	/**
	 * GraphQL selection for a product
	 *
	 * @param int $images   Number of images to request.
	 * @param int $variants Number of variants to request.
	 * @return string
	 */
	public static function product_fields( $images = 10, $variants = 50 ) {
		return '
			id
			title
			handle
			description
			productType
			availableForSale
			priceRange { minVariantPrice { amount currencyCode } maxVariantPrice { amount currencyCode } }
			options {
				id
				name
				optionValues {
					name
					swatch { color image { alt previewImage { url } } }
				}
			}
			images(first: ' . (int) $images . ') { edges { node { id url altText width height } } }
			variants(first: ' . (int) $variants . ') {
				edges {
					node {
						id
						title
						availableForSale
						price { amount }
						compareAtPrice { amount }
						sku
						image { url altText }
						selectedOptions { name value }
					}
				}
			}';
	}

	/**
	 * Convert a Storefront API product into the Admin API's structure
	 *
	 * The rest of the plugin, theme templates and the prodshow_product_data
	 * filter then see the same data for both kinds of connection.
	 *
	 * @param array $product Product node from the Storefront API.
	 * @return array Product node as the Admin API returns it.
	 */
	public static function to_admin_product( $product ) {
		// The Storefront API only returns published products.
		$product['status']                = 'ACTIVE';
		$product['priceRangeV2']          = $product['priceRange'] ?? array();
		$product['hasOutOfStockVariants'] = false;

		foreach ( $product['options'] ?? array() as $i => $option ) {
			$product['options'][ $i ]['values'] = array_column( $option['optionValues'] ?? array(), 'name' );

			foreach ( $option['optionValues'] ?? array() as $j => $value ) {
				if ( isset( $value['swatch']['image'] ) ) {
					$product['options'][ $i ]['optionValues'][ $j ]['swatch']['image'] = array(
						'alt'   => $value['swatch']['image']['alt'] ?? '',
						'image' => array( 'url' => $value['swatch']['image']['previewImage']['url'] ?? '' ),
					);
				}
			}
		}

		foreach ( $product['variants']['edges'] ?? array() as $i => $edge ) {
			$product['variants']['edges'][ $i ]['node']['price']          = $edge['node']['price']['amount'] ?? '0';
			$product['variants']['edges'][ $i ]['node']['compareAtPrice'] = $edge['node']['compareAtPrice']['amount'] ?? null;

			if ( empty( $edge['node']['availableForSale'] ) ) {
				$product['hasOutOfStockVariants'] = true;
			}
		}

		return $product;
	}

	/**
	 * Whether a value is a myshopify.com domain
	 *
	 * @param mixed $domain Value to check.
	 * @return bool
	 */
	private static function is_shop_domain( $domain ) {
		return is_string( $domain ) && 1 === preg_match( '/^[a-z0-9][a-z0-9-]*\.myshopify\.com$/', $domain );
	}

	/**
	 * Send one GraphQL request to a store's Storefront API
	 *
	 * @param string $shop    The store's myshopify.com domain.
	 * @param array  $payload GraphQL payload.
	 * @param int    $timeout Request timeout in seconds.
	 * @return array|WP_Error HTTP response with status 200, or WP_Error.
	 */
	private static function send( $shop, $payload, $timeout ) {
		// Shopify answers retired versions with the oldest supported one, so
		// this connection needs no version detection.
		$response = wp_remote_post(
			"https://{$shop}/api/" . PRODSHOW_SHOPIFY_API_VERSION_FALLBACK . '/graphql.json',
			array(
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $payload ),
				'timeout' => $timeout,
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'request_failed',
				sprintf(
					/* translators: %s: Error message */
					__( 'Failed to connect to Shopify: %s', 'products-showcase' ),
					$response->get_error_message()
				)
			);
		}

		$status = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 === $status ) {
			return $response;
		}

		if ( false !== strpos( wp_remote_retrieve_body( $response ), 'channel is locked' ) ) {
			return new WP_Error(
				'store_locked',
				__( 'This store is password protected, so its products are not public. Remove the password in Shopify under Online Store → Preferences, or connect with a Shopify app instead.', 'products-showcase' )
			);
		}

		if ( 404 === $status ) {
			return new WP_Error(
				'store_not_found',
				/* translators: %s: Store domain */
				sprintf( __( 'There is no Shopify store at %s. Check the address for typing mistakes.', 'products-showcase' ), $shop )
			);
		}

		return self::unavailable_error();
	}

	/**
	 * Error for a request that can be retried
	 *
	 * @return WP_Error
	 */
	private static function unavailable_error() {
		return new WP_Error(
			'store_unavailable',
			__( 'Shopify is not answering requests for this store right now. Please try again in a minute.', 'products-showcase' )
		);
	}
}
