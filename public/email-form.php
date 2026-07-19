<?php
/**
 * Email Input Form Handler
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handle email form submission
 */
function ewla_handle_email_form() {
    if ( ! isset( $_POST['ewla_email_submit'] ) ) {
        return;
    }
    
    if ( ! isset( $_POST['ewla_email_nonce'] ) || ! wp_verify_nonce( $_POST['ewla_email_nonce'], 'ewla_email_form' ) ) {
        return;
    }
    
    $email = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
    $username = isset( $_POST['username'] ) ? sanitize_user( $_POST['username'] ) : '';
    
    if ( ! is_email( $email ) ) {
        ewla_set_form_message( 'Adresse email invalide', 'error' );
        return;
    }
    
    if ( ! ewla_is_email_whitelisted( $email ) ) {
        ewla_set_form_message( 'Email non autorisé', 'error' );
        return;
    }
    
    // Generate and send code
    $code = ewla_generate_code();
    ewla_store_code( $email, $code );
    
    $mail_sent = ewla_send_code_email( $email, $code );
    
    // Store email and username in session
    if ( ! session_id() ) {
        session_start();
    }
    $_SESSION['ewla_pending_email'] = $email;
    
    if ( ! empty( $username ) ) {
        $_SESSION['ewla_chosen_username'] = $username;
    }
    
    if ( $mail_sent ) {
        ewla_set_form_message( 'Code d\'accès envoyé à votre email', 'success' );
    } else {
        ewla_set_form_message( 'Échec de l\'envoi de l\'email. Vérifiez la configuration SMTP.', 'error' );
    }
}
add_action( 'init', 'ewla_handle_email_form' );

/**
 * Handle check email (step 1)
 */
function ewla_handle_check_email() {
    if ( ! isset( $_POST['ewla_check_email'] ) ) {
        return;
    }
    
    if ( ! isset( $_POST['ewla_check_nonce'] ) || ! wp_verify_nonce( $_POST['ewla_check_nonce'], 'ewla_check_email' ) ) {
        return;
    }
    
    $email = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
    
    if ( ! is_email( $email ) ) {
        ewla_set_form_message( 'Adresse email invalide', 'error' );
        return;
    }
    
    if ( ! ewla_is_email_whitelisted( $email ) ) {
        ewla_set_form_message( 'Email non autorisé', 'error' );
        return;
    }
    
    // Email is valid and whitelisted, check if user exists
    $existing_user = get_user_by( 'email', $email );
    
    if ( $existing_user ) {
        // User exists, send code directly
        $code = ewla_generate_code();
        ewla_store_code( $email, $code );
        $mail_sent = ewla_send_code_email( $email, $code );
        
        if ( ! session_id() ) {
            session_start();
        }
        $_SESSION['ewla_pending_email'] = $email;
        
        if ( $mail_sent ) {
            ewla_set_form_message( 'Code d\'accès envoyé à votre email', 'success' );
        } else {
            ewla_set_form_message( 'Échec de l\'envoi de l\'email.', 'error' );
        }
    }
    // If user doesn't exist, the form will show the username field
}
add_action( 'init', 'ewla_handle_check_email' );

/**
 * Set form message
 */
function ewla_set_form_message( $message, $type = 'info' ) {
    if ( ! session_id() ) {
        session_start();
    }
    $_SESSION['ewla_form_message'] = array(
        'text' => $message,
        'type' => $type,
    );
}

/**
 * Get and clear form message
 */
function ewla_get_form_message() {
    if ( ! session_id() ) {
        session_start();
    }
    
    if ( isset( $_SESSION['ewla_form_message'] ) ) {
        $message = $_SESSION['ewla_form_message'];
        unset( $_SESSION['ewla_form_message'] );
        return $message;
    }
    
    return null;
}

/**
 * Render email form shortcode
 */
function ewla_email_form_shortcode() {
    if ( ! session_id() ) {
        session_start();
    }
    
    $pending_email = isset( $_SESSION['ewla_pending_email'] ) ? $_SESSION['ewla_pending_email'] : '';
    $message = ewla_get_form_message();
    
    ob_start();
    ?>
    <div class="ewla-form-container">
        <?php if ( $message ) : ?>
            <div class="ewla-message ewla-message-<?php echo esc_attr( $message['type'] ); ?>">
                <?php echo esc_html( $message['text'] ); ?>
            </div>
        <?php endif; ?>
        
        <?php if ( $pending_email ) : ?>
            <?php echo ewla_code_form_shortcode(); ?>
        <?php else : ?>
            <?php
            // Check if we need to ask for username after validation
            $show_username = false;
            $email_value = '';
            
            // Only show username field if email was submitted, is whitelisted, and user doesn't exist
            if ( isset( $_POST['ewla_check_email'] ) && check_admin_referer( 'ewla_check_email', 'ewla_check_nonce' ) ) {
                $email_check = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
                
                if ( is_email( $email_check ) && ewla_is_email_whitelisted( $email_check ) ) {
                    $existing_user = get_user_by( 'email', $email_check );
                    if ( ! $existing_user ) {
                        $show_username = true;
                        $email_value = $email_check;
                    }
                }
            }
            ?>
            
            <form method="post" class="ewla-email-form">
                <?php 
                if ( $show_username ) {
                    wp_nonce_field( 'ewla_email_form', 'ewla_email_nonce' );
                } else {
                    wp_nonce_field( 'ewla_check_email', 'ewla_check_nonce' );
                }
                ?>
                
                <p>
                    <label for="email">Entrez votre adresse email :</label><br>
                    <input type="email" 
                           name="email" 
                           id="email" 
                           required 
                           <?php echo $show_username ? 'readonly' : ''; ?>
                           placeholder="exemple@email.com"
                           value="<?php echo esc_attr( $email_value ); ?>"
                           style="width: 100%; max-width: 400px; padding: 10px; font-size: 16px;">
                </p>
                
                <?php if ( $show_username ) : ?>
                    <p>
                        <label for="username">Choisissez votre nom d'utilisateur :</label><br>
                        <input type="text" 
                               name="username" 
                               id="username" 
                               maxlength="60" 
                               placeholder="Ex: JohnDoe"
                               required
                               style="width: 100%; max-width: 400px; padding: 10px; font-size: 16px;">
                        <br><small>Vous pourrez utiliser ce nom pour vous connecter</small>
                    </p>
                    <input type="hidden" name="ewla_email_submit" value="1">
                    <p>
                        <input type="submit" 
                               value="Créer mon compte et recevoir le code" 
                               style="padding: 10px 20px; font-size: 16px; cursor: pointer;">
                    </p>
                <?php else : ?>
                    <input type="hidden" name="ewla_check_email" value="1">
                    <p>
                        <input type="submit" 
                               value="Continuer" 
                               style="padding: 10px 20px; font-size: 16px; cursor: pointer;">
                    </p>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
    
    <style>
        .ewla-form-container {
            max-width: 500px;
            margin: 20px auto;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .ewla-message {
            padding: 10px 15px;
            margin-bottom: 20px;
            border-radius: 3px;
            font-weight: 500;
        }
        .ewla-message-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .ewla-message-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .ewla-email-form label,
        .ewla-code-form label {
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
        }
        .ewla-email-form small {
            color: #666;
            font-size: 12px;
        }
    </style>
    <?php
    return ob_get_clean();
}
add_shortcode( 'email_access_form', 'ewla_email_form_shortcode' );
