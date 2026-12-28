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
     * Register front-end styles/scripts and enqueue them when buttons will render.
     *
     * @return void
     */
    public function enqueue_assets() {
        self::register_style();
        self::register_script();

        $settings = DPESSR_Social_Share_Helper::get_share_settings();

        if ( self::has_renderable_buttons( $settings ) && ( $this->should_render_inline( $settings ) || $this->should_render_floating( $settings ) ) ) {
            self::enqueue_style();

            if ( self::has_utility_buttons( $settings ) ) {
                self::enqueue_script();
            }
        }
    }

    /**
     * Register the front-end stylesheet once so it can be enqueued on demand.
     *
     * @return void
     */
    public static function register_style() {
        if ( ! wp_style_is( 'dpessr-style', 'registered' ) ) {
            wp_register_style( 'dpessr-style', DPESSR_PLUGIN_URL . 'assets/css/style.css', [], DPESSR_PLUGIN_VERSION );
        }
    }

    /**
     * Register the front-end utility script (jQuery-free) once for on-demand enqueuing.
     *
     * @return void
     */
    private static function register_script() {
        if ( ! wp_script_is( 'dpessr-front', 'registered' ) ) {
            wp_register_script( 'dpessr-front', DPESSR_PLUGIN_URL . 'assets/js/front.js', [], DPESSR_PLUGIN_VERSION, true );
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
     * Ensure the front-end utility script is registered and enqueued on demand.
     *
     * @return void
     */
    public static function enqueue_script() {
        self::register_script();
        wp_enqueue_script( 'dpessr-front' );
    }

    /**
     * Check whether any utility button (Copy Link or Web Share) is enabled.
     *
     * @param array $settings Complete plugin settings array.
     * @return bool
     */
    private static function has_utility_buttons( $settings ) {
        $general = isset( $settings['general'] ) && is_array( $settings['general'] ) ? $settings['general'] : [];
        return ! empty( $general['copy_link'] ) || ! empty( $general['web_share'] );
    }

    /**
     * Check whether at least one social network or utility button is enabled.
     *
     * @param array $settings Complete plugin settings array.
     * @return bool
     */
    private static function has_renderable_buttons( $settings ) {
        $general = isset( $settings['general'] ) && is_array( $settings['general'] ) ? $settings['general'] : [];
        return ! empty( $general['networks'] ) || self::has_utility_buttons( $settings );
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
     * Resolve and render share buttons from shortcode, block, or template tag arguments.
     *
     * @param array  $args {
     *     Optional rendering overrides.
     *
     *     @type string|array $networks Comma-separated keys or array of network keys.
     *     @type string       $url      Share URL override.
     *     @type string       $title    Share title override.
     *     @type string       $align    Alignment override ('left', 'center', or 'right').
     *     @type string|null  $label    Plain-text label override, or null for plugin default.
     * }
     * @param string $context Render context identifier ('shortcode', 'block', or 'template').
     * @return string Rendered share buttons HTML.
     */
    public static function render_share_from_args( $args = [], $context = 'shortcode' ) {
        $args     = is_array( $args ) ? $args : [];
        $settings = DPESSR_Social_Share_Helper::get_share_settings();

        $has_networks_override = isset( $args['networks'] ) && '' !== $args['networks'] && [] !== $args['networks'];
        if ( $has_networks_override ) {
            $raw_networks = is_array( $args['networks'] )
                ? $args['networks']
                : explode( ',', (string) $args['networks'] );

            $allowed_networks = array_keys( DPESSR_Social_Share_Helper::get_social_icons() );
            $networks         = [];

            foreach ( $raw_networks as $raw_network ) {
                if ( ! is_scalar( $raw_network ) ) {
                    continue;
                }

                $network = sanitize_key( trim( (string) $raw_network ) );
                if ( '' !== $network && in_array( $network, $allowed_networks, true ) && ! in_array( $network, $networks, true ) ) {
                    $networks[] = $network;
                }
            }
        } else {
            $networks = isset( $settings['general']['networks'] ) && is_array( $settings['general']['networks'] )
                ? $settings['general']['networks']
                : [];
        }

        if ( ! empty( $args['align'] ) && is_scalar( $args['align'] ) ) {
            $align = sanitize_key( (string) $args['align'] );
            if ( in_array( $align, [ 'left', 'center', 'right' ], true ) ) {
                $settings['inline']['alignment'] = $align;
            }
        }

        $is_rest = defined( 'REST_REQUEST' ) && REST_REQUEST;

        if ( ! empty( $args['url'] ) && is_scalar( $args['url'] ) ) {
            $url = esc_url_raw( (string) $args['url'] );
        } elseif ( in_the_loop() || is_singular() ) {
            $url = get_permalink();
        } elseif ( $is_rest ) {
            $url = home_url( '/' );
        } else {
            $url = home_url( add_query_arg( [] ) );
        }

        if ( ! empty( $args['title'] ) && is_scalar( $args['title'] ) ) {
            $title = sanitize_text_field( (string) $args['title'] );
        } elseif ( in_the_loop() || is_singular() ) {
            $title = get_the_title();
        } elseif ( $is_rest ) {
            $title = get_bloginfo( 'name' );
        } else {
            $title = wp_get_document_title();
        }

        $render_args = [];
        if ( array_key_exists( 'label', $args ) && null !== $args['label'] ) {
            $render_args['share_label'] = is_scalar( $args['label'] ) ? (string) $args['label'] : '';
        }

        $wrapper_classes = self::build_wrapper_classes( $context, $settings );

        return self::render_icons_html( $networks, (string) $url, (string) $title, $wrapper_classes, $context, $render_args );
    }

    /**
     * Build the wrapper CSS class string for inline or floating output.
     *
     * @param string $context  Render context ('inline' or 'floating').
     * @param array  $settings Complete plugin settings array.
     * @return string Space-separated wrapper classes.
     */
    public static function build_wrapper_classes( $context, $settings ) {
        $general = isset( $settings['general'] ) && is_array( $settings['general'] ) ? $settings['general'] : [];
        $shape   = isset( $general['button_shape'] ) && in_array( $general['button_shape'], [ 'circle', 'rounded', 'square' ], true )
            ? $general['button_shape']
            : 'circle';

        $classes = [
            'dpessr-icons',
            'dpessr-colors-brand',
            'dpessr-shape-' . $shape,
        ];

        if ( 'floating' === $context ) {
            $floating = isset( $settings['floating'] ) && is_array( $settings['floating'] ) ? $settings['floating'] : [];
            $position = isset( $floating['display_position'] ) && in_array( $floating['display_position'], [ 'left', 'right' ], true )
                ? $floating['display_position']
                : 'left';

            $classes[] = 'dpessr-floating';
            $classes[] = 'dpessr-floating-' . $position;

            if ( ! empty( $floating['hide_mobile'] ) ) {
                $classes[] = 'dpessr-hide-mobile';
            }
        } else {
            $inline    = isset( $settings['inline'] ) && is_array( $settings['inline'] ) ? $settings['inline'] : [];
            $alignment = isset( $inline['alignment'] ) && in_array( $inline['alignment'], [ 'left', 'center', 'right' ], true )
                ? $inline['alignment']
                : 'left';

            $classes[] = 'dpessr-inline-icons';
            $classes[] = 'dpessr-align-' . $alignment;

            if ( isset( $inline['spacing'] ) && empty( $inline['spacing'] ) ) {
                $classes[] = 'dpessr-no-spacing';
            }
        }

        return implode( ' ', $classes );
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
            $url             = get_permalink();
            $title           = get_the_title();
            $networks        = $settings['general']['networks'];
            $wrapper_classes = self::build_wrapper_classes( 'inline', $settings );
            $social_buttons  = self::render_icons_html( $networks, $url, $title, $wrapper_classes, 'inline' );
            $position        = isset( $settings['inline']['display_position'] ) ? $settings['inline']['display_position'] : 'below';

            if ( 'above' === $position ) {
                return $social_buttons . $content;
            }

            if ( 'both' === $position ) {
                return $social_buttons . $content . $social_buttons;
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
            $wrapper_classes = self::build_wrapper_classes( 'floating', $settings );

            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_icons_html() escapes each value (esc_url/esc_attr/esc_html) internally before returning the markup.
            echo self::render_icons_html( $networks, $url, $title, $wrapper_classes, 'floating' );
        }
    }

    /**
     * Build a single utility share button item (`copy_link` or `web_share`).
     *
     * @param string $utility Utility key ('copy_link' or 'web_share').
     * @param string $url     URL to share or copy.
     * @param string $title   Title to share.
     * @param string $context Render context identifier.
     * @return string Filtered utility button HTML.
     */
    private static function build_utility_button_html( $utility, $url, $title, $context ) {
        $svg = DPESSR_Social_Share_Helper::get_utility_svg_icon( $utility );
        if ( '' === $svg ) {
            return '';
        }

        if ( 'copy_link' === $utility ) {
            $label      = __( 'Copy link', 'dp-easy-social-share' );
            $copied     = __( 'Link copied!', 'dp-easy-social-share' );
            $item_html  = '<div class="dpessr-icon dpessr-icon-copy-link">';
            $item_html .= '<button type="button" class="dpessr-link dpessr-copy-link" data-url="' . esc_url( $url ) . '" data-copied-label="' . esc_attr( $copied ) . '" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '">' . $svg . '</button>';
            $item_html .= '<span class="dpessr-copy-feedback" role="status" aria-live="polite"></span>';
            $item_html .= '</div>';
        } elseif ( 'web_share' === $utility ) {
            $label       = __( 'Share via device', 'dp-easy-social-share' );
            $charset     = get_bloginfo( 'charset' );
            $clean_title = html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, $charset ? $charset : 'UTF-8' );
            $item_html   = '<div class="dpessr-icon dpessr-icon-web-share" hidden>';
            $item_html  .= '<button type="button" class="dpessr-link dpessr-web-share" data-url="' . esc_url( $url ) . '" data-title="' . esc_attr( $clean_title ) . '" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '">' . $svg . '</button>';
            $item_html  .= '</div>';
        } else {
            return '';
        }

        $item_html = apply_filters( 'dpessr_icon_item_html', $item_html, $utility, $url, $label, $context );

        return is_string( $item_html ) ? $item_html : '';
    }

    /**
     * Build the share-icons HTML markup for a given list of networks.
     *
     * Shared by inline, floating, and future embed renderers so per-icon
     * markup and on-demand stylesheet/script loading stay in one place.
     *
     * @param array  $networks        List of enabled network keys (e.g. ['facebook', 'x']).
     * @param string $url             The URL to share.
     * @param string $title           The title to share.
     * @param string $wrapper_classes Space-separated class list for the outer wrapping <div>.
     * @param string $context         Render context identifier (e.g. 'inline', 'floating').
     * @param array  $args            Optional render overrides (e.g. ['share_label' => '...']).
     * @return string The rendered icons HTML, or an empty string if there are no valid buttons.
     */
    public static function render_icons_html( $networks, $url, $title, $wrapper_classes, $context = 'inline', $args = [] ) {
        $settings  = DPESSR_Social_Share_Helper::get_share_settings();
        $copy_link = ! empty( $settings['general']['copy_link'] );
        $web_share = ! empty( $settings['general']['web_share'] );
        $networks  = is_array( $networks ) ? $networks : [];

        if ( empty( $networks ) && ! $copy_link && ! $web_share ) {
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
             * @param string $network      Social network or utility key (e.g. 'facebook', 'copy_link').
             * @param string $share_link   Escaped share URL.
             * @param string $social_title Sanitized network or utility display label.
             * @param string $context      Render context (e.g. 'inline', 'floating').
             */
            $item_html = apply_filters( 'dpessr_icon_item_html', $item_html, $icon, $share_link, $network_name, $context );

            if ( is_string( $item_html ) && '' !== $item_html ) {
                $items_html .= $item_html;
            }
        }

        if ( $copy_link ) {
            $items_html .= self::build_utility_button_html( 'copy_link', $url, $title, $context );
        }

        if ( $web_share ) {
            $items_html .= self::build_utility_button_html( 'web_share', $url, $title, $context );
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
        $args        = is_array( $args ) ? $args : [];
        $label_html  = '';
        $label_text  = '';

        if ( array_key_exists( 'share_label', $args ) && null !== $args['share_label'] ) {
            $label_text = sanitize_text_field( (string) $args['share_label'] );
        } elseif ( 'floating' !== $context && ! empty( $settings['inline']['share_label'] ) ) {
            $label_text = (string) $settings['inline']['share_label'];
        }

        if ( '' !== $label_text ) {
            $label_html = '<span class="dpessr-share-label">' . esc_html( $label_text ) . '</span>';
        }

        self::enqueue_style();

        if ( $copy_link || $web_share ) {
            self::enqueue_script();
        }

        return '<div class="' . esc_attr( $wrapper_classes ) . '">' . $before_html . $label_html . $items_html . $after_html . '</div>';
    }
}