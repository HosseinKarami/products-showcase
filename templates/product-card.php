<?php
/**
 * Product Card Template
 *
 * Template for rendering a single product card
 *
 * @package ProductsShowcase
 * @var array $product Product data
 * @var string $shop_base_url Shopify store base URL
 * @var bool $product_links_new_tab Whether product links open in a new tab
 * @var bool $hover_image Whether to show the product's second image on hover
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// Template variables are local scope, not global variables.

// Defaults preserve the pre-1.4 behavior when the template is included directly.
$product_links_new_tab = isset( $product_links_new_tab ) ? (bool) $product_links_new_tab : true;
$hover_image           = isset( $hover_image ) ? (bool) $hover_image : true;

// Build product URL with UTM parameters.
$product_url = $shop_base_url . '/products/' . ( $product['handle'] ?? '' );
$utm_params  = '';
if ( class_exists( 'PRODSHOW_Admin_Settings' ) ) {
	$utm_params = PRODSHOW_Admin_Settings::get_utm_parameters();
	$product_url .= $utm_params;
}

$image_url   = '';
$image_alt   = $product['title'] ?? '';
$image_url_2 = ''; // Second image for hover effect
$image_alt_2 = $product['title'] ?? '';

// Get primary image.
if ( ! empty( $product['images']['edges'][0]['node']['originalSrc'] ) ) {
	$image_url = $product['images']['edges'][0]['node']['originalSrc'];
	$image_alt = $product['images']['edges'][0]['node']['altText'] ?? $image_alt;
}

// Get second image for hover effect.
if ( ! empty( $product['images']['edges'][1]['node']['originalSrc'] ) ) {
	$image_url_2 = $product['images']['edges'][1]['node']['originalSrc'];
	$image_alt_2 = $product['images']['edges'][1]['node']['altText'] ?? $image_alt;
}

// Let the browser pick an image that fits the card instead of the original.
$image_layout  = ! empty( $has_single_product ) ? 'single' : ( $layout ?? 'carousel' );
$image_sizes   = PRODSHOW_Product_Display::image_sizes( $image_layout, $grid_columns ?? 3, $card_width ?? 0, $product['images']['edges'][0]['node'] ?? array() );
$image_sizes_2 = PRODSHOW_Product_Display::image_sizes( $image_layout, $grid_columns ?? 3, $card_width ?? 0, $product['images']['edges'][1]['node'] ?? array() );

// Get price.
$price     = '0.00';
$currency  = 'USD';
if ( ! empty( $product['priceRange']['minVariantPrice']['amount'] ) ) {
	$price    = $product['priceRange']['minVariantPrice']['amount'];
	$currency = $product['priceRange']['minVariantPrice']['currencyCode'] ?? 'USD';
}

$formatted_price = PRODSHOW_Product_Display::format_price( $price, $currency );

// The variants have different prices: make clear that this is the lowest one.
if ( floatval( $product['priceRange']['maxVariantPrice']['amount'] ?? 0 ) > floatval( $price ) ) {
	/* translators: %s: Lowest price of a product, for example "$20.00" */
	$formatted_price = sprintf( __( 'From %s', 'products-showcase' ), $formatted_price );
}

$sold_out = ! ( $product['availableForSale'] ?? true );

// Sale detection: a product is on sale when any variant has a compare-at
// price above its price. The struck-through price is shown only when the
// discounted variant is the one whose (minimum) price the card displays.
$on_sale          = false;
$compare_at_price = 0.0;

if ( ! empty( $product['variants']['edges'] ) ) {
	$min_price = floatval( $price );

	foreach ( $product['variants']['edges'] as $price_edge ) {
		$price_node      = $price_edge['node'];
		$variant_price   = floatval( $price_node['price']['amount'] ?? 0 );
		$variant_compare = floatval( $price_node['compareAtPrice']['amount'] ?? 0 );

		if ( $variant_compare > $variant_price ) {
			$on_sale = true;

			if ( abs( $variant_price - $min_price ) < 0.001 && $variant_compare > $compare_at_price ) {
				$compare_at_price = $variant_compare;
			}
		}
	}
}

$formatted_compare_at = $compare_at_price > 0 ? PRODSHOW_Product_Display::format_price( $compare_at_price, $currency ) : '';

// Get color options if they exist and build variant image map.
$color_option = null;
$variant_images = array(); // Map color values to their variant images

if ( ! empty( $product['options'] ) ) {
	foreach ( $product['options'] as $option ) {
		if ( strtolower( $option['name'] ?? '' ) === 'color' ) {
			$color_option = $option;
			break;
		}
	}
}

// Build variant image map for color swatches
if ( $color_option && ! empty( $product['variants']['edges'] ) ) {
	foreach ( $product['variants']['edges'] as $variant_edge ) {
		$variant = $variant_edge['node'];
		if ( ! empty( $variant['selectedOptions'] ) ) {
			foreach ( $variant['selectedOptions'] as $selected_option ) {
				if ( strtolower( $selected_option['name'] ?? '' ) === 'color' ) {
					$color_value = $selected_option['value'];
					if ( ! empty( $variant['image']['url'] ) && ! isset( $variant_images[ $color_value ] ) ) {
						$variant_images[ $color_value ] = array(
							'url' => $variant['image']['url'],
							'alt' => $variant['image']['altText'] ?? $product['title'],
						);
					}
					break;
				}
			}
		}
	}
}
?>
<div class="prodshow-product-card">
	<a href="<?php echo esc_url( $product_url ); ?>"
	   class="prodshow-product-link"
	   <?php if ( $product_links_new_tab ) : ?>
	   target="_blank"
	   rel="noopener noreferrer"
	   <?php endif; ?>
	   aria-label="<?php echo esc_attr( $product['title'] ); ?>">
		
		<div class="prodshow-product-image-wrapper">
			<?php if ( $sold_out ) : ?>
				<span class="prodshow-sold-out-badge"><?php esc_html_e( 'Sold out', 'products-showcase' ); ?></span>
			<?php elseif ( $on_sale ) : ?>
				<span class="prodshow-sale-badge"><?php esc_html_e( 'Sale', 'products-showcase' ); ?></span>
			<?php endif; ?>
			<?php if ( $image_url ) : ?>
				<img src="<?php echo esc_url( PRODSHOW_Product_Display::resize_image( $image_url, 600 ) ); ?>"
					 srcset="<?php echo esc_attr( PRODSHOW_Product_Display::image_srcset( $image_url ) ); ?>"
					 sizes="<?php echo esc_attr( $image_sizes ); ?>"
					 alt="<?php echo esc_attr( $image_alt ); ?>" 
					 class="prodshow-product-image prodshow-product-image-primary"
					 loading="lazy">
				<?php if ( $image_url_2 && $hover_image ) : ?>
					<img src="<?php echo esc_url( PRODSHOW_Product_Display::resize_image( $image_url_2, 600 ) ); ?>"
						 srcset="<?php echo esc_attr( PRODSHOW_Product_Display::image_srcset( $image_url_2 ) ); ?>"
						 sizes="<?php echo esc_attr( $image_sizes_2 ); ?>"
						 alt="<?php echo esc_attr( $image_alt_2 ); ?>"
						 class="prodshow-product-image prodshow-product-image-secondary"
						 loading="lazy">
				<?php endif; ?>
			<?php else : ?>
				<div class="prodshow-product-image-placeholder"></div>
			<?php endif; ?>
		</div>
	</a>

	<div class="prodshow-product-content">
		<h3 class="prodshow-product-title">
			<a href="<?php echo esc_url( $product_url ); ?>"
			   <?php if ( $product_links_new_tab ) : ?>
			   target="_blank"
			   rel="noopener noreferrer"
			   <?php endif; ?>>
				<?php echo esc_html( $product['title'] ); ?>
			</a>
		</h3>

		<div class="prodshow-product-meta">
			<?php if ( $color_option && ! empty( $color_option['values'] ) ) : ?>
				<div class="prodshow-product-swatches">
					<?php
					$max_swatches = 5;
					$colors       = array_slice( $color_option['values'], 0, $max_swatches );
					foreach ( $colors as $index => $color_value ) :
						$swatch_color = null;
						$swatch_image = null;

						// Get swatch data if available.
						if ( ! empty( $color_option['optionValues'][ $index ]['swatch'] ) ) {
							$swatch       = $color_option['optionValues'][ $index ]['swatch'];
							$swatch_color = $swatch['color'] ?? null;
							$swatch_image = $swatch['image']['image']['url'] ?? null;
						}

						if ( $swatch_color || $swatch_image ) :
							$style = '';
							if ( $swatch_image ) {
								$style = 'background-image: url(' . esc_url( PRODSHOW_Product_Display::resize_image( $swatch_image, 100 ) ) . ');';
							} elseif ( $swatch_color ) {
								$style = 'background-color: ' . esc_attr( $swatch_color ) . ';';
							}
							
							// Get variant image for this color
							$variant_image_url = isset( $variant_images[ $color_value ] ) ? $variant_images[ $color_value ]['url'] : '';
							$variant_image_alt = isset( $variant_images[ $color_value ] ) ? $variant_images[ $color_value ]['alt'] : '';
							?>
							<span class="prodshow-swatch" 
								  style="<?php echo esc_attr( $style ); ?>" 
								  title="<?php echo esc_attr( $color_value ); ?>"
								  aria-label="<?php echo esc_attr( $color_value ); ?>"
								  <?php if ( $variant_image_url ) : ?>
								  data-variant-image="<?php echo esc_url( PRODSHOW_Product_Display::resize_image( $variant_image_url, 600 ) ); ?>"
								  data-variant-srcset="<?php echo esc_attr( PRODSHOW_Product_Display::image_srcset( $variant_image_url ) ); ?>"
								  data-variant-alt="<?php echo esc_attr( $variant_image_alt ); ?>"
								  <?php endif; ?>></span>
						<?php endif; ?>
					<?php endforeach; ?>

					<?php if ( count( $color_option['values'] ) > $max_swatches ) : ?>
						<span class="prodshow-swatch-more">
							+<?php echo count( $color_option['values'] ) - $max_swatches; ?>
						</span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<p class="prodshow-product-price<?php echo $on_sale ? ' prodshow-product-price-on-sale' : ''; ?>">
				<?php if ( $formatted_compare_at ) : ?>
					<del class="prodshow-compare-at-price"><?php echo esc_html( $formatted_compare_at ); ?></del>
				<?php endif; ?>
				<span class="prodshow-current-price"><?php echo esc_html( $formatted_price ); ?></span>
			</p>
		</div>
	</div>
</div>

