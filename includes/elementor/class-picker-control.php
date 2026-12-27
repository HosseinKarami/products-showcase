<?php
/**
 * Elementor control: search and select products or a collection
 *
 * @package ProductsShowcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PRODSHOW_Elementor_Picker_Control class
 *
 * The value is a list of array( 'id' => …, 'title' => …, 'image' => … ), also
 * for a single collection. The interface is built in assets/elementor/editor.js.
 */
class PRODSHOW_Elementor_Picker_Control extends \Elementor\Base_Data_Control {

	/**
	 * Control type
	 *
	 * @return string
	 */
	public function get_type() {
		return 'prodshow-picker';
	}

	/**
	 * Empty value
	 *
	 * @return array
	 */
	public function get_default_value() {
		return array();
	}

	/**
	 * Default control settings
	 *
	 * @return array
	 */
	protected function get_default_settings() {
		return array(
			'label_block' => true,
			'source'      => 'products', // Or 'collections', which selects one.
			'placeholder' => '',
		);
	}

	/**
	 * Control markup, an Underscore template
	 */
	public function content_template() {
		?>
		<div class="elementor-control-field">
			<label for="<?php $this->print_control_uid(); ?>" class="elementor-control-title">{{{ data.label }}}</label>
			<div class="elementor-control-input-wrapper prodshow-picker">
				<input type="search" id="<?php $this->print_control_uid(); ?>" class="prodshow-picker__search" placeholder="{{ data.placeholder }}" autocomplete="off">
				<div class="prodshow-picker__results" aria-live="polite"></div>
				<ul class="prodshow-picker__selected"></ul>
			</div>
		</div>
		<?php
	}
}
