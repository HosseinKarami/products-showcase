<?php
/**
 * Elementor Integration
 *
 * Registers the Products Showcase widget. Every hook here is fired by
 * Elementor itself, so nothing is loaded on sites without it.
 *
 * @package ProductsShowcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PRODSHOW_Elementor class
 */
class PRODSHOW_Elementor {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'elementor/controls/register', array( $this, 'register_control' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_assets' ) );
	}

	/**
	 * Register the control that searches products and collections
	 *
	 * @param \Elementor\Controls_Manager $controls_manager Controls manager.
	 */
	public function register_control( $controls_manager ) {
		require_once PRODSHOW_PLUGIN_DIR . 'includes/elementor/class-picker-control.php';
		$controls_manager->register( new PRODSHOW_Elementor_Picker_Control() );
	}

	/**
	 * Register the widget
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
	 */
	public function register_widget( $widgets_manager ) {
		require_once PRODSHOW_PLUGIN_DIR . 'includes/elementor/class-products-widget.php';
		$widgets_manager->register( new PRODSHOW_Elementor_Products_Widget() );
	}

	/**
	 * Load the search control's script and styles in the Elementor editor
	 */
	public function enqueue_editor_assets() {
		wp_enqueue_style( 'prodshow-elementor-editor', PRODSHOW_PLUGIN_URL . 'assets/elementor/editor.css', array(), PRODSHOW_VERSION );
		wp_enqueue_script( 'prodshow-elementor-editor', PRODSHOW_PLUGIN_URL . 'assets/elementor/editor.js', array( 'jquery', 'wp-api-fetch', 'wp-i18n' ), PRODSHOW_VERSION, true );
		wp_set_script_translations( 'prodshow-elementor-editor', 'products-showcase' );
	}

	/**
	 * Whether Elementor is rendering a widget for its editor
	 *
	 * @return bool
	 */
	public static function is_editor() {
		return did_action( 'elementor/loaded' )
			&& isset( \Elementor\Plugin::$instance->editor )
			&& \Elementor\Plugin::$instance->editor->is_edit_mode();
	}
}
