<?php
/**
 * Plugin Name:       wpCodesLab Bento Grid for Elementor
 * Description:       Adds a native "Bento Grid" widget to Elementor — build asymmetric, bento-box style layouts with tiles of varying sizes, images, text, and hover effects.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            wpCodesLab
 * Author URI:        https://wpcodeslab.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wpcodeslab-bento-grid-for-elementor
 * Domain Path:       /languages
 * Requires Plugins:  elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

define( 'WPCODESLAB_BGE_VERSION', '1.1.0' );
define( 'WPCODESLAB_BGE_PLUGIN_FILE', __FILE__ );
define( 'WPCODESLAB_BGE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPCODESLAB_BGE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main plugin bootstrap class.
 */
final class WPCodesLab_BGE_Elementor_Plugin {

	const MINIMUM_ELEMENTOR_VERSION = '3.5.0';

	private static $_instance = null;

	public static function instance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}

	public function __construct() {
		add_action( 'plugins_loaded', [ $this, 'on_plugins_loaded' ] );
	}

	/**
	 * Check requirements once all plugins are loaded, then wire up Elementor hooks.
	 */
	public function on_plugins_loaded() {

		if ( ! $this->is_compatible() ) {
			return;
		}

		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
		add_action( 'elementor/frontend/after_enqueue_styles', [ $this, 'enqueue_styles' ] );
		add_action( 'elementor/editor/after_enqueue_styles', [ $this, 'enqueue_styles' ] );
		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );

		// Register the script early so widgets can declare it via get_script_depends(),
		// and also load it directly in the editor preview iframe for live square-tile updates.
		add_action( 'elementor/frontend/register_scripts', [ $this, 'register_scripts' ] );
		add_action( 'elementor/preview/enqueue_scripts', [ $this, 'enqueue_scripts' ] );
		add_action( 'elementor/editor/after_enqueue_scripts', [ $this, 'enqueue_editor_scripts' ] );

		/**
		 * Fires once wpCodesLab Bento Grid for Elementor has passed compatibility checks and registered its hooks.
		 */
		do_action( 'wpcodeslab_bge_loaded', $this );
	}

	public function register_scripts() {
		wp_register_script(
			'wpcodeslab-bge-elementor',
			WPCODESLAB_BGE_PLUGIN_URL . 'assets/js/bento-grid.js',
			[],
			WPCODESLAB_BGE_VERSION,
			true
		);
	}

	public function enqueue_scripts() {
		wp_enqueue_script(
			'wpcodeslab-bge-elementor',
			WPCODESLAB_BGE_PLUGIN_URL . 'assets/js/bento-grid.js',
			[],
			WPCODESLAB_BGE_VERSION,
			true
		);
	}

	public function enqueue_editor_scripts() {
		wp_enqueue_script(
			'wpcodeslab-bge-elementor-editor',
			WPCODESLAB_BGE_PLUGIN_URL . 'assets/js/bento-grid-editor.js',
			[ 'elementor-editor' ],
			WPCODESLAB_BGE_VERSION,
			true
		);
	}

	/**
	 * Compatibility checks with friendly admin notices instead of a fatal error.
	 */
	public function is_compatible() {

		if ( ! did_action( 'elementor/loaded' ) ) {
			return false;
		}

		if ( ! version_compare( ELEMENTOR_VERSION, self::MINIMUM_ELEMENTOR_VERSION, '>=' ) ) {
			add_action( 'admin_notices', [ $this, 'admin_notice_minimum_elementor_version' ] );
			return false;
		}

		return true;
	}

	public function admin_notice_minimum_elementor_version() {
		$message = sprintf(
			/* translators: 1: Plugin name, 2: Elementor, 3: Required Elementor version */
			esc_html__( '"%1$s" requires "%2$s" version %3$s or greater.', 'wpcodeslab-bento-grid-for-elementor' ),
			'<strong>' . esc_html__( 'wpCodesLab Bento Grid for Elementor', 'wpcodeslab-bento-grid-for-elementor' ) . '</strong>',
			'<strong>' . esc_html__( 'Elementor', 'wpcodeslab-bento-grid-for-elementor' ) . '</strong>',
			self::MINIMUM_ELEMENTOR_VERSION
		);
		printf( '<div class="notice notice-warning is-dismissible"><p>%1$s</p></div>', wp_kses_post( $message ) );
	}

	/**
	 * Register a dedicated "Bento Grid" category so the widget is easy to find.
	 */
	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'wpcodeslab-bge-category',
			[
				'title' => esc_html__( 'Bento Grid', 'wpcodeslab-bento-grid-for-elementor' ),
				'icon'  => 'eicon-gallery-grid',
			]
		);
	}

	/**
	 * Register the widget(s) with Elementor.
	 */
	public function register_widgets( $widgets_manager ) {
		require_once WPCODESLAB_BGE_PLUGIN_DIR . 'includes/class-bento-grid-widget.php';
		$widget_class = apply_filters( 'wpcodeslab_bge_widget_class', '\WPCodesLab_BGE_Widget' );
		$widgets_manager->register( new $widget_class() );
	}

	/**
	 * Front-end + editor stylesheet.
	 */
	public function enqueue_styles() {
		wp_enqueue_style(
			'wpcodeslab-bge-elementor',
			WPCODESLAB_BGE_PLUGIN_URL . 'assets/css/bento-grid.css',
			[],
			WPCODESLAB_BGE_VERSION
		);
	}
}

WPCodesLab_BGE_Elementor_Plugin::instance();
