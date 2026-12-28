<?php
/**
 * DP Easy Social Share Admin Class
 *
 * Manages the plugin's admin settings.
 *
 * @package DP Easy Social Share
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DPESSR_Social_Share_Admin {

    /**
     * Array of button shape presets
     *
     * @var array
     */
    private $button_shapes;

    /**
     * Array of inline positions
     *
     * @var array
     */
    private $inline_positions;

    /**
     * Array of inline alignment options
     *
     * @var array
     */
    private $inline_alignments;

    /**
     * Array of floating sidebar positions
     *
     * @var array
     */
    private $floating_positions;

    /**
     * Constructor method.
     *
     * @return void
     */
    public function __construct() {
        $this->button_shapes      = $this->get_button_shapes();
        $this->inline_positions   = $this->get_inline_positions();
        $this->inline_alignments  = $this->get_inline_alignments();
        $this->floating_positions = $this->get_floating_positions();

        add_action( 'admin_menu', [$this, 'add_admin_menu'] );
        add_action( 'current_screen', [$this, 'current_screen'] );
        add_action( 'admin_enqueue_scripts', [$this, 'enqueue_admin_assets'] );
        add_action( 'admin_init', [$this, 'register_settings'] );
        add_action( 'admin_init', [$this, 'handle_review_notice_action'] );
        add_action( 'admin_notices', [$this, 'maybe_render_review_notice'] );
    }

    /**
     * Handle the review notice action links (rate now / already rated / maybe later).
     *
     * Runs on admin_init, verifies the nonce and capability, records the user's
     * choice, then redirects back to a clean URL so refreshing the page can't
     * replay the action.
     *
     * @return void
     */
    public function handle_review_notice_action() {
        if ( ! isset( $_GET['dpessr-review-action'], $_GET['_wpnonce'] ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'dpessr_review_notice' ) ) {
            return;
        }

        $action = sanitize_text_field( wp_unslash( $_GET['dpessr-review-action'] ) );

        switch ( $action ) {
            case 'rated':
            case 'already-rated':
                update_option( 'dpessr_review_notice_status', 'dismissed' );
                break;
            case 'later':
                // Snooze: reset the clock to right now, so the 7-day wait starts over from this moment.
                update_option( 'dpessr_activated_time', time() );
                break;
        }

        $redirect_url = remove_query_arg( [ 'dpessr-review-action', '_wpnonce' ] );
        wp_safe_redirect( $redirect_url );
        exit;
    }

    /**
     * Render a one-time, time-delayed "please rate us" admin notice.
     *
     * Only shown to admins, only after the plugin has been active for a
     * respectful amount of time, and never again once dismissed.
     *
     * @return void
     */
    public function maybe_render_review_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $screen = get_current_screen();

        if ( ! $screen || $screen->id !== 'toplevel_page_dp-easy-social-share' ) {
            return;
        }

        if ( get_option( 'dpessr_review_notice_status' ) === 'dismissed' ) {
            return;
        }

        $activated_time = get_option( 'dpessr_activated_time' );

        // If we don't know when it was activated (e.g. upgraded from an older version), start counting from now.
        if ( ! $activated_time ) {
            update_option( 'dpessr_activated_time', time() );
            return;
        }

        if ( ( time() - (int) $activated_time ) < ( 7 * DAY_IN_SECONDS ) ) {
            return;
        }

        $rate_mark_url    = add_query_arg( [
            'dpessr-review-action' => 'rated',
            '_wpnonce'             => wp_create_nonce( 'dpessr_review_notice' ),
        ] );
        $already_url = add_query_arg( [
            'dpessr-review-action' => 'already-rated',
            '_wpnonce'             => wp_create_nonce( 'dpessr_review_notice' ),
        ] );
        $later_url  = add_query_arg( [
            'dpessr-review-action' => 'later',
            '_wpnonce'             => wp_create_nonce( 'dpessr_review_notice' ),
        ] );

        ?>
        <div class="notice notice-info dpessr-review-notice">
            <p>
                <?php
                printf(
                    /* translators: %s: plugin name */
                    esc_html__( "You've been using %s for a week now, glad it's working for you! Could you spare a moment to leave a quick review? It really helps.", 'dp-easy-social-share' ),
                    '<strong>DP Easy Social Share</strong>'
                );
                ?>
            </p>
            <p>
                <a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/dp-easy-social-share/reviews/#new-post' ); ?>" class="button button-primary dpessr-rate-link" target="_blank" rel="noopener noreferrer" data-mark-url="<?php echo esc_url( $rate_mark_url ); ?>">
                    <?php esc_html_e( '★★★★★ Sure, I\'ll rate it!', 'dp-easy-social-share' ); ?>
                </a>
                <a href="<?php echo esc_url( $already_url ); ?>" class="button">
                    <?php esc_html_e( "I've already left a review", 'dp-easy-social-share' ); ?>
                </a>
                <a href="<?php echo esc_url( $later_url ); ?>" class="button">
                    <?php esc_html_e( 'Maybe later', 'dp-easy-social-share' ); ?>
                </a>
            </p>
        </div>
        <?php
    }

    /**
     * Add the settings page to the WordPress admin menu.
     *
     * @return void
     */
    public function add_admin_menu() {
        add_menu_page(
            __( 'DP Easy Social Share Settings', 'dp-easy-social-share' ),
            __( 'DP Easy Social Share', 'dp-easy-social-share' ),
            'manage_options',
            'dp-easy-social-share',
            [$this, 'render_admin_page'],
            'dashicons-share'
        );
    }

    /**
     * Hook into the current screen to add custom header.
     *
     * @param WP_Screen $screen The current screen object.
     * @return void
     */
    public function current_screen( $screen ) {
        // if the current screen is our plugin's settings page
        if ( $screen->id === 'toplevel_page_dp-easy-social-share' ) {
            add_action( 'in_admin_header', [$this, 'render_admin_header'] );
        }
        /* // You can enqueue scripts or styles specific to this page here
        wp_enqueue_style( 'dpessr-admin-style', DPESSR_PLUGIN_URL . 'assets/css/admin-style.css', false, DPESSR_PLUGIN_VERSION ); */
    }

    /**
     * Enqueue admin-specific styles and scripts.
     *
     * @param string $hook The current admin page.
     * @return void
     */
    public function enqueue_admin_assets( $hook ) {
        $screen = get_current_screen();
        
        if ( ! $screen ) {
            return;
        }

        // Check only your plugin settings page
        if ( $screen->id === 'toplevel_page_dp-easy-social-share' ) {
            // Load admin styles
            wp_enqueue_style( 'dpess-admin', DPESSR_PLUGIN_URL . 'assets/admin/css/admin.css', false, DPESSR_PLUGIN_VERSION);

            // Load admin JS
            wp_enqueue_script( 'dpess-admin', DPESSR_PLUGIN_URL . 'assets/admin/js/admin.js', [ 'jquery', 'jquery-ui-sortable' ], DPESSR_PLUGIN_VERSION, true );
        }
    }

    /**
     * Render the custom admin header.
     *
     * @return void
     */
    public function render_admin_header() {
        ?>
        <div class="dpessr-admin-header">
            <div class="dpessr-admin-header-inner">
                <div class="dpessr-header-logo">
                    <img src="<?php echo esc_url( DPESSR_PLUGIN_URL . 'assets/admin/images/logo.svg' ); ?>" alt="<?php esc_attr_e( 'DP Easy Social Share - Logo', 'dp-easy-social-share' ); ?>" class="dpessr-logo" />
                    <span class="dpessr-admin-header-title"><?php esc_html_e( 'DP Easy Social Share', 'dp-easy-social-share' ); ?></span>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Retrieve the settings page tabs.
     *
     * @return array Normalized list of tab definitions.
     */
    public function get_admin_tabs() {
        $tabs = [
            'general'  => [
                'id'            => 'dpessr-general',
                'label'         => __( 'General', 'dp-easy-social-share' ),
                'settings_page' => 'dpessr_share_general_page',
                'callback'      => null,
            ],
            'inline'   => [
                'id'            => 'dpessr-inline',
                'label'         => __( 'Inline Buttons', 'dp-easy-social-share' ),
                'settings_page' => 'dpessr_share_inline_page',
                'callback'      => null,
            ],
            'floating' => [
                'id'            => 'dpessr-floating',
                'label'         => __( 'Floating Sidebar', 'dp-easy-social-share' ),
                'settings_page' => 'dpessr_share_floating_page',
                'callback'      => null,
            ],
        ];

        /**
         * Filter the settings page tabs and their panel definitions.
         *
         * @since 2.1.0
         *
         * @param array $tabs {
         *     Array of tab definitions keyed by tab slug.
         *
         *     @type string        $id            HTML ID for the panel (and `#{$id}` anchor target). Defaults to `'dpessr-' . $key`.
         *     @type string        $label         Human-readable tab label.
         *     @type string        $settings_page Optional Settings API page slug passed to `do_settings_sections()`.
         *     @type callable|null $callback      Optional custom render callback invoked inside the tab panel.
         * }
         */
        $filtered = apply_filters( 'dpessr_admin_tabs', $tabs );

        if ( ! is_array( $filtered ) || empty( $filtered ) ) {
            $filtered = $tabs;
        }

        $normalized = [];
        foreach ( $filtered as $key => $tab ) {
            if ( ! is_array( $tab ) || empty( $tab['label'] ) ) {
                continue;
            }

            $tab_id = ! empty( $tab['id'] ) ? sanitize_html_class( $tab['id'] ) : 'dpessr-' . sanitize_key( (string) $key );
            if ( '' === $tab_id ) {
                continue;
            }

            $tab['id']    = $tab_id;
            $normalized[] = $tab;
        }

        return ! empty( $normalized ) ? $normalized : array_values( $tabs );
    }

    /**
     * Render the plugin settings page.
     *
     * @return void
     */
    public function render_admin_page() {
        $tabs = $this->get_admin_tabs();
        ?>
        <div class="wrap dpessr-admin">
            <h1 class="wp-heading-inline"><?php esc_html_e( 'DP Easy Social Share Settings', 'dp-easy-social-share' ); ?></h1>

            <?php settings_errors(); ?>

            <div class="dpessr-admin-box">
                <!-- Tabs -->
                <div class="dpessr-tabs">
                    <?php foreach ( $tabs as $index => $tab ) : ?>
                        <a href="#<?php echo esc_attr( $tab['id'] ); ?>" class="dpessr-tab<?php echo 0 === $index ? ' active' : ''; ?>"><?php echo esc_html( $tab['label'] ); ?></a>
                    <?php endforeach; ?>
                </div>

                <form method="post" action="options.php" class="dpessr-form">
                    <?php settings_fields( 'dpessr_share_settings_group' ); ?>

                    <!-- Tab Contents -->
                    <div class="dpessr-tab-content">
                        <?php foreach ( $tabs as $index => $tab ) : ?>
                            <div class="dpessr-tab-panel<?php echo 0 === $index ? ' active' : ''; ?>" id="<?php echo esc_attr( $tab['id'] ); ?>">
                                <?php
                                if ( ! empty( $tab['settings_page'] ) ) {
                                    do_settings_sections( $tab['settings_page'] );
                                }
                                if ( ! empty( $tab['callback'] ) && is_callable( $tab['callback'] ) ) {
                                    call_user_func( $tab['callback'], $tab );
                                }
                                ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php submit_button(); ?>
                </form>
            </div>
        </div>
        <?php
    }

    /**
     * Register plugin settings.
     *
     * @return void
     */
    public function register_settings() {
        register_setting( 'dpessr_share_settings_group', 'dpessr_share_settings', [
            'sanitize_callback' => [$this, 'sanitize_share_settings']
        ] );
        
        // General Settings Section
        add_settings_section(
            'dpessr_share_general_section',
            __( 'General Settings', 'dp-easy-social-share' ),
            null,
            'dpessr_share_general_page'
        );

        add_settings_field(
            'dpessr_social_networks',
            __( 'Social Icons', 'dp-easy-social-share' ),
            [$this, 'render_social_networks_field'],
            'dpessr_share_general_page',
            'dpessr_share_general_section'
        );

        add_settings_field(
            'dpessr_general_copy_link',
            __( 'Copy Link Button', 'dp-easy-social-share' ),
            [$this, 'render_general_copy_link_field'],
            'dpessr_share_general_page',
            'dpessr_share_general_section'
        );

        add_settings_field(
            'dpessr_general_web_share',
            __( 'Native Share Button', 'dp-easy-social-share' ),
            [$this, 'render_general_web_share_field'],
            'dpessr_share_general_page',
            'dpessr_share_general_section'
        );

        add_settings_field(
            'dpessr_general_button_shape',
            __( 'Button Shape', 'dp-easy-social-share' ),
            [$this, 'render_general_button_shape_field'],
            'dpessr_share_general_page',
            'dpessr_share_general_section'
        );

        // Inline Share Settings
        add_settings_section(
            'dpessr_share_inline_section',
            __( 'Inline Buttons Settings', 'dp-easy-social-share' ),
            null,
            'dpessr_share_inline_page'
        );

        add_settings_field(
            'dpessr_inline_enabled',
            __( 'Enable Inline Buttons', 'dp-easy-social-share' ),
            [$this, 'render_inline_enabled_field'],
            'dpessr_share_inline_page',
            'dpessr_share_inline_section'
        );

        add_settings_field(
            'dpessr_inline_post_types',
            __( 'Post Types', 'dp-easy-social-share' ),
            [$this, 'render_inline_post_types_field'],
            'dpessr_share_inline_page',
            'dpessr_share_inline_section'
        );

        add_settings_field(
            'dpessr_inline_display_position',
            __('Display Position', 'dp-easy-social-share'),
            [$this, 'render_inline_display_position_field'],
            'dpessr_share_inline_page',
            'dpessr_share_inline_section'
        );

        add_settings_field(
            'dpessr_inline_alignment',
            __( 'Alignment', 'dp-easy-social-share' ),
            [$this, 'render_inline_alignment_field'],
            'dpessr_share_inline_page',
            'dpessr_share_inline_section'
        );

        add_settings_field(
            'dpessr_inline_share_label',
            __( 'Share Label', 'dp-easy-social-share' ),
            [$this, 'render_inline_share_label_field'],
            'dpessr_share_inline_page',
            'dpessr_share_inline_section'
        );

        add_settings_field(
            'dpessr_inline_spacing',
            __( 'Button Spacing', 'dp-easy-social-share' ),
            [$this, 'render_inline_spacing_field'],
            'dpessr_share_inline_page',
            'dpessr_share_inline_section'
        );

        // Floating Sidebar Settings
        add_settings_section(
            'dpessr_share_floating_section',
            __( 'Floating Sidebar Settings', 'dp-easy-social-share' ),
            null,
            'dpessr_share_floating_page'
        );

        add_settings_field(
            'dpessr_floating_enabled',
            __( 'Enable Floating Sidebar', 'dp-easy-social-share' ),
            [$this, 'render_floating_enabled_field'],
            'dpessr_share_floating_page',
            'dpessr_share_floating_section'
        );

        add_settings_field(
            'dpessr_floating_post_types',
            __( 'Post Types', 'dp-easy-social-share' ),
            [$this, 'render_floating_post_types_field'],
            'dpessr_share_floating_page',
            'dpessr_share_floating_section'
        );

        add_settings_field(
            'dpessr_floating_display_position',
            __('Display Position', 'dp-easy-social-share'),
            [$this, 'render_floating_display_position_field'],
            'dpessr_share_floating_page',
            'dpessr_share_floating_section'
        );

        add_settings_field(
            'dpessr_floating_hide_mobile',
            __( 'Hide on Mobile', 'dp-easy-social-share' ),
            [$this, 'render_floating_hide_mobile_field'],
            'dpessr_share_floating_page',
            'dpessr_share_floating_section'
        );
    }

    /**
     * Sanitize settings before saving to database.
     *
     * @param array $input User input.
     * @return array Sanitized input.
     */
    public function sanitize_share_settings( $input ) {
        $sanitized = [];

        $reset_options = DPESSR_Social_Share_Helper::get_reset_share_settings();

        $sanitized['general']   = isset( $input['general'] ) ? $this->sanitize_general_settings( $input['general'] ) : $reset_options['general'];
        $sanitized['inline']    = isset( $input['inline'] ) ? $this->sanitize_inline_settings( $input['inline'] ) : $reset_options['inline'];
        $sanitized['floating']  = isset( $input['floating'] ) ? $this->sanitize_floating_settings( $input['floating'] ) : $reset_options['floating'];

        return $sanitized;
    }

    /**
     * Sanitize general settings.
     *
     * @param array $input User input.
     * @return array Sanitized input.
     */
    private function sanitize_general_settings( $input ) {
        $sanitized = [];

        if ( isset( $input['networks'] ) && is_array( $input['networks'] ) ) {
            $allowed_networks = array_keys( DPESSR_Social_Share_Helper::get_social_icons() );
            $clean_networks   = [];

            foreach ( $input['networks'] as $raw_network ) {
                if ( ! is_scalar( $raw_network ) ) {
                    continue;
                }

                $network = sanitize_key( (string) $raw_network );
                if ( '' !== $network && in_array( $network, $allowed_networks, true ) && ! in_array( $network, $clean_networks, true ) ) {
                    $clean_networks[] = $network;
                }
            }

            $sanitized['networks'] = $clean_networks;
        } else {
            $sanitized['networks'] = [];
        }

        $sanitized['copy_link'] = ! empty( $input['copy_link'] ) ? 1 : 0;
        $sanitized['web_share'] = ! empty( $input['web_share'] ) ? 1 : 0;

        if ( isset( $input['button_shape'] ) && is_scalar( $input['button_shape'] ) && isset( $this->button_shapes[ $input['button_shape'] ] ) ) {
            $sanitized['button_shape'] = sanitize_key( (string) $input['button_shape'] );
        } else {
            $sanitized['button_shape'] = 'circle';
        }

        return $sanitized;
    }

    /**
     * Sanitize inline settings.
     *
     * @param array $input User input.
     * @return array Sanitized input.
     */
    private function sanitize_inline_settings( $input ) {
        $sanitized = [];

        $sanitized['enabled'] = isset( $input['enabled'] ) ? 1 : 0;

        if ( isset( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
            $sanitized['post_types'] = array_map( 'sanitize_text_field', $input['post_types'] );
        } else {
            $sanitized['post_types'] = [];
        }
        
        if ( isset( $input['display_position'] ) && ! empty( $input['display_position'] ) && isset( $this->inline_positions[ $input['display_position'] ] ) ) {
            $sanitized['display_position'] = sanitize_text_field( $input['display_position'] );
        } else {
            $sanitized['display_position'] = 'below';
        }

        if ( isset( $input['alignment'] ) && is_scalar( $input['alignment'] ) && isset( $this->inline_alignments[ $input['alignment'] ] ) ) {
            $sanitized['alignment'] = sanitize_key( (string) $input['alignment'] );
        } else {
            $sanitized['alignment'] = 'left';
        }

        $sanitized['share_label'] = isset( $input['share_label'] ) && is_scalar( $input['share_label'] )
            ? sanitize_text_field( (string) $input['share_label'] )
            : '';

        $sanitized['spacing'] = ! empty( $input['spacing'] ) ? 1 : 0;

        return $sanitized;
    }

    /**
     * Sanitize floating settings.
     *
     * @param array $input User input.
     * @return array Sanitized input.
     */
    private function sanitize_floating_settings( $input ) {
        $sanitized = [];

        $sanitized['enabled'] = isset( $input['enabled'] ) ? 1 : 0;

        if ( isset( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
            $sanitized['post_types'] = array_map( 'sanitize_text_field', $input['post_types'] );
        } else {
            $sanitized['post_types'] = [];
        }

        if ( isset( $input['display_position'] ) && ! empty( $input['display_position'] ) && isset( $this->floating_positions[ $input['display_position'] ] ) ) {
            $sanitized['display_position'] = sanitize_text_field( $input['display_position'] );
        } else {
            $sanitized['display_position'] = 'left';
        }

        $sanitized['hide_mobile'] = ! empty( $input['hide_mobile'] ) ? 1 : 0;

        return $sanitized; 
    }

    /**
     * Render social icons checkboxes field.
     *
     * @return void
     */
    public function render_social_networks_field() {
        $settings       = DPESSR_Social_Share_Helper::get_share_settings();
        $options        = isset( $settings['general'] ) ? $settings['general'] : [];
        $icons          = DPESSR_Social_Share_Helper::get_social_icons();
        $saved_networks = isset( $options['networks'] ) && is_array( $options['networks'] ) ? $options['networks'] : [];

        $ordered_keys = [];
        foreach ( $saved_networks as $network_key ) {
            if ( is_string( $network_key ) && isset( $icons[ $network_key ] ) && ! in_array( $network_key, $ordered_keys, true ) ) {
                $ordered_keys[] = $network_key;
            }
        }
        foreach ( array_keys( $icons ) as $network_key ) {
            if ( ! in_array( $network_key, $ordered_keys, true ) ) {
                $ordered_keys[] = $network_key;
            }
        }

        $grip_svg = DPESSR_Social_Share_Helper::sanitize_svg(
            '<svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" width="16" height="16" fill="currentColor"><path d="M5.5 2.25a1.25 1.25 0 1 0 0 2.5a1.25 1.25 0 1 0 0-2.5ZM10.5 2.25a1.25 1.25 0 1 0 0 2.5a1.25 1.25 0 1 0 0-2.5ZM5.5 6.75a1.25 1.25 0 1 0 0 2.5a1.25 1.25 0 1 0 0-2.5ZM10.5 6.75a1.25 1.25 0 1 0 0 2.5a1.25 1.25 0 1 0 0-2.5ZM5.5 11.25a1.25 1.25 0 1 0 0 2.5a1.25 1.25 0 1 0 0-2.5ZM10.5 11.25a1.25 1.25 0 1 0 0 2.5a1.25 1.25 0 1 0 0-2.5Z"/></svg>'
        );

        echo '<div class="dpessr-form-checkboxes dpessr-sortable-networks">';
        foreach ( $ordered_keys as $key ) {
            $icon       = $icons[ $key ];
            $checked    = in_array( $key, $saved_networks, true );
            $field_id   = 'dpessr-general-network-' . esc_attr( $key );
            $icon_name  = wp_strip_all_tags( ucfirst( $icon['name'] ) );
            $drag_label = sprintf(
                /* translators: %s: Social network name */
                __( 'Reorder %s (drag or use Up and Down arrow keys)', 'dp-easy-social-share' ),
                $icon_name
            );

            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $grip_svg is sanitized via DPESSR_Social_Share_Helper::sanitize_svg(), and all dynamic values use esc_attr/esc_html/checked.
            echo '<div class="dpessr-form-checkbox dpessr-sortable-item">
                <span class="dpessr-drag-handle" role="button" tabindex="0" aria-label="' . esc_attr( $drag_label ) . '">' . $grip_svg . '</span>
                <input type="checkbox" class="dpessr-form-check-input" name="dpessr_share_settings[general][networks][]" id="' . esc_attr( $field_id ) . '" value="' . esc_attr( $key ) . '"' . checked( $checked, true, false ) . '>
                <label class="dpessr-form-check-label" for="' . esc_attr( $field_id ) . '">' . esc_html( $icon_name ) . '</label>
                </div>';
        }
        echo '</div>';
    }

    /**
     * Render a toggle switch field for a boolean setting.
     *
     * @param string $group       Settings group key ('general', 'inline', 'floating').
     * @param string $key         Setting key inside the group.
     * @param string $field_id    HTML element ID for the checkbox.
     * @param string $description Optional field description text.
     * @return void
     */
    private function render_switch_field( $group, $key, $field_id, $description = '' ) {
        $settings = DPESSR_Social_Share_Helper::get_share_settings();
        $options  = isset( $settings[ $group ] ) ? $settings[ $group ] : [];
        $enabled  = ! empty( $options[ $key ] );

        echo '<div class="dpessr-switch">
            <input type="checkbox" id="' . esc_attr( $field_id ) . '" class="dpessr-switch-input" name="dpessr_share_settings[' . esc_attr( $group ) . '][' . esc_attr( $key ) . ']" value="1"' . checked( $enabled, true, false ) . '/>
            <label for="' . esc_attr( $field_id ) . '" class="dpessr-switch-label"></label>
        </div>';

        if ( '' !== $description ) {
            echo '<p class="description">' . esc_html( $description ) . '</p>';
        }
    }

    /**
     * Render Copy Link utility button toggle field.
     *
     * @return void
     */
    public function render_general_copy_link_field() {
        $this->render_switch_field(
            'general',
            'copy_link',
            'dpessr-general-copy-link',
            __( 'Add a button that copies the current post URL to the visitor clipboard.', 'dp-easy-social-share' )
        );
    }

    /**
     * Render Native Web Share utility button toggle field.
     *
     * @return void
     */
    public function render_general_web_share_field() {
        $this->render_switch_field(
            'general',
            'web_share',
            'dpessr-general-web-share',
            __( 'Show a native device share button on mobile and supported browsers (hidden automatically where unsupported).', 'dp-easy-social-share' )
        );
    }

    /**
     * Render a dropdown select field for a setting.
     *
     * @param string $group   Settings group key ('general', 'inline', 'floating').
     * @param string $key     Setting key inside the group.
     * @param array  $choices Associative array of value => label pairs.
     * @param string $default Default value key if stored value is missing or invalid.
     * @return void
     */
    private function render_select_field( $group, $key, $choices, $default ) {
        $settings = DPESSR_Social_Share_Helper::get_share_settings();
        $options  = isset( $settings[ $group ] ) ? $settings[ $group ] : [];
        $current  = isset( $options[ $key ] ) && ! empty( $options[ $key ] ) && isset( $choices[ $options[ $key ] ] ) ? $options[ $key ] : $default;

        echo '<select name="dpessr_share_settings[' . esc_attr( $group ) . '][' . esc_attr( $key ) . ']" class="dpessr-form-control">';
        foreach ( $choices as $choice_key => $label ) {
            echo '<option value="' . esc_attr( $choice_key ) . '" ' . selected( $current, $choice_key, false ) . '>'
                . esc_html( $label ) .
                '</option>';
        }
        echo '</select>';
    }

    /**
     * Render Button Shape select field.
     *
     * @return void
     */
    public function render_general_button_shape_field() {
        $this->render_select_field( 'general', 'button_shape', $this->button_shapes, 'circle' );
    }

    /**
     * Render inline enabled checkbox field.
     *
     * @return void
     */
    public function render_inline_enabled_field() {
        $settings   = DPESSR_Social_Share_Helper::get_share_settings();
        $options    = isset($settings['inline']) ? $settings['inline'] : [];
        $enabled    = isset( $options['enabled'] ) ? (bool) $options['enabled'] : false;

        echo '<div class="dpessr-switch">
            <input type="checkbox" id="dpessr-inline-enabled" class="dpessr-switch-input" name="dpessr_share_settings[inline][enabled]" value="1"' . checked( $enabled, true, false ) . '/>
            <label for="dpessr-inline-enabled" class="dpessr-switch-label"></label>
        </div>';
    }

    /**
     * Render post types checkboxes field for inline display.
     *
     * @return void
     */
    public function render_inline_post_types_field() {
        $settings   = DPESSR_Social_Share_Helper::get_share_settings();
        $options    = isset($settings['inline']) ? $settings['inline'] : [];
        $post_types = get_post_types( [ 'public' => true ], 'names' );

        echo '<div class="dpessr-form-checkboxes dpessr-inline-checkboxes">';
        foreach ( $post_types as $post_type ) {
            $checked    = isset( $options['post_types'] ) && in_array( $post_type, $options['post_types'], true );
            $field_id   = 'dpessr-inline-post-type-' . esc_attr( $post_type );
            echo '<div class="dpessr-form-checkbox">
                <input type="checkbox" class="dpessr-form-check-input" name="dpessr_share_settings[inline][post_types][]" id="' . esc_attr( $field_id ) . '" value="' . esc_attr( $post_type ) . '"' . checked( $checked, true, false ) . '>' .
                '<label class="dpessr-form-check-label" for="' . esc_attr( $field_id ) . '" >'  . esc_html( ucfirst( $post_type ) ) . '</label>' .
                '</div>';
        }
        echo '</div>';
    }

    /**
     * Render Display Position radio field for inline display.
     *
     * @return void
     */
    public function render_inline_display_position_field() {
        $this->render_select_field( 'inline', 'display_position', $this->inline_positions, 'below' );
    }

    /**
     * Render Alignment select field for inline display.
     *
     * @return void
     */
    public function render_inline_alignment_field() {
        $this->render_select_field( 'inline', 'alignment', $this->inline_alignments, 'left' );
    }

    /**
     * Render plain-text Share Label input field for inline display.
     *
     * @return void
     */
    public function render_inline_share_label_field() {
        $settings = DPESSR_Social_Share_Helper::get_share_settings();
        $options  = isset( $settings['inline'] ) ? $settings['inline'] : [];
        $label    = isset( $options['share_label'] ) ? (string) $options['share_label'] : '';

        echo '<input type="text" id="dpessr-inline-share-label" class="dpessr-form-control" name="dpessr_share_settings[inline][share_label]" value="' . esc_attr( $label ) . '" placeholder="' . esc_attr__( 'e.g., Share via:', 'dp-easy-social-share' ) . '" />';
    }

    /**
     * Render Button Spacing toggle field for inline display.
     *
     * @return void
     */
    public function render_inline_spacing_field() {
        $this->render_switch_field(
            'inline',
            'spacing',
            'dpessr-inline-spacing',
            __( 'Add spacing between inline share buttons. Turn off for a flush strip.', 'dp-easy-social-share' )
        );
    }
    
    /**
     * Render floating enabled checkbox field.
     *
     * @return void
     */
    public function render_floating_enabled_field() {
        $settings   = DPESSR_Social_Share_Helper::get_share_settings();
        $options    = isset($settings['floating']) ? $settings['floating'] : [];
        $enabled    = isset( $options['enabled'] ) ? (bool) $options['enabled'] : false;

        echo '<div class="dpessr-switch">
            <input type="checkbox" id="dpessr-floating-enabled" class="dpessr-switch-input" name="dpessr_share_settings[floating][enabled]" value="1"' . checked( $enabled, true, false ) . '/>
            <label for="dpessr-floating-enabled" class="dpessr-switch-label"></label>
        </div>';
    }

    /**
     * Render post types checkboxes field for floating sidebar.
     *
     * @return void
     */
    public function render_floating_post_types_field() {
        $settings   = DPESSR_Social_Share_Helper::get_share_settings();
        $options    = isset($settings['floating']) ? $settings['floating'] : [];
        $post_types = get_post_types( [ 'public' => true ], 'names' );

        echo '<div class="dpessr-form-checkboxes dpessr-inline-checkboxes">';
        foreach ( $post_types as $post_type ) {
            $checked    = isset( $options['post_types'] ) && in_array( $post_type, $options['post_types'], true );
            $field_id   = 'dpessr-floating-post-type-' . esc_attr( $post_type );
            echo '<div class="dpessr-form-checkbox">
                <input type="checkbox" class="dpessr-form-check-input" name="dpessr_share_settings[floating][post_types][]" id="' . esc_attr( $field_id ) . '" value="' . esc_attr( $post_type ) . '"' . checked( $checked, true, false ) . '>' .
                '<label class="dpessr-form-check-label" for="' . esc_attr( $field_id ) . '" >'  . esc_html( ucfirst( $post_type ) ) . '</label>' .
                '</div>';
        }
        echo '</div>';
    }

    /**
     * Render Display Position radio field for inline display.
     *
     * @return void
     */
    public function render_floating_display_position_field() {
        $this->render_select_field( 'floating', 'display_position', $this->floating_positions, 'left' );
    }

    /**
     * Render Hide on Mobile toggle field for floating sidebar.
     *
     * @return void
     */
    public function render_floating_hide_mobile_field() {
        $this->render_switch_field(
            'floating',
            'hide_mobile',
            'dpessr-floating-hide-mobile',
            __( 'Hide the floating sidebar on screens narrower than 768px.', 'dp-easy-social-share' )
        );
    }

    /**
     * Get button shape presets.
     *
     * @return array
     */
    public function get_button_shapes() {
        return [
            'circle'  => __( 'Circle', 'dp-easy-social-share' ),
            'rounded' => __( 'Rounded Square', 'dp-easy-social-share' ),
            'square'  => __( 'Square', 'dp-easy-social-share' ),
        ];
    }

    /**
     * Get positions.
     *
     * @return array
     */
    public function get_inline_positions() {
        $positions = [
            'above'     => __('Above Post', 'dp-easy-social-share'), 
            'below'     => __('Below Post', 'dp-easy-social-share'),
            'both'      => __('Above & Below Post', 'dp-easy-social-share'),
        ];

        return $positions;
    }

    /**
     * Get inline alignment choices.
     *
     * @return array
     */
    public function get_inline_alignments() {
        return [
            'left'   => __( 'Left', 'dp-easy-social-share' ),
            'center' => __( 'Center', 'dp-easy-social-share' ),
            'right'  => __( 'Right', 'dp-easy-social-share' ),
        ];
    }

    /**
     * Get floating sidebar positions.
     *
     * @return array
     */
    public function get_floating_positions() {
        $positions = [
            'left'  => __('Left', 'dp-easy-social-share'), 
            'right' => __('Right', 'dp-easy-social-share')
        ];

        return $positions;
    }
}