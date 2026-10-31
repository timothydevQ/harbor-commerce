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
		$repeater->add_control( 'icon', array(
			'label'   => __( 'Icon', 'harbor-elementor' ),
			'type'    => Controls_Manager::ICONS,
			'default' => array( 'value' => 'fas fa-truck', 'library' => 'fa-solid' ),
		) );
		$repeater->add_control( 'title', array(
			'label'   => __( 'Title', 'harbor-elementor' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Free shipping over $75', 'harbor-elementor' ),
		) );
		$repeater->add_control( 'text', array(
			'label' => __( 'Supporting text', 'harbor-elementor' ),
			'type'  => Controls_Manager::TEXT,
		) );

		$this->add_control( 'badges', array(
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ title }}}',
			'default'     => array(
				array( 'title' => __( 'Free shipping over $75', 'harbor-elementor' ), 'text' => __( 'Ships in 1 business day', 'harbor-elementor' ) ),
				array( 'title' => __( '30-day free returns', 'harbor-elementor' ), 'text' => __( 'No questions asked', 'harbor-elementor' ), 'icon' => array( 'value' => 'fas fa-undo', 'library' => 'fa-solid' ) ),
				array( 'title' => __( 'Lifetime warranty', 'harbor-elementor' ), 'text' => __( 'On every pack we make', 'harbor-elementor' ), 'icon' => array( 'value' => 'fas fa-shield-alt', 'library' => 'fa-solid' ) ),
			),
		) );

		$this->add_responsive_control( 'columns', array(
