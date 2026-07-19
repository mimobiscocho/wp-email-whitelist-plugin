<?php
/**
 * Email Templates Management
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get all email templates
 */
function ewla_get_email_templates() {
    $templates = get_option( 'ewla_email_templates', array() );
    if ( ! is_array( $templates ) ) {
        $templates = array();
    }
    return $templates;
}

/**
 * Save email template
 */
function ewla_save_email_template( $name, $subject, $content ) {
    $templates = ewla_get_email_templates();
    
    $template_id = sanitize_title( $name );
    
    $templates[ $template_id ] = array(
        'name' => sanitize_text_field( $name ),
        'subject' => sanitize_text_field( $subject ),
        'content' => wp_kses_post( $content ),
        'created' => current_time( 'mysql' ),
    );
    
    update_option( 'ewla_email_templates', $templates );
    
    return $template_id;
}

/**
 * Delete email template
 */
function ewla_delete_email_template( $template_id ) {
    $templates = ewla_get_email_templates();
    
    if ( isset( $templates[ $template_id ] ) ) {
        unset( $templates[ $template_id ] );
        update_option( 'ewla_email_templates', $templates );
        return true;
    }
    
    return false;
}

/**
 * Get single template
 */
function ewla_get_email_template( $template_id ) {
    $templates = ewla_get_email_templates();
    
    if ( isset( $templates[ $template_id ] ) ) {
        return $templates[ $template_id ];
    }
    
    return null;
}
