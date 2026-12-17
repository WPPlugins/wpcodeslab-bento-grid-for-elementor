<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Css_Filter;
use Elementor\Utils;

/**
 * Bento Grid Elementor Widget
 */
class WPCodesLab_BGE_Widget extends Widget_Base {

	public function get_name() {
		return 'wpcodeslab_bge';
	}

	public function get_title() {
		return esc_html__( 'Bento Grid', 'wpcodeslab-bento-grid-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_categories() {
		return [ 'wpcodeslab-bge-category', 'basic' ];
	}

	public function get_keywords() {
		return [ 'bento', 'grid', 'layout', 'gallery', 'tiles', 'cards', 'square' ];
	}

	public function get_script_depends() {
		// Enhances "Square" mode with pixel-precise row heights measured from the
		// actual rendered column width. The CSS aspect-ratio already applied via
		// inline styles works even without this script (e.g. JS disabled) —
		// this is a progressive enhancement, not a hard requirement.
		return [ 'wpcodeslab-bge-elementor' ];
	}

	/**
	 * Controls
	 */
	protected function register_controls() {

		/* =========================================================
		 * CONTENT TAB — Grid Settings
		 * ========================================================= */
		$this->start_controls_section(
			'section_grid_settings',
			[
				'label' => esc_html__( 'Grid Settings', 'wpcodeslab-bento-grid-for-elementor' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label'          => esc_html__( 'Columns', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'           => Controls_Manager::SLIDER,
				'range'          => [ 'px' => [ 'min' => 1, 'max' => 14, 'step' => 1 ] ],
				'default'        => [ 'size' => 4 ],
				'tablet_default' => [ 'size' => 2 ],
				'mobile_default' => [ 'size' => 1 ],
				'selectors'      => [
					'{{WRAPPER}} .wpcodeslab-bge-grid' => 'grid-template-columns: repeat({{SIZE}}, 1fr);',
				],
			]
		);

		$this->add_responsive_control(
			'gap',
			[
				'label'      => esc_html__( 'Gap', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 80, 'step' => 1 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 16 ],
				'selectors'  => [
					'{{WRAPPER}} .wpcodeslab-bge-grid' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'tile_shape',
			[
				'label'        => esc_html__( 'Tile Shape', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'square',
				'options'      => [
					'square' => esc_html__( 'Square (1×1 tiles are perfect squares)', 'wpcodeslab-bento-grid-for-elementor' ),
					'ratio'  => esc_html__( 'Custom Aspect Ratio', 'wpcodeslab-bento-grid-for-elementor' ),
					'fixed'  => esc_html__( 'Fixed Row Height (px)', 'wpcodeslab-bento-grid-for-elementor' ),
				],
				'description'  => esc_html__( 'Square and Custom Ratio scale automatically with the column width — recommended for a true bento look. Use Fixed Height only if you need uniform pixel-height rows.', 'wpcodeslab-bento-grid-for-elementor' ),
			]
		);

		$this->add_control(
			'aspect_ratio_w',
			[
				'label'     => esc_html__( 'Ratio — Width', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'max'       => 10,
				'condition' => [ 'tile_shape' => 'ratio' ],
			]
		);

		$this->add_control(
			'aspect_ratio_h',
			[
				'label'     => esc_html__( 'Ratio — Height', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'max'       => 10,
				'condition' => [ 'tile_shape' => 'ratio' ],
			]
		);

		$this->add_responsive_control(
			'row_height',
			[
				'label'      => esc_html__( 'Row Height', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 40, 'max' => 500, 'step' => 5 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 180 ],
				'condition'  => [ 'tile_shape' => 'fixed' ],
				'selectors'  => [
					'{{WRAPPER}} .wpcodeslab-bge-grid' => 'grid-auto-rows: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		/* =========================================================
		 * CONTENT TAB — Tiles Repeater
		 * ========================================================= */
		$this->start_controls_section(
			'section_tiles',
			[
				'label' => esc_html__( 'Tiles', 'wpcodeslab-bento-grid-for-elementor' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'tile_type',
			[
				'label'   => esc_html__( 'Tile Type', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => apply_filters(
					'wpcodeslab_bge_tile_types',
					[
						'text'  => esc_html__( 'Text', 'wpcodeslab-bento-grid-for-elementor' ),
						'image' => esc_html__( 'Image', 'wpcodeslab-bento-grid-for-elementor' ),
						'both'  => esc_html__( 'Image + Text', 'wpcodeslab-bento-grid-for-elementor' ),
					]
				),
			]
		);

		$repeater->add_control(
			'image',
			[
				'label'     => esc_html__( 'Image', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => [ 'url' => Utils::get_placeholder_image_src() ],
				'condition' => [ 'tile_type' => [ 'image', 'both' ] ],
			]
		);

		$repeater->add_control(
			'icon',
			[
				'label'     => esc_html__( 'Icon (optional)', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'condition' => [ 'tile_type' => [ 'text', 'both' ] ],
			]
		);

		$repeater->add_control(
			'title',
			[
				'label'       => esc_html__( 'Title', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Tile Title', 'wpcodeslab-bento-grid-for-elementor' ),
				'label_block' => true,
				'condition'   => [ 'tile_type' => [ 'text', 'both' ] ],
			]
		);

		$repeater->add_control(
			'description',
			[
				'label'     => esc_html__( 'Description', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => esc_html__( 'Add a short description for this tile.', 'wpcodeslab-bento-grid-for-elementor' ),
				'condition' => [ 'tile_type' => [ 'text', 'both' ] ],
			]
		);

		$repeater->add_control(
			'show_button',
			[
				'label'        => esc_html__( 'Show Button', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'wpcodeslab-bento-grid-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'wpcodeslab-bento-grid-for-elementor' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => [ 'tile_type' => [ 'text', 'both' ] ],
			]
		);

		$repeater->add_control(
			'button_text',
			[
				'label'       => esc_html__( 'Button Text', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Learn More', 'wpcodeslab-bento-grid-for-elementor' ),
				'label_block' => true,
				'condition'   => [
					'tile_type'   => [ 'text', 'both' ],
					'show_button' => 'yes',
				],
			]
		);

		$repeater->add_control(
			'button_link',
			[
				'label'         => esc_html__( 'Button Link', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'          => Controls_Manager::URL,
				'placeholder'   => esc_html__( 'https://your-link.com', 'wpcodeslab-bento-grid-for-elementor' ),
				'show_external' => true,
				'default'       => [ 'url' => '', 'is_external' => false, 'nofollow' => false ],
				'description'   => esc_html__( 'If both Card Link and Button Link are set, clicking the button opens this link while clicking elsewhere on the card opens the Card Link.', 'wpcodeslab-bento-grid-for-elementor' ),
				'condition'     => [
					'tile_type'   => [ 'text', 'both' ],
					'show_button' => 'yes',
				],
			]
		);

		$repeater->add_control(
			'link',
			[
				'label'         => esc_html__( 'Link', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'          => Controls_Manager::URL,
				'placeholder'   => esc_html__( 'https://your-link.com', 'wpcodeslab-bento-grid-for-elementor' ),
				'show_external' => true,
				'default'       => [ 'url' => '', 'is_external' => false, 'nofollow' => false ],
			]
		);

		$col_span_options = [
			'1'  => '1',
			'2'  => '2',
			'3'  => '3',
			'4'  => '4',
			'5'  => '5',
			'6'  => '6',
			'7'  => '7',
			'8'  => '8',
			'9'  => '9',
			'10' => '10',
			'11' => '11',
			'12' => '12',
			'13' => '13',
			'14' => '14',
		];

		$repeater->add_responsive_control(
			'col_span',
			[
				'label'          => esc_html__( 'Column Span', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '1',
				'mobile_default' => '1',
				'options'        => $col_span_options,
			]
		);

		$repeater->add_responsive_control(
			'row_span',
			[
				'label'          => esc_html__( 'Row Span', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '1',
				'mobile_default' => '1',
				'options'        => [ '1' => '1', '2' => '2', '3' => '3' ],
			]
		);

		$repeater->add_control(
			'bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-item{{CURRENT_ITEM}}' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tiles',
			[
				'label'       => esc_html__( 'Tiles', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => [
					[ 'title' => esc_html__( 'Big Feature', 'wpcodeslab-bento-grid-for-elementor' ), 'tile_type' => 'both', 'col_span' => '2', 'row_span' => '2' ],
					[ 'title' => esc_html__( 'Tile Two', 'wpcodeslab-bento-grid-for-elementor' ), 'tile_type' => 'text', 'col_span' => '1', 'row_span' => '1' ],
					[ 'title' => esc_html__( 'Tile Three', 'wpcodeslab-bento-grid-for-elementor' ), 'tile_type' => 'text', 'col_span' => '1', 'row_span' => '1' ],
					[ 'title' => esc_html__( 'Wide Tile', 'wpcodeslab-bento-grid-for-elementor' ), 'tile_type' => 'text', 'col_span' => '2', 'row_span' => '1' ],
				],
				'title_field' => '{{{ title }}}',
			]
		);

		$this->end_controls_section();

		/* =========================================================
		 * STYLE TAB — Tile Style
		 * ========================================================= */
		$this->start_controls_section(
			'section_tile_style',
			[
				'label' => esc_html__( 'Tiles', 'wpcodeslab-bento-grid-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'card_style',
			[
				'label'   => esc_html__( 'Card Style', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'style-1',
				'options' => apply_filters(
					'wpcodeslab_bge_card_styles',
					[
						'style-1' => esc_html__( 'Style 1', 'wpcodeslab-bento-grid-for-elementor' ),
						'style-2' => esc_html__( 'Style 2', 'wpcodeslab-bento-grid-for-elementor' ),
					]
				),
			]
		);

		$this->add_control(
			'tile_default_bg',
			[
				'label'     => esc_html__( 'Default Background', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#F5F5F7',
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-item' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'tile_padding',
			[
				'label'      => esc_html__( 'Padding', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'default'    => [ 'top' => '24', 'right' => '24', 'bottom' => '24', 'left' => '24', 'unit' => 'px', 'isLinked' => true ],
				'selectors'  => [
					'{{WRAPPER}} .wpcodeslab-bge-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'tile_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 20 ],
				'selectors'  => [
					'{{WRAPPER}} .wpcodeslab-bge-item' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'tile_shadow',
				'selector' => '{{WRAPPER}} .wpcodeslab-bge-item',
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'tile_border',
				'selector' => '{{WRAPPER}} .wpcodeslab-bge-item',
			]
		);

		$this->add_control(
			'hover_effect',
			[
				'label'   => esc_html__( 'Hover Effect', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'lift',
				'options' => apply_filters(
					'wpcodeslab_bge_hover_effects',
					[
						'none' => esc_html__( 'None', 'wpcodeslab-bento-grid-for-elementor' ),
						'lift' => esc_html__( 'Lift', 'wpcodeslab-bento-grid-for-elementor' ),
						'zoom' => esc_html__( 'Zoom Image', 'wpcodeslab-bento-grid-for-elementor' ),
						'glow' => esc_html__( 'Glow', 'wpcodeslab-bento-grid-for-elementor' ),
					]
				),
			]
		);

		$this->end_controls_section();

		/* =========================================================
		 * STYLE TAB — Content Layout (alignment, spacing, truncation)
		 * ========================================================= */
		$this->start_controls_section(
			'section_content_layout',
			[
				'label' => esc_html__( 'Content Layout', 'wpcodeslab-bento-grid-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'content_vertical_align',
			[
				'label'     => esc_html__( 'Vertical Align', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'flex-start',
				'options'   => [
					'flex-start'    => esc_html__( 'Top', 'wpcodeslab-bento-grid-for-elementor' ),
					'center'        => esc_html__( 'Middle', 'wpcodeslab-bento-grid-for-elementor' ),
					'flex-end'      => esc_html__( 'Bottom', 'wpcodeslab-bento-grid-for-elementor' ),
					'space-between' => esc_html__( 'Space Between', 'wpcodeslab-bento-grid-for-elementor' ),
				],
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-item' => 'justify-content: {{VALUE}};',
				],
				'description' => esc_html__( 'Top alignment is recommended — it keeps your padding visible even when text is long.', 'wpcodeslab-bento-grid-for-elementor' ),
			]
		);

		$this->add_control(
			'content_align',
			[
				'label'     => esc_html__( 'Text Align', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'left'   => [ 'title' => esc_html__( 'Left', 'wpcodeslab-bento-grid-for-elementor' ), 'icon' => 'eicon-text-align-left' ],
					'center' => [ 'title' => esc_html__( 'Center', 'wpcodeslab-bento-grid-for-elementor' ), 'icon' => 'eicon-text-align-center' ],
					'right'  => [ 'title' => esc_html__( 'Right', 'wpcodeslab-bento-grid-for-elementor' ), 'icon' => 'eicon-text-align-right' ],
				],
				'default'   => 'left',
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-content' => 'text-align: {{VALUE}}; align-items: ' . '{{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'content_gap',
			[
				'label'      => esc_html__( 'Element Spacing', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 8 ],
				'selectors'  => [
					'{{WRAPPER}} .wpcodeslab-bge-content' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'description_max_lines',
			[
				'label'       => esc_html__( 'Description Max Lines', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => [ 'px' => [ 'min' => 1, 'max' => 12 ] ],
				'default'     => [ 'size' => 4 ],
				'description' => esc_html__( 'Long text is truncated with an ellipsis instead of overflowing the tile, so your padding always stays visible.', 'wpcodeslab-bento-grid-for-elementor' ),
				'selectors'   => [
					'{{WRAPPER}} .wpcodeslab-bge-description' => '-webkit-line-clamp: {{SIZE}}; line-clamp: {{SIZE}};',
				],
			]
		);

		$this->add_control(
			'icon_size',
			[
				'label'     => esc_html__( 'Icon Size', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [ 'px' => [ 'min' => 10, 'max' => 100 ] ],
				'default'   => [ 'unit' => 'px', 'size' => 32 ],
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-icon' => 'font-size: {{SIZE}}{{UNIT}}; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'icon_color',
			[
				'label'     => esc_html__( 'Icon Color', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-icon' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'content_bg_color',
			[
				'label'     => esc_html__( 'Content Background', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-content' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'content_backdrop_blur',
			[
				'label'     => esc_html__( 'Backdrop Blur', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
				'default'   => [ 'unit' => 'px', 'size' => 4 ],
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-content' => 'backdrop-filter: blur({{SIZE}}px); -webkit-backdrop-filter: blur({{SIZE}}px);',
				],
			]
		);

		$this->add_responsive_control(
			'content_padding',
			[
				'label'      => esc_html__( 'Content Padding', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'default'    => [ 'top' => '16', 'right' => '18', 'bottom' => '16', 'left' => '18', 'unit' => 'px', 'isLinked' => false ],
				'selectors'  => [
					'{{WRAPPER}} .wpcodeslab-bge-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'content_border_radius',
			[
				'label'      => esc_html__( 'Content Border Radius', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 14 ],
				'selectors'  => [
					'{{WRAPPER}} .wpcodeslab-bge-content' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'content_border',
				'selector' => '{{WRAPPER}} .wpcodeslab-bge-content',
			]
		);

		$this->end_controls_section();

		/* =========================================================
		 * STYLE TAB — Title
		 * ========================================================= */
		$this->start_controls_section(
			'section_title_style',
			[
				'label' => esc_html__( 'Title', 'wpcodeslab-bento-grid-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'title_color',
			[
				'label'     => esc_html__( 'Color', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'title_typography',
				'label'    => esc_html__( 'Typography', 'wpcodeslab-bento-grid-for-elementor' ),
				'selector' => '{{WRAPPER}} .wpcodeslab-bge-title',
			]
		);

		$this->end_controls_section();

		/* =========================================================
		 * STYLE TAB — Description
		 * ========================================================= */
		$this->start_controls_section(
			'section_description_style',
			[
				'label' => esc_html__( 'Description', 'wpcodeslab-bento-grid-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'description_color',
			[
				'label'     => esc_html__( 'Color', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-description, {{WRAPPER}} .wpcodeslab-bge-description h1, {{WRAPPER}} .wpcodeslab-bge-description h2, {{WRAPPER}} .wpcodeslab-bge-description h3, {{WRAPPER}} .wpcodeslab-bge-description h4, {{WRAPPER}} .wpcodeslab-bge-description h5, {{WRAPPER}} .wpcodeslab-bge-description h6, {{WRAPPER}} .wpcodeslab-bge-description p' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'description_typography',
				'label'    => esc_html__( 'Typography', 'wpcodeslab-bento-grid-for-elementor' ),
				'selector' => '{{WRAPPER}} .wpcodeslab-bge-description',
			]
		);

		$this->end_controls_section();

		/* =========================================================
		 * STYLE TAB — Image
		 * ========================================================= */
		$this->start_controls_section(
			'section_image_style',
			[
				'label' => esc_html__( 'Image', 'wpcodeslab-bento-grid-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'image_object_fit',
			[
				'label'     => esc_html__( 'Object Fit', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => [
					'cover'      => esc_html__( 'Cover', 'wpcodeslab-bento-grid-for-elementor' ),
					'contain'    => esc_html__( 'Contain', 'wpcodeslab-bento-grid-for-elementor' ),
					'fill'       => esc_html__( 'Fill', 'wpcodeslab-bento-grid-for-elementor' ),
					'scale-down' => esc_html__( 'Scale Down', 'wpcodeslab-bento-grid-for-elementor' ),
					'none'       => esc_html__( 'None', 'wpcodeslab-bento-grid-for-elementor' ),
				],
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-image' => 'object-fit: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'image_object_position',
			[
				'label'     => esc_html__( 'Position', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'center center',
				'options'   => [
					'center center' => esc_html__( 'Center', 'wpcodeslab-bento-grid-for-elementor' ),
					'top center'    => esc_html__( 'Top', 'wpcodeslab-bento-grid-for-elementor' ),
					'bottom center' => esc_html__( 'Bottom', 'wpcodeslab-bento-grid-for-elementor' ),
					'center left'   => esc_html__( 'Left', 'wpcodeslab-bento-grid-for-elementor' ),
					'center right'  => esc_html__( 'Right', 'wpcodeslab-bento-grid-for-elementor' ),
				],
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-image' => 'object-position: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'image_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
				'selectors'  => [
					'{{WRAPPER}} .wpcodeslab-bge-image-wrap' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'image_border',
				'selector' => '{{WRAPPER}} .wpcodeslab-bge-image-wrap',
			]
		);

		$this->add_control(
			'image_opacity',
			[
				'label'     => esc_html__( 'Opacity', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [
					'px' => [
						'min'  => 0.1,
						'max'  => 1,
						'step' => 0.05,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-image' => 'opacity: {{SIZE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			[
				'name'     => 'image_css_filters',
				'selector' => '{{WRAPPER}} .wpcodeslab-bge-image',
			]
		);

		$this->add_control(
			'overlay_color',
			[
				'label'       => esc_html__( 'Overlay Color', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'        => Controls_Manager::COLOR,
				'default'     => '',
				'separator'   => 'before',
				'selectors'   => [
					'{{WRAPPER}} .wpcodeslab-bge-item.wpcodeslab-bge-has-image.wpcodeslab-bge-has-content .wpcodeslab-bge-image-wrap::after' => 'background: {{VALUE}};',
				],
				'description' => esc_html__( 'Applied only to "Image + Text" tiles, to keep text readable over photos. Use the alpha slider in the color picker to adjust strength.', 'wpcodeslab-bento-grid-for-elementor' ),
			]
		);

		$this->end_controls_section();

		/* =========================================================
		 * STYLE TAB — Button
		 * ========================================================= */
		$this->start_controls_section(
			'section_button_style',
			[
				'label' => esc_html__( 'Button', 'wpcodeslab-bento-grid-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'button_typography',
				'label'    => esc_html__( 'Typography', 'wpcodeslab-bento-grid-for-elementor' ),
				'selector' => '{{WRAPPER}} .wpcodeslab-bge-button',
			]
		);

		$this->start_controls_tabs( 'button_style_tabs' );

		$this->start_controls_tab(
			'button_style_normal',
			[
				'label' => esc_html__( 'Normal', 'wpcodeslab-bento-grid-for-elementor' ),
			]
		);

		$this->add_control(
			'button_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-button' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1D1D1F',
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-button' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'button_style_hover',
			[
				'label' => esc_html__( 'Hover', 'wpcodeslab-bento-grid-for-elementor' ),
			]
		);

		$this->add_control(
			'button_hover_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-button:hover' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_hover_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-button:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_hover_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .wpcodeslab-bge-button:hover' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'button_padding',
			[
				'label'      => esc_html__( 'Padding', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'default'    => [ 'top' => '10', 'right' => '18', 'bottom' => '10', 'left' => '18', 'unit' => 'px', 'isLinked' => false ],
				'separator'  => 'before',
				'selectors'  => [
					'{{WRAPPER}} .wpcodeslab-bge-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'button_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 10 ],
				'selectors'  => [
					'{{WRAPPER}} .wpcodeslab-bge-button' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'button_border',
				'selector' => '{{WRAPPER}} .wpcodeslab-bge-button',
			]
		);

		$this->add_responsive_control(
			'button_spacing',
			[
				'label'      => esc_html__( 'Top Spacing', 'wpcodeslab-bento-grid-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 8 ],
				'selectors'  => [
					'{{WRAPPER}} .wpcodeslab-bge-button' => 'margin-top: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Build the inline style string for the grid wrapper based on the chosen tile shape.
	 */
	private function get_grid_inline_style( $settings ) {
		$style = '';
		if ( 'fixed' !== $settings['tile_shape'] ) {
			$style .= 'grid-auto-rows: auto;';
		}
		if ( 'ratio' === $settings['tile_shape'] ) {
			$w      = ! empty( $settings['aspect_ratio_w'] ) ? floatval( $settings['aspect_ratio_w'] ) : 1;
			$h      = ! empty( $settings['aspect_ratio_h'] ) ? floatval( $settings['aspect_ratio_h'] ) : 1;
			$style .= sprintf( ' --wpcodeslab-bge-ratio-w: %s; --wpcodeslab-bge-ratio-h: %s;', esc_attr( $w ), esc_attr( $h ) );
		}
		return trim( $style );
	}

	/**
	 * Render on the front-end.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$tiles    = apply_filters( 'wpcodeslab_bge_render_tiles', $settings['tiles'], $settings );

		if ( empty( $tiles ) ) {
			return;
		}

		$card_style   = ! empty( $settings['card_style'] ) ? $settings['card_style'] : 'style-1';
		$grid_classes = [ 'wpcodeslab-bge-grid', 'wpcodeslab-bge-card-' . esc_attr( $card_style ), 'hover-' . esc_attr( $settings['hover_effect'] ) ];
		if ( 'square' === $settings['tile_shape'] ) {
			$grid_classes[] = 'wpcodeslab-bge-square';
		} elseif ( 'ratio' === $settings['tile_shape'] ) {
			$grid_classes[] = 'wpcodeslab-bge-ratio';
		}
		$grid_classes = apply_filters( 'wpcodeslab_bge_grid_classes', $grid_classes, $settings );

		$max_cols_desktop = ! empty( $settings['columns']['size'] ) ? max( 1, (int) $settings['columns']['size'] ) : 4;
		$max_cols_tablet  = ! empty( $settings['columns_tablet']['size'] ) ? max( 1, (int) $settings['columns_tablet']['size'] ) : 2;
		$max_cols_mobile  = ! empty( $settings['columns_mobile']['size'] ) ? max( 1, (int) $settings['columns_mobile']['size'] ) : 1;

		$this->add_render_attribute( 'grid', 'class', $grid_classes );
		$grid_style = $this->get_grid_inline_style( $settings );
		if ( $grid_style ) {
			$this->add_render_attribute( 'grid', 'style', $grid_style );
		}

		echo '<div ';
		$this->print_render_attribute_string( 'grid' );
		echo '>';

		foreach ( $tiles as $index => $tile ) {

			$item_key = 'wpcodeslab-bge-item-' . $index;
			$col_span = ! empty( $tile['col_span'] ) ? max( 1, min( (int) $tile['col_span'], $max_cols_desktop ) ) : 1;
			$row_span = ! empty( $tile['row_span'] ) ? max( 1, (int) $tile['row_span'] ) : 1;

			$has_image = in_array( $tile['tile_type'], [ 'image', 'both' ], true ) && ! empty( $tile['image']['url'] );
			$has_text  = in_array( $tile['tile_type'], [ 'text', 'both' ], true );

			$item_classes = [ 'wpcodeslab-bge-item' ];
			if ( ! empty( $tile['_id'] ) ) {
				$item_classes[] = 'elementor-repeater-item-' . esc_attr( $tile['_id'] );
			}
			if ( $has_image ) $item_classes[] = 'wpcodeslab-bge-has-image';
			if ( $has_text )  $item_classes[] = 'wpcodeslab-bge-has-content';

			$item_style = sprintf( '--wpcodeslab-bge-col-span: %d; --wpcodeslab-bge-row-span: %d;', $col_span, $row_span );

			if ( ! empty( $tile['col_span_tablet'] ) ) {
				$col_tablet  = max( 1, min( (int) $tile['col_span_tablet'], $max_cols_tablet ) );
				$item_style .= sprintf( ' --wpcodeslab-bge-col-span-tablet: %d;', $col_tablet );
			} else {
				$item_style .= sprintf( ' --wpcodeslab-bge-col-span-tablet: %d;', min( $col_span, $max_cols_tablet ) );
			}

			if ( ! empty( $tile['row_span_tablet'] ) ) {
				$item_style .= sprintf( ' --wpcodeslab-bge-row-span-tablet: %d;', max( 1, (int) $tile['row_span_tablet'] ) );
			}

			$col_mobile  = ! empty( $tile['col_span_mobile'] ) ? max( 1, min( (int) $tile['col_span_mobile'], $max_cols_mobile ) ) : 1;
			$row_mobile  = ! empty( $tile['row_span_mobile'] ) ? max( 1, (int) $tile['row_span_mobile'] ) : 1;
			$item_style .= sprintf( ' --wpcodeslab-bge-col-span-mobile: %d; --wpcodeslab-bge-row-span-mobile: %d;', $col_mobile, $row_mobile );

			$item_classes = apply_filters( 'wpcodeslab_bge_tile_classes', $item_classes, $tile, $settings, $index );

			$this->add_render_attribute( $item_key, 'class', $item_classes );
			$this->add_render_attribute( $item_key, 'style', $item_style );
			do_action( 'wpcodeslab_bge_tile_render_attributes', $this, $item_key, $tile, $settings, $index );

			$has_link        = ! empty( $tile['link']['url'] );
			$show_button     = ! empty( $tile['show_button'] ) && 'yes' === $tile['show_button'] && ! empty( $tile['button_text'] );
			$btn_has_link    = $show_button && ! empty( $tile['button_link']['url'] );
			$use_stretched   = $has_link && $btn_has_link;
			$tag             = ( $has_link && ! $use_stretched ) ? 'a' : 'div';

			if ( $has_link && ! $use_stretched ) {
				$this->add_render_attribute( $item_key, 'href', esc_url( $tile['link']['url'] ) );
				if ( ! empty( $tile['link']['is_external'] ) ) {
					$this->add_render_attribute( $item_key, 'target', '_blank' );
				}
				if ( ! empty( $tile['link']['nofollow'] ) ) {
					$this->add_render_attribute( $item_key, 'rel', 'nofollow' );
				}
			}

			echo '<' . tag_escape( $tag ) . ' ';
			$this->print_render_attribute_string( $item_key );
			echo '>';

			if ( $use_stretched ) {
				$tile_link_key = 'wpcodeslab-bge-tile-link-' . $index;
				$this->add_render_attribute( $tile_link_key, 'class', 'wpcodeslab-bge-tile-link' );
				$this->add_render_attribute( $tile_link_key, 'href', esc_url( $tile['link']['url'] ) );
				$this->add_render_attribute( $tile_link_key, 'aria-label', esc_attr( ! empty( $tile['title'] ) ? $tile['title'] : __( 'View item', 'wpcodeslab-bento-grid-for-elementor' ) ) );
				if ( ! empty( $tile['link']['is_external'] ) ) {
					$this->add_render_attribute( $tile_link_key, 'target', '_blank' );
				}
				if ( ! empty( $tile['link']['nofollow'] ) ) {
					$this->add_render_attribute( $tile_link_key, 'rel', 'nofollow' );
				}
				echo '<a ';
				$this->print_render_attribute_string( $tile_link_key );
				echo '></a>';
			}

			do_action( 'wpcodeslab_bge_before_tile_content', $tile, $settings, $index );

			if ( $has_image ) {
				echo '<div class="wpcodeslab-bge-image-wrap"><img class="wpcodeslab-bge-image" src="' . esc_url( $tile['image']['url'] ) . '" alt="' . esc_attr( $tile['title'] ?? '' ) . '" /></div>';
			}

			if ( $has_text ) {
				echo '<div class="wpcodeslab-bge-content">';

				if ( ! empty( $tile['icon']['value'] ) ) {
					echo '<span class="wpcodeslab-bge-icon">';
					\Elementor\Icons_Manager::render_icon( $tile['icon'], [ 'aria-hidden' => 'true' ] );
					echo '</span>';
				}

				if ( ! empty( $tile['title'] ) ) {
					echo '<div class="wpcodeslab-bge-title">' . esc_html( $tile['title'] ) . '</div>';
				}

				if ( ! empty( $tile['description'] ) ) {
					echo '<div class="wpcodeslab-bge-description">' . wp_kses_post( $tile['description'] ) . '</div>';
				}

				if ( $show_button ) {
					if ( $btn_has_link ) {
						$btn_key = 'wpcodeslab-bge-btn-' . $index;
						$this->add_render_attribute( $btn_key, 'class', 'wpcodeslab-bge-button' );
						$this->add_render_attribute( $btn_key, 'href', esc_url( $tile['button_link']['url'] ) );
						if ( ! empty( $tile['button_link']['is_external'] ) ) {
							$this->add_render_attribute( $btn_key, 'target', '_blank' );
						}
						if ( ! empty( $tile['button_link']['nofollow'] ) ) {
							$this->add_render_attribute( $btn_key, 'rel', 'nofollow' );
						}
						echo '<a ';
						$this->print_render_attribute_string( $btn_key );
						echo '>' . esc_html( $tile['button_text'] ) . '</a>';
					} else {
						echo '<span class="wpcodeslab-bge-button">' . esc_html( $tile['button_text'] ) . '</span>';
					}
				}

				echo '</div>'; // .wpcodeslab-bge-content
			}

			do_action( 'wpcodeslab_bge_after_tile_content', $tile, $settings, $index );

			echo '</' . tag_escape( $tag ) . '>';
		}

		echo '</div>'; // .wpcodeslab-bge-grid
	}

	/**
	 * Live-preview render for the Elementor editor (JS template).
	 */
	protected function content_template() {
		?>
		<#
		var maxColsDesktop = ( settings.columns && parseInt( settings.columns.size, 10 ) ) || 4;
		var maxColsTablet  = ( settings.columns_tablet && parseInt( settings.columns_tablet.size, 10 ) ) || 2;
		var maxColsMobile  = ( settings.columns_mobile && parseInt( settings.columns_mobile.size, 10 ) ) || 1;

		var cardStyle   = settings.card_style || 'style-1';
		var hoverEffect = settings.hover_effect || 'lift';
		var gridClass = 'wpcodeslab-bge-grid wpcodeslab-bge-card-' + cardStyle + ' hover-' + hoverEffect;
		if ( settings.tile_shape === 'square' ) {
			gridClass += ' wpcodeslab-bge-square';
		} else if ( settings.tile_shape === 'ratio' ) {
			gridClass += ' wpcodeslab-bge-ratio';
		}

		var gridStyle = ( settings.tile_shape === 'fixed' ) ? '' : 'grid-auto-rows: auto;';
		if ( settings.tile_shape === 'ratio' ) {
			var rw = parseFloat( settings.aspect_ratio_w ) || 1;
			var rh = parseFloat( settings.aspect_ratio_h ) || 1;
			gridStyle += ' --wpcodeslab-bge-ratio-w: ' + rw + '; --wpcodeslab-bge-ratio-h: ' + rh + ';';
		}
		gridStyle = gridStyle.trim();
		#>
		<div class="{{ gridClass }}"<# if ( gridStyle ) { #> style="{{ gridStyle }}"<# } #>>
			<# _.each( settings.tiles, function( tile, index ) { #>
				<#
				var colSpan = Math.max( 1, Math.min( parseInt( tile.col_span, 10 ) || 1, maxColsDesktop ) );
				var rowSpan = Math.max( 1, parseInt( tile.row_span, 10 ) || 1 );

				var colTablet = tile.col_span_tablet ? Math.max( 1, Math.min( parseInt( tile.col_span_tablet, 10 ) || 1, maxColsTablet ) ) : Math.min( colSpan, maxColsTablet );
				var colMobile = tile.col_span_mobile ? Math.max( 1, Math.min( parseInt( tile.col_span_mobile, 10 ) || 1, maxColsMobile ) ) : 1;
				var rowMobile = tile.row_span_mobile ? Math.max( 1, parseInt( tile.row_span_mobile, 10 ) || 1 ) : 1;

				var style = '--wpcodeslab-bge-col-span: ' + colSpan + '; --wpcodeslab-bge-row-span: ' + rowSpan + ';';
				style += ' --wpcodeslab-bge-col-span-tablet: ' + colTablet + ';';
				if ( tile.row_span_tablet ) {
					style += ' --wpcodeslab-bge-row-span-tablet: ' + ( parseInt( tile.row_span_tablet, 10 ) || 1 ) + ';';
				}
				style += ' --wpcodeslab-bge-col-span-mobile: ' + colMobile + '; --wpcodeslab-bge-row-span-mobile: ' + rowMobile + ';';

				var hasImage = ( tile.tile_type === 'image' || tile.tile_type === 'both' ) && tile.image && tile.image.url;
				var hasText = ( tile.tile_type === 'text' || tile.tile_type === 'both' );
				var itemClass = 'wpcodeslab-bge-item' + ( tile._id ? ' elementor-repeater-item-' + tile._id : '' ) + ( hasImage ? ' wpcodeslab-bge-has-image' : '' ) + ( hasText ? ' wpcodeslab-bge-has-content' : '' );

				var hasLink      = tile.link && tile.link.url;
				var showButton   = tile.show_button === 'yes' && tile.button_text;
				var btnHasLink   = showButton && tile.button_link && tile.button_link.url;
				var useStretched = hasLink && btnHasLink;
				var tag          = ( hasLink && ! useStretched ) ? 'a' : 'div';
				#>
				<{{{ tag }}} class="{{ itemClass }}" style="{{ style }}" {{{ ( hasLink && ! useStretched ) ? 'href="' + tile.link.url + '"' : '' }}}>
					<# if ( useStretched ) { #>
						<a class="wpcodeslab-bge-tile-link" href="{{ tile.link.url }}"></a>
					<# } #>
					<# if ( hasImage ) { #>
						<div class="wpcodeslab-bge-image-wrap"><img class="wpcodeslab-bge-image" src="{{{ tile.image.url }}}" /></div>
					<# } #>
					<# if ( hasText ) { #>
						<div class="wpcodeslab-bge-content">
							<#
							var iconHTML = ( tile.icon && tile.icon.value ) ? elementor.helpers.renderIcon( view, tile.icon, { 'aria-hidden': true }, 'i', 'object' ) : null;
							if ( iconHTML && iconHTML.rendered ) { #>
								<span class="wpcodeslab-bge-icon">{{{ iconHTML.value }}}</span>
							<# } #>
							<# if ( tile.title ) { #><div class="wpcodeslab-bge-title">{{{ tile.title }}}</div><# } #>
							<# if ( tile.description ) { #><div class="wpcodeslab-bge-description">{{{ tile.description }}}</div><# } #>
							<# if ( showButton ) { #>
								<# if ( btnHasLink ) { #>
									<a class="wpcodeslab-bge-button" href="{{ tile.button_link.url }}">{{{ tile.button_text }}}</a>
								<# } else { #>
									<span class="wpcodeslab-bge-button">{{{ tile.button_text }}}</span>
								<# } #>
							<# } #>
						</div>
					<# } #>
				</{{{ tag }}}>
			<# } ); #>
		</div>
		<?php
	}
}
