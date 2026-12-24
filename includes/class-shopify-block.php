<?php
/**
 * Shopify Block Registration
 *
 * Handles native Gutenberg block registration (no ACF required)
 *
 * @package ProductsShowcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PRODSHOW_Shopify_Block class
 */
class PRODSHOW_Shopify_Block {
	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'init', array( $this, 'register_shortcode' ) );
	}

	/**
	 * Register the [products_showcase] shortcode
	 *
	 * Allows the carousel to be used in the Classic editor, widgets,
	 * and page builders without the block editor.
	 */
	public function register_shortcode() {
		add_shortcode( 'products_showcase', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Register the Shopify Products block
	 */
	public function register_block() {
		// Embla Carousel, bundled locally for WordPress.org compliance.
		wp_register_script( 'embla-carousel', PRODSHOW_PLUGIN_URL . 'assets/js/vendor/embla-carousel.umd.js', array(), '8.6.0', true );

		// Register the block using block.json from build directory
		register_block_type(
			PRODSHOW_PLUGIN_DIR . 'build',
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Render block callback (server-side rendering)
	 *
	 * @param array $attributes Block attributes.
	 * @return string Block HTML output.
	 */
	public function render_block( $attributes ) {
		// Get attribute values with defaults
		$title                  = $attributes['title'] ?? '';
		$description            = $attributes['description'] ?? '';
		$content_type           = $attributes['contentType'] ?? 'products';
		$product_list           = $attributes['productList'] ?? array();
		$collection_id          = $attributes['collectionId'] ?? '';
		$product_limit          = $attributes['productLimit'] ?? 12;
		$disable_global_padding = $attributes['disableGlobalPadding'] ?? false;
		$product_links_new_tab  = $attributes['productLinksNewTab'] ?? true;
		$hover_image            = $attributes['hoverImage'] ?? true;
		$hide_sold_out          = $attributes['hideSoldOut'] ?? false;
		$card_width             = absint( $attributes['cardWidth'] ?? 0 );
		$cta_button             = $attributes['ctaButton'] ?? array();
		$colors                 = self::sanitize_colors( $attributes['colors'] ?? array() );

		// Layout: carousel (default) or grid with a desktop column count.
		$layout       = ( 'grid' === ( $attributes['layout'] ?? 'carousel' ) ) ? 'grid' : 'carousel';
		$grid_columns = max( 2, min( 6, absint( $attributes['gridColumns'] ?? 3 ) ) );

		// Clamp the card width to a sane range; 0 keeps the default responsive size.
		if ( $card_width > 0 ) {
			$card_width = max( 120, min( 600, $card_width ) );
		}
		
		// Extract CTA button properties
		$cta_button_url         = $cta_button['url'] ?? '';
		$cta_button_text        = $cta_button['title'] ?? '';
		$cta_button_new_tab     = $cta_button['opensInNewTab'] ?? false;

		// Get Shopify API instance
		$shopify_api = new PRODSHOW_Shopify_API();

		// Fetch product data
		$products            = array();
		$collection_products = array();

		if ( 'products' === $content_type && ! empty( $product_list ) ) {
			// Fetch hand-picked products in batched API calls (uncached
			// products are grouped into one request per batch instead of
			// one request each).
			$product_ids = array();
			foreach ( $product_list as $item ) {
				if ( ! empty( $item['productId'] ) ) {
					$product_ids[] = $item['productId'];
				}
			}

			$products = $shopify_api->fetch_products_data( $product_ids );
		} elseif ( 'collection' === $content_type && ! empty( $collection_id ) ) {
			// Fetch collection products
			// Sold-out products are removed afterwards, so ask for more to fill
			// their places.
			$collection_products = $shopify_api->fetch_collection_products(
				$collection_id,
				$hide_sold_out ? 50 : $product_limit,
				$attributes['collectionSort'] ?? 'default'
			);
		}

		// Display logic
		$display_products = ( 'products' === $content_type ) ? $products : $collection_products;

		/**
		 * Filter an individual product's data before display.
		 *
		 * @param array $product Normalized product data.
		 */
		$display_products = array_map(
			function( $product ) {
				return apply_filters( 'prodshow_product_data', $product );
			},
			$display_products
		);

		// Don't filter out products in editor preview - show all for testing
		if ( ! self::is_editor_preview() ) {
			// Filter out inactive or out-of-stock products (only on frontend)
			// Note: ARCHIVED products are allowed through since they may still be useful to display
			$display_products = array_filter(
				$display_products,
				function( $product ) {
					$status = $product['status'] ?? 'ACTIVE';
					// Allow ACTIVE and ARCHIVED, but not DRAFT
					return in_array( $status, array( 'ACTIVE', 'ARCHIVED' ), true );
				}
			);
		}

		$all_sold_out = false;

		if ( $hide_sold_out ) {
			$available = array_filter(
				$display_products,
				function( $product ) {
					return $product['availableForSale'] ?? true;
				}
			);

			$all_sold_out     = $display_products && ! $available;
			$display_products = 'collection' === $content_type ? array_slice( $available, 0, max( 1, absint( $product_limit ) ) ) : $available;
		}

		/**
		 * Filter the final list of products before display.
		 *
		 * Returning an empty array hides the block on the frontend.
		 *
		 * @param array $display_products Normalized product data, re-indexed from zero.
		 * @param array $attributes       Block (or mapped shortcode) attributes.
		 */
		$display_products = apply_filters( 'prodshow_filter_products', array_values( $display_products ), $attributes );

		if ( empty( $display_products ) || ! is_array( $display_products ) ) {
			// Return preview placeholder in editor, nothing on frontend
			if ( self::is_editor_preview() ) {
				return $this->render_placeholder_preview( $title, $description, $content_type, $cta_button, $all_sold_out );
			}
			return '';
		}

		// A real frontend render (not an editor preview) is one of the two
		// milestones the review request waits for.
		if ( ! is_admin() && ! self::is_editor_preview() && class_exists( 'PRODSHOW_Review_Request' ) ) {
			PRODSHOW_Review_Request::record_first_render();
		}

		// Enqueue frontend assets
		$this->enqueue_block_assets( $shopify_api );

		// Create unique ID for this block instance
		$block_id = 'prodshow-block-' . wp_unique_id();
		
		// Generate unique class for button styles
		$button_class = 'prodshow-cta-button-' . substr( md5( $block_id ), 0, 8 );
		
		// Add inline styles for custom colors
		$this->add_block_inline_styles( $block_id, $colors, $button_class );

		// Start output buffering
		ob_start();

		// Include template (themes can override it, see prodshow_locate_template()).
		include prodshow_locate_template( 'block-template.php' );

		return ob_get_clean();
	}

	/**
	 * Render the [products_showcase] shortcode
	 *
	 * Maps shortcode attributes onto the block attribute structure and
	 * reuses the existing server-side block renderer.
	 *
	 * Examples:
	 *   [products_showcase collection="123456789"]
	 *   [products_showcase products="111,222,333" title="Featured"]
	 *
	 * Supported attributes:
	 *   collection      Shopify collection ID (numeric or full gid).
	 *   products        Comma-separated Shopify product IDs.
	 *   limit           Max products to show in collection mode (1-50, default 12).
	 *   sort            Order of a collection: newest, best-selling, price-low or
	 *                   price-high (default: the order set in Shopify).
	 *   hide_sold_out   Leave out products that are sold out (yes/no, default no).
	 *   title           Optional heading shown above the carousel.
	 *   description     Optional description shown below the title.
	 *   button_text     Optional call-to-action button label.
	 *   button_url      Call-to-action button link.
	 *   button_new_tab  Open the button link in a new tab (yes/no).
	 *   new_tab         Open product card links in a new tab (yes/no, default yes).
	 *   hover_image     Show the product's second image on hover (yes/no, default yes).
	 *   card_width      Fixed card/image width in pixels (120-600, empty = responsive default).
	 *   disable_padding Span the full width on block themes; on classic themes
	 *                   remove the block's vertical padding instead (yes/no).
	 *   background           Block background color (CSS color).
	 *   text_color           Block text color (CSS color).
	 *   button_bg            CTA button background color.
	 *   button_text_color    CTA button text color.
	 *   button_bg_hover      CTA button background color on hover.
	 *   button_text_hover    CTA button text color on hover.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string Rendered carousel HTML.
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'collection'        => '',
				'products'          => '',
				'limit'             => 12,
				'sort'              => 'default',
				'hide_sold_out'     => 'no',
				'layout'            => 'carousel',
				'columns'           => 3,
				'title'             => '',
				'description'       => '',
				'button_text'       => '',
				'button_url'        => '',
				'button_new_tab'    => 'no',
				'new_tab'           => 'yes',
				'hover_image'       => 'yes',
				'card_width'        => '',
				'disable_padding'   => 'no',
				'background'        => '',
				'text_color'        => '',
				'button_bg'         => '',
				'button_text_color' => '',
				'button_bg_hover'   => '',
				'button_text_hover' => '',
			),
			$atts,
			'products_showcase'
		);

		// Decide content type from the provided attributes.
		$collection_id = trim( (string) $atts['collection'] );
		$products_raw  = trim( (string) $atts['products'] );

		if ( '' !== $collection_id ) {
			$content_type = 'collection';
			$product_list = array();
		} else {
			$content_type = 'products';
			$product_list = array();

			if ( '' !== $products_raw ) {
				$product_ids = array_filter( array_map( 'trim', explode( ',', $products_raw ) ) );
				foreach ( $product_ids as $product_id ) {
					$product_list[] = array( 'productId' => $product_id );
				}
			}
		}

		// Clamp the collection product limit to the same bounds as the block.
		$limit = (int) $atts['limit'];
		$limit = max( 1, min( 50, $limit ) );

		$attributes = array(
			'title'                => sanitize_text_field( $atts['title'] ),
			'description'          => sanitize_text_field( $atts['description'] ),
			'contentType'          => $content_type,
			'productList'          => $product_list,
			'collectionId'         => $collection_id,
			'productLimit'         => $limit,
			'collectionSort'       => str_replace( '_', '-', sanitize_key( $atts['sort'] ) ),
			'hideSoldOut'          => $this->shortcode_bool( $atts['hide_sold_out'] ),
			'layout'               => sanitize_key( $atts['layout'] ),
			'gridColumns'          => absint( $atts['columns'] ),
			'disableGlobalPadding' => $this->shortcode_bool( $atts['disable_padding'] ),
			'productLinksNewTab'   => $this->shortcode_bool( $atts['new_tab'] ),
			'hoverImage'           => $this->shortcode_bool( $atts['hover_image'] ),
			'cardWidth'            => absint( $atts['card_width'] ),
			'ctaButton'            => array(
				'url'           => esc_url_raw( $atts['button_url'] ),
				'title'         => sanitize_text_field( $atts['button_text'] ),
				'opensInNewTab' => $this->shortcode_bool( $atts['button_new_tab'] ),
			),
			'colors'               => array(
				'backgroundColor'       => sanitize_text_field( $atts['background'] ),
				'textColor'             => sanitize_text_field( $atts['text_color'] ),
				'buttonBackground'      => sanitize_text_field( $atts['button_bg'] ),
				'buttonText'            => sanitize_text_field( $atts['button_text_color'] ),
				'buttonBackgroundHover' => sanitize_text_field( $atts['button_bg_hover'] ),
				'buttonTextHover'       => sanitize_text_field( $atts['button_text_hover'] ),
			),
		);

		return $this->render_block( $attributes );
	}

	/**
	 * Whether the output is a preview in the block editor or in Elementor
	 *
	 * @return bool
	 */
	private static function is_editor_preview() {
		return ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || PRODSHOW_Elementor::is_editor();
	}

	/**
	 * Interpret a shortcode attribute as a boolean.
	 *
	 * @param string $value Raw attribute value.
	 * @return bool
	 */
	private function shortcode_bool( $value ) {
		return in_array( strtolower( trim( (string) $value ) ), array( '1', 'true', 'yes', 'on' ), true );
	}

	/**
	 * Enqueue block assets
	 *
	 * @param PRODSHOW_Shopify_API|null $shopify_api Optional API instance, reused
	 *                                               for the primary-domain lookup.
	 */
	private function enqueue_block_assets( $shopify_api = null ) {
		wp_enqueue_script( 'embla-carousel' );

		// When the carousel is rendered as a block, WordPress auto-enqueues the
		// block stylesheet and view script from the build/ directory. When it is
		// rendered via the [products_showcase] shortcode, that auto-enqueue does
		// NOT happen (no block is present in the content), so the markup loads
		// unstyled and without carousel JS. Enqueue the registered handles
		// explicitly here so both paths behave identically. Enqueuing an already
		// enqueued handle is a no-op, so this is safe for the block path too.
		$style_handle = 'products-showcase-products-style';
		if ( wp_style_is( $style_handle, 'registered' ) ) {
			wp_enqueue_style( $style_handle );
		}

		$view_handle = 'products-showcase-products-view-script';
		if ( wp_script_is( $view_handle, 'registered' ) ) {
			if ( ! $shopify_api instanceof PRODSHOW_Shopify_API ) {
				$shopify_api = new PRODSHOW_Shopify_API();
			}
			$shop_domain = $shopify_api->get_primary_domain();

			wp_enqueue_script( $view_handle );
			wp_localize_script(
				$view_handle,
				'prodshowBlockVars',
				array(
					'shopUrl' => $shop_domain ? 'https://' . $shop_domain : '',
				)
			);
		}
	}

	/**
	 * Sanitize a map of color settings coming from block attributes or the shortcode
	 *
	 * @param mixed $colors Raw color settings.
	 * @return array Color settings with every value reduced to a valid CSS color or ''.
	 */
	public static function sanitize_colors( $colors ) {
		if ( ! is_array( $colors ) ) {
			return array();
		}

		foreach ( $colors as $key => $value ) {
			$colors[ $key ] = self::sanitize_css_color( $value );
		}

		return $colors;
	}

	/**
	 * Reduce a user-supplied value to a safe CSS color
	 *
	 * The values end up inside a <style> block and style="" attributes, where
	 * esc_attr() alone does not stop braces or semicolons. Only hex colors,
	 * rgb()/rgba()/hsl()/hsla() notations, CSS custom properties and plain
	 * color keywords are allowed; anything else becomes an empty string.
	 *
	 * @param mixed $color Raw color value.
	 * @return string Sanitized CSS color or ''.
	 */
	public static function sanitize_css_color( $color ) {
		if ( ! is_scalar( $color ) ) {
			return '';
		}

		$color = trim( (string) $color );

		if ( '' === $color ) {
			return '';
		}

		// #rgb, #rgba, #rrggbb, #rrggbbaa.
		if ( preg_match( '/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color ) ) {
			return $color;
		}

		// rgb(), rgba(), hsl(), hsla() with numeric arguments only.
		if ( preg_match( '/^(?:rgb|rgba|hsl|hsla)\(\s*[0-9.%,\s\/]+\)$/i', $color ) ) {
			return $color;
		}

		// var(--custom-property).
		if ( preg_match( '/^var\(\s*--[a-z0-9_-]+\s*\)$/i', $color ) ) {
			return $color;
		}

		// Named colors and keywords such as transparent / currentColor / inherit.
		if ( preg_match( '/^[a-z]+$/i', $color ) ) {
			return $color;
		}

		return '';
	}

	/**
	 * Add inline styles for block-specific customizations
	 *
	 * @param string $block_id Unique block ID.
	 * @param array  $colors Color settings.
	 * @param string $button_class Button class name.
	 */
	private function add_block_inline_styles( $block_id, $colors, $button_class ) {
		// Check if we have any button colors
		$has_button_colors = ! empty( $colors['buttonBackground'] ) || ! empty( $colors['buttonText'] ) || ! empty( $colors['buttonBackgroundHover'] ) || ! empty( $colors['buttonTextHover'] );
		
		if ( ! $has_button_colors ) {
			return;
		}

		$custom_css = '';
		
		// Build button styles
		if ( ! empty( $colors['buttonBackground'] ) || ! empty( $colors['buttonText'] ) ) {
			$custom_css .= '#' . esc_attr( $block_id ) . ' .' . esc_attr( $button_class ) . ' {';
			if ( ! empty( $colors['buttonBackground'] ) ) {
				$custom_css .= 'background-color: ' . esc_attr( $colors['buttonBackground'] ) . ' !important;';
			}
			if ( ! empty( $colors['buttonText'] ) ) {
				$custom_css .= 'color: ' . esc_attr( $colors['buttonText'] ) . ' !important;';
			}
			$custom_css .= '}';
		}
		
		// Build hover styles
		if ( ! empty( $colors['buttonBackgroundHover'] ) || ! empty( $colors['buttonTextHover'] ) ) {
			$custom_css .= '#' . esc_attr( $block_id ) . ' .' . esc_attr( $button_class ) . ':hover {';
			if ( ! empty( $colors['buttonBackgroundHover'] ) ) {
				$custom_css .= 'background-color: ' . esc_attr( $colors['buttonBackgroundHover'] ) . ' !important;';
			}
			if ( ! empty( $colors['buttonTextHover'] ) ) {
				$custom_css .= 'color: ' . esc_attr( $colors['buttonTextHover'] ) . ' !important;';
			}
			$custom_css .= '}';
		}
		
		// Add inline styles to the main block stylesheet
		// Since block styles are auto-registered, we need to add to view style handle
		$style_handle = 'products-showcase-products-style';
		if ( wp_style_is( $style_handle, 'registered' ) || wp_style_is( $style_handle, 'enqueued' ) ) {
			wp_add_inline_style( $style_handle, $custom_css );
		} else {
			// Fallback: if style isn't registered yet, register a dummy one
			wp_register_style( 'prodshow-block-inline-styles', false, array(), PRODSHOW_VERSION );
			wp_enqueue_style( 'prodshow-block-inline-styles' );
			wp_add_inline_style( 'prodshow-block-inline-styles', $custom_css );
		}
	}

	/**
	 * Render placeholder preview for editor
	 * Shows mockup of what the block will look like with products
	 *
	 * @param string $title Block title.
	 * @param string $description Block description.
	 * @param string $content_type Content type (products or collection).
	 * @param array  $cta_button CTA button data.
	 * @param bool   $all_sold_out Whether every product is hidden because it is sold out.
	 * @return string Placeholder HTML.
	 */
	private function render_placeholder_preview( $title, $description, $content_type, $cta_button, $all_sold_out = false ) {
		$default_title = $title ?: 'Your Product Showcase';
		$default_desc  = $description ?: 'Add products or a collection to see them displayed here';
		$cta_text      = $cta_button['title'] ?? 'View All';
		
		// Enqueue the actual frontend CSS so placeholder matches real styling
		$this->enqueue_block_assets();
		
		ob_start();
		?>
		<section class="prodshow-shopify-block" style="position: relative;">
			<!-- Instructions Overlay -->
			<div style="
				position: absolute;
				top: 50%;
				left: 50%;
				transform: translate(-50%, -50%);
				background: rgba(255, 255, 255, 0.95);
				border: 2px dashed #cbd5e1;
				border-radius: 8px;
				padding: 24px 32px;
				z-index: 10;
				text-align: center;
				box-shadow: 0 4px 12px rgba(0,0,0,0.15);
				max-width: 90%;
			">
				<svg width="32" height="32" viewBox="0 0 24 24" fill="none" style="display: block; margin: 0 auto 12px;">
					<circle cx="12" cy="12" r="10" stroke="#3b82f6" stroke-width="2"/>
					<path d="M12 16v-4M12 8h.01" stroke="#3b82f6" stroke-width="2" stroke-linecap="round"/>
				</svg>
				<p style="
					font-size: 14px;
					color: #1a202c;
					margin: 0 0 8px;
					font-weight: 600;
				">
					<?php echo $all_sold_out ? esc_html__( 'All products are sold out', 'products-showcase' ) : esc_html__( 'No products selected yet', 'products-showcase' ); ?>
				</p>
				<p style="
					font-size: 13px;
					color: #4a5568;
					margin: 0;
					line-height: 1.5;
				">
					<?php
					if ( $all_sold_out ) {
						esc_html_e( 'Sold-out products are hidden, so visitors see nothing here', 'products-showcase' );
					} elseif ( 'products' === $content_type ) {
						esc_html_e( 'Search and add products in the settings panel', 'products-showcase' );
					} else {
						esc_html_e( 'Search and select a collection in the settings panel', 'products-showcase' );
					}
					?>
				</p>
			</div>

			<!-- Actual Block Structure (dimmed) -->
			<div class="prodshow-container" style="opacity: 0.4; pointer-events: none;">
				<div class="prodshow-header">
					<div>
						<h2 class="prodshow-title">
							<?php echo esc_html( $default_title ); ?>
						</h2>
						<?php if ( $description ) : ?>
							<p class="prodshow-description">
								<?php echo esc_html( $default_desc ); ?>
							</p>
						<?php endif; ?>
					</div>
					
					<?php if ( ! empty( $cta_text ) ) : ?>
						<span class="prodshow-cta-button" style="cursor: not-allowed;">
							<?php echo esc_html( $cta_text ); ?>
						</span>
					<?php endif; ?>
				</div>

				<div class="prodshow-carousel">
					<div class="prodshow-carousel-viewport">
						<div class="prodshow-carousel-container">
							<?php for ( $i = 0; $i < 4; $i++ ) : ?>
							<div class="prodshow-product-card">
								<div class="prodshow-product-image-wrapper">
									<div class="prodshow-product-image-placeholder" style="
										background: linear-gradient(135deg, #F5F5F5 0%, #E5E5E5 100%);
										display: flex;
										align-items: center;
										justify-content: center;
									">
										<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5">
											<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
											<circle cx="8.5" cy="8.5" r="1.5"/>
											<polyline points="21 15 16 10 5 21"/>
										</svg>
									</div>
								</div>

								<div class="prodshow-product-content">
									<h3 class="prodshow-product-title">
										<span style="
											display: block;
											height: 20px;
											background: #e5e7eb;
											border-radius: 4px;
											width: 80%;
										"></span>
									</h3>

									<div class="prodshow-product-meta">
										<div class="prodshow-product-swatches">
											<?php for ( $j = 0; $j < 3; $j++ ) : ?>
											<span class="prodshow-swatch" style="background-color: #e5e7eb;"></span>
											<?php endfor; ?>
										</div>

										<p class="prodshow-product-price">
											<span style="
												display: inline-block;
												height: 14px;
												width: 60px;
												background: #e5e7eb;
												border-radius: 4px;
												vertical-align: middle;
											"></span>
										</p>
									</div>
								</div>
							</div>
							<?php endfor; ?>
						</div>
					</div>

					<div class="prodshow-carousel-controls">
						<button class="prodshow-carousel-btn prodshow-carousel-prev" disabled>
							<svg width="40" height="40" viewBox="0 0 40 40" fill="none">
								<rect width="40" height="40" rx="20" fill="#F5F5F5"/>
								<path d="M23 13L16 20L23 27" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</button>
						<button class="prodshow-carousel-btn prodshow-carousel-next" disabled>
							<svg width="40" height="40" viewBox="0 0 40 40" fill="none">
								<rect width="40" height="40" rx="20" fill="#F5F5F5"/>
								<path d="M17 13L24 20L17 27" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</button>
					</div>
				</div>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}
}
