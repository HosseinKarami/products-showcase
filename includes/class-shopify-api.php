<?php
/**
 * Shopify API Integration
 *
 * Handles all Shopify GraphQL API interactions and admin AJAX handlers
 *
 * @package ProductsShowcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PRODSHOW_Shopify_API class
 */
class PRODSHOW_Shopify_API {
	/**
	 * GraphQL selection set shared by the single-product and batched
	 * product queries. Collections use a lighter variant (fewer images
	 * and variants) to stay within Shopify's per-query cost limit.
	 */
	const PRODUCT_FIELDS = '
		id
		title
		handle
		description
		productType
		hasOutOfStockVariants
		status
		priceRangeV2 {
			minVariantPrice {
				amount
				currencyCode
			}
			maxVariantPrice {
				amount
				currencyCode
			}
		}
		options {
			id
			name
			values
			optionValues {
				swatch {
					color
					image {
						alt
						image {
							url
						}
					}
				}
			}
		}
		images(first: 10) {
			edges {
				node {
					id
					url
					altText
					width
					height
				}
			}
		}
		variantsCount {
			count
		}
		variants(first: 50) {
			edges {
				node {
					id
					title
					price
					compareAtPrice
					availableForSale
					sku
					image {
						url
						altText
					}
					selectedOptions {
						name
						value
					}
				}
			}
		}';

	/**
	 * Lighter selection than PRODUCT_FIELDS (fewer images/variants) so a
	 * full collection page stays within Shopify's per-query cost limit.
	 */
	const COLLECTION_PRODUCT_FIELDS = '
		id
		title
		handle
		description
		productType
		hasOutOfStockVariants
		status
		priceRangeV2 {
			minVariantPrice {
				amount
				currencyCode
			}
			maxVariantPrice {
				amount
				currencyCode
			}
		}
		images(first: 5) {
			edges {
				node {
					id
					url
					altText
					width
					height
				}
			}
		}
		options {
			id
			name
			values
			optionValues {
				swatch {
					color
					image {
						alt
						image {
							url
						}
					}
				}
			}
		}
		variantsCount {
			count
		}
		variants(first: 20) {
			edges {
				node {
					id
					title
					price
					compareAtPrice
					availableForSale
					image {
						url
						altText
					}
					selectedOptions {
						name
						value
					}
				}
			}
		}';

	/**
	 * Orders for collection products: Shopify's sort key, and whether to reverse it.
	 */
	const COLLECTION_SORTS = array(
		'newest'       => array( 'CREATED', true ),
		'best-selling' => array( 'BEST_SELLING', false ),
		'price-low'    => array( 'PRICE', false ),
		'price-high'   => array( 'PRICE', true ),
	);

	/**
	 * How many products to request per batched nodes() call.
	 *
	 * Shopify caps the cost of a single GraphQL query; with 50 variants and
	 * 10 images per product, five products stay comfortably under the cap.
	 */
	const BATCH_SIZE = 5;

	/**
	 * The store's myshopify.com domain
	 *
	 * @var string
	 */
	private $shop_url;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->shop_url = get_option( 'prodshow_shopify_url', '' );

		// Initialize hooks.
		add_action( 'wp_ajax_prodshow_search_shopify_products', array( $this, 'ajax_search_products' ) );
		add_action( 'wp_ajax_prodshow_search_shopify_collections', array( $this, 'ajax_search_collections' ) );
		add_action( 'wp_ajax_prodshow_get_shopify_product', array( $this, 'ajax_get_product' ) );
		add_action( 'wp_ajax_prodshow_get_shopify_collection', array( $this, 'ajax_get_collection' ) );
	}

	/**
	 * Whether a store is connected, through Quick Connect or a Shopify app
	 *
	 * @return bool
	 */
	public static function is_configured() {
		return get_option( 'prodshow_shopify_url' )
			&& ( get_option( 'prodshow_shopify_access_token' ) || PRODSHOW_Shopify_Storefront::is_active() );
	}

	/**
	 * Test the connection to the store
	 *
	 * @param int  $timeout Request timeout in seconds.
	 * @param bool $force   Try even when an earlier attempt has just failed.
	 * @return array Array with success, plus shop_name or message.
	 */
	public static function check_connection( $timeout = 15, $force = false ) {
		if ( ! self::is_configured() ) {
			return array(
				'success' => false,
				'message' => self::not_connected_error()->get_error_message(),
			);
		}

		$response = self::send_request( array( 'query' => '{ shop { name } }' ), $timeout, $force );

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
			);
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( isset( $body['data']['shop']['name'] ) ) {
			return array(
				'success'   => true,
				'shop_name' => $body['data']['shop']['name'],
			);
		}

		return array(
			'success' => false,
			'message' => $body['errors'][0]['message'] ?? __( 'Unable to verify connection.', 'products-showcase' ),
		);
	}

	/**
	 * Send a GraphQL request through the active connection
	 *
	 * @param array $payload GraphQL payload.
	 * @param int   $timeout Request timeout in seconds.
	 * @param bool  $force   Try even when an earlier attempt has just failed.
	 * @return array|WP_Error HTTP response or WP_Error.
	 */
	private static function send_request( $payload, $timeout = 30, $force = false ) {
		return PRODSHOW_Shopify_Storefront::is_active()
			? PRODSHOW_Shopify_Storefront::request( $payload, $timeout, $force )
			: PRODSHOW_Shopify_Token::admin_request( $payload, $timeout, $force );
	}

	/**
	 * AJAX handler for searching Shopify products
	 */
	public function ajax_search_products() {
		// Security check.
		check_ajax_referer( 'prodshow_shopify_search', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( 'Unauthorized access' );
		}

		$search_term = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';

		// Query Shopify API.
		$results = $this->search_products( $search_term );

		wp_send_json_success( $results );
	}

	/**
	 * AJAX handler for searching Shopify collections
	 */
	public function ajax_search_collections() {
		// Security check.
		check_ajax_referer( 'prodshow_shopify_search', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( 'Unauthorized access' );
		}

		$search_term = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';

		// Query Shopify API.
		$results = $this->search_collections( $search_term );

		wp_send_json_success( $results );
	}

	/**
	 * AJAX handler for getting a single Shopify product by ID
	 */
	public function ajax_get_product() {
		// Security check.
		check_ajax_referer( 'prodshow_shopify_search', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( 'Unauthorized access' );
		}

		$product_id = isset( $_GET['product_id'] ) ? sanitize_text_field( wp_unslash( $_GET['product_id'] ) ) : '';

		if ( empty( $product_id ) ) {
			wp_send_json_error( array( 'error' => 'Product ID is required' ) );
		}

		// Get product data.
		$product_data = $this->fetch_product_data( $product_id );

		if ( $product_data ) {
			$result = array(
				'product' => array(
					'id'       => $product_id,
					'title'    => $product_data['title'] ?? '',
					'handle'   => $product_data['handle'] ?? '',
					'image'    => isset( $product_data['images']['edges'][0]['node']['originalSrc'] ) ? $product_data['images']['edges'][0]['node']['originalSrc'] : '',
				),
			);
		} else {
			$result = array( 'error' => 'Product not found or API error' );
		}

		wp_send_json_success( $result );
	}

	/**
	 * AJAX handler for getting a single Shopify collection by ID
	 */
	public function ajax_get_collection() {
		// Security check.
		check_ajax_referer( 'prodshow_shopify_search', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( 'Unauthorized access' );
		}

		$collection_id = isset( $_GET['collection_id'] ) ? sanitize_text_field( wp_unslash( $_GET['collection_id'] ) ) : '';

		if ( empty( $collection_id ) ) {
			wp_send_json_error( array( 'error' => 'Collection ID is required' ) );
		}

		$collection_data = $this->fetch_collection_data( $collection_id );

		if ( $collection_data ) {
			wp_send_json_success( array( 'collection' => $collection_data ) );
		} else {
			wp_send_json_error( array( 'error' => 'Collection not found' ) );
		}
	}

	/**
	 * Search products via Shopify GraphQL API
	 *
	 * @param string $search_term The search term to use.
	 * @return array|WP_Error Array of matched products or WP_Error.
	 */
	public function search_products( $search_term ) {
		if ( ! self::is_configured() ) {
			return self::not_connected_error();
		}

		// The two APIs name the price range differently.
		$price_range = PRODSHOW_Shopify_Storefront::is_active() ? 'priceRange' : 'priceRangeV2';

		$query = 'query ProdshowSearchProducts($search: String!) {
			products(first: 10, query: $search) {
				edges {
					node {
						id
						title
						handle
						featuredImage {
							url(transform: {maxWidth: 50, maxHeight: 50})
						}
						' . $price_range . ' {
							minVariantPrice {
								amount
								currencyCode
							}
						}
					}
				}
			}
		}';

		$edges = $this->run_search( 'products', $query, $search_term );

		if ( is_wp_error( $edges ) ) {
			return $edges;
		}

		$products = array();
		foreach ( $edges as $edge ) {
			$node       = $edge['node'];
			$products[] = array(
				'id'       => $node['id'],
				'title'    => $node['title'],
				'handle'   => $node['handle'],
				'image'    => $node['featuredImage']['url'] ?? '',
				'price'    => $node[ $price_range ]['minVariantPrice']['amount'] ?? '',
				'currency' => $node[ $price_range ]['minVariantPrice']['currencyCode'] ?? '',
			);
		}

		return $products;
	}

	/**
	 * Search collections via Shopify GraphQL API
	 *
	 * @param string $search_term The search term to use.
	 * @return array|WP_Error Array of matched collections or WP_Error.
	 */
	public function search_collections( $search_term ) {
		if ( ! self::is_configured() ) {
			return self::not_connected_error();
		}

		// Note: productsCount is a Count object in API 2025-10+, needs subfield
		// selection. The Storefront API has no such field.
		$products_count_field = PRODSHOW_Shopify_Storefront::is_active() ? '' : 'productsCount { count }';

		$query = 'query ProdshowSearchCollections($search: String!) {
			collections(first: 10, query: $search) {
				edges {
					node {
						id
						title
						handle
						image {
							url(transform: {maxWidth: 50, maxHeight: 50})
						}
						' . $products_count_field . '
					}
				}
			}
		}';

		$edges = $this->run_search( 'collections', $query, $search_term );

		if ( is_wp_error( $edges ) ) {
			return $edges;
		}

		$collections = array();
		foreach ( $edges as $edge ) {
			$node       = $edge['node'];
			$collection = array(
				'id'     => $node['id'],
				'title'  => $node['title'],
				'handle' => $node['handle'],
				'image'  => $node['image']['url'] ?? '',
			);

			if ( isset( $node['productsCount']['count'] ) ) {
				$collection['productsCount'] = $node['productsCount']['count'];
			}

			$collections[] = $collection;
		}

		return $collections;
	}

	/**
	 * Search products or collections by title
	 *
	 * The search text is always passed as a GraphQL variable, never
	 * interpolated into the query.
	 *
	 * @param string $type        Result field: 'products' or 'collections'.
	 * @param string $query       GraphQL query with a $search variable.
	 * @param string $search_term Text typed by the user.
	 * @return array|WP_Error Result edges or WP_Error.
	 */
	private function run_search( $type, $query, $search_term ) {
		if ( PRODSHOW_Shopify_Storefront::is_active() ) {
			// The Storefront API only matches the beginning of a word, and
			// punctuation has a meaning in its search syntax. Only apostrophes
			// inside a word are kept. When no title matches, the second search
			// is looser and also looks at the other fields.
			$title    = trim( (string) preg_replace( "/(?<![\p{L}\p{N}])['’]|['’](?![\p{L}\p{N}])|[^\p{L}\p{M}\p{N}'’]+/u", ' ', strtolower( $search_term ) ) );
			$searches = '' === $title ? array() : array( 'title:' . $title . '*', str_replace( array( "'", '’' ), ' ', $title ) . '*' );
		} else {
			// Strip quotes/backslashes so the term can't break Shopify's search syntax.
			$searches = array( 'title:*' . trim( str_replace( array( '"', '\\' ), '', $search_term ) ) . '*' );
		}

		$edges = array();

		foreach ( $searches as $search ) {
			$response = $this->execute_graphql_query( $query, array( 'search' => $search ) );

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$edges = $response['data'][ $type ]['edges'] ?? array();

			if ( ! empty( $edges ) ) {
				break;
			}
		}

		return $edges;
	}

	/**
	 * Fetch product data from Shopify
	 *
	 * @param string $product_id The Shopify product ID.
	 * @return array|null Product data or null if not found.
	 */
	public function fetch_product_data( $product_id ) {
		if ( empty( $product_id ) ) {
			return null;
		}

		// Ensure product ID is properly formatted.
		if ( strpos( $product_id, 'gid://' ) === false ) {
			$product_id = "gid://shopify/Product/{$product_id}";
		}

		// Check for cached data.
		$cache_key   = $this->get_cache_key( 'product_' . md5( $product_id ) );
		$cached_data = get_transient( $cache_key );

		if ( false !== $cached_data ) {
			return $cached_data;
		}

		// Fetch from API. The id is passed as a GraphQL variable, never
		// interpolated into the query string.
		$query = 'query ProdshowGetProduct($id: ID!) {
			product(id: $id) {' . self::product_fields() . '
			}
		}';

		$response = $this->execute_graphql_query( $query, array( 'id' => $product_id ) );

		if ( is_wp_error( $response ) ) {
			return null;
		}

		if ( empty( $response['data']['product'] ) ) {
			return null;
		}

		$result = $this->normalize_product( $response['data']['product'] );

		// Cache the result.
		set_transient( $cache_key, $result, $this->get_cache_duration() );

		return $result;
	}

	/**
	 * Fetch multiple products in batched nodes() calls
	 *
	 * Products already in the cache are served from it; the rest are fetched
	 * in batches of BATCH_SIZE per API call instead of one call per product.
	 *
	 * @param string[] $product_ids Shopify product IDs (numeric or full gid).
	 * @return array Normalized product data arrays, in the requested order.
	 */
	public function fetch_products_data( $product_ids ) {
		// Normalize to gids, drop empties and duplicates, keep the requested order.
		$gids = array();
		foreach ( (array) $product_ids as $product_id ) {
			if ( empty( $product_id ) || ! is_string( $product_id ) ) {
				continue;
			}

			if ( strpos( $product_id, 'gid://' ) === false ) {
				$product_id = "gid://shopify/Product/{$product_id}";
			}

			if ( ! in_array( $product_id, $gids, true ) ) {
				$gids[] = $product_id;
			}
		}

		if ( empty( $gids ) ) {
			return array();
		}

		$products = array();
		$missing  = array();

		foreach ( $gids as $gid ) {
			$cached = get_transient( $this->get_cache_key( 'product_' . md5( $gid ) ) );

			if ( false !== $cached ) {
				$products[ $gid ] = $cached;
			} else {
				$missing[] = $gid;
			}
		}

		$batch_size = PRODSHOW_Shopify_Storefront::is_active() ? PRODSHOW_Shopify_Storefront::BATCH_SIZE : self::BATCH_SIZE;

		foreach ( array_chunk( $missing, $batch_size ) as $chunk ) {
			$fetched = $this->fetch_products_batch( $chunk );

			if ( false === $fetched ) {
				// Batch failed (e.g. cost limit on unusually heavy products):
				// fall back to fetching this chunk one product at a time.
				foreach ( $chunk as $gid ) {
					$product_data = $this->fetch_product_data( $gid );
					if ( $product_data ) {
						$products[ $gid ] = $product_data;
					}
				}
				continue;
			}

			$cache_duration = $this->get_cache_duration();

			foreach ( $fetched as $gid => $product_data ) {
				$products[ $gid ] = $product_data;
				set_transient( $this->get_cache_key( 'product_' . md5( $gid ) ), $product_data, $cache_duration );
			}
		}

		// Return in the requested order, skipping products that don't exist.
		$ordered = array();
		foreach ( $gids as $gid ) {
			if ( isset( $products[ $gid ] ) ) {
				$ordered[] = $products[ $gid ];
			}
		}

		return $ordered;
	}

	/**
	 * GraphQL selection for a product, for the API behind the active connection
	 *
	 * @return string
	 */
	private static function product_fields() {
		return PRODSHOW_Shopify_Storefront::is_active() ? PRODSHOW_Shopify_Storefront::product_fields() : self::PRODUCT_FIELDS;
	}

	/**
	 * Error returned while no store is connected
	 *
	 * @return WP_Error
	 */
	private static function not_connected_error() {
		return new WP_Error(
			'missing_credentials',
			__( 'No Shopify store is connected yet. Connect one on the Shopify Products settings page.', 'products-showcase' )
		);
	}

	/**
	 * Fetch one batch of products via nodes()
	 *
	 * @param string[] $gids Product gids.
	 * @return array|false Map of gid => normalized product data, false on API error.
	 */
	private function fetch_products_batch( $gids ) {
		$query = 'query ProdshowGetProducts($ids: [ID!]!) {
			nodes(ids: $ids) {
				... on Product {' . self::product_fields() . '
				}
			}
		}';

		$response = $this->execute_graphql_query( $query, array( 'ids' => array_values( $gids ) ) );

		if ( is_wp_error( $response ) || ! isset( $response['data']['nodes'] ) || ! is_array( $response['data']['nodes'] ) ) {
			return false;
		}

		$products = array();

		foreach ( $response['data']['nodes'] as $node ) {
			// Unknown ids come back as null, non-product ids as empty objects.
			if ( empty( $node['id'] ) ) {
				continue;
			}

			$products[ $node['id'] ] = $this->normalize_product( $node );
		}

		return $products;
	}

	/**
	 * Normalize a raw GraphQL product node into the plugin's product shape
	 *
	 * Single source of truth for the structure consumed by the templates,
	 * used by the single, batched, and collection fetch paths alike.
	 *
	 * @param array $product_data Raw product node from the GraphQL response.
	 * @return array Normalized product data.
	 */
	private function normalize_product( $product_data ) {
		if ( PRODSHOW_Shopify_Storefront::is_active() ) {
			$product_data = PRODSHOW_Shopify_Storefront::to_admin_product( $product_data );
		}

		$result = array(
			'id'                    => $product_data['id'] ?? '',
			'title'                 => $product_data['title'] ?? '',
			'handle'                => $product_data['handle'] ?? '',
			'description'           => $product_data['description'] ?? '',
			'productType'           => $product_data['productType'] ?? '',
			'hasOutOfStockVariants' => $product_data['hasOutOfStockVariants'] ?? false,
			'availableForSale'      => self::is_available( $product_data ),
			'status'                => $product_data['status'] ?? '',
			'priceRange'            => $product_data['priceRangeV2'] ?? array(),
			'options'               => $product_data['options'] ?? array(),
			'images'                => array(
				'edges' => array(),
			),
			'variants'              => array(
				'edges' => array(),
			),
		);

		// Process images.
		if ( ! empty( $product_data['images']['edges'] ) ) {
			foreach ( $product_data['images']['edges'] as $edge ) {
				$result['images']['edges'][] = array(
					'node' => array(
						'id'          => $edge['node']['id'] ?? '',
						'originalSrc' => $edge['node']['url'] ?? '',
						'altText'     => $edge['node']['altText'] ?? '',
						'width'       => $edge['node']['width'] ?? 0,
						'height'      => $edge['node']['height'] ?? 0,
					),
				);
			}
		}

		// Variant prices come back as bare Money strings in the shop currency;
		// take the currency code from the product's price range.
		$variant_currency = $product_data['priceRangeV2']['minVariantPrice']['currencyCode'] ?? 'USD';

		// Process variants.
		if ( ! empty( $product_data['variants']['edges'] ) ) {
			foreach ( $product_data['variants']['edges'] as $edge ) {
				$node    = $edge['node'];
				$variant = array(
					'id'               => $node['id'] ?? '',
					'title'            => $node['title'] ?? '',
					'price'            => array(
						'amount'       => $node['price'] ?? '0',
						'currencyCode' => $variant_currency,
					),
					'compareAtPrice'   => null,
					'availableForSale' => $node['availableForSale'] ?? true,
					'sku'              => $node['sku'] ?? '',
					'image'            => null,
					'selectedOptions'  => $node['selectedOptions'] ?? array(),
				);

				if ( ! empty( $node['compareAtPrice'] ) ) {
					$variant['compareAtPrice'] = array(
						'amount'       => $node['compareAtPrice'],
						'currencyCode' => $variant_currency,
					);
				}

				if ( ! empty( $node['image']['url'] ) ) {
					$variant['image'] = array(
						'url'     => $node['image']['url'],
						'altText' => $node['image']['altText'] ?? '',
					);
				}

				$result['variants']['edges'][] = array( 'node' => $variant );
			}
		}

		return $result;
	}

	/**
	 * Whether at least one variant of a product can be bought
	 *
	 * @param array $product_data Product node in the Admin API's structure.
	 * @return bool
	 */
	private static function is_available( $product_data ) {
		// The Storefront API answers this for the whole product.
		if ( isset( $product_data['availableForSale'] ) ) {
			return (bool) $product_data['availableForSale'];
		}

		$variants = $product_data['variants']['edges'] ?? array();

		foreach ( $variants as $edge ) {
			if ( $edge['node']['availableForSale'] ?? true ) {
				return true;
			}
		}

		// Only the first variants are requested. When there are more, one of
		// them may still be available.
		return empty( $variants ) || ( $product_data['variantsCount']['count'] ?? 0 ) > count( $variants );
	}

	/**
	 * Fetch collection products from Shopify
	 *
	 * @param string $collection_id The Shopify collection ID.
	 * @param int    $limit         Number of products to fetch.
	 * @param string $sort          Order, a key of COLLECTION_SORTS. Anything
	 *                              else keeps the collection's own order.
	 * @return array Array of products.
	 */
	public function fetch_collection_products( $collection_id, $limit = 12, $sort = 'default' ) {
		if ( empty( $collection_id ) ) {
			return array();
		}

		// Ensure collection ID is properly formatted.
		if ( strpos( $collection_id, 'gid://' ) === false ) {
			$collection_id = "gid://shopify/Collection/{$collection_id}";
		}

		// Check for cached data.
		$sort_key    = self::COLLECTION_SORTS[ $sort ] ?? null;
		$cache_key   = $this->get_cache_key( 'collection_products_' . md5( $collection_id . $limit . ( $sort_key ? $sort : '' ) ) );
		$cached_data = get_transient( $cache_key );

		if ( false !== $cached_data ) {
			return $cached_data;
		}

		$fields = PRODSHOW_Shopify_Storefront::is_active() ? PRODSHOW_Shopify_Storefront::product_fields( 5, 20 ) : self::COLLECTION_PRODUCT_FIELDS;

		$query = 'query ProdshowGetCollectionProducts($id: ID!, $first: Int!, $sortKey: ProductCollectionSortKeys, $reverse: Boolean) {
			collection(id: $id) {
				products(first: $first, sortKey: $sortKey, reverse: $reverse) {
					edges {
						node {' . $fields . '
						}
					}
				}
			}
		}';

		$response = $this->execute_graphql_query(
			$query,
			array(
				'id'      => $collection_id,
				'first'   => absint( $limit ),
				'sortKey' => $sort_key[0] ?? 'COLLECTION_DEFAULT',
				'reverse' => $sort_key[1] ?? false,
			)
		);

		if ( is_wp_error( $response ) || empty( $response['data']['collection']['products']['edges'] ) ) {
			return array();
		}

		$products = array();
		foreach ( $response['data']['collection']['products']['edges'] as $edge ) {
			$products[] = $this->normalize_product( $edge['node'] );
		}

		// Cache the result.
		set_transient( $cache_key, $products, $this->get_cache_duration() );

		return $products;
	}

	/**
	 * Fetch collection data from Shopify
	 *
	 * @param string $collection_id The Shopify collection ID.
	 * @return array|null Collection data or null if not found.
	 */
	private function fetch_collection_data( $collection_id ) {
		if ( empty( $collection_id ) ) {
			return null;
		}

		// Ensure collection ID is properly formatted.
		if ( strpos( $collection_id, 'gid://' ) === false ) {
			$collection_id = "gid://shopify/Collection/{$collection_id}";
		}

		$query = 'query ProdshowGetCollection($id: ID!) {
			collection(id: $id) {
				id
				title
				handle
				image {
					url
				}
			}
		}';

		$response = $this->execute_graphql_query( $query, array( 'id' => $collection_id ) );

		if ( is_wp_error( $response ) || empty( $response['data']['collection'] ) ) {
			return null;
		}

		$collection = $response['data']['collection'];

		return array(
			'id'     => $collection['id'],
			'title'  => $collection['title'],
			'handle' => $collection['handle'],
			'image'  => isset( $collection['image']['url'] ) ? $collection['image']['url'] : '',
		);
	}

	/**
	 * Get the store's primary (storefront) domain
	 *
	 * Returns the custom domain connected to the store when one exists,
	 * otherwise the myshopify.com domain. Shopify redirects myshopify.com
	 * storefront URLs to the primary domain anyway; linking to it directly
	 * keeps the visible URL on the merchant's own domain. The Admin API
	 * itself always uses the stored myshopify.com URL.
	 *
	 * @return string Domain host without scheme (e.g. "shop.example.com"),
	 *                or an empty string when no store is configured.
	 */
	public function get_primary_domain() {
		if ( empty( $this->shop_url ) ) {
			return '';
		}

		// Key includes the store so a reconnect to a different shop can't
		// serve a stale domain. Prefixed prodshow_shopify_ so the existing
		// cache-clear and uninstall routines cover it.
		$cache_key = $this->get_cache_key( 'primary_domain_' . md5( $this->shop_url ) );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		$domain   = $this->shop_url;
		$duration = HOUR_IN_SECONDS; // Short retry window when the lookup fails.

		$response = $this->execute_graphql_query( '{ shop { primaryDomain { host } } }' );

		if ( ! is_wp_error( $response ) && ! empty( $response['data']['shop']['primaryDomain']['host'] ) ) {
			$domain   = $response['data']['shop']['primaryDomain']['host'];
			$duration = DAY_IN_SECONDS;
		}

		set_transient( $cache_key, $domain, $duration );

		return $domain;
	}

	/**
	 * Build a versioned cache (transient) key
	 *
	 * Keys embed a version number that clear_cache() increments. Incrementing
	 * invalidates every cached entry at once — including on hosts with an
	 * external object cache (Redis/Memcached), where deleting transient rows
	 * from the options table has no effect. Old entries expire via their TTL.
	 *
	 * @param string $suffix Key suffix identifying the cached resource.
	 * @return string Transient name.
	 */
	private function get_cache_key( $suffix ) {
		$version = (int) get_option( 'prodshow_cache_version', 1 );

		return 'prodshow_shopify_v' . $version . '_' . $suffix;
	}

	/**
	 * Clear all cached Shopify data
	 *
	 * Works on every host type: bumping the cache version invalidates
	 * object-cached transients, and the direct deletes immediately free up
	 * the options table on database-backed hosts.
	 */
	public static function clear_cache() {
		$version = (int) get_option( 'prodshow_cache_version', 1 );
		update_option( 'prodshow_cache_version', $version + 1, true );

		// The connection-status cache has a fixed name; delete it explicitly
		// so a reconnect or cache clear re-tests immediately.
		delete_transient( 'prodshow_shopify_connection_status' );

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentionally clearing cache, no caching needed.
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_prodshow_shopify_%'" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentionally clearing cache, no caching needed.
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_prodshow_shopify_%'" );
	}

	/**
	 * Get the product cache duration in seconds
	 *
	 * @return int Cache duration in seconds.
	 */
	private function get_cache_duration() {
		/**
		 * Filter how long fetched Shopify product data is cached.
		 *
		 * @param int $duration Cache duration in seconds. Defaults to the
		 *                      value of the settings option (1 hour if unset).
		 */
		return max( MINUTE_IN_SECONDS, (int) apply_filters( 'prodshow_cache_duration', get_option( 'prodshow_cache_duration', HOUR_IN_SECONDS ) ) );
	}

	/**
	 * Execute a GraphQL query against the connected store
	 *
	 * @param string $query     The GraphQL query to execute.
	 * @param array  $variables Optional GraphQL variables. Dynamic values must
	 *                          always be passed here, never interpolated into
	 *                          the query string.
	 * @return array|WP_Error The response data or WP_Error on failure.
	 */
	private function execute_graphql_query( $query, $variables = array() ) {
		if ( ! self::is_configured() ) {
			return self::not_connected_error();
		}

		$payload = array( 'query' => $query );
		if ( ! empty( $variables ) ) {
			$payload['variables'] = $variables;
		}

		$response = self::send_request( $payload );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $status_code ) {
			return new WP_Error(
				'http_error',
				sprintf(
					/* translators: %d: HTTP status code */
					__( 'HTTP Error: %d', 'products-showcase' ),
					$status_code
				)
			);
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			return new WP_Error( 'invalid_json', __( 'Invalid JSON response from Shopify API', 'products-showcase' ) );
		}

		if ( isset( $data['errors'] ) ) {
			$error_message = is_array( $data['errors'] ) && isset( $data['errors'][0]['message'] )
				? $data['errors'][0]['message']
				: __( 'Unknown GraphQL error', 'products-showcase' );

			return new WP_Error( 'graphql_error', $error_message );
		}

		return $data;
	}
}

