<?php
/**
 * DP Easy Social Share Front Class
 *
 * Handles the front-end logic of the social share buttons.
 *
 * @package DP Easy Social Share
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DPESSR_Social_Share_Front {

    /**
     * Constructor
     *
     * @return void
     */
    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_filter('the_content', [$this, 'add_inline_social_networks_to_content']);
        add_action( 'wp_footer', [$this, 'render_floating_social_networks'] );
    }

    /**
     * Register front-end styles and enqueue them when inline or floating buttons will render.
     *
     * @return void
     */
    public function enqueue_assets() {
        self::register_style();

        $settings = DPESSR_Social_Share_Helper::get_share_settings();

        if ( ! empty( $settings['general']['networks'] ) && ( $this->should_render_inline( $settings ) || $this->should_render_floating( $settings ) ) ) {
            self::enqueue_style();
        }
    }

    /**
     * Register the front-end stylesheet once so it can be enqueued on demand.
     *
     * @return void
     */
    private static function register_style() {
        if ( ! wp_style_is( 'dpessr-style', 'registered' ) ) {
            wp_register_style( 'dpessr-style', DPESSR_PLUGIN_URL . 'assets/css/style.css', [], DPESSR_PLUGIN_VERSION );
        }
    }

    /**
     * Ensure the front-end stylesheet is registered and enqueued on demand.
     *
     * @return void
     */
    public static function enqueue_style() {
        self::register_style();
        wp_enqueue_style( 'dpessr-style' );
    }

    /**
     * Determine whether an automatic placement (inline or floating) should render.
     *
     * @param array $placement_settings Placement configuration array.
     * @return bool True when enabled and matching the current singular post type.
     */
    private function should_render_placement( $placement_settings ) {
        if ( empty( $placement_settings['enabled'] ) || ! is_singular() ) {
            return false;
        }

        $post_types = ! empty( $placement_settings['post_types'] ) && is_array( $placement_settings['post_types'] )
            ? $placement_settings['post_types']
            : [];

        return in_array( get_post_type(), $post_types, true );
    }

    /**
     * Resolve the current post ID and post type for render-condition filters.
     *
     * @return array Two-element array: [ int $post_id, string|false $post_type ].
     */
    private function get_current_post_context() {
        $post_id   = in_the_loop() ? get_the_ID() : get_queried_object_id();
        $post_id   = $post_id ? (int) $post_id : 0;
        $post_type = $post_id ? get_post_type( $post_id ) : get_post_type();

        return [ $post_id, $post_type ];
    }

    /**
     * Determine whether inline share buttons should render on the current request.
     *
     * @param array $settings Complete plugin settings array.
     * @return bool
     */
    private function should_render_inline( $settings ) {
        $should_render = $this->should_render_placement( $settings['inline'] );
        list( $post_id, $post_type ) = $this->get_current_post_context();

        /**
         * Filter whether inline share buttons should render on the current request.
         *
         * @since 2.1.0
         *
         * @param bool         $should_render Whether inline share buttons should render.
         * @param array        $settings      Complete plugin settings array.
         * @param int          $post_id       Current post ID, or 0.
         * @param string|false $post_type     Current post type slug, or false.
         */
        return (bool) apply_filters( 'dpessr_should_render_inline', $should_render, $settings, $post_id, $post_type );
    }

    /**
     * Determine whether the floating share sidebar should render on the current request.
     *
     * @param array $settings Complete plugin settings array.
     * @return bool
     */
    private function should_render_floating( $settings ) {
        $should_render = $this->should_render_placement( $settings['floating'] );
        list( $post_id, $post_type ) = $this->get_current_post_context();

        /**
         * Filter whether the floating share sidebar should render on the current request.
         *
         * @since 2.1.0
         *
         * @param bool         $should_render Whether the floating sidebar should render.
         * @param array        $settings      Complete plugin settings array.
         * @param int          $post_id       Current post ID, or 0.
         * @param string|false $post_type     Current post type slug, or false.
         */
        return (bool) apply_filters( 'dpessr_should_render_floating', $should_render, $settings, $post_id, $post_type );
    }

    /**
     * Add social networks to the content based on plugin settings.
     *
     * @param string $content The original post content.
     * @return string The content with social networks added, if applicable.
     */
    public function add_inline_social_networks_to_content( $content ) {
        $settings = DPESSR_Social_Share_Helper::get_share_settings();

        if ( $this->should_render_inline( $settings ) ) {
            $url            = get_permalink();
            $title          = get_the_title();
            $networks       = $settings['general']['networks'];
            $social_buttons = self::render_icons_html( $networks, $url, $title, 'dpessr-icons dpessr-colors-brand dpessr-inline-icons', 'inline' );

            if ( 'above' === $settings['inline']['display_position'] ) {
                return $social_buttons . $content;
            }

            return $content . $social_buttons;
        }

        return $content;
    }

    /**
     * Render floating icons in the footer.
     *
     * @return void
     */
    public function render_floating_social_networks() {
        $settings = DPESSR_Social_Share_Helper::get_share_settings();

        if ( $this->should_render_floating( $settings ) ) {
            $url             = get_permalink();
            $title           = get_the_title();
            $networks        = $settings['general']['networks'];
            $position        = ! empty( $settings['floating']['display_position'] ) ? $settings['floating']['display_position'] : 'left';
            $wrapper_classes = 'dpessr-icons dpessr-colors-brand dpessr-floating dpessr-floating-' . esc_attr( $position );

            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_icons_html() escapes each value (esc_url/esc_attr/esc_html) internally before returning the markup.
            echo self::render_icons_html( $networks, $url, $title, $wrapper_classes, 'floating' );
        }
    }

    /**
     * Build the share-icons HTML markup for a given list of networks.
     *
     * Shared by inline, floating, and future embed renderers so per-icon
     * markup and on-demand stylesheet loading stay in one place.
     *
     * @param array  $networks        List of enabled network keys (e.g. ['facebook', 'x']).
     * @param string $url             The URL to share.
     * @param string $title           The title to share.
     * @param string $wrapper_classes Space-separated class list for the outer wrapping <div>.
     * @param string $context         Render context identifier (e.g. 'inline', 'floating').
     * @return string The rendered icons HTML, or an empty string if there are no valid networks.
     */
    public static function render_icons_html( $networks, $url, $title, $wrapper_classes, $context = 'inline' ) {
        if ( empty( $networks ) || ! is_array( $networks ) ) {
            return '';
        }

        $items_html = '';

        foreach ( $networks as $icon ) {
            $icon_data = DPESSR_Social_Share_Helper::get_social_icon( $icon );
            if ( ! $icon_data ) {
                continue;
            }

            $share_link   = DPESSR_Social_Share_Helper::get_share_url( $icon, $url, $title );
            $network_name = isset( $icon_data['name'] ) ? wp_strip_all_tags( $icon_data['name'] ) : '';
            $share_label  = sprintf(
                /* translators: %s: Social network name */
                __( 'Share on %s', 'dp-easy-social-share' ),
                $network_name
            );

            $item_html  = '<div class="dpessr-icon">';
            $item_html .= '<a href="' . esc_url( $share_link ) . '" target="_blank" rel="noopener noreferrer nofollow" aria-label="' . esc_attr( $share_label ) . '" title="' . esc_attr( $share_label ) . '" class="dpessr-link dpessr-' . esc_attr( $icon ) . '">' . DPESSR_Social_Share_Helper::get_svg_icon( $icon ) . '</a>';
            $item_html .= '</div>';

            /**
             * Filter the HTML markup for an individual social share icon item.
             *
             * @since 2.1.0
             *
             * @param string $item_html    Rendered icon item HTML.
             * @param string $network      Social network key (e.g. 'facebook', 'x').
             * @param string $share_link   Escaped share URL.
             * @param string $social_title Sanitized network display name.
             * @param string $context      Render context (e.g. 'inline', 'floating').
             */
            $item_html = apply_filters( 'dpessr_icon_item_html', $item_html, $icon, $share_link, $network_name, $context );

            if ( is_string( $item_html ) && '' !== $item_html ) {
                $items_html .= $item_html;
            }
        }

        if ( '' === $items_html ) {
            return '';
        }

        /**
         * Filter the HTML markup injected inside the share wrapper before the icon items.
         *
         * @since 2.1.0
         *
         * @param string $html     HTML to inject before icons. Default empty string.
         * @param string $context  Render context (e.g. 'inline', 'floating').
         * @param array  $networks Enabled social network keys.
         * @param string $url      URL being shared.
         * @param string $title    Title being shared.
         */
        $before_html = apply_filters( 'dpessr_before_icons', '', $context, $networks, $url, $title );

        /**
         * Filter the HTML markup injected inside the share wrapper after the icon items.
         *
         * @since 2.1.0
         *
         * @param string $html     HTML to inject after icons. Default empty string.
         * @param string $context  Render context (e.g. 'inline', 'floating').
         * @param array  $networks Enabled social network keys.
         * @param string $url      URL being shared.
         * @param string $title    Title being shared.
         */
        $after_html = apply_filters( 'dpessr_after_icons', '', $context, $networks, $url, $title );

        $before_html = is_string( $before_html ) ? $before_html : '';
        $after_html  = is_string( $after_html ) ? $after_html : '';

        self::enqueue_style();

        return '<div class="' . esc_attr( $wrapper_classes ) . '">' . $before_html . $items_html . $after_html . '</div>';
    }
}