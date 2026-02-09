<?php
/**
 * Plugin Name: ProductLinker for Amazon
 * Plugin URI: https://github.com/philtorre/productlinker-for-amazon
 * Description: Create product lists with your Amazon Associates ID - no API required. Use the [productlinker] shortcode to display your products.
 * Version: 1.0.0
 * Author: Phil Torre
 * Author URI: https://github.com/philtorre
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: productlinker-for-amazon
 * Domain Path: /languages
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'PRODLINKER_VERSION', '1.0.0' );
define( 'PRODLINKER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PRODLINKER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PRODLINKER_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main Plugin Class
 */
class ProductLinker_For_Amazon {

    /**
     * Single instance of the class
     *
     * @var ProductLinker_For_Amazon
     */
    private static $instance = null;

    /**
     * Get instance
     *
     * @return ProductLinker_For_Amazon
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->includes();
        $this->init_hooks();
    }

    /**
     * Include required files
     */
    private function includes() {
        // Include admin class
        if ( is_admin() ) {
            require_once PRODLINKER_PLUGIN_DIR . 'admin/class-prodlinker-admin.php';
        }

        // Include shortcode class
        require_once PRODLINKER_PLUGIN_DIR . 'includes/class-prodlinker-shortcode.php';
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Plugin activation
        register_activation_hook( __FILE__, array( $this, 'activate' ) );

        // Plugin deactivation
        register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

        // Initialize admin
        if ( is_admin() ) {
            Prodlinker_Admin::instance();
        }

        // Initialize shortcode
        Prodlinker_Shortcode::instance();

        // Enqueue frontend styles
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Set default options
        $default_data = array(
            'associates_id' => '',
            'collections' => array(),
            'design' => array(
                'button_bg_color' => '#ff9900',
                'button_hover_color' => '#e88800',
                'button_text_color' => '#ffffff',
                'card_border_color' => '#e0e0e0',
                'card_hover_border_color' => '#ff9900',
                'title_color' => '#232F3E',
            ),
            'disclosure' => array(
                'enabled' => false,
                'text' => '',
                'position' => 'above'
            )
        );

        if ( false === get_option( 'prodlinker_data' ) ) {
            add_option( 'prodlinker_data', $default_data );
        }
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Cleanup if needed (currently none)
    }

    /**
     * Enqueue frontend styles
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            'prodlinker-styles',
            PRODLINKER_PLUGIN_URL . 'assets/css/prodlinker-styles.css',
            array(),
            PRODLINKER_VERSION
        );

        // Add custom CSS based on design settings
        $custom_css = $this->get_custom_css();
        if ( ! empty( $custom_css ) ) {
            wp_add_inline_style( 'prodlinker-styles', $custom_css );
        }
    }

    /**
     * Generate custom CSS from design settings
     */
    private function get_custom_css() {
        $data = get_option( 'prodlinker_data', array() );

        // Return empty if no design settings
        if ( ! isset( $data['design'] ) || ! is_array( $data['design'] ) ) {
            return '';
        }

        $design = $data['design'];

        // Build custom CSS
        $css = '';

        // Button background color
        if ( ! empty( $design['button_bg_color'] ) ) {
            $css .= sprintf(
                '.prodlinker-product-link { background: %s !important; }',
                esc_attr( $design['button_bg_color'] )
            );
        }

        // Button hover color
        if ( ! empty( $design['button_hover_color'] ) ) {
            $css .= sprintf(
                '.prodlinker-product-link:hover { background: %s !important; }',
                esc_attr( $design['button_hover_color'] )
            );
        }

        // Button text color
        if ( ! empty( $design['button_text_color'] ) ) {
            $css .= sprintf(
                '.prodlinker-product-link, .prodlinker-product-link:hover { color: %s !important; }',
                esc_attr( $design['button_text_color'] )
            );
        }

        // Card border color
        if ( ! empty( $design['card_border_color'] ) ) {
            $css .= sprintf(
                '.prodlinker-product-card { border-color: %s !important; }',
                esc_attr( $design['card_border_color'] )
            );
        }

        // Card hover border color
        if ( ! empty( $design['card_hover_border_color'] ) ) {
            $css .= sprintf(
                '.prodlinker-product-card:hover { border-color: %s !important; }',
                esc_attr( $design['card_hover_border_color'] )
            );
        }

        // Title color
        if ( ! empty( $design['title_color'] ) ) {
            $css .= sprintf(
                '.prodlinker-product-title { color: %s !important; }',
                esc_attr( $design['title_color'] )
            );
        }

        return $css;
    }
}

/**
 * Initialize the plugin
 */
function prodlinker_init() {
    return ProductLinker_For_Amazon::instance();
}

// Start the plugin
prodlinker_init();
