<?php
/**
 * DP Easy Social Share Shortcode Class
 *
 * Registers and renders the [dpessr_share] shortcode.
 *
 * @package DP Easy Social Share
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DPESSR_Social_Share_Shortcode {

    /**
     * Constructor.
     *
     * @return void
     */
    public function __construct() {
        if ( did_action( 'init' ) ) {
            $this->register_shortcode();
        } else {
            add_action( 'init', [ $this, 'register_shortcode' ] );
        }
    }

    /**
     * Register the [dpessr_share] shortcode.
     *
     * @return void
     */
    public function register_shortcode() {
        add_shortcode( 'dpessr_share', [ $this, 'render_shortcode' ] );
    }

    /**
     * Render [dpessr_share] shortcode output.
     *
     * @param array|string $atts Shortcode attributes.
     * @return string Rendered share buttons HTML.
     */
    public function render_shortcode( $atts = [] ) {
        $atts = shortcode_atts(
            [
                'networks' => '',
                'url'      => '',
                'title'    => '',
                'align'    => '',
                'label'    => null,
            ],
            $atts,
            'dpessr_share'
        );

        return DPESSR_Social_Share_Front::render_share_from_args( $atts, 'shortcode' );
    }
}
