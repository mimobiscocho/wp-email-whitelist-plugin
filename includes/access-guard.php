<?php
/**
 * Access Guard - Global site access control
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Check if current request should be blocked
 */
function ewla_should_block_access() {
    // Don't block if user is logged in
    if ( is_user_logged_in() ) {
        return false;
    }

    // Don't block admin pages
    if ( is_admin() ) {
        return false;
    }

    // Don't block login page
    if ( in_array( $GLOBALS['pagenow'], array( 'wp-login.php', 'wp-register.php' ) ) ) {
        return false;
    }

    // Don't block AJAX requests
    if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
        return false;
    }

    // Don't block cron
    if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
        return false;
    }

    // Don't block REST API
    if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
        return false;
    }

    // Don't block the access page itself
    $request_uri = $_SERVER['REQUEST_URI'];
    if ( strpos( $request_uri, '/acces' ) === 0 || strpos( $request_uri, '/acces/' ) === 0 ) {
        return false;
    }

    return true;
}

/**
 * Redirect unauthorized users to access page
 */
function ewla_guard_site_access() {
    if ( ewla_should_block_access() ) {
        wp_redirect( home_url( '/acces' ) );
        exit;
    }
}
add_action( 'template_redirect', 'ewla_guard_site_access', 1 );
