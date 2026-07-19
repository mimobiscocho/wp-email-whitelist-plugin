<?php
/**
 * Admin Whitelist Management Page
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Add admin menu
 */
function ewla_add_admin_menu() {
    add_menu_page(
        'Liste Blanche Email',
        'Liste Blanche Email',
        'manage_options',
        'email-whitelist',
        'ewla_render_admin_page',
        'dashicons-email',
        30
    );
}
add_action( 'admin_menu', 'ewla_add_admin_menu' );

/**
 * Handle form submissions
 */
function ewla_handle_admin_actions() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    
    // Add email
    if ( isset( $_POST['ewla_add_email'] ) && check_admin_referer( 'ewla_add_email' ) ) {
        $email = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
        if ( function_exists('ewla_add_to_whitelist') && ewla_add_to_whitelist( $email ) ) {
            add_settings_error( 'ewla_messages', 'ewla_message', 'Email ajouté avec succès', 'updated' );
        } else {
            add_settings_error( 'ewla_messages', 'ewla_message', 'Adresse email invalide ou impossible à ajouter', 'error' );
        }
    }
    
    // Bulk add emails
    if ( isset( $_POST['ewla_bulk_add'] ) && check_admin_referer( 'ewla_bulk_add' ) ) {
        $emails_text = isset( $_POST['bulk_emails'] ) ? $_POST['bulk_emails'] : '';
        $emails = array_filter( array_map( 'trim', explode( "\n", $emails_text ) ) );
        $added = 0;
        if ( function_exists('ewla_add_to_whitelist') ) {
            foreach ( $emails as $email ) {
                if ( ewla_add_to_whitelist( $email ) ) { $added++; }
            }
        }
        add_settings_error( 'ewla_messages', 'ewla_message', sprintf( '%d email(s) ajouté(s) avec succès', $added ), 'updated' );
    }
    
    // Import CSV/JSON
    if ( isset( $_POST['ewla_import'] ) && check_admin_referer( 'ewla_import' ) ) {
        if ( ! empty( $_FILES['import_file']['tmp_name'] ) ) {
            $file_content = file_get_contents( $_FILES['import_file']['tmp_name'] );
            $file_ext = pathinfo( $_FILES['import_file']['name'], PATHINFO_EXTENSION );
            
            $emails = array();
            if ( $file_ext === 'json' ) {
                $data = json_decode( $file_content, true );
                if ( is_array( $data ) ) { $emails = $data; }
            } elseif ( $file_ext === 'csv' ) {
                $lines = str_getcsv( $file_content, "\n" );
                foreach ( $lines as $line ) {
                    $row = str_getcsv( $line );
                    if ( ! empty( $row[0] ) ) { $emails[] = $row[0]; }
                }
            }
            
            $added = 0;
            if ( function_exists('ewla_add_to_whitelist') ) {
                foreach ( $emails as $email ) {
                    if ( ewla_add_to_whitelist( $email ) ) { $added++; }
                }
            }
            add_settings_error( 'ewla_messages', 'ewla_message', sprintf( '%d email(s) importé(s) avec succès', $added ), 'updated' );
        }
    }
    
    // Send bulk email
    if ( isset( $_POST['ewla_send_bulk'] ) && check_admin_referer( 'ewla_send_bulk' ) ) {
        $subject = isset( $_POST['email_subject'] ) ? sanitize_text_field( $_POST['email_subject'] ) : '';
        $message = isset( $_POST['email_message'] ) ? wp_kses_post( $_POST['email_message'] ) : '';
        
        $whitelist = function_exists('ewla_get_whitelist') ? ewla_get_whitelist() : array();
        $sent = 0;
        add_filter( 'wp_mail_content_type', function() { return 'text/html'; } );
        foreach ( $whitelist as $email ) {
            if ( wp_mail( $email, $subject, $message ) ) { $sent++; }
        }
        remove_filter( 'wp_mail_content_type', function() { return 'text/html'; } );
        add_settings_error( 'ewla_messages', 'ewla_message', sprintf( '%d email(s) envoyé(s) avec succès', $sent ), 'updated' );
    }
    
    // Remove email
    if ( isset( $_POST['ewla_remove_email'] ) && check_admin_referer( 'ewla_remove_email' ) ) {
        $email = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
        if ( function_exists('ewla_remove_from_whitelist') && ewla_remove_from_whitelist( $email ) ) {
            add_settings_error( 'ewla_messages', 'ewla_message', 'Email supprimé avec succès', 'updated' );
        }
    }
}
add_action( 'admin_init', 'ewla_handle_admin_actions' );

/**
 * Render admin page
 */
function ewla_render_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    
    // On récupère l'onglet actif depuis l'URL (par défaut : add)
    $active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'add';
    $base_url = '?page=email-whitelist';
    
    $whitelist = function_exists('ewla_get_whitelist') ? ewla_get_whitelist() : array();
    wp_enqueue_editor();
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        
        <?php settings_errors( 'ewla_messages' ); ?>
        
        <h2 class="nav-tab-wrapper">
            <a href="<?php echo $base_url; ?>&tab=add" class="nav-tab <?php echo $active_tab == 'add' ? 'nav-tab-active' : ''; ?>">Ajouter</a>
            <a href="<?php echo $base_url; ?>&tab=bulk" class="nav-tab <?php echo $active_tab == 'bulk' ? 'nav-tab-active' : ''; ?>">Ajout en masse</a>
            <a href="<?php echo $base_url; ?>&tab=import" class="nav-tab <?php echo $active_tab == 'import' ? 'nav-tab-active' : ''; ?>">Importer</a>
            <a href="<?php echo $base_url; ?>&tab=send" class="nav-tab <?php echo $active_tab == 'send' ? 'nav-tab-active' : ''; ?>">Envoyer email</a>
            <a href="<?php echo $base_url; ?>&tab=list" class="nav-tab <?php echo $active_tab == 'list' ? 'nav-tab-active' : ''; ?>">Liste</a>
            <a href="<?php echo $base_url; ?>&tab=message" class="nav-tab <?php echo $active_tab == 'message' ? 'nav-tab-active' : ''; ?>">Message sidebar</a>
            <a href="<?php echo $base_url; ?>&tab=hide-users" class="nav-tab <?php echo $active_tab == 'hide-users' ? 'nav-tab-active' : ''; ?>">Masquer utilisateurs</a>
        </h2>

        <div style="max-width: 1000px; margin-top: 20px;">
            
            <?php if ( $active_tab == 'add' ) : ?>
                <!-- Tab: Add Single -->
                <div>
                    <h2>Ajouter un email</h2>
                    <form method="post" action="">
                        <?php wp_nonce_field( 'ewla_add_email' ); ?>
                        <table class="form-table">
                            <tr>
                                <th scope="row"><label for="email">Adresse email</label></th>
                                <td><input type="email" name="email" id="email" class="regular-text" placeholder="exemple@email.com" required></td>
                            </tr>
                        </table>
                        <p class="submit"><input type="submit" name="ewla_add_email" class="button button-primary" value="Ajouter l'email"></p>
                    </form>
                </div>

            <?php elseif ( $active_tab == 'bulk' ) : ?>
                <!-- Tab: Bulk Add -->
                <div>
                    <h2>Ajouter plusieurs emails</h2>
                    <form method="post" action="">
                        <?php wp_nonce_field( 'ewla_bulk_add' ); ?>
                        <p>
                            <label for="bulk_emails">Entrez les emails (un par ligne) :</label><br>
                            <textarea name="bulk_emails" id="bulk_emails" rows="10" style="width: 100%; max-width: 600px;" placeholder="email1@example.com&#10;email2@example.com"></textarea>
                        </p>
                        <p class="submit"><input type="submit" name="ewla_bulk_add" class="button button-primary" value="Ajouter tous les emails"></p>
                    </form>
                </div>

            <?php elseif ( $active_tab == 'import' ) : ?>
                <!-- Tab: Import CSV/JSON -->
                <div>
                    <h2>Importer depuis un fichier</h2>
                    <form method="post" action="" enctype="multipart/form-data">
                        <?php wp_nonce_field( 'ewla_import' ); ?>
                        <p>
                            <label for="import_file">Fichier CSV ou JSON :</label><br>
                            <input type="file" name="import_file" id="import_file" accept=".csv,.json" required>
                        </p>
                        <p class="submit"><input type="submit" name="ewla_import" class="button button-primary" value="Importer"></p>
                    </form>
                </div>

            <?php elseif ( $active_tab == 'send' ) : ?>
                <!-- Tab: Send Bulk Email -->
                <div>
                    <?php 
                    if ( defined( 'EWLA_PLUGIN_DIR' ) ) {
                        $send_email_file = EWLA_PLUGIN_DIR . 'admin/send-email-tab.php';
                        if ( file_exists( $send_email_file ) ) {
                            require_once $send_email_file; 
                        } else {
                            echo '<div class="notice notice-error inline"><p><strong>Erreur :</strong> Fichier d\'envoi introuvable.</p></div>';
                        }
                    }
                    ?>
                </div>

            <?php elseif ( $active_tab == 'list' ) : ?>
                <!-- Tab: List -->
                <div>
                    <h2>Emails autorisés (<?php echo count($whitelist); ?>)</h2>
                    <?php if ( empty( $whitelist ) ) : ?>
                        <p>Aucun email dans la liste blanche.</p>
                    <?php else : ?>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th scope="col" class="manage-column" style="width: 60%;">Email</th>
                                    <th scope="col" class="manage-column" style="width: 40%;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $whitelist as $email ) : ?>
                                    <tr>
                                        <td><?php echo esc_html( $email ); ?></td>
                                        <td>
                                            <form method="post" action="" style="display: inline;">
                                                <?php wp_nonce_field( 'ewla_remove_email' ); ?>
                                                <input type="hidden" name="email" value="<?php echo esc_attr( $email ); ?>">
                                                <input type="submit" name="ewla_remove_email" class="button button-small" value="Supprimer" onclick="return confirm('Supprimer cet email ?');">
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

            <?php elseif ( $active_tab == 'message' ) : ?>
                <!-- Tab: Sidebar Message -->
                <div>
                    <h2>Message personnalisé de la sidebar</h2>
                    <?php
                    if ( function_exists( 'ewla_get_sidebar_message' ) ) {
                        if ( isset( $_POST['ewla_save_sidebar_message'] ) && check_admin_referer( 'ewla_save_sidebar_message' ) ) {
                            $message = isset( $_POST['sidebar_message'] ) ? $_POST['sidebar_message'] : '';
                            if ( ewla_save_sidebar_message( $message ) ) {
                                echo '<div class="notice notice-success"><p>Message sauvegardé !</p></div>';
                            }
                        }
                        $current_message = ewla_get_sidebar_message();
                    ?>
                    <form method="post" action="">
                        <?php wp_nonce_field( 'ewla_save_sidebar_message' ); ?>
                        <table class="form-table">
                            <tr>
                                <td>
                                    <?php
                                    wp_editor( $current_message, 'sidebar_message', array(
                                        'textarea_name' => 'sidebar_message',
                                        'textarea_rows' => 8,
                                        'media_buttons' => false,
                                        'teeny'         => true
                                    ));
                                    ?>
                                </td>
                            </tr>
                        </table>
                        <p class="submit"><input type="submit" name="ewla_save_sidebar_message" class="button button-primary" value="Sauvegarder le message"></p>
                    </form>
                    <?php } else { echo '<p style="color:red;">Erreur: Fonctionnalité non chargée.</p>'; } ?>
                </div>

            <?php elseif ( $active_tab == 'hide-users' ) : ?>
                <!-- Tab: Hide Users -->
                <div>
                    <h2>Masquer des utilisateurs de la liste publique</h2>
                    <?php
                    if ( function_exists( 'ewla_get_hidden_users' ) ) {
                        if ( isset( $_POST['ewla_save_hidden_users'] ) && check_admin_referer( 'ewla_save_hidden_users' ) ) {
                            $hidden_users = isset( $_POST['hidden_users'] ) ? $_POST['hidden_users'] : array();
                            if ( ewla_save_hidden_users( $hidden_users ) ) {
                                echo '<div class="notice notice-success"><p>Liste mise à jour !</p></div>';
                            }
                        }
                        
                        $all_users = get_users( array( 'role' => 'whitelist_user', 'orderby' => 'display_name', 'order' => 'ASC' ) );
                        $hidden_user_ids = ewla_get_hidden_users();
                    ?>
                    <?php if ( empty( $all_users ) ) : ?>
                        <p>Aucun utilisateur trouvé.</p>
                    <?php else : ?>
                        <form method="post" action="">
                            <?php wp_nonce_field( 'ewla_save_hidden_users' ); ?>
                            <table class="wp-list-table widefat fixed striped">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">Masquer</th>
                                        <th>Nom d'utilisateur</th>
                                        <th>Email</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $all_users as $user ) : ?>
                                        <tr>
                                            <td style="text-align: center;">
                                                <input type="checkbox" name="hidden_users[]" value="<?php echo $user->ID; ?>" <?php checked( in_array( $user->ID, $hidden_user_ids ) ); ?>>
                                            </td>
                                            <td><strong><?php echo esc_html( $user->display_name ); ?></strong></td>
                                            <td><?php echo esc_html( $user->user_email ); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <p class="submit"><input type="submit" name="ewla_save_hidden_users" class="button button-primary" value="Sauvegarder les modifications"></p>
                        </form>
                    <?php endif; } else { echo '<p style="color:red;">Erreur: Fonctionnalité non chargée.</p>'; } ?>
                </div>
            <?php endif; ?>
            
        </div>
    </div>
    <?php
}