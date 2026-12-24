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

        if ( ! empty( $settings['general']['networks'] ) && ( $this->should_render_placement( $settings['inline'] ) || $this->should_render_placement( $settings['floating'] ) ) ) {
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
     * Add social networks to the content based on plugin settings.
     *
     * @param string $content The original post content.
     * @return string The content with social networks added, if applicable.
     */
    public function add_inline_social_networks_to_content( $content ) {
        $settings = DPESSR_Social_Share_Helper::get_share_settings();

        if ( $this->should_render_placement( $settings['inline'] ) ) {
            $url            = get_permalink();
            $title          = get_the_title();
            $networks       = $settings['general']['networks'];
            $social_buttons = self::render_icons_html( $networks, $url, $title, 'dpessr-icons dpessr-colors-brand dpessr-inline-icons' );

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

        if ( $this->should_render_placement( $settings['floating'] ) ) {
            $url             = get_permalink();
            $title           = get_the_title();
            $networks        = $settings['general']['networks'];
            $position        = ! empty( $settings['floating']['display_position'] ) ? $settings['floating']['display_position'] : 'left';
            $wrapper_classes = 'dpessr-icons dpessr-colors-brand dpessr-floating dpessr-floating-' . esc_attr( $position );

            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_icons_html() escapes each value (esc_url/esc_attr/esc_html) internally before returning the markup.
            echo self::render_icons_html( $networks, $url, $title, $wrapper_classes );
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
     * @return string The rendered icons HTML, or an empty string if there are no valid networks.
     */
    public static function render_icons_html( $networks, $url, $title, $wrapper_classes ) {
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

            $items_html .= '<div class="dpessr-icon">';
            $items_html .= '<a href="' . esc_url( $share_link ) . '" target="_blank" rel="noopener noreferrer nofollow" aria-label="' . esc_attr( $share_label ) . '" title="' . esc_attr( $share_label ) . '" class="dpessr-link dpessr-' . esc_attr( $icon ) . '">' . DPESSR_Social_Share_Helper::get_svg_icon( $icon ) . '</a>';
            $items_html .= '</div>';
        }

        if ( '' === $items_html ) {
            return '';
        }

        self::enqueue_style();

        return '<div class="' . esc_attr( $wrapper_classes ) . '">' . $items_html . '</div>';
    }
}