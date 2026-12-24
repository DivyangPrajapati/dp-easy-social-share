<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package DP Easy Social Share
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Delete all plugin options for the current site.
 *
 * @return void
 */
function dpessr_uninstall_site_options() {
    $options = [
        'dpessr_share_settings',
        'dpessr_version',
        'dpessr_activated_time',
        'dpessr_review_notice_status',
        'dpessr_settings',
    ];

    foreach ( $options as $option ) {
        delete_option( $option );
    }
}

if ( is_multisite() ) {
    $site_ids = get_sites(
        [
            'fields' => 'ids',
            'number' => 0,
        ]
    );

    foreach ( $site_ids as $site_id ) {
        switch_to_blog( (int) $site_id );
        dpessr_uninstall_site_options();
        restore_current_blog();
    }
} else {
    dpessr_uninstall_site_options();
}
