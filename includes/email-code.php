<?php
/**
 * Email Code Generation and Verification
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Generate a 6-digit code
 */
function ewla_generate_code() {
    return str_pad( random_int( 100000, 999999 ), 6, '0', STR_PAD_LEFT );
}

/**
 * Store hashed code with expiration
 */
function ewla_store_code( $email, $code ) {
    $email = sanitize_email( strtolower( trim( $email ) ) );
    $hashed_code = password_hash( $code, PASSWORD_DEFAULT );
    
    $data = array(
        'hash' => $hashed_code,
        'attempts' => 0,
        'timestamp' => time(),
    );
    
    // Store for 10 minutes
    set_transient( 'ewla_code_' . md5( $email ), $data, 10 * MINUTE_IN_SECONDS );
    
    return true;
}

/**
 * Get stored code data
 */
function ewla_get_code_data( $email ) {
    $email = sanitize_email( strtolower( trim( $email ) ) );
    $data = get_transient( 'ewla_code_' . md5( $email ) );
    
    if ( $data === false ) {
        return null;
    }
    
    return $data;
}

/**
 * Verify code
 */
function ewla_verify_code( $email, $code ) {
    $email = sanitize_email( strtolower( trim( $email ) ) );
    $data = ewla_get_code_data( $email );
    
    if ( $data === null ) {
        return array(
            'success' => false,
            'error' => 'Code expiré ou introuvable',
        );
    }
    
    // Check attempts
    if ( $data['attempts'] >= 5 ) {
        delete_transient( 'ewla_code_' . md5( $email ) );
        return array(
            'success' => false,
            'error' => 'Trop de tentatives',
        );
    }
    
    // Increment attempts
    $data['attempts']++;
    set_transient( 'ewla_code_' . md5( $email ), $data, 10 * MINUTE_IN_SECONDS );
    
    // Verify code
    if ( password_verify( $code, $data['hash'] ) ) {
        delete_transient( 'ewla_code_' . md5( $email ) );
        return array(
            'success' => true,
        );
    }
    
    return array(
        'success' => false,
        'error' => 'Code invalide',
    );
}

/**
 * Send access code email
 */
function ewla_send_code_email( $email, $code ) {
    $subject = 'Votre code d\'accès';
    $message = sprintf(
        "Votre code d'accès est : %s\n\nCe code expirera dans 10 minutes.",
        $code
    );
    
    return wp_mail( $email, $subject, $message );
}

/**
 * Delete code
 */
function ewla_delete_code( $email ) {
    $email = sanitize_email( strtolower( trim( $email ) ) );
    delete_transient( 'ewla_code_' . md5( $email ) );
}
