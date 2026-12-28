<?php
/**
 * Plugin Name: DP Easy Social Share
 * Description: A simple social sharing plugin for WordPress
 * Version: 2.1.0
 * Author: Divyang Prajapati
 * Author URI: https://github.com/DivyangPrajapati
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: dp-easy-social-share
 * Domain Path: /languages
 * 
 * @package DP Easy Social Share
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* Define plugin directory constants */
define( 'DPESSR_PLUGIN_VERSION', '2.1.0' );
define( 'DPESSR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DPESSR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main plugin class
 */
class DPESSR_Social_Share {

    /**
     * Plugin instance
     *
     * @var DPESSR_Social_Share
     */
    private static $instance;

    /**
     * Get plugin instance
     *
     * @return DPESSR_Social_Share
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Load required files
     */
    private function load_dependencies() {
        require_once DPESSR_PLUGIN_DIR . 'includes/class-dp-easy-social-share-helper.php';
        require_once DPESSR_PLUGIN_DIR . 'includes/class-dp-easy-social-share-admin.php';
        require_once DPESSR_PLUGIN_DIR . 'includes/class-dp-easy-social-share-front.php';
        require_once DPESSR_PLUGIN_DIR . 'includes/class-dp-easy-social-share-shortcode.php';
        require_once DPESSR_PLUGIN_DIR . 'includes/class-dp-easy-social-share-block.php';
        require_once DPESSR_PLUGIN_DIR . 'includes/dp-easy-social-share-functions.php';
    }

    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);

        add_action( 'plugins_loaded', [$this, 'dpessr_maybe_upgrade'] );
        add_action('init', [$this, 'init_plugin']);
        add_filter( 'plugin_action_links_' . plugin_basename(__FILE__), [$this, 'settings_link'] );
    }

    /**
     * Plugin activation handler
     */
    public function activate() {
        // Add default options if not exists
        if (!get_option('dpessr_share_settings')) {
            $default_options = DPESSR_Social_Share_Helper::get_default_share_settings();

            update_option('dpessr_share_settings', $default_options);
        }

        // Record activation time so the review notice can wait a respectful amount of time before showing.
        if ( ! get_option( 'dpessr_activated_time' ) ) {
            update_option( 'dpessr_activated_time', time() );
        }
    }

    /**
     * Plugin deactivation handler
     */
    public function deactivate() {
        // Cleanup if needed
    }

    /**
     * Add a settings link on the plugins page.
     *
     * @param array $links An array of existing action links.
     * @return array Modified action links array with the settings link.
     */
    public function settings_link( $links ) {
        $settings_link = '<a href="admin.php?page=dp-easy-social-share">' . __( 'Settings', 'dp-easy-social-share' ) . '</a>';
        array_unshift( $links, $settings_link );
        return $links;
    }

    /**
     * Run migrations if the plugin version has changed.
     */
    function dpessr_maybe_upgrade() {
        $current_version = get_option( 'dpessr_version', '1.1.3' );

        if ( version_compare( $current_version, DPESSR_PLUGIN_VERSION, '<' ) ) {
            $this->run_migrations( $current_version );
            update_option( 'dpessr_version', DPESSR_PLUGIN_VERSION );
        }
    }

    /**
     * Run necessary migrations based on version.
     *
     * @param string $from_version The version from which to migrate.
     */
    private function run_migrations( $from_version ) {
        if ( version_compare( $from_version, '2.0.0', '<' ) ) {
            $old = get_option( 'dpessr_settings', [] );

            if ( ! empty( $old ) ) {
                // Migrate old settings to new structure
                $share_settings = [
                    'general' => [
                        'networks' => $old['social_icons'] ?? [],
                    ],
                    'inline' => [
                        'enabled'           => 1,
                        'post_types'        => $old['post_types'] ?? [],
                        'display_position'  => $old['display_position'] ?? 'below',
                    ],
                    'floating' => [
                        'enabled'           => 0,
                        'post_types'        => [],
                        'display_position'  => 'left',
                    ]
                ];
                update_option( 'dpessr_share_settings', $share_settings );
                
                // Delete old settings
                delete_option( 'dpessr_settings' );
            }
        }
    }

    /**
     * Initialize plugin components
     */
    public function init_plugin() {
        new DPESSR_Social_Share_Admin();
        new DPESSR_Social_Share_Front();
        new DPESSR_Social_Share_Shortcode();
        new DPESSR_Social_Share_Block();
    }
}

// Initialize plugin
DPESSR_Social_Share::get_instance();