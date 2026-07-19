<?php
/**
 * Shortcode to display users list with exclusion support
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get list of hidden user IDs
 */
function ewla_get_hidden_users() {
    return get_option( 'ewla_hidden_users', array() );
}

/**
 * Save list of hidden user IDs
 */
function ewla_save_hidden_users( $user_ids ) {
    return update_option( 'ewla_hidden_users', array_map( 'intval', $user_ids ) );
}

/**
 * Display list of whitelisted users (excluding hidden ones)
 * Usage: [whitelist_users_list]
 */
function ewla_users_list_shortcode() {
    // Get all users with whitelist_user role
    $args = array(
        'role' => 'whitelist_user',
        'orderby' => 'registered',
        'order' => 'DESC'
    );
    
    $all_users = get_users( $args );
    
    // Filter out hidden users
    $hidden_user_ids = ewla_get_hidden_users();
    $users = array_filter( $all_users, function( $user ) use ( $hidden_user_ids ) {
        return ! in_array( $user->ID, $hidden_user_ids );
    });
    
    if ( empty( $users ) ) {
        return '<p style="color: #717171; font-family: monospace;">Aucun utilisateur pour le moment.</p>';
    }
    
    // Build HTML output
    $output = '<div style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; max-width: 42rem; margin: 0 auto;">';
    $output .= '<div style="margin-bottom: 1.5rem;">';
    $output .= '<h2 style="font-size: 1.5rem; font-weight: 700; color: #353535; margin-bottom: 0.5rem;">mes amis</h2>';
    $output .= '<p style="color: #717171; font-size: 0.875rem;">Total : ' . count($users) . '</p>';
    $output .= '</div>';
    
    // Users list
    $output .= '<div style="display: grid; gap: 1rem;">';
    
    foreach ( $users as $user ) {
        $user_name = esc_html( $user->display_name );
        $registered = date( 'j F Y', strtotime( $user->user_registered ) );
        
        $output .= '<div style="background: #ffffff; border: 1px solid #e0e0e0; padding: 1.25rem; border-radius: 0.25rem;">';
        $output .= '<div style="font-size: 1rem; font-weight: 600; color: #353535; margin-bottom: 0.25rem;">' . $user_name . '</div>';
        $output .= '<div style="font-size: 0.875rem; color: #717171;">Membre depuis le ' . $registered . '</div>';
        $output .= '</div>';
    }
    
    $output .= '</div>';
    $output .= '</div>';
    
    return $output;
}

add_shortcode( 'whitelist_users_list', 'ewla_users_list_shortcode' );
