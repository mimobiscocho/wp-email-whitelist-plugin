<?php
/**
 * User Authentication and Management
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get or create user by email
 */
function ewla_get_or_create_user( $email ) {
    $email = sanitize_email( strtolower( trim( $email ) ) );
    
    // Check if user exists
    $user = get_user_by( 'email', $email );
    
    if ( $user ) {
        return $user;
    }
    
    // Check for chosen username in session
    if ( ! session_id() ) {
        session_start();
    }
    
    $chosen_username = isset( $_SESSION['ewla_chosen_username'] ) ? sanitize_user( $_SESSION['ewla_chosen_username'] ) : '';
    
    // Create new user
    if ( ! empty( $chosen_username ) ) {
        $username = $chosen_username;
    } else {
        $username = sanitize_user( str_replace( '@', '_', $email ) );
    }
    
    $password = wp_generate_password( 32, true, true );
    
    // Ensure unique username
    $base_username = $username;
    $counter = 1;
    while ( username_exists( $username ) ) {
        $username = $base_username . $counter;
        $counter++;
    }
    
    $user_id = wp_create_user( $username, $password, $email );
    
    if ( is_wp_error( $user_id ) ) {
        return false;
    }
    
    // Assign whitelist_user role
    $user = new WP_User( $user_id );
    $user->set_role( 'whitelist_user' );
    
    return $user;
}

/**
 * Authenticate user
 */
function ewla_authenticate_user( $email ) {
    $email = sanitize_email( strtolower( trim( $email ) ) );
    
    $user = ewla_get_or_create_user( $email );
    
    if ( ! $user ) {
        return false;
    }
    
    // Set current user
    wp_set_current_user( $user->ID, $user->user_login );
    
    // Set auth cookie (remember = true for persistence)
    wp_set_auth_cookie( $user->ID, true );
    
    // Set logged in cookie
    do_action( 'wp_login', $user->user_login, $user );
    
    return true;
}
