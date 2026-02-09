<?php
/**
 * Admin Settings Class
 *
 * Handles the admin interface for managing Amazon product collections
 *
 * @package ProductLinker_For_Amazon
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin Class
 */
class Prodlinker_Admin {

    /**
     * Single instance of the class
     *
     * @var Prodlinker_Admin
     */
    private static $instance = null;

    /**
     * Get instance
     *
     * @return Prodlinker_Admin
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
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'handle_form_submission' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            __( 'ProductLinker for Amazon', 'productlinker-for-amazon' ),
            __( 'ProductLinker for Amazon', 'productlinker-for-amazon' ),
            'manage_options',
            'productlinker-for-amazon',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts( $hook ) {
        // Only load on our settings page
        if ( 'settings_page_productlinker-for-amazon' !== $hook ) {
            return;
        }

        // Enqueue WordPress color picker
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );

        // Register our admin script (empty src, we'll add inline)
        wp_register_script(
            'prodlinker-admin',
            false,
            array( 'jquery', 'wp-color-picker' ),
            PRODLINKER_VERSION,
            true
        );
        wp_enqueue_script( 'prodlinker-admin' );

        // Pass dynamic data to script
        $data = get_option( 'prodlinker_data', array() );
        $collections = isset( $data['collections'] ) ? $data['collections'] : array();
        wp_localize_script( 'prodlinker-admin', 'prodlinkerData', array(
            'collectionCount' => count( $collections ),
        ) );

        // Add the admin JavaScript
        wp_add_inline_script( 'prodlinker-admin', $this->get_admin_script() );

        // Add inline styles for admin page
        wp_add_inline_style( 'wp-admin', $this->get_admin_styles() );
    }

    /**
     * Get admin inline script
     */
    private function get_admin_script() {
        return '
            jQuery(document).ready(function($) {
                $(".prodlinker-color-picker").wpColorPicker();

                // Tab switching
                $(".prodlinker-tab-nav a").on("click", function(e) {
                    e.preventDefault();
                    var tab = $(this).data("tab");

                    // Update active states
                    $(".prodlinker-tab-nav a").removeClass("active");
                    $(this).addClass("active");

                    // Show active tab content
                    $(".prodlinker-tab-content").removeClass("active");
                    $("#tab-" + tab).addClass("active");

                    // Update URL without reload
                    var url = new URL(window.location);
                    url.searchParams.set("tab", tab);
                    window.history.pushState({}, "", url);
                });
            });

            let collectionCounter = prodlinkerData.collectionCount;

            function prodlinkerGenerateSlug(name) {
                return name
                    .toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, "")
                    .replace(/\s+/g, "-")
                    .replace(/-+/g, "-")
                    .replace(/^-|-$/g, "");
            }

            function prodlinkerUpdateSlug(nameInput) {
                const collection = nameInput.closest(".prodlinker-collection");
                const shortcodeDisplay = collection.querySelector(".prodlinker-shortcode-display");
                const newSlug = prodlinkerGenerateSlug(nameInput.value) || "collection";
                const oldSlug = collection.dataset.slug;

                shortcodeDisplay.textContent = "Shortcode: [productlinker]" + newSlug + "[/productlinker]";

                const oldName = nameInput.name;
                const oldSlugMatch = oldName.match(/\[(.*?)\]/);
                if (oldSlugMatch) {
                    const formOldSlug = oldSlugMatch[1];

                    nameInput.name = nameInput.name.replace("[" + formOldSlug + "]", "[" + newSlug + "]");

                    const headerInput = collection.querySelector("input[name*=\"[header]\"]");
                    if (headerInput) {
                        headerInput.name = headerInput.name.replace("[" + formOldSlug + "]", "[" + newSlug + "]");
                    }

                    const products = collection.querySelectorAll("input[name*=\"[products]\"]");
                    products.forEach(function(input) {
                        input.name = input.name.replace("[" + formOldSlug + "]", "[" + newSlug + "]");
                    });
                }

                collection.dataset.slug = newSlug;

                const dropdown = document.getElementById("prodlinker-collection-dropdown");
                const option = dropdown.querySelector("option[value=\"" + oldSlug + "\"]");
                if (option) {
                    option.value = newSlug;
                    dropdown.value = newSlug;
                }
            }

            function prodlinkerSelectCollection(slug) {
                document.querySelectorAll(".prodlinker-collection").forEach(function(col) {
                    col.style.display = "none";
                });

                if (slug) {
                    const selected = document.querySelector(".prodlinker-collection[data-slug=\"" + slug + "\"]");
                    if (selected) {
                        selected.style.display = "block";
                    }
                }
            }

            function prodlinkerAddCollection() {
                collectionCounter++;
                const slug = "new-collection-" + collectionCounter;
                const container = document.getElementById("prodlinker-collections-container");
                const dropdown = document.getElementById("prodlinker-collection-dropdown");

                const emptyState = container.querySelector(".prodlinker-empty-state");
                if (emptyState) {
                    emptyState.remove();
                }

                const collectionHtml = "<div class=\"prodlinker-collection\" data-slug=\"" + slug + "\" style=\"display: block;\">" +
                    "<div class=\"prodlinker-collection-header\">" +
                        "<div>" +
                            "<input type=\"text\" name=\"prodlinker_collections[" + slug + "][name]\" placeholder=\"Collection Display Name\" required style=\"font-size: 14px; font-weight: 600; margin-bottom: 5px; width: 300px;\" oninput=\"prodlinkerUpdateSlug(this); prodlinkerUpdateDropdown(this);\">" +
                            "<div class=\"prodlinker-shortcode-display\">Shortcode: [productlinker]" + slug + "[/productlinker]</div>" +
                        "</div>" +
                        "<button type=\"button\" class=\"prodlinker-btn prodlinker-btn-danger prodlinker-btn-small\" onclick=\"prodlinkerDeleteCollection(this)\">Delete Product List</button>" +
                    "</div>" +
                    "<div class=\"prodlinker-collection-options\" style=\"margin-bottom: 15px; padding: 10px; background: #f9f9f9; border-radius: 4px;\">" +
                        "<label style=\"display: block; margin-bottom: 5px; font-weight: 500;\">Header (optional)</label>" +
                        "<input type=\"text\" name=\"prodlinker_collections[" + slug + "][header]\" placeholder=\"e.g., Equipment I Use, Recommended Tools\" style=\"width: 100%; max-width: 400px;\">" +
                        "<p class=\"description\" style=\"margin-top: 5px; font-size: 12px; color: #666;\">Displayed above the products. Leave blank for no header.</p>" +
                    "</div>" +
                    "<div class=\"prodlinker-products-container\">" +
                        "<div class=\"prodlinker-product\">" +
                            "<input type=\"text\" class=\"asin-input\" name=\"prodlinker_collections[" + slug + "][products][0][asin]\" placeholder=\"ASIN (e.g., B08N5WRWNW)\" required>" +
                            "<input type=\"text\" class=\"title-input\" name=\"prodlinker_collections[" + slug + "][products][0][title]\" placeholder=\"Product Title\" required>" +
                            "<button type=\"button\" class=\"prodlinker-btn prodlinker-btn-danger prodlinker-btn-small\" onclick=\"this.closest(\".prodlinker-product\").remove()\">×</button>" +
                        "</div>" +
                    "</div>" +
                    "<button type=\"button\" class=\"prodlinker-btn prodlinker-btn-secondary prodlinker-btn-small prodlinker-add-product\" onclick=\"prodlinkerAddProduct(this)\">+ Add Product</button>" +
                "</div>";

                document.querySelectorAll(".prodlinker-collection").forEach(function(col) {
                    col.style.display = "none";
                });

                container.insertAdjacentHTML("beforeend", collectionHtml);

                const option = document.createElement("option");
                option.value = slug;
                option.textContent = "New Product List";
                dropdown.appendChild(option);
                dropdown.value = slug;

                prodlinkerUpdateCollectionCount();

                const newCollection = container.querySelector(".prodlinker-collection[data-slug=\"" + slug + "\"]");
                if (newCollection) {
                    newCollection.querySelector("input[name*=\"[name]\"]").focus();
                }
            }

            function prodlinkerDeleteCollection(button) {
                if (!confirm("Are you sure you want to delete this product list?")) {
                    return;
                }

                const collection = button.closest(".prodlinker-collection");
                const slug = collection.dataset.slug;
                const dropdown = document.getElementById("prodlinker-collection-dropdown");

                const option = dropdown.querySelector("option[value=\"" + slug + "\"]");
                if (option) {
                    option.remove();
                }

                collection.remove();
                dropdown.value = "";

                prodlinkerUpdateCollectionCount();

                const container = document.getElementById("prodlinker-collections-container");
                if (container.querySelectorAll(".prodlinker-collection").length === 0) {
                    container.innerHTML = "<div class=\"prodlinker-empty-state\"><p>No product lists yet. Click \"+ New Product List\" to get started.</p></div>";
                }
            }

            function prodlinkerUpdateDropdown(nameInput) {
                const collection = nameInput.closest(".prodlinker-collection");
                const slug = collection.dataset.slug;
                const dropdown = document.getElementById("prodlinker-collection-dropdown");
                const option = dropdown.querySelector("option[value=\"" + slug + "\"]");

                if (option) {
                    option.textContent = nameInput.value || "Untitled Product List";
                }
            }

            function prodlinkerUpdateCollectionCount() {
                const count = document.querySelectorAll(".prodlinker-collection").length;
                const countSpan = document.querySelector(".prodlinker-collection-count");
                if (countSpan) {
                    countSpan.textContent = count + " product list" + (count !== 1 ? "s" : "");
                }
            }

            function prodlinkerAddProduct(button) {
                const collection = button.closest(".prodlinker-collection");
                const productsContainer = collection.querySelector(".prodlinker-products-container");
                const collectionSlug = collection.querySelector("input[name*=\"[name]\"]").name.match(/\[(.*?)\]/)[1];
                const productIndex = productsContainer.querySelectorAll(".prodlinker-product").length;

                const productHtml = "<div class=\"prodlinker-product\">" +
                    "<input type=\"text\" class=\"asin-input\" name=\"prodlinker_collections[" + collectionSlug + "][products][" + productIndex + "][asin]\" placeholder=\"ASIN (e.g., B08N5WRWNW)\" required>" +
                    "<input type=\"text\" class=\"title-input\" name=\"prodlinker_collections[" + collectionSlug + "][products][" + productIndex + "][title]\" placeholder=\"Product Title\" required>" +
                    "<button type=\"button\" class=\"prodlinker-btn prodlinker-btn-danger prodlinker-btn-small\" onclick=\"this.closest(\".prodlinker-product\").remove()\">×</button>" +
                "</div>";

                productsContainer.insertAdjacentHTML("beforeend", productHtml);
            }

            function prodlinkerResetDesign() {
                if (confirm("Are you sure you want to reset all design settings to their defaults?")) {
                    const defaults = {
                        "button_bg_color": "#ff9900",
                        "button_hover_color": "#e88800",
                        "button_text_color": "#ffffff",
                        "card_border_color": "#e0e0e0",
                        "card_hover_border_color": "#ff9900",
                        "title_color": "#232F3E"
                    };

                    Object.keys(defaults).forEach(function(key) {
                        const input = document.getElementById("prodlinker_" + key);
                        if (input) {
                            input.value = defaults[key];
                            jQuery(input).wpColorPicker("color", defaults[key]);
                        }
                    });
                }
            }

            // Expose functions globally for onclick handlers
            window.prodlinkerGenerateSlug = prodlinkerGenerateSlug;
            window.prodlinkerUpdateSlug = prodlinkerUpdateSlug;
            window.prodlinkerSelectCollection = prodlinkerSelectCollection;
            window.prodlinkerAddCollection = prodlinkerAddCollection;
            window.prodlinkerDeleteCollection = prodlinkerDeleteCollection;
            window.prodlinkerUpdateDropdown = prodlinkerUpdateDropdown;
            window.prodlinkerUpdateCollectionCount = prodlinkerUpdateCollectionCount;
            window.prodlinkerAddProduct = prodlinkerAddProduct;
            window.prodlinkerResetDesign = prodlinkerResetDesign;
        ';
    }

    /**
     * Get admin inline styles
     */
    private function get_admin_styles() {
        return '
            .prodlinker-container { max-width: 1200px; margin: 20px 0; }
            .prodlinker-section { background: #fff; padding: 20px; margin-bottom: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); }
            .prodlinker-section h2 { margin-top: 0; padding-bottom: 10px; border-bottom: 1px solid #ddd; }
            .prodlinker-form-group { margin-bottom: 20px; }
            .prodlinker-form-group label { display: block; font-weight: 600; margin-bottom: 5px; }
            .prodlinker-form-group input[type="text"] { width: 100%; max-width: 500px; padding: 8px; }
            .prodlinker-collection { background: #f9f9f9; padding: 15px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 4px; }
            .prodlinker-collection-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #ddd; }
            .prodlinker-collection-title { font-size: 16px; font-weight: 600; color: #23282d; }
            .prodlinker-product { background: #fff; padding: 10px; margin-bottom: 10px; border: 1px solid #ddd; border-radius: 3px; display: flex; gap: 10px; align-items: center; }
            .prodlinker-product input { flex: 1; padding: 6px; }
            .prodlinker-product .asin-input { max-width: 150px; font-family: monospace; }
            .prodlinker-product .title-input { flex: 2; }
            .prodlinker-btn { padding: 8px 15px; cursor: pointer; border: none; border-radius: 3px; font-size: 13px; text-decoration: none; display: inline-block; }
            .prodlinker-btn-primary { background: #2271b1; color: #fff; }
            .prodlinker-btn-primary:hover { background: #135e96; color: #fff; }
            .prodlinker-btn-secondary { background: #f0f0f1; color: #2c3338; border: 1px solid #2c3338; }
            .prodlinker-btn-secondary:hover { background: #fff; color: #2c3338; }
            .prodlinker-btn-danger { background: #d63638; color: #fff; }
            .prodlinker-btn-danger:hover { background: #b32d2e; color: #fff; }
            .prodlinker-btn-small { padding: 5px 10px; font-size: 12px; }
            .prodlinker-add-product, .prodlinker-add-collection { margin-top: 10px; }
            .prodlinker-empty-state { text-align: center; padding: 40px; color: #666; }
            .prodlinker-shortcode-display { background: #f0f0f1; padding: 10px; border-left: 4px solid #2271b1; font-family: monospace; margin-top: 10px; }
            .prodlinker-design-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-top: 15px; }
            .prodlinker-design-field { display: flex; flex-direction: column; gap: 8px; }
            .prodlinker-design-field label { font-weight: 600; color: #1d2327; }
            .prodlinker-design-field .description { font-size: 13px; color: #646970; margin-top: 4px; }
            .prodlinker-tab-nav { border-bottom: 1px solid #ccd0d4; margin: 20px 0 0 0; background: #fff; }
            .prodlinker-tab-nav ul { margin: 0; padding: 0; list-style: none; display: flex; }
            .prodlinker-tab-nav li { margin: 0; }
            .prodlinker-tab-nav a { display: block; padding: 15px 20px; text-decoration: none; color: #50575e; border-bottom: 3px solid transparent; transition: all 0.2s; }
            .prodlinker-tab-nav a:hover { color: #2271b1; }
            .prodlinker-tab-nav a.active { color: #2271b1; border-bottom-color: #2271b1; font-weight: 600; }
            .prodlinker-tab-content { display: none; }
            .prodlinker-tab-content.active { display: block; }
            @media (max-width: 768px) {
                .prodlinker-design-grid { grid-template-columns: 1fr; }
                .prodlinker-export-import-grid { grid-template-columns: 1fr !important; }
            }
        ';
    }

    /**
     * Handle form submission
     */
    public function handle_form_submission() {
        // Handle export - nonce verified in handle_export()
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked in handle_export()
        if ( isset( $_GET['action'] ) && $_GET['action'] === 'prodlinker_export' ) {
            $this->handle_export();
            return;
        }

        // Handle import - nonce verified in handle_import()
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in handle_import()
        if ( isset( $_POST['prodlinker_import'] ) ) {
            $this->handle_import();
            return;
        }

        // Check if form is submitted - nonce verified below
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified immediately after this check
        if ( ! isset( $_POST['prodlinker_submit'] ) ) {
            return;
        }

        // Verify nonce
        if ( ! isset( $_POST['prodlinker_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['prodlinker_nonce'] ) ), 'prodlinker_save_settings' ) ) {
            wp_die( esc_html__( 'Security check failed', 'productlinker-for-amazon' ) );
        }

        // Check user capabilities
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page', 'productlinker-for-amazon' ) );
        }

        // Sanitize and save data
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_text_field is called
        $associates_id = isset( $_POST['prodlinker_associates_id'] ) ? sanitize_text_field( wp_unslash( $_POST['prodlinker_associates_id'] ) ) : '';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_collections handles sanitization
        $collections = isset( $_POST['prodlinker_collections'] ) ? $this->sanitize_collections( wp_unslash( $_POST['prodlinker_collections'] ) ) : array();
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_design_settings handles sanitization
        $design_settings = isset( $_POST['prodlinker_design'] ) ? $this->sanitize_design_settings( wp_unslash( $_POST['prodlinker_design'] ) ) : array();
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_disclosure_settings handles sanitization
        $disclosure_settings = isset( $_POST['prodlinker_disclosure'] ) ? $this->sanitize_disclosure_settings( wp_unslash( $_POST['prodlinker_disclosure'] ) ) : array();

        $data = array(
            'associates_id' => $associates_id,
            'collections' => $collections,
            'design' => $design_settings,
            'disclosure' => $disclosure_settings
        );

        update_option( 'prodlinker_data', $data );

        // Redirect with success message
        wp_safe_redirect( add_query_arg( array( 'page' => 'productlinker-for-amazon', 'updated' => 'true' ), admin_url( 'options-general.php' ) ) );
        exit;
    }

    /**
     * Sanitize collections data
     */
    private function sanitize_collections( $collections ) {
        if ( ! is_array( $collections ) ) {
            return array();
        }

        $sanitized = array();

        foreach ( $collections as $old_slug => $collection ) {
            // Sanitize collection name
            $name = isset( $collection['name'] ) ? sanitize_text_field( $collection['name'] ) : '';

            if ( empty( $name ) ) {
                continue;
            }

            // Generate slug from collection name
            // Convert to lowercase, replace spaces with dashes, remove special characters
            $slug = strtolower( $name );
            $slug = preg_replace( '/[^a-z0-9\s-]/', '', $slug );  // Remove special chars
            $slug = preg_replace( '/\s+/', '-', $slug );          // Replace spaces with dashes
            $slug = preg_replace( '/-+/', '-', $slug );           // Replace multiple dashes
            $slug = trim( $slug, '-' );                           // Remove leading/trailing dashes

            // Fallback if slug is empty after sanitization
            if ( empty( $slug ) ) {
                $slug = 'collection';
            }

            // Sanitize products
            $products = array();
            if ( isset( $collection['products'] ) && is_array( $collection['products'] ) ) {
                foreach ( $collection['products'] as $product ) {
                    $asin = isset( $product['asin'] ) ? sanitize_text_field( $product['asin'] ) : '';
                    $title = isset( $product['title'] ) ? sanitize_text_field( $product['title'] ) : '';

                    // Validate ASIN (should be alphanumeric, typically 10 characters)
                    $asin = preg_replace( '/[^A-Z0-9]/', '', strtoupper( $asin ) );

                    // Only add if both ASIN and title are present
                    if ( ! empty( $asin ) && ! empty( $title ) ) {
                        $products[] = array(
                            'asin' => $asin,
                            'title' => $title
                        );
                    }
                }
            }

            // Only add collection if it has at least one product
            if ( ! empty( $products ) ) {
                // Handle duplicate slugs by appending a number
                $final_slug = $slug;
                $counter = 1;
                while ( isset( $sanitized[ $final_slug ] ) ) {
                    $final_slug = $slug . '-' . $counter;
                    $counter++;
                }

                // Get optional header
                $header = isset( $collection['header'] ) ? sanitize_text_field( $collection['header'] ) : '';

                $sanitized[ $final_slug ] = array(
                    'name' => $name,
                    'header' => $header,
                    'products' => $products
                );
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize design settings
     */
    private function sanitize_design_settings( $design ) {
        if ( ! is_array( $design ) ) {
            return $this->get_default_design_settings();
        }

        $defaults = $this->get_default_design_settings();

        return array(
            'button_bg_color' => isset( $design['button_bg_color'] ) ? sanitize_hex_color( $design['button_bg_color'] ) : $defaults['button_bg_color'],
            'button_hover_color' => isset( $design['button_hover_color'] ) ? sanitize_hex_color( $design['button_hover_color'] ) : $defaults['button_hover_color'],
            'button_text_color' => isset( $design['button_text_color'] ) ? sanitize_hex_color( $design['button_text_color'] ) : $defaults['button_text_color'],
            'card_border_color' => isset( $design['card_border_color'] ) ? sanitize_hex_color( $design['card_border_color'] ) : $defaults['card_border_color'],
            'card_hover_border_color' => isset( $design['card_hover_border_color'] ) ? sanitize_hex_color( $design['card_hover_border_color'] ) : $defaults['card_hover_border_color'],
            'title_color' => isset( $design['title_color'] ) ? sanitize_hex_color( $design['title_color'] ) : $defaults['title_color'],
        );
    }

    /**
     * Get default design settings
     */
    private function get_default_design_settings() {
        return array(
            'button_bg_color' => '#ff9900',
            'button_hover_color' => '#e88800',
            'button_text_color' => '#ffffff',
            'card_border_color' => '#e0e0e0',
            'card_hover_border_color' => '#ff9900',
            'title_color' => '#232F3E',
        );
    }

    /**
     * Sanitize disclosure settings
     */
    private function sanitize_disclosure_settings( $disclosure ) {
        if ( ! is_array( $disclosure ) ) {
            return array(
                'enabled' => false,
                'text' => '',
                'position' => 'above'
            );
        }

        return array(
            'enabled' => isset( $disclosure['enabled'] ) && $disclosure['enabled'] === '1',
            'text' => isset( $disclosure['text'] ) ? wp_kses_post( $disclosure['text'] ) : '',
            'position' => isset( $disclosure['position'] ) && in_array( $disclosure['position'], array( 'above', 'below' ) ) ? $disclosure['position'] : 'above'
        );
    }

    /**
     * Handle export
     */
    private function handle_export() {
        // Check nonce
        if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'prodlinker_export' ) ) {
            wp_die( esc_html__( 'Security check failed', 'productlinker-for-amazon' ) );
        }

        // Check user capabilities
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page', 'productlinker-for-amazon' ) );
        }

        // Get all data
        $data = get_option( 'prodlinker_data', array() );

        // Only export collections (not associates_id or design settings)
        $export_data = array(
            'collections' => isset( $data['collections'] ) ? $data['collections'] : array(),
            'exported_date' => current_time( 'mysql' ),
            'plugin_version' => PRODLINKER_VERSION
        );

        // Set headers for download
        header( 'Content-Type: application/json' );
        header( 'Content-Disposition: attachment; filename="productlinker-collections-' . gmdate( 'Y-m-d' ) . '.json"' );
        header( 'Cache-Control: no-cache, no-store, must-revalidate' );

        echo wp_json_encode( $export_data, JSON_PRETTY_PRINT );
        exit;
    }

    /**
     * Handle import
     */
    private function handle_import() {
        // Verify nonce
        if ( ! isset( $_POST['prodlinker_import_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['prodlinker_import_nonce'] ) ), 'prodlinker_import' ) ) {
            wp_die( esc_html__( 'Security check failed', 'productlinker-for-amazon' ) );
        }

        // Check user capabilities
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page', 'productlinker-for-amazon' ) );
        }

        // Check if file was uploaded
        if ( ! isset( $_FILES['prodlinker_import_file'] ) || ! isset( $_FILES['prodlinker_import_file']['error'] ) || $_FILES['prodlinker_import_file']['error'] !== UPLOAD_ERR_OK ) {
            wp_safe_redirect( add_query_arg( array( 'page' => 'productlinker-for-amazon', 'import_error' => 'upload' ), admin_url( 'options-general.php' ) ) );
            exit;
        }

        // Validate tmp_name exists
        if ( ! isset( $_FILES['prodlinker_import_file']['tmp_name'] ) ) {
            wp_safe_redirect( add_query_arg( array( 'page' => 'productlinker-for-amazon', 'import_error' => 'upload' ), admin_url( 'options-general.php' ) ) );
            exit;
        }

        // Read file contents
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- tmp_name is a server path
        $file_content = file_get_contents( sanitize_text_field( $_FILES['prodlinker_import_file']['tmp_name'] ) );
        $import_data = json_decode( $file_content, true );

        // Validate JSON
        if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $import_data ) ) {
            wp_safe_redirect( add_query_arg( array( 'page' => 'productlinker-for-amazon', 'import_error' => 'invalid' ), admin_url( 'options-general.php' ) ) );
            exit;
        }

        // Validate structure
        if ( ! isset( $import_data['collections'] ) || ! is_array( $import_data['collections'] ) ) {
            wp_safe_redirect( add_query_arg( array( 'page' => 'productlinker-for-amazon', 'import_error' => 'structure' ), admin_url( 'options-general.php' ) ) );
            exit;
        }

        // Get current data
        $data = get_option( 'prodlinker_data', array(
            'associates_id' => '',
            'collections' => array(),
            'design' => array()
        ) );

        // Determine import mode
        $import_mode = isset( $_POST['prodlinker_import_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['prodlinker_import_mode'] ) ) : 'merge';

        if ( $import_mode === 'replace' ) {
            // Replace all collections
            $data['collections'] = $import_data['collections'];
        } else {
            // Merge collections (imported collections override existing with same slug)
            $data['collections'] = array_merge( $data['collections'], $import_data['collections'] );
        }

        // Save updated data
        update_option( 'prodlinker_data', $data );

        // Redirect with success message
        wp_safe_redirect( add_query_arg( array( 'page' => 'productlinker-for-amazon', 'import_success' => 'true' ), admin_url( 'options-general.php' ) ) );
        exit;
    }

    /**
     * Render settings page
     */
    public function render_settings_page() {
        // Get saved data
        $data = get_option( 'prodlinker_data', array(
            'associates_id' => '',
            'collections' => array(),
            'design' => array()
        ) );

        $associates_id = isset( $data['associates_id'] ) ? $data['associates_id'] : '';
        $collections = isset( $data['collections'] ) ? $data['collections'] : array();
        $design = isset( $data['design'] ) && is_array( $data['design'] ) ? array_merge( $this->get_default_design_settings(), $data['design'] ) : $this->get_default_design_settings();
        $disclosure = isset( $data['disclosure'] ) && is_array( $data['disclosure'] ) ? $data['disclosure'] : array(
            'enabled' => false,
            'text' => '',
            'position' => 'above'
        );

        // Determine active tab
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only used for display
        $active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';

        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

            <?php
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only used for display
            if ( isset( $_GET['updated'] ) && $_GET['updated'] === 'true' ) :
            ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e( 'Settings saved successfully!', 'productlinker-for-amazon' ); ?></p>
                </div>
            <?php endif; ?>

            <!-- Tab Navigation -->
            <nav class="prodlinker-tab-nav">
                <ul>
                    <li>
                        <a href="#general" data-tab="general" class="<?php echo esc_attr( $active_tab === 'general' ? 'active' : '' ); ?>">
                            <?php esc_html_e( 'General & Product Lists', 'productlinker-for-amazon' ); ?>
                        </a>
                    </li>
                    <li>
                        <a href="#design" data-tab="design" class="<?php echo esc_attr( $active_tab === 'design' ? 'active' : '' ); ?>">
                            <?php esc_html_e( 'Design', 'productlinker-for-amazon' ); ?>
                        </a>
                    </li>
                    <li>
                        <a href="#export-import" data-tab="export-import" class="<?php echo esc_attr( $active_tab === 'export-import' ? 'active' : '' ); ?>">
                            <?php esc_html_e( 'Export / Import', 'productlinker-for-amazon' ); ?>
                        </a>
                    </li>
                    <?php if ( defined( 'PRODLINKER_ENABLE_ANALYTICS' ) && PRODLINKER_ENABLE_ANALYTICS ) : ?>
                        <li>
                            <a href="#analytics" data-tab="analytics" class="<?php echo esc_attr( $active_tab === 'analytics' ? 'active' : '' ); ?>">
                                <?php esc_html_e( 'Analytics', 'productlinker-for-amazon' ); ?>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>

            <?php
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only used for display
            if ( isset( $_GET['import_success'] ) && $_GET['import_success'] === 'true' ) :
            ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e( 'Product lists imported successfully!', 'productlinker-for-amazon' ); ?></p>
                </div>
            <?php endif; ?>

            <?php
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only used for display
            if ( isset( $_GET['import_error'] ) ) :
            ?>
                <div class="notice notice-error is-dismissible">
                    <p>
                        <?php
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only used for display
                        $import_error = isset( $_GET['import_error'] ) ? sanitize_key( wp_unslash( $_GET['import_error'] ) ) : '';
                        switch ( $import_error ) {
                            case 'upload':
                                esc_html_e( 'Error: No file uploaded or upload failed.', 'productlinker-for-amazon' );
                                break;
                            case 'invalid':
                                esc_html_e( 'Error: Invalid JSON file.', 'productlinker-for-amazon' );
                                break;
                            case 'structure':
                                esc_html_e( 'Error: File does not contain valid collection data.', 'productlinker-for-amazon' );
                                break;
                            default:
                                esc_html_e( 'Error: Import failed.', 'productlinker-for-amazon' );
                        }
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <div class="prodlinker-container">

                <!-- General & Collections Tab -->
                <div id="tab-general" class="prodlinker-tab-content <?php echo esc_attr( $active_tab === 'general' ? 'active' : '' ); ?>">
                    <form method="post" action="">
                        <?php wp_nonce_field( 'prodlinker_save_settings', 'prodlinker_nonce' ); ?>

                        <!-- Associates ID Section -->
                    <div class="prodlinker-section">
                        <h2><?php esc_html_e( 'Amazon Associates Settings', 'productlinker-for-amazon' ); ?></h2>
                        <div class="prodlinker-form-group">
                            <label for="prodlinker_associates_id">
                                <?php esc_html_e( 'Amazon Associates ID (Tracking ID)', 'productlinker-for-amazon' ); ?>
                            </label>
                            <input
                                type="text"
                                id="prodlinker_associates_id"
                                name="prodlinker_associates_id"
                                value="<?php echo esc_attr( $associates_id ); ?>"
                                placeholder="your-tag-20"
                            />
                            <p class="description">
                                <?php esc_html_e( 'Enter your Amazon Associates tracking ID. This will be added to all product links.', 'productlinker-for-amazon' ); ?>
                            </p>
                        </div>
                    </div>

                    <!-- Shortcode Usage Guide -->
                    <div class="prodlinker-section">
                        <h2><?php esc_html_e( 'Shortcode Usage', 'productlinker-for-amazon' ); ?></h2>
                        <p class="description" style="margin-bottom: 15px;">
                            <?php esc_html_e( 'Use the <code>[productlinker]</code> shortcode to display your product lists.', 'productlinker-for-amazon' ); ?>
                        </p>

                        <table class="widefat" style="max-width: 800px;">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e( 'Style', 'productlinker-for-amazon' ); ?></th>
                                    <th><?php esc_html_e( 'Shortcode', 'productlinker-for-amazon' ); ?></th>
                                    <th><?php esc_html_e( 'Description', 'productlinker-for-amazon' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>text</strong> <span style="color: #2271b1;">(default)</span></td>
                                    <td><code>[productlinker]collection-name[/productlinker]</code></td>
                                    <td><?php esc_html_e( 'Clean text links that inherit your theme colors. Best for natural-looking content.', 'productlinker-for-amazon' ); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>cards</strong></td>
                                    <td><code>[productlinker style="cards"]collection-name[/productlinker]</code></td>
                                    <td><?php esc_html_e( 'Styled product boxes with buttons. Customize colors in the Design tab.', 'productlinker-for-amazon' ); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>list</strong></td>
                                    <td><code>[productlinker style="list"]collection-name[/productlinker]</code></td>
                                    <td><?php esc_html_e( 'Vertical list with hover effects and external link icons.', 'productlinker-for-amazon' ); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>simple</strong></td>
                                    <td><code>[productlinker style="simple"]collection-name[/productlinker]</code></td>
                                    <td><?php esc_html_e( 'Inline comma-separated links (e.g., Product 1 | Product 2 | Product 3).', 'productlinker-for-amazon' ); ?></td>
                                </tr>
                            </tbody>
                        </table>

                        <h4 style="margin-top: 20px;"><?php esc_html_e( 'Additional Options', 'productlinker-for-amazon' ); ?></h4>
                        <ul style="list-style: disc; margin-left: 20px;">
                            <li><code>header="Equipment"</code> - <?php esc_html_e( 'Override the collection header', 'productlinker-for-amazon' ); ?></li>
                            <li><code>header="false"</code> - <?php esc_html_e( 'Hide the header even if set in collection', 'productlinker-for-amazon' ); ?></li>
                            <li><code>columns="2"</code> - <?php esc_html_e( 'Number of columns for cards style (1-4, default: 3)', 'productlinker-for-amazon' ); ?></li>
                            <li><code>disclosure="false"</code> - <?php esc_html_e( 'Hide affiliate disclosure for this shortcode', 'productlinker-for-amazon' ); ?></li>
                        </ul>

                        <p style="margin-top: 15px;">
                            <strong><?php esc_html_e( 'Example:', 'productlinker-for-amazon' ); ?></strong>
                            <code>[productlinker style="cards" columns="2"]kitchen-tools[/productlinker]</code>
                        </p>
                    </div>

                    <!-- Affiliate Disclosure Section -->
                    <div class="prodlinker-section">
                        <h2><?php esc_html_e( 'Affiliate Disclosure', 'productlinker-for-amazon' ); ?></h2>
                        <p class="description" style="margin-bottom: 15px;">
                            <?php esc_html_e( 'Add a disclosure message to comply with FTC guidelines. This will be displayed with your product lists.', 'productlinker-for-amazon' ); ?>
                        </p>

                        <div class="prodlinker-form-group">
                            <label>
                                <input
                                    type="checkbox"
                                    name="prodlinker_disclosure[enabled]"
                                    value="1"
                                    <?php checked( ! empty( $disclosure['enabled'] ), true ); ?>
                                >
                                <?php esc_html_e( 'Enable affiliate disclosure text', 'productlinker-for-amazon' ); ?>
                            </label>
                        </div>

                        <div class="prodlinker-form-group">
                            <label for="prodlinker_disclosure_text">
                                <?php esc_html_e( 'Disclosure Text', 'productlinker-for-amazon' ); ?>
                            </label>
                            <textarea
                                id="prodlinker_disclosure_text"
                                name="prodlinker_disclosure[text]"
                                rows="3"
                                style="width: 100%; max-width: 800px;"
                                placeholder="<?php esc_attr_e( 'Note: This post contains affiliate links. We may earn a commission if you make a purchase through these links.', 'productlinker-for-amazon' ); ?>"
                            ><?php echo esc_textarea( isset( $disclosure['text'] ) ? $disclosure['text'] : '' ); ?></textarea>
                            <p class="description">
                                <?php esc_html_e( 'Customize your affiliate disclosure message to meet legal requirements.', 'productlinker-for-amazon' ); ?>
                            </p>
                        </div>

                        <div class="prodlinker-form-group">
                            <label for="prodlinker_disclosure_position">
                                <?php esc_html_e( 'Display Position', 'productlinker-for-amazon' ); ?>
                            </label>
                            <select id="prodlinker_disclosure_position" name="prodlinker_disclosure[position]" style="max-width: 300px;">
                                <option value="above" <?php selected( isset( $disclosure['position'] ) ? $disclosure['position'] : 'above', 'above' ); ?>>
                                    <?php esc_html_e( 'Above products', 'productlinker-for-amazon' ); ?>
                                </option>
                                <option value="below" <?php selected( isset( $disclosure['position'] ) ? $disclosure['position'] : 'above', 'below' ); ?>>
                                    <?php esc_html_e( 'Below products', 'productlinker-for-amazon' ); ?>
                                </option>
                            </select>
                            <p class="description">
                                <?php esc_html_e( 'Choose where the disclosure appears relative to your product cards.', 'productlinker-for-amazon' ); ?>
                            </p>
                        </div>
                    </div>

                    <!-- Collections Section -->
                    <div class="prodlinker-section">
                        <h2><?php esc_html_e( 'Product Lists', 'productlinker-for-amazon' ); ?></h2>

                        <!-- Collection Selector -->
                        <div class="prodlinker-collection-selector" style="display: flex; gap: 10px; align-items: center; margin-bottom: 20px;">
                            <select id="prodlinker-collection-dropdown" onchange="prodlinkerSelectCollection(this.value)" style="min-width: 250px; padding: 8px;">
                                <option value=""><?php esc_html_e( '-- Select a product list --', 'productlinker-for-amazon' ); ?></option>
                                <?php foreach ( $collections as $slug => $collection ) : ?>
                                    <option value="<?php echo esc_attr( $slug ); ?>">
                                        <?php echo esc_html( $collection['name'] ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="prodlinker-btn prodlinker-btn-primary" onclick="prodlinkerAddCollection()">
                                <?php esc_html_e( '+ New Product List', 'productlinker-for-amazon' ); ?>
                            </button>
                            <span class="prodlinker-collection-count" style="color: #666; font-size: 13px;">
                                <?php
                                /* translators: %d: number of product lists */
                                echo esc_html( sprintf( _n( '%d product list', '%d product lists', count( $collections ), 'productlinker-for-amazon' ), count( $collections ) ) );
                                ?>
                            </span>
                        </div>

                        <div id="prodlinker-collections-container">
                            <?php if ( empty( $collections ) ) : ?>
                                <div class="prodlinker-empty-state">
                                    <p><?php esc_html_e( 'No product lists yet. Click "+ New Product List" to get started.', 'productlinker-for-amazon' ); ?></p>
                                </div>
                            <?php else : ?>
                                <?php foreach ( $collections as $slug => $collection ) : ?>
                                    <?php $this->render_collection_form( $slug, $collection ); ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                        <p class="submit">
                            <input type="submit" name="prodlinker_submit" class="button button-primary" value="<?php esc_html_e( 'Save Settings', 'productlinker-for-amazon' ); ?>">
                        </p>
                    </form>
                </div><!-- #tab-general -->

                <!-- Design Tab -->
                <div id="tab-design" class="prodlinker-tab-content <?php echo esc_attr( $active_tab === 'design' ? 'active' : '' ); ?>">
                    <form method="post" action="">
                        <?php wp_nonce_field( 'prodlinker_save_settings', 'prodlinker_nonce' ); ?>

                        <!-- Design Settings Section -->
                        <div class="prodlinker-section">
                        <h2><?php esc_html_e( 'Card Style Design', 'productlinker-for-amazon' ); ?></h2>
                        <div style="background: #fff8e5; border-left: 4px solid #ffb900; padding: 12px 16px; margin-bottom: 20px;">
                            <strong><?php esc_html_e( 'Note:', 'productlinker-for-amazon' ); ?></strong>
                            <?php esc_html_e( 'These design options only apply to the <code>cards</code> style. The <code>text</code>, <code>list</code>, and <code>simple</code> styles inherit your theme\'s colors for a natural look.', 'productlinker-for-amazon' ); ?>
                        </div>
                        <p class="description" style="margin-bottom: 20px;">
                            <?php esc_html_e( 'Customize the appearance of your product cards to match your site\'s branding.', 'productlinker-for-amazon' ); ?>
                        </p>

                        <div class="prodlinker-design-grid">
                            <!-- Button Background Color -->
                            <div class="prodlinker-design-field">
                                <label for="prodlinker_button_bg_color">
                                    <?php esc_html_e( 'Button Background Color', 'productlinker-for-amazon' ); ?>
                                </label>
                                <input
                                    type="text"
                                    id="prodlinker_button_bg_color"
                                    name="prodlinker_design[button_bg_color]"
                                    value="<?php echo esc_attr( $design['button_bg_color'] ); ?>"
                                    class="prodlinker-color-picker"
                                />
                                <p class="description">
                                    <?php esc_html_e( 'The background color of the "View on Amazon" button', 'productlinker-for-amazon' ); ?>
                                </p>
                            </div>

                            <!-- Button Hover Color -->
                            <div class="prodlinker-design-field">
                                <label for="prodlinker_button_hover_color">
                                    <?php esc_html_e( 'Button Hover Color', 'productlinker-for-amazon' ); ?>
                                </label>
                                <input
                                    type="text"
                                    id="prodlinker_button_hover_color"
                                    name="prodlinker_design[button_hover_color]"
                                    value="<?php echo esc_attr( $design['button_hover_color'] ); ?>"
                                    class="prodlinker-color-picker"
                                />
                                <p class="description">
                                    <?php esc_html_e( 'Button color when hovering with mouse', 'productlinker-for-amazon' ); ?>
                                </p>
                            </div>

                            <!-- Button Text Color -->
                            <div class="prodlinker-design-field">
                                <label for="prodlinker_button_text_color">
                                    <?php esc_html_e( 'Button Text Color', 'productlinker-for-amazon' ); ?>
                                </label>
                                <input
                                    type="text"
                                    id="prodlinker_button_text_color"
                                    name="prodlinker_design[button_text_color]"
                                    value="<?php echo esc_attr( $design['button_text_color'] ); ?>"
                                    class="prodlinker-color-picker"
                                />
                                <p class="description">
                                    <?php esc_html_e( 'The text color on the button', 'productlinker-for-amazon' ); ?>
                                </p>
                            </div>

                            <!-- Card Border Color -->
                            <div class="prodlinker-design-field">
                                <label for="prodlinker_card_border_color">
                                    <?php esc_html_e( 'Card Border Color', 'productlinker-for-amazon' ); ?>
                                </label>
                                <input
                                    type="text"
                                    id="prodlinker_card_border_color"
                                    name="prodlinker_design[card_border_color]"
                                    value="<?php echo esc_attr( $design['card_border_color'] ); ?>"
                                    class="prodlinker-color-picker"
                                />
                                <p class="description">
                                    <?php esc_html_e( 'The border color of product cards', 'productlinker-for-amazon' ); ?>
                                </p>
                            </div>

                            <!-- Card Hover Border Color -->
                            <div class="prodlinker-design-field">
                                <label for="prodlinker_card_hover_border_color">
                                    <?php esc_html_e( 'Card Hover Border Color', 'productlinker-for-amazon' ); ?>
                                </label>
                                <input
                                    type="text"
                                    id="prodlinker_card_hover_border_color"
                                    name="prodlinker_design[card_hover_border_color]"
                                    value="<?php echo esc_attr( $design['card_hover_border_color'] ); ?>"
                                    class="prodlinker-color-picker"
                                />
                                <p class="description">
                                    <?php esc_html_e( 'Border color when hovering over a card', 'productlinker-for-amazon' ); ?>
                                </p>
                            </div>

                            <!-- Title Color -->
                            <div class="prodlinker-design-field">
                                <label for="prodlinker_title_color">
                                    <?php esc_html_e( 'Product Title Color', 'productlinker-for-amazon' ); ?>
                                </label>
                                <input
                                    type="text"
                                    id="prodlinker_title_color"
                                    name="prodlinker_design[title_color]"
                                    value="<?php echo esc_attr( $design['title_color'] ); ?>"
                                    class="prodlinker-color-picker"
                                />
                                <p class="description">
                                    <?php esc_html_e( 'The color of product titles', 'productlinker-for-amazon' ); ?>
                                </p>
                            </div>
                        </div>

                        <p style="margin-top: 20px;">
                            <button type="button" class="prodlinker-btn prodlinker-btn-secondary" onclick="prodlinkerResetDesign()">
                                <?php esc_html_e( 'Reset to Defaults', 'productlinker-for-amazon' ); ?>
                            </button>
                        </p>
                    </div>

                        <p class="submit">
                            <input type="submit" name="prodlinker_submit" class="button button-primary" value="<?php esc_html_e( 'Save Design Settings', 'productlinker-for-amazon' ); ?>">
                        </p>
                    </form>
                </div><!-- #tab-design -->

                <!-- Export/Import Tab -->
                <div id="tab-export-import" class="prodlinker-tab-content <?php echo esc_attr( $active_tab === 'export-import' ? 'active' : '' ); ?>">
                    <!-- Export/Import Section -->
                    <div class="prodlinker-section">
                    <h2><?php esc_html_e( 'Export / Import Product Lists', 'productlinker-for-amazon' ); ?></h2>
                    <p class="description" style="margin-bottom: 20px;">
                        <?php esc_html_e( 'Export your product lists to back them up or transfer to another site. Import product lists from a JSON file.', 'productlinker-for-amazon' ); ?>
                    </p>

                    <div class="prodlinker-export-import-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 20px;">
                        <!-- Export -->
                        <div>
                            <h3><?php esc_html_e( 'Export Product Lists', 'productlinker-for-amazon' ); ?></h3>
                            <p><?php esc_html_e( 'Download all your product lists as a JSON file.', 'productlinker-for-amazon' ); ?></p>
                            <a
                                href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => 'productlinker-for-amazon', 'action' => 'prodlinker_export' ), admin_url( 'options-general.php' ) ), 'prodlinker_export' ) ); ?>"
                                class="button button-secondary"
                            >
                                <?php esc_html_e( 'Download Export File', 'productlinker-for-amazon' ); ?>
                            </a>
                        </div>

                        <!-- Import -->
                        <div>
                            <h3><?php esc_html_e( 'Import Product Lists', 'productlinker-for-amazon' ); ?></h3>
                            <form method="post" enctype="multipart/form-data" action="">
                                <?php wp_nonce_field( 'prodlinker_import', 'prodlinker_import_nonce' ); ?>

                                <p>
                                    <label>
                                        <input type="radio" name="prodlinker_import_mode" value="merge" checked>
                                        <?php esc_html_e( 'Merge (keep existing + add new)', 'productlinker-for-amazon' ); ?>
                                    </label>
                                    <br>
                                    <label>
                                        <input type="radio" name="prodlinker_import_mode" value="replace">
                                        <?php esc_html_e( 'Replace (delete all existing)', 'productlinker-for-amazon' ); ?>
                                    </label>
                                </p>

                                <p>
                                    <input
                                        type="file"
                                        name="prodlinker_import_file"
                                        accept=".json,application/json"
                                        required
                                        style="margin-bottom: 10px;"
                                    >
                                </p>

                                <p>
                                    <input
                                        type="submit"
                                        name="prodlinker_import"
                                        class="button button-secondary"
                                        value="<?php esc_html_e( 'Import Product Lists', 'productlinker-for-amazon' ); ?>"
                                        onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to import? This will modify your product lists.', 'productlinker-for-amazon' ); ?>');"
                                    >
                                </p>
                            </form>
                        </div>
                    </div>
                    </div><!-- .prodlinker-section -->
                </div><!-- #tab-export-import -->

                <!-- Analytics Tab -->
                <?php if ( defined( 'PRODLINKER_ENABLE_ANALYTICS' ) && PRODLINKER_ENABLE_ANALYTICS ) : ?>
                    <div id="tab-analytics" class="prodlinker-tab-content <?php echo esc_attr( $active_tab === 'analytics' ? 'active' : '' ); ?>">
                        <?php
                        if ( class_exists( 'Prodlinker_Analytics' ) ) {
                            Prodlinker_Analytics::instance()->render_analytics_tab();
                        } else {
                            echo '<div class="prodlinker-section"><p>Analytics feature is enabled but the Analytics class could not be loaded.</p></div>';
                        }
                        ?>
                    </div><!-- #tab-analytics -->
                <?php endif; ?>

            </div><!-- .prodlinker-container -->
        </div><!-- .wrap -->
        <?php
    }

    /**
     * Render a single collection form
     */
    private function render_collection_form( $slug, $collection ) {
        $name = isset( $collection['name'] ) ? $collection['name'] : '';
        $header = isset( $collection['header'] ) ? $collection['header'] : '';
        $products = isset( $collection['products'] ) ? $collection['products'] : array();
        ?>
        <div class="prodlinker-collection" data-slug="<?php echo esc_attr( $slug ); ?>" style="display: none;">
            <div class="prodlinker-collection-header">
                <div>
                    <input
                        type="text"
                        name="prodlinker_collections[<?php echo esc_attr( $slug ); ?>][name]"
                        value="<?php echo esc_attr( $name ); ?>"
                        placeholder="<?php esc_html_e( 'Collection Display Name', 'productlinker-for-amazon' ); ?>"
                        required
                        style="font-size: 14px; font-weight: 600; margin-bottom: 5px; width: 300px;"
                        oninput="prodlinkerUpdateSlug(this); prodlinkerUpdateDropdown(this);"
                    >
                    <div class="prodlinker-shortcode-display">
                        <?php
                        /* translators: %s: collection slug for shortcode */
                        printf( esc_html__( 'Shortcode: [productlinker]%s[/productlinker]', 'productlinker-for-amazon' ), esc_html( $slug ) );
                        ?>
                    </div>
                </div>
                <button type="button" class="prodlinker-btn prodlinker-btn-danger prodlinker-btn-small" onclick="prodlinkerDeleteCollection(this)">
                    <?php esc_html_e( 'Delete Product List', 'productlinker-for-amazon' ); ?>
                </button>
            </div>

            <div class="prodlinker-collection-options" style="margin-bottom: 15px; padding: 10px; background: #f9f9f9; border-radius: 4px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 500;">
                    <?php esc_html_e( 'Header (optional)', 'productlinker-for-amazon' ); ?>
                </label>
                <input
                    type="text"
                    name="prodlinker_collections[<?php echo esc_attr( $slug ); ?>][header]"
                    value="<?php echo esc_attr( $header ); ?>"
                    placeholder="<?php esc_html_e( 'e.g., Equipment I Use, Recommended Tools', 'productlinker-for-amazon' ); ?>"
                    style="width: 100%; max-width: 400px;"
                >
                <p class="description" style="margin-top: 5px; font-size: 12px; color: #666;">
                    <?php esc_html_e( 'Displayed above the products. Leave blank for no header.', 'productlinker-for-amazon' ); ?>
                </p>
            </div>

            <div class="prodlinker-products-container">
                <?php foreach ( $products as $index => $product ) : ?>
                    <div class="prodlinker-product">
                        <input
                            type="text"
                            class="asin-input"
                            name="prodlinker_collections[<?php echo esc_attr( $slug ); ?>][products][<?php echo esc_attr( $index ); ?>][asin]"
                            value="<?php echo esc_attr( $product['asin'] ); ?>"
                            placeholder="<?php esc_html_e( 'ASIN (e.g., B08N5WRWNW)', 'productlinker-for-amazon' ); ?>"
                            required
                        >
                        <input
                            type="text"
                            class="title-input"
                            name="prodlinker_collections[<?php echo esc_attr( $slug ); ?>][products][<?php echo esc_attr( $index ); ?>][title]"
                            value="<?php echo esc_attr( $product['title'] ); ?>"
                            placeholder="<?php esc_html_e( 'Product Title', 'productlinker-for-amazon' ); ?>"
                            required
                        >
                        <button type="button" class="prodlinker-btn prodlinker-btn-danger prodlinker-btn-small" onclick="this.closest('.prodlinker-product').remove()">×</button>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="button" class="prodlinker-btn prodlinker-btn-secondary prodlinker-btn-small prodlinker-add-product" onclick="prodlinkerAddProduct(this)">
                <?php esc_html_e( '+ Add Product', 'productlinker-for-amazon' ); ?>
            </button>
        </div>
        <?php
    }
}
