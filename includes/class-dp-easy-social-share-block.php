<?php
/**
 * DP Easy Social Share Block Class
 *
 * Registers and server-renders the dpessr/social-share Gutenberg block.
 *
 * @package DP Easy Social Share
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DPESSR_Social_Share_Block {

    /**
     * Constructor.
     *
     * @return void
     */
    public function __construct() {
        if ( did_action( 'init' ) ) {
            $this->register_block();
        } else {
            add_action( 'init', [ $this, 'register_block' ] );
        }
    }

    /**
     * Register the Gutenberg block and its lightweight editor assets.
     *
     * Compatible with WordPress 5.0+ as well as modern block/site editors.
     *
     * @return void
     */
    public function register_block() {
        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }

        DPESSR_Social_Share_Front::register_style();

        $deps = [ 'wp-blocks', 'wp-element', 'wp-components', 'wp-i18n' ];

        if ( wp_script_is( 'wp-block-editor', 'registered' ) ) {
            $deps[] = 'wp-block-editor';
        } elseif ( wp_script_is( 'wp-editor', 'registered' ) ) {
            $deps[] = 'wp-editor';
        }

        if ( wp_script_is( 'wp-server-side-render', 'registered' ) ) {
            $deps[] = 'wp-server-side-render';
        }

        wp_register_script(
            'dpessr-block-editor',
            DPESSR_PLUGIN_URL . 'assets/js/block.js',
            $deps,
            DPESSR_PLUGIN_VERSION,
            true
        );

        if ( function_exists( 'wp_set_script_translations' ) ) {
            wp_set_script_translations( 'dpessr-block-editor', 'dp-easy-social-share', DPESSR_PLUGIN_DIR . 'languages' );
        }

        register_block_type(
            'dpessr/social-share',
            [
                'api_version'     => 1,
                'editor_script'   => 'dpessr-block-editor',
                'editor_style'    => 'dpessr-style',
                'render_callback' => [ $this, 'render_block' ],
                'attributes'      => [
                    'networks' => [
                        'type'    => 'string',
                        'default' => '',
                    ],
                    'align'    => [
                        'type'    => 'string',
                        'default' => '',
                    ],
                    'label'    => [
                        'type'    => 'string',
                        'default' => '',
                    ],
                ],
            ]
        );
    }

    /**
     * Server-side render callback for the dpessr/social-share block.
     *
     * @param array $attributes Block attributes.
     * @return string Rendered share buttons HTML.
     */
    public function render_block( $attributes ) {
        $attributes = is_array( $attributes ) ? $attributes : [];

        return DPESSR_Social_Share_Front::render_share_from_args(
            [
                'networks' => isset( $attributes['networks'] ) ? $attributes['networks'] : '',
                'align'    => isset( $attributes['align'] ) ? $attributes['align'] : '',
                'label'    => isset( $attributes['label'] ) && '' !== $attributes['label'] ? $attributes['label'] : null,
            ],
            'block'
        );
    }
}
