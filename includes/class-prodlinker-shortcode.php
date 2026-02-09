<?php
/**
 * Shortcode Handler Class
 *
 * Handles the [productlinker] shortcode for displaying Amazon product collections
 *
 * @package ProductLinker_For_Amazon
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Shortcode Class
 */
class Prodlinker_Shortcode {

    /**
     * Single instance of the class
     *
     * @var Prodlinker_Shortcode
     */
    private static $instance = null;

    /**
     * Get instance
     *
     * @return Prodlinker_Shortcode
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
        // Register shortcode
        add_shortcode( 'productlinker', array( $this, 'render_shortcode' ) );
    }

    /**
     * Render the shortcode
     *
     * @param array $atts Shortcode attributes
     * @param string $content Shortcode content (collection slug)
     * @return string HTML output
     */
    public function render_shortcode( $atts, $content = null ) {
        // Parse attributes
        $atts = shortcode_atts( array(
            'collection' => '',  // alternative: [productlinker collection="name"]
            'style' => 'text', // text, cards, list, simple
            'columns' => '3',   // number of columns for cards layout
            'target' => '_blank', // link target
            'disclosure' => 'true', // show disclosure (true/false)
            'header' => '' // override or hide header (empty = use collection setting, "false" = hide, any text = override)
        ), $atts, 'productlinker' );

        // Get collection slug from content or attribute
        $collection_slug = ! empty( $atts['collection'] ) ? $atts['collection'] : trim( $content );

        if ( empty( $collection_slug ) ) {
            return $this->render_error(
                sprintf(
                    /* translators: %1$s: opening shortcode tag, %2$s: closing shortcode tag, %3$s: shortcode with collection attribute */
                    __( 'No collection specified. Use %1$scollection-name%2$s or %3$s', 'productlinker-for-amazon' ),
                    '[productlinker]',
                    '[/productlinker]',
                    '[productlinker collection="collection-name"]'
                )
            );
        }

        // Sanitize collection slug
        $collection_slug = sanitize_key( $collection_slug );

        // Get plugin data
        $data = get_option( 'prodlinker_data', array() );

        // Check if Associates ID is set
        if ( empty( $data['associates_id'] ) ) {
            return $this->render_error( __( 'Amazon Associates ID not configured. Please set it in Settings > ProductLinker for Amazon.', 'productlinker-for-amazon' ) );
        }

        $associates_id = $data['associates_id'];

        // Get collections
        $collections = isset( $data['collections'] ) ? $data['collections'] : array();

        // Check if collection exists
        if ( ! isset( $collections[ $collection_slug ] ) ) {
            return $this->render_error(
                sprintf(
                    /* translators: %s: collection slug name */
                    __( 'Collection "%s" not found. Please check the collection name.', 'productlinker-for-amazon' ),
                    esc_html( $collection_slug )
                )
            );
        }

        $collection = $collections[ $collection_slug ];
        $products = isset( $collection['products'] ) ? $collection['products'] : array();

        if ( empty( $products ) ) {
            return $this->render_error( __( 'This collection has no products.', 'productlinker-for-amazon' ) );
        }

        // Get disclosure settings
        $disclosure = isset( $data['disclosure'] ) ? $data['disclosure'] : array();
        $show_disclosure = $atts['disclosure'] === 'true' && ! empty( $disclosure['enabled'] ) && ! empty( $disclosure['text'] );

        // Determine header to display
        $header_text = '';
        if ( $atts['header'] === 'false' || $atts['header'] === '0' ) {
            // Explicitly hidden
            $header_text = '';
        } elseif ( ! empty( $atts['header'] ) ) {
            // Override from shortcode
            $header_text = $atts['header'];
        } elseif ( ! empty( $collection['header'] ) ) {
            // Use collection setting
            $header_text = $collection['header'];
        }

        // Render based on style
        $output = '';
        switch ( $atts['style'] ) {
            case 'cards':
                $output = $this->render_cards_style( $products, $associates_id, $atts );
                break;
            case 'list':
                $output = $this->render_list_style( $products, $associates_id, $atts );
                break;
            case 'simple':
                $output = $this->render_simple_style( $products, $associates_id, $atts );
                break;
            case 'text':
            default:
                $output = $this->render_text_style( $products, $associates_id, $atts );
                break;
        }

        // Add header above products if set
        if ( ! empty( $header_text ) ) {
            $header_html = sprintf(
                '<h4 class="prodlinker-header">%s</h4>',
                esc_html( $header_text )
            );
            $output = $header_html . $output;
        }

        // Wrap with disclosure if enabled
        if ( $show_disclosure ) {
            $disclosure_html = sprintf(
                '<div class="prodlinker-disclosure">%s</div>',
                wp_kses_post( $disclosure['text'] )
            );

            $position = isset( $disclosure['position'] ) ? $disclosure['position'] : 'above';

            if ( $position === 'below' ) {
                $output = $output . $disclosure_html;
            } else {
                $output = $disclosure_html . $output;
            }
        }

        return $output;
    }

    /**
     * Render error message
     *
     * Only shown to admins/editors. Regular visitors see nothing.
     *
     * @param string $message Error message
     * @return string HTML output
     */
    private function render_error( $message ) {
        // Only show errors to users who can manage options (admins)
        if ( ! current_user_can( 'manage_options' ) ) {
            // Silent fail for regular visitors
            // Admins can still see this in page source for debugging
            return '<!-- ProductLinker Error (only visible to admins): ' . esc_html( $message ) . ' -->';
        }

        return sprintf(
            '<div class="prodlinker-error">%s</div>',
            esc_html( $message )
        );
    }

    /**
     * Build Amazon affiliate link
     *
     * @param string $asin Product ASIN
     * @param string $associates_id Associates ID
     * @return string Amazon URL
     */
    private function build_amazon_url( $asin, $associates_id ) {
        return sprintf(
            'https://www.amazon.com/dp/%s?tag=%s',
            urlencode( $asin ),
            urlencode( $associates_id )
        );
    }

    /**
     * Render cards style
     *
     * @param array $products Products array
     * @param string $associates_id Associates ID
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    private function render_cards_style( $products, $associates_id, $atts ) {
        $columns = absint( $atts['columns'] );
        $columns = max( 1, min( 4, $columns ) ); // Limit to 1-4 columns

        $target = $atts['target'] === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '';

        $output = sprintf( '<div class="prodlinker-products prodlinker-cards prodlinker-cols-%d">', $columns );

        foreach ( $products as $product ) {
            $asin = $product['asin'];
            $title = $product['title'];
            $url = $this->build_amazon_url( $asin, $associates_id );

            $output .= sprintf(
                '<div class="prodlinker-product-card">
                    <div class="prodlinker-product-content">
                        <h3 class="prodlinker-product-title">%s</h3>
                        <a href="%s" class="prodlinker-product-link"%s>
                            <span class="prodlinker-btn-text">View on Amazon</span>
                            <svg class="prodlinker-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                        </a>
                    </div>
                </div>',
                esc_html( $title ),
                esc_url( $url ),
                $target
            );
        }

        $output .= '</div>';

        return $output;
    }

    /**
     * Render list style
     *
     * @param array $products Products array
     * @param string $associates_id Associates ID
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    private function render_list_style( $products, $associates_id, $atts ) {
        $target = $atts['target'] === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '';

        $output = '<div class="prodlinker-products prodlinker-list"><ul class="prodlinker-product-list">';

        foreach ( $products as $product ) {
            $asin = $product['asin'];
            $title = $product['title'];
            $url = $this->build_amazon_url( $asin, $associates_id );

            $output .= sprintf(
                '<li class="prodlinker-list-item">
                    <a href="%s" class="prodlinker-list-link"%s>
                        <span class="prodlinker-list-title">%s</span>
                        <svg class="prodlinker-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                    </a>
                </li>',
                esc_url( $url ),
                $target,
                esc_html( $title )
            );
        }

        $output .= '</ul></div>';

        return $output;
    }

    /**
     * Render simple style
     *
     * @param array $products Products array
     * @param string $associates_id Associates ID
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    private function render_simple_style( $products, $associates_id, $atts ) {
        $target = $atts['target'] === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '';

        $output = '<div class="prodlinker-products prodlinker-simple">';

        foreach ( $products as $index => $product ) {
            $asin = $product['asin'];
            $title = $product['title'];
            $url = $this->build_amazon_url( $asin, $associates_id );

            if ( $index > 0 ) {
                $output .= ' | ';
            }

            $output .= sprintf(
                '<a href="%s" class="prodlinker-simple-link"%s>%s</a>',
                esc_url( $url ),
                $target,
                esc_html( $title )
            );
        }

        $output .= '</div>';

        return $output;
    }

    /**
     * Render text style - clean, minimal text links
     *
     * @param array $products Products array
     * @param string $associates_id Associates ID
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    private function render_text_style( $products, $associates_id, $atts ) {
        $target = $atts['target'] === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '';

        $output = '<div class="prodlinker-products prodlinker-text">';

        foreach ( $products as $product ) {
            $asin = $product['asin'];
            $title = $product['title'];
            $url = $this->build_amazon_url( $asin, $associates_id );

            $output .= sprintf(
                '<div class="prodlinker-text-item"><a href="%s" class="prodlinker-text-link"%s>%s</a></div>',
                esc_url( $url ),
                $target,
                esc_html( $title )
            );
        }

        $output .= '</div>';

        return $output;
    }
}
