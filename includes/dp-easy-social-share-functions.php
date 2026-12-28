<?php
/**
 * DP Easy Social Share Template Functions
 *
 * Global helper functions for theme and child-theme integration.
 *
 * @package DP Easy Social Share
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Return rendered social share buttons HTML for theme templates.
 *
 * @since 2.1.0
 *
 * @param array $args Optional overrides ('networks', 'url', 'title', 'align', 'label').
 * @return string Rendered share buttons HTML.
 */
function dpessr_get_share_html( $args = [] ) {
    return DPESSR_Social_Share_Front::render_share_from_args( $args, 'template' );
}

/**
 * Output social share buttons directly in theme templates.
 *
 * @since 2.1.0
 *
 * @param array $args Optional overrides ('networks', 'url', 'title', 'align', 'label').
 * @return void
 */
function dpessr_display_share( $args = [] ) {
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- dpessr_get_share_html() escapes every output attribute, URL, label, and SVG internally.
    echo dpessr_get_share_html( $args );
}
