<?php
/**
 * Elementor widget: Products Showcase
 *
 * @package ProductsShowcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * PRODSHOW_Elementor_Products_Widget class
 *
 * Maps the widget settings to the block's attributes and lets the block
 * render them, so both always show the same.
 */
class PRODSHOW_Elementor_Products_Widget extends \Elementor\Widget_Base {

	/**
	 * Widget name. Also used in assets and saved pages, so it must not change.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'products-showcase';
	}

	/**
	 * Widget title
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Shopify Products', 'products-showcase' );
	}

	/**
	 * Widget icon
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-products';
	}

	/**
	 * Panel categories
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Search keywords
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'shopify', 'products', 'collection', 'store', 'shop', 'carousel', 'grid' );
	}

	/**
	 * Styles the widget needs
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'products-showcase-products-style' );
	}

	/**
	 * Scripts the widget needs
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'embla-carousel', 'products-showcase-products-view-script' );
	}

	/**
	 * Products change in Shopify, so Elementor must not cache the output
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Register the widget settings
	 */
	protected function register_controls() {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	/**
	 * Settings in the Content tab
	 */
	private function register_content_controls() {
		$this->start_controls_section( 'section_products', array( 'label' => __( 'Products', 'products-showcase' ) ) );

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Display', 'products-showcase' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'products',
				'options' => array(
					'products'   => __( 'Individual Products', 'products-showcase' ),
					'collection' => __( 'Collection', 'products-showcase' ),
				),
			)
		);

		$this->add_control(
			'products',
			array(
				'label'       => __( 'Search Products', 'products-showcase' ),
				'type'        => 'prodshow-picker',
				'source'      => 'products',
				'placeholder' => __( 'Type to search products...', 'products-showcase' ),
				'condition'   => array( 'source' => 'products' ),
			)
		);

		$this->add_control(
			'collection',
			array(
				'label'       => __( 'Search Collection', 'products-showcase' ),
				'type'        => 'prodshow-picker',
				'source'      => 'collections',
				'placeholder' => __( 'Type to search collections...', 'products-showcase' ),
				'condition'   => array( 'source' => 'collection' ),
			)
		);

		$this->add_control(
			'sort',
			array(
				'label'     => __( 'Sort by', 'products-showcase' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'default',
				'options'   => array(
					'default'      => __( 'Same order as in Shopify', 'products-showcase' ),
					'newest'       => __( 'Newest first', 'products-showcase' ),
					'best-selling' => __( 'Best selling', 'products-showcase' ),
					'price-low'    => __( 'Price, low to high', 'products-showcase' ),
					'price-high'   => __( 'Price, high to low', 'products-showcase' ),
				),
				'condition' => array( 'source' => 'collection' ),
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'     => __( 'Product Limit', 'products-showcase' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 12,
				'min'       => 1,
				'max'       => 50,
				'condition' => array( 'source' => 'collection' ),
			)
		);

		$this->add_control(
			'hide_sold_out',
			array(
				'label' => __( 'Hide sold-out products', 'products-showcase' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'products-showcase' ) ) );

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'products-showcase' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'carousel',
				'options' => array(
					'carousel' => __( 'Carousel', 'products-showcase' ),
					'grid'     => __( 'Grid', 'products-showcase' ),
				),
			)
		);

		$this->add_control(
			'columns',
			array(
				'label'       => __( 'Columns', 'products-showcase' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 3,
				'min'         => 2,
				'max'         => 6,
				'description' => __( 'Columns on desktop. The grid adapts automatically on tablets and phones.', 'products-showcase' ),
				'condition'   => array( 'layout' => 'grid' ),
			)
		);

		$this->add_control(
			'card_width',
			array(
				'label'       => __( 'Card width (px)', 'products-showcase' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 120,
				'max'         => 600,
				'description' => __( 'Leave empty for the default responsive size.', 'products-showcase' ),
				'condition'   => array( 'layout' => 'carousel' ),
			)
		);

		$this->add_control(
			'hover_image',
			array(
				'label'   => __( 'Show second image on hover', 'products-showcase' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->add_control(
			'new_tab',
			array(
				'label'   => __( 'Open product links in new tab', 'products-showcase' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_heading', array( 'label' => __( 'Heading and button', 'products-showcase' ) ) );

		$this->add_control(
			'heading',
			array(
				'label'       => __( 'Title', 'products-showcase' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'description',
			array(
				'label'   => __( 'Description', 'products-showcase' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'       => __( 'Button Text', 'products-showcase' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'View All Products', 'products-showcase' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'button_link',
			array(
				'label'   => __( 'Button URL', 'products-showcase' ),
				'type'    => Controls_Manager::URL,
				'options' => array( 'url', 'is_external' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Settings in the Style tab
	 *
	 * Background and spacing are in Elementor's own Advanced tab.
	 */
	private function register_style_controls() {
		$texts = array(
			'heading'     => array( __( 'Title', 'products-showcase' ), '.prodshow-title' ),
			'description' => array( __( 'Description', 'products-showcase' ), '.prodshow-description' ),
			'name'        => array( __( 'Product name', 'products-showcase' ), '.prodshow-product-title, {{WRAPPER}} .prodshow-shopify-block .prodshow-product-title a' ),
			'price'       => array( __( 'Price', 'products-showcase' ), '.prodshow-product-price' ),
		);

		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Text', 'products-showcase' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		foreach ( $texts as $key => $text ) {
			$selector = '{{WRAPPER}} .prodshow-shopify-block ' . $text[1];

			$this->add_control(
				$key . '_style_label',
				array(
					'label'     => $text[0],
					'type'      => Controls_Manager::HEADING,
					'separator' => 'heading' === $key ? 'none' : 'before',
				)
			);

			$this->add_control(
				$key . '_color',
				array(
					'label'     => __( 'Color', 'products-showcase' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $selector => 'color: {{VALUE}};' ),
				)
			);

			$this->add_group_control(
				Group_Control_Typography::get_type(),
				array(
					'name'     => $key . '_typography',
					'selector' => $selector,
				)
			);
		}

		$this->end_controls_section();

		$this->start_controls_section(
			'section_button_style',
			array(
				'label' => __( 'Button', 'products-showcase' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$button = '{{WRAPPER}} .prodshow-shopify-block .prodshow-cta-button';

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => $button,
			)
		);

		$this->start_controls_tabs( 'button_colors' );

		foreach ( array(
			''       => __( 'Normal', 'products-showcase' ),
			':hover' => __( 'Hover', 'products-showcase' ),
		) as $state => $label ) {
			$key      = $state ? 'button_hover' : 'button';
			$selector = $state ? $button . ':hover, ' . $button . ':focus' : $button;

			$this->start_controls_tab( $key . '_tab', array( 'label' => $label ) );

			$this->add_control(
				$key . '_color',
				array(
					'label'     => __( 'Text', 'products-showcase' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $selector => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				$key . '_background',
				array(
					'label'     => __( 'Background', 'products-showcase' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $selector => 'background-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/**
	 * Render the widget
	 */
	protected function render() {
		if ( PRODSHOW_Elementor::is_editor() && ! PRODSHOW_Shopify_API::is_configured() ) {
			$this->render_not_connected();
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the block's templates.
		echo render_block(
			array(
				'blockName'    => 'products-showcase/products',
				'attrs'        => $this->get_block_attributes(),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
	}

	/**
	 * Content saved for the time Elementor is not active
	 *
	 * Elementor stores a plain copy of every page. A shortcode keeps that copy
	 * working, where the rendered products would become outdated.
	 */
	public function render_plain_content() {
		$block = $this->get_block_attributes();
		$atts  = array(
			'collection'     => 'collection' === $block['contentType'] ? $block['collectionId'] : '',
			'products'       => 'products' === $block['contentType'] ? implode( ',', array_column( $block['productList'], 'productId' ) ) : '',
			'limit'          => $block['productLimit'],
			'sort'           => $block['collectionSort'],
			'hide_sold_out'  => $block['hideSoldOut'] ? 'yes' : 'no',
			'layout'         => $block['layout'],
			'columns'        => $block['gridColumns'],
			'card_width'     => $block['cardWidth'] ? $block['cardWidth'] : '',
			'hover_image'    => $block['hoverImage'] ? 'yes' : 'no',
			'new_tab'        => $block['productLinksNewTab'] ? 'yes' : 'no',
			'title'          => $block['title'],
			'description'    => $block['description'],
			'button_text'    => $block['ctaButton']['title'],
			'button_url'     => $block['ctaButton']['url'],
			'button_new_tab' => $block['ctaButton']['opensInNewTab'] ? 'yes' : 'no',
		);

		if ( ! $atts['collection'] && ! $atts['products'] ) {
			return;
		}

		$shortcode = '[products_showcase';
		foreach ( array_filter( $atts, 'strlen' ) as $name => $value ) {
			// Brackets would end the shortcode.
			$shortcode .= ' ' . $name . '="' . esc_attr( str_replace( array( '[', ']' ), '', $value ) ) . '"';
		}

		echo $shortcode . ']'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Values are escaped above.
	}

	/**
	 * Translate the widget settings to block attributes
	 *
	 * @return array
	 */
	private function get_block_attributes() {
		$settings   = $this->get_settings_for_display();
		$collection = self::get_ids( $settings['collection'] ?? array() );
		$products   = array();

		foreach ( self::get_ids( $settings['products'] ?? array() ) as $id ) {
			$products[] = array( 'productId' => $id );
		}

		return array(
			'title'              => (string) ( $settings['heading'] ?? '' ),
			'description'        => (string) ( $settings['description'] ?? '' ),
			'contentType'        => 'collection' === ( $settings['source'] ?? '' ) ? 'collection' : 'products',
			'productList'        => $products,
			'collectionId'       => $collection[0] ?? '',
			'collectionSort'     => (string) ( $settings['sort'] ?? 'default' ),
			'productLimit'       => max( 1, min( 50, absint( $settings['limit'] ?? 0 ) ? absint( $settings['limit'] ) : 12 ) ),
			'hideSoldOut'        => 'yes' === ( $settings['hide_sold_out'] ?? '' ),
			'layout'             => 'grid' === ( $settings['layout'] ?? '' ) ? 'grid' : 'carousel',
			'gridColumns'        => max( 2, min( 6, absint( $settings['columns'] ?? 0 ) ? absint( $settings['columns'] ) : 3 ) ),
			'cardWidth'          => absint( $settings['card_width'] ?? 0 ),
			'hoverImage'         => 'yes' === ( $settings['hover_image'] ?? '' ),
			'productLinksNewTab' => 'yes' === ( $settings['new_tab'] ?? '' ),
			'ctaButton'          => array(
				'title'         => (string) ( $settings['button_text'] ?? '' ),
				'url'           => (string) ( $settings['button_link']['url'] ?? '' ),
				'opensInNewTab' => ! empty( $settings['button_link']['is_external'] ),
			),
		);
	}

	/**
	 * Get the Shopify IDs from a picker value
	 *
	 * @param mixed $value Saved value of the picker control.
	 * @return string[]
	 */
	private static function get_ids( $value ) {
		$ids = array();

		foreach ( is_array( $value ) ? $value : array() as $item ) {
			if ( ! empty( $item['id'] ) && is_string( $item['id'] ) ) {
				$ids[] = $item['id'];
			}
		}

		return $ids;
	}

	/**
	 * Tell the person who edits the page that no store is connected
	 */
	private function render_not_connected() {
		?>
		<div class="elementor-alert elementor-alert-warning" role="alert">
			<span class="elementor-alert-title"><?php esc_html_e( 'No Shopify store is connected yet.', 'products-showcase' ); ?></span>
			<span class="elementor-alert-description">
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=products-showcase' ) ); ?>" target="_blank"><?php esc_html_e( 'Connect your store', 'products-showcase' ); ?></a>
				<?php else : ?>
					<?php esc_html_e( 'Ask an administrator to connect the store.', 'products-showcase' ); ?>
				<?php endif; ?>
			</span>
		</div>
		<?php
	}
}
