<?php
/**
 * Email Whitelist Management
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get whitelist option name
 */
function ewla_get_whitelist_option() {
    return 'ewla_email_whitelist';
}

/**
 * Get all whitelisted emails
 */
function ewla_get_whitelist() {
    $whitelist = get_option( ewla_get_whitelist_option(), array() );
    if ( ! is_array( $whitelist ) ) {
        $whitelist = array();
    }
    return $whitelist;
}

/**
 * Add email to whitelist
 */
function ewla_add_to_whitelist( $email ) {
    $email = sanitize_email( strtolower( trim( $email ) ) );
    
    if ( ! is_email( $email ) ) {
        return false;
    }
    
    $whitelist = ewla_get_whitelist();
    
    if ( ! in_array( $email, $whitelist ) ) {
        $whitelist[] = $email;
        update_option( ewla_get_whitelist_option(), $whitelist );
    }
    
    return true;
}

/**
 * Remove email from whitelist
 */
function ewla_remove_from_whitelist( $email ) {
    $email = sanitize_email( strtolower( trim( $email ) ) );
    
    $whitelist = ewla_get_whitelist();
    $key = array_search( $email, $whitelist );
    
    if ( $key !== false ) {
        unset( $whitelist[ $key ] );
        $whitelist = array_values( $whitelist );
        update_option( ewla_get_whitelist_option(), $whitelist );
        return true;
    }
    
    return false;
}

/**
 * Check if email is whitelisted
 */
function ewla_is_email_whitelisted( $email ) {
    $email = sanitize_email( strtolower( trim( $email ) ) );
    $whitelist = ewla_get_whitelist();
    return in_array( $email, $whitelist );
}
