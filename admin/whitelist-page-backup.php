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
        
        if ( ewla_add_to_whitelist( $email ) ) {
            add_settings_error(
                'ewla_messages',
                'ewla_message',
                'Email ajouté avec succès',
                'updated'
            );
        } else {
            add_settings_error(
                'ewla_messages',
                'ewla_message',
                'Adresse email invalide',
                'error'
            );
        }
    }
    
    // Bulk add emails
    if ( isset( $_POST['ewla_bulk_add'] ) && check_admin_referer( 'ewla_bulk_add' ) ) {
        $emails_text = isset( $_POST['bulk_emails'] ) ? $_POST['bulk_emails'] : '';
        $emails = array_filter( array_map( 'trim', explode( "\n", $emails_text ) ) );
        
        $added = 0;
        foreach ( $emails as $email ) {
            if ( ewla_add_to_whitelist( $email ) ) {
                $added++;
            }
        }
        
        add_settings_error(
            'ewla_messages',
            'ewla_message',
            sprintf( '%d email(s) ajouté(s) avec succès', $added ),
            'updated'
        );
    }
    
    // Import CSV/JSON
    if ( isset( $_POST['ewla_import'] ) && check_admin_referer( 'ewla_import' ) ) {
        if ( ! empty( $_FILES['import_file']['tmp_name'] ) ) {
            $file_content = file_get_contents( $_FILES['import_file']['tmp_name'] );
            $file_ext = pathinfo( $_FILES['import_file']['name'], PATHINFO_EXTENSION );
            
            $emails = array();
            
            if ( $file_ext === 'json' ) {
                $data = json_decode( $file_content, true );
                if ( is_array( $data ) ) {
                    $emails = $data;
                }
            } elseif ( $file_ext === 'csv' ) {
                $lines = str_getcsv( $file_content, "\n" );
                foreach ( $lines as $line ) {
                    $row = str_getcsv( $line );
                    if ( ! empty( $row[0] ) ) {
                        $emails[] = $row[0];
                    }
                }
            }
            
            $added = 0;
            foreach ( $emails as $email ) {
                if ( ewla_add_to_whitelist( $email ) ) {
                    $added++;
                }
            }
            
            add_settings_error(
                'ewla_messages',
                'ewla_message',
                sprintf( '%d email(s) importé(s) avec succès', $added ),
                'updated'
            );
        }
    }
    
    // Send bulk email
    if ( isset( $_POST['ewla_send_bulk'] ) && check_admin_referer( 'ewla_send_bulk' ) ) {
        $subject = isset( $_POST['email_subject'] ) ? sanitize_text_field( $_POST['email_subject'] ) : '';
        $message = isset( $_POST['email_message'] ) ? wp_kses_post( $_POST['email_message'] ) : '';
        
        $whitelist = ewla_get_whitelist();
        $sent = 0;
        
        // Set email content type to HTML
        add_filter( 'wp_mail_content_type', function() { return 'text/html'; } );
        
        foreach ( $whitelist as $email ) {
            if ( wp_mail( $email, $subject, $message ) ) {
                $sent++;
            }
        }
        
        // Reset content type
        remove_filter( 'wp_mail_content_type', function() { return 'text/html'; } );
        
        add_settings_error(
            'ewla_messages',
            'ewla_message',
            sprintf( '%d email(s) envoyé(s) avec succès', $sent ),
            'updated'
        );
    }
    
    // Remove email
    if ( isset( $_POST['ewla_remove_email'] ) && check_admin_referer( 'ewla_remove_email' ) ) {
        $email = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
        
        if ( ewla_remove_from_whitelist( $email ) ) {
            add_settings_error(
                'ewla_messages',
                'ewla_message',
                'Email supprimé avec succès',
                'updated'
            );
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
    
    $whitelist = ewla_get_whitelist();
    
    // Add TinyMCE editor
    wp_enqueue_editor();
    
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        
        <?php settings_errors( 'ewla_messages' ); ?>
        
        <div style="max-width: 1200px;">
            
            <!-- Tabs -->
            <h2 class="nav-tab-wrapper">
                <a href="#tab-add" class="nav-tab nav-tab-active" onclick="switchTab(event, 'tab-add')">Ajouter</a>
                <a href="#tab-bulk" class="nav-tab" onclick="switchTab(event, 'tab-bulk')">Ajout en masse</a>
                <a href="#tab-import" class="nav-tab" onclick="switchTab(event, 'tab-import')">Importer</a>
                <a href="#tab-send" class="nav-tab" onclick="switchTab(event, 'tab-send')">Envoyer email</a>
                <a href="#tab-list" class="nav-tab" onclick="switchTab(event, 'tab-list')">Liste</a>
            </h2>
            
            <!-- Tab: Add Single -->
            <div id="tab-add" class="tab-content">
                <h2>Ajouter un email</h2>
                <form method="post" action="">
                    <?php wp_nonce_field( 'ewla_add_email' ); ?>
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="email">Adresse email</label>
                            </th>
                            <td>
                                <input type="email" 
                                       name="email" 
                                       id="email" 
                                       class="regular-text" 
                                       placeholder="exemple@email.com"
                                       required>
                            </td>
                        </tr>
                    </table>
                    <p class="submit">
                        <input type="submit" 
                               name="ewla_add_email" 
                               class="button button-primary" 
                               value="Ajouter l'email">
                    </p>
                </form>
            </div>
            
            <!-- Tab: Bulk Add -->
            <div id="tab-bulk" class="tab-content" style="display:none;">
                <h2>Ajouter plusieurs emails</h2>
                <form method="post" action="">
                    <?php wp_nonce_field( 'ewla_bulk_add' ); ?>
                    <p>
                        <label for="bulk_emails">Entrez les emails (un par ligne) :</label><br>
                        <textarea name="bulk_emails" 
                                  id="bulk_emails" 
                                  rows="10" 
                                  style="width: 100%; max-width: 600px;"
                                  placeholder="email1@example.com&#10;email2@example.com&#10;email3@example.com"></textarea>
                    </p>
                    <p class="submit">
                        <input type="submit" 
                               name="ewla_bulk_add" 
                               class="button button-primary" 
                               value="Ajouter tous les emails">
                    </p>
                </form>
            </div>
            
            <!-- Tab: Import CSV/JSON -->
            <div id="tab-import" class="tab-content" style="display:none;">
                <h2>Importer depuis un fichier</h2>
                <form method="post" action="" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'ewla_import' ); ?>
                    <p>
                        <label for="import_file">Fichier CSV ou JSON :</label><br>
                        <input type="file" 
                               name="import_file" 
                               id="import_file" 
                               accept=".csv,.json"
                               required>
                    </p>
                    <p><strong>Format CSV :</strong> Un email par ligne<br>
                       <code>email1@example.com<br>email2@example.com</code></p>
                    <p><strong>Format JSON :</strong> Tableau d'emails<br>
                       <code>["email1@example.com", "email2@example.com"]</code></p>
                    <p class="submit">
                        <input type="submit" 
                               name="ewla_import" 
                               class="button button-primary" 
                               value="Importer">
                    </p>
                </form>
            </div>
            
            <!-- Tab: Send Bulk Email -->
            <div id="tab-send" class="tab-content" style="display:none;">
                <h2>Envoyer un email à tous les utilisateurs whitelistés</h2>
                <p><strong>Note :</strong> Vous pouvez utiliser du HTML pour formater votre email (gras, italique, liens, images, etc.)</p>
                <form method="post" action="">
                    <?php wp_nonce_field( 'ewla_send_bulk' ); ?>
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="email_subject">Sujet</label>
                            </th>
                            <td>
                                <input type="text" 
                                       name="email_subject" 
                                       id="email_subject" 
                                       class="regular-text" 
                                       required>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="email_message">Message</label>
                            </th>
                            <td>
                                <?php
                                wp_editor( '', 'email_message', array(
                                    'textarea_name' => 'email_message',
                                    'textarea_rows' => 15,
                                    'teeny' => false,
                                    'media_buttons' => true,
                                    'tinymce' => array(
                                        'toolbar1' => 'formatselect,bold,italic,underline,strikethrough,|,bullist,numlist,blockquote,|,link,unlink,|,forecolor,backcolor,|,alignleft,aligncenter,alignright,|,undo,redo',
                                        'toolbar2' => 'fontselect,fontsizeselect,|,outdent,indent,|,pastetext,removeformat,|,charmap,|,fullscreen,code'
                                    )
                                ) );
                                ?>
                                <p class="description">Utilisez l'éditeur pour créer un email HTML avec mise en forme, couleurs, liens et images.</p>
                            </td>
                        </tr>
                    </table>
                    <p class="submit">
                        <input type="submit" 
                               name="ewla_send_bulk" 
                               class="button button-primary" 
                               value="Envoyer à tous (<?php echo count($whitelist); ?> emails)"
                               onclick="return confirm('Envoyer cet email à <?php echo count($whitelist); ?> destinataires ?');">
                    </p>
                </form>
            </div>
            
            <!-- Tab: List -->
            <div id="tab-list" class="tab-content" style="display:none;">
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
                                            <input type="submit" 
                                                   name="ewla_remove_email" 
                                                   class="button button-small" 
                                                   value="Supprimer"
                                                   onclick="return confirm('Supprimer cet email ?');">
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
        </div>
    </div>
    
    <script>
    function switchTab(evt, tabName) {
        var i, tabcontent, tablinks;
        
        tabcontent = document.getElementsByClassName("tab-content");
        for (i = 0; i < tabcontent.length; i++) {
            tabcontent[i].style.display = "none";
        }
        
        tablinks = document.getElementsByClassName("nav-tab");
        for (i = 0; i < tablinks.length; i++) {
            tablinks[i].className = tablinks[i].className.replace(" nav-tab-active", "");
        }
        
        document.getElementById(tabName).style.display = "block";
        evt.currentTarget.className += " nav-tab-active";
        evt.preventDefault();
    }
    </script>
    <?php
}
