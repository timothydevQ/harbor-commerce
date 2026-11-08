<?php
/**
 * Elementor widget: free-shipping progress bar (renders the plugin's shortcode so the logic
 * lives in one place and updates live via WooCommerce cart fragments).
 *
 * @package HarborElementor
 */

namespace Harbor\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Free_Shipping_Bar extends Widget_Base {

	public function get_name(): string {
		return 'harbor-free-shipping-bar';
	}

	public function get_title(): string {
		return __( 'Free Shipping Bar', 'harbor-elementor' );
	}

	public function get_icon(): string {
		return 'eicon-skill-bar';
	}

	public function get_categories(): array {
		return array( 'harbor' );
	}

	public function get_style_depends(): array {
		return array( 'harbor-store' );
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'style',
			array(
				'label' => __( 'Bar', 'harbor-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'fill',
			array(
				'label'     => __( 'Fill colour', 'harbor-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .harbor-fsb__track > span' => 'background: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'track',
			array(
				'label'     => __( 'Track colour', 'harbor-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .harbor-fsb__track' => 'background: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'height',
			array(
				'label'      => __( 'Height', 'harbor-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 2,
						'max' => 24,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .harbor-fsb__track' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<div class="harbor-fsb harbor-fsb--started"><p class="harbor-fsb__msg">You\'re <strong>$25.00</strong> away from free shipping</p><div class="harbor-fsb__track"><span style="width:66%"></span></div></div>';
			return;
		}
		echo do_shortcode( '[harbor_free_shipping_bar]' );
	}
}
