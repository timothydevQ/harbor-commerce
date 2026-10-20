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

