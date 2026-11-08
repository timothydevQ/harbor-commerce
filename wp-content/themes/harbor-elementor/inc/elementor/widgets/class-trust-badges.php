<?php
/**
 * Elementor widget: Trust badges row (repeater).
 *
 * @package HarborElementor
 */

namespace Harbor\Elementor;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Trust_Badges extends Widget_Base {

	public function get_name(): string {
		return 'harbor-trust-badges';
	}

	public function get_title(): string {
		return __( 'Trust Badges', 'harbor-elementor' );
	}

	public function get_icon(): string {
		return 'eicon-check-circle';
	}

	public function get_categories(): array {
		return array( 'harbor' );
	}

	public function get_keywords(): array {
		return array( 'trust', 'guarantee', 'shipping', 'returns', 'badge' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', array( 'label' => __( 'Badges', 'harbor-elementor' ) ) );

		$repeater = new Repeater();
		$repeater->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'harbor-elementor' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-truck',
					'library' => 'fa-solid',
				),
			)
		);
		$repeater->add_control(
			'title',
			array(
				'label'   => __( 'Title', 'harbor-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Free shipping over $75', 'harbor-elementor' ),
			)
		);
		$repeater->add_control(
			'text',
			array(
				'label' => __( 'Supporting text', 'harbor-elementor' ),
				'type'  => Controls_Manager::TEXT,
			)
		);

		$this->add_control(
			'badges',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => array(
					array(
						'title' => __( 'Free shipping over $75', 'harbor-elementor' ),
						'text'  => __( 'Ships in 1 business day', 'harbor-elementor' ),
					),
					array(
						'title' => __( '30-day free returns', 'harbor-elementor' ),
						'text'  => __( 'No questions asked', 'harbor-elementor' ),
						'icon'  => array(
							'value'   => 'fas fa-undo',
							'library' => 'fa-solid',
						),
					),
					array(
						'title' => __( 'Lifetime warranty', 'harbor-elementor' ),
						'text'  => __( 'On every pack we make', 'harbor-elementor' ),
						'icon'  => array(
							'value'   => 'fas fa-shield-alt',
							'library' => 'fa-solid',
						),
					),
				),
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'harbor-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'default'        => '3',
				'tablet_default' => '3',
				'mobile_default' => '1',
				'selectors'      => array( '{{WRAPPER}} .harbor-badges' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style',
			array(
				'label' => __( 'Style', 'harbor-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon colour', 'harbor-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .harbor-badge__icon' => 'color: {{VALUE}}; fill: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typo',
				'selector' => '{{WRAPPER}} .harbor-badge__title',
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		echo '<ul class="harbor-badges">';
		foreach ( (array) $s['badges'] as $badge ) {
			echo '<li class="harbor-badge"><span class="harbor-badge__icon" aria-hidden="true">';
			\Elementor\Icons_Manager::render_icon( $badge['icon'], array( 'aria-hidden' => 'true' ) );
			echo '</span><span><strong class="harbor-badge__title">' . esc_html( $badge['title'] ) . '</strong>';
			if ( ! empty( $badge['text'] ) ) {
				echo '<span class="harbor-badge__text">' . esc_html( $badge['text'] ) . '</span>';
			}
			echo '</span></li>';
		}
		echo '</ul>';
	}
}
