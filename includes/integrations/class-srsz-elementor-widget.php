<?php
/**
 * Elementor widget for the ring sizer.
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return;
}

/**
 * Ring sizer widget.
 */
class SRSZ_Elementor_Widget extends \Elementor\Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'srsz_ring_sizer';
	}

	/**
	 * Widget label.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Ring Sizer', 'ws-scale-ring-size' );
	}

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-circle-o';
	}

	/**
	 * Panel categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'ws-scale-ring-size', 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'ring', 'size', 'sizer', 'jewelry', 'measure' );
	}

	/**
	 * Styles the widget depends on.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( SRSZ_Assets::FRONT_STYLE );
	}

	/**
	 * Scripts the widget depends on.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return array( SRSZ_Assets::FRONT_SCRIPT );
	}

	/**
	 * Builds the panel controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'srsz_flow',
			array(
				'label' => __( 'Flow', 'ws-scale-ring-size' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'ws-scale-ring-size' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''        => __( 'Use global setting', 'ws-scale-ring-size' ),
					'stepper' => __( 'Guided steps', 'ws-scale-ring-size' ),
					'compact' => __( 'Measuring tool only', 'ws-scale-ring-size' ),
				),
			)
		);

		$toggles = array(
			'show_intro'  => __( 'Intro step', 'ws-scale-ring-size' ),
			'show_result' => __( 'Result step', 'ws-scale-ring-size' ),
			'show_table'  => __( 'Conversion table', 'ws-scale-ring-size' ),
			'show_tips'   => __( 'Tips', 'ws-scale-ring-size' ),
			'show_faq'    => __( 'FAQ', 'ws-scale-ring-size' ),
		);

		foreach ( $toggles as $key => $label ) {
			$this->add_control(
				$key,
				array(
					'label'   => $label,
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => '',
					'options' => array(
						''  => __( 'Use global setting', 'ws-scale-ring-size' ),
						'1' => __( 'Show', 'ws-scale-ring-size' ),
						'0' => __( 'Hide', 'ws-scale-ring-size' ),
					),
				)
			);
		}

		$this->add_control(
			'methods',
			array(
				'label'   => __( 'Measuring methods', 'ws-scale-ring-size' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''            => __( 'Use global setting', 'ws-scale-ring-size' ),
					'ring,thread' => __( 'Ring on screen and thread', 'ws-scale-ring-size' ),
					'ring'        => __( 'Ring on screen only', 'ws-scale-ring-size' ),
					'thread'      => __( 'Thread only', 'ws-scale-ring-size' ),
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'srsz_content',
			array(
				'label' => __( 'Content', 'ws-scale-ring-size' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'ws-scale-ring-size' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'label_block' => true,
			)
		);

		$this->add_control(
			'subtitle',
			array(
				'label' => __( 'Subtitle', 'ws-scale-ring-size' ),
				'type'  => \Elementor\Controls_Manager::TEXTAREA,
			)
		);

		$this->add_control(
			'cta_text',
			array(
				'label'       => __( 'Button label', 'ws-scale-ring-size' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'label_block' => true,
			)
		);

		$this->add_control(
			'cta_url',
			array(
				'label'       => __( 'Button link', 'ws-scale-ring-size' ),
				'type'        => \Elementor\Controls_Manager::URL,
				'label_block' => true,
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'srsz_style',
			array(
				'label' => __( 'Style', 'ws-scale-ring-size' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'primary',
			array(
				'label'       => __( 'Accent colour', 'ws-scale-ring-size' ),
				'type'        => \Elementor\Controls_Manager::COLOR,
				'description' => __( 'Leave empty to use the colour set under Tools → Ring Sizer.', 'ws-scale-ring-size' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Renders the widget.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$cta_url  = '';

		if ( isset( $settings['cta_url']['url'] ) ) {
			$cta_url = $settings['cta_url']['url'];
		}

		$atts = array(
			'layout'         => isset( $settings['layout'] ) ? $settings['layout'] : '',
			'show_intro'     => isset( $settings['show_intro'] ) ? $settings['show_intro'] : '',
			'show_result'    => isset( $settings['show_result'] ) ? $settings['show_result'] : '',
			'show_table'     => isset( $settings['show_table'] ) ? $settings['show_table'] : '',
			'show_tips'      => isset( $settings['show_tips'] ) ? $settings['show_tips'] : '',
			'show_faq'       => isset( $settings['show_faq'] ) ? $settings['show_faq'] : '',
			'methods'        => isset( $settings['methods'] ) ? $settings['methods'] : '',
			'title'          => isset( $settings['title'] ) ? $settings['title'] : '',
			'subtitle'       => isset( $settings['subtitle'] ) ? $settings['subtitle'] : '',
			'cta_text'       => isset( $settings['cta_text'] ) ? $settings['cta_text'] : '',
			'cta_url'        => $cta_url,
			'primary'        => isset( $settings['primary'] ) ? $settings['primary'] : '',
		);

		SRSZ_Assets::enqueue_front();

		// Escaping happens inside the renderer, which builds the markup field by field.
		echo srsz()->render->render( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
