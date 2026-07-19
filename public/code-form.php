<?php
/**
 * Code Verification Form Handler
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handle code form submission
 */
function ewla_handle_code_form() {
    if ( ! isset( $_POST['ewla_code_submit'] ) ) {
        return;
    }
    
    if ( ! isset( $_POST['ewla_code_nonce'] ) || ! wp_verify_nonce( $_POST['ewla_code_nonce'], 'ewla_code_form' ) ) {
        return;
    }
    
    if ( ! session_id() ) {
        session_start();
    }
    
    $email = isset( $_SESSION['ewla_pending_email'] ) ? $_SESSION['ewla_pending_email'] : '';
    
    if ( ! $email ) {
        ewla_set_form_message( 'Session expirée', 'error' );
        return;
    }
    
    $code = isset( $_POST['code'] ) ? sanitize_text_field( $_POST['code'] ) : '';
    
    if ( empty( $code ) ) {
        ewla_set_form_message( 'Veuillez entrer le code', 'error' );
        return;
    }
    
    // Verify code
    $result = ewla_verify_code( $email, $code );
    
    if ( $result['success'] ) {
        // Authenticate user
        if ( ewla_authenticate_user( $email ) ) {
            unset( $_SESSION['ewla_pending_email'] );
            unset( $_SESSION['ewla_chosen_username'] );
            wp_redirect( home_url() );
            exit;
        } else {
            ewla_set_form_message( 'Échec de l\'authentification', 'error' );
        }
    } else {
        ewla_set_form_message( $result['error'], 'error' );
    }
}
add_action( 'init', 'ewla_handle_code_form', 20 );

/**
 * Render code form shortcode
 */
function ewla_code_form_shortcode() {
    if ( ! session_id() ) {
        session_start();
    }
    
    $email = isset( $_SESSION['ewla_pending_email'] ) ? $_SESSION['ewla_pending_email'] : '';
    
    if ( ! $email ) {
        return '<p>Session expirée. Veuillez réessayer.</p>';
    }
    
    ob_start();
    ?>
    <div class="ewla-code-form-container">
        <form method="post" class="ewla-code-form">
            <?php wp_nonce_field( 'ewla_code_form', 'ewla_code_nonce' ); ?>
            
            <p>
                <label for="code">Entrez le code à 6 chiffres envoyé à <?php echo esc_html( $email ); ?> :</label><br>
                <input type="text" 
                       name="code" 
                       id="code" 
                       maxlength="6" 
                       pattern="[0-9]{6}" 
                       required 
                       autocomplete="off"
                       placeholder="000000"
                       style="width: 100%; max-width: 200px; padding: 10px; font-size: 20px; text-align: center; letter-spacing: 5px;">
            </p>
            
            <p>
                <input type="submit" 
                       name="ewla_code_submit" 
                       value="Vérifier le code" 
                       style="padding: 10px 20px; font-size: 16px; cursor: pointer;">
            </p>
        </form>
        
        <p style="margin-top: 15px; font-size: 14px; color: #666;">
            Le code expire dans 10 minutes. Maximum 5 tentatives autorisées.
        </p>
    </div>
    <?php
    return ob_get_clean();
}
