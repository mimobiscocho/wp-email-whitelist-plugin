<?php
/**
 * Send Email Tab with Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Handle template save
if ( isset( $_POST['ewla_save_template'] ) && check_admin_referer( 'ewla_save_template' ) ) {
    $template_name = isset( $_POST['template_name'] ) ? sanitize_text_field( $_POST['template_name'] ) : '';
    $template_subject = isset( $_POST['template_subject'] ) ? sanitize_text_field( $_POST['template_subject'] ) : '';
    $template_content = isset( $_POST['template_content'] ) ? wp_kses_post( $_POST['template_content'] ) : '';
    
    if ( ! empty( $template_name ) && ! empty( $template_subject ) ) {
        ewla_save_email_template( $template_name, $template_subject, $template_content );
        add_settings_error(
            'ewla_messages',
            'ewla_message',
            'Template sauvegardé avec succès',
            'updated'
        );
    }
}

// Handle template delete
if ( isset( $_POST['ewla_delete_template'] ) && check_admin_referer( 'ewla_delete_template' ) ) {
    $template_id = isset( $_POST['template_id'] ) ? sanitize_text_field( $_POST['template_id'] ) : '';
    
    if ( ewla_delete_email_template( $template_id ) ) {
        add_settings_error(
            'ewla_messages',
            'ewla_message',
            'Template supprimé avec succès',
            'updated'
        );
    }
}

$templates = ewla_get_email_templates();
$whitelist = ewla_get_whitelist();
?>

<div style="display: flex; gap: 20px;">
    <!-- Main Email Form -->
    <div style="flex: 1;">
        <h2>Envoyer un email à tous les utilisateurs whitelistés</h2>
        <p><strong>Note :</strong> Vous pouvez utiliser du HTML pour formater votre email (gras, italique, liens, images, etc.)</p>
        <form method="post" action="" id="bulk-email-form">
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
                
                <button type="button" 
                        class="button" 
                        onclick="openSaveTemplateModal()"
                        style="margin-left: 10px;">
                    💾 Sauvegarder comme template
                </button>
            </p>
        </form>
    </div>
    
    <!-- Templates Sidebar -->
    <div style="width: 300px; background: #f8f9fa; padding: 20px; border-radius: 5px;">
        <h3 style="margin-top: 0;">📚 Templates sauvegardés</h3>
        
        <?php if ( empty( $templates ) ) : ?>
            <p style="color: #666; font-size: 13px;">Aucun template sauvegardé.<br>Créez un email et sauvegardez-le comme template.</p>
        <?php else : ?>
            <div style="max-height: 600px; overflow-y: auto;">
                <?php foreach ( $templates as $template_id => $template ) : ?>
                    <div style="background: white; padding: 12px; margin-bottom: 10px; border-radius: 4px; border: 1px solid #ddd;">
                        <strong style="display: block; margin-bottom: 5px; font-size: 14px;">
                            <?php echo esc_html( $template['name'] ); ?>
                        </strong>
                        <small style="color: #666; display: block; margin-bottom: 8px; font-size: 12px;">
                            <?php echo esc_html( $template['subject'] ); ?>
                        </small>
                        <div style="display: flex; gap: 5px;">
                            <button type="button" 
                                    class="button button-small" 
                                    onclick='loadTemplate(<?php echo json_encode( $template ); ?>)'>
                                Charger
                            </button>
                            <form method="post" style="display: inline; margin: 0;">
                                <?php wp_nonce_field( 'ewla_delete_template' ); ?>
                                <input type="hidden" name="template_id" value="<?php echo esc_attr( $template_id ); ?>">
                                <button type="submit" 
                                        name="ewla_delete_template" 
                                        class="button button-small"
                                        onclick="return confirm('Supprimer ce template ?');"
                                        style="color: #dc3232;">
                                    Supprimer
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Save Template Modal -->
<div id="save-template-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.7); z-index: 999999; align-items: center; justify-content: center;">
    <div style="background: white; padding: 30px; border-radius: 8px; max-width: 500px; width: 90%;">
        <h2 style="margin-top: 0;">Sauvegarder comme template</h2>
        <form method="post">
            <?php wp_nonce_field( 'ewla_save_template' ); ?>
            <p>
                <label for="template_name" style="font-weight: bold;">Nom du template :</label><br>
                <input type="text" 
                       name="template_name" 
                       id="template_name" 
                       class="regular-text" 
                       placeholder="Ex: Newsletter hebdomadaire"
                       required
                       style="width: 100%;">
            </p>
            <input type="hidden" name="template_subject" id="modal_template_subject">
            <input type="hidden" name="template_content" id="modal_template_content">
            
            <p style="margin-top: 20px;">
                <button type="submit" name="ewla_save_template" class="button button-primary">
                    Sauvegarder
                </button>
                <button type="button" class="button" onclick="closeSaveTemplateModal()">
                    Annuler
                </button>
            </p>
        </form>
    </div>
</div>
<script>
function openSaveTemplateModal() {
    var subject = document.getElementById('email_subject').value;
    var content = '';
    
    // Get content from TinyMCE or textarea
    if (typeof tinymce !== 'undefined' && tinymce.get('email_message')) {
        content = tinymce.get('email_message').getContent();
    } else {
        content = document.getElementById('email_message').value;
    }
    
    if (!subject || !content) {
        alert('Veuillez remplir le sujet et le message avant de sauvegarder');
        return;
    }
    
    document.getElementById('modal_template_subject').value = subject;
    document.getElementById('modal_template_content').value = content;
    document.getElementById('save-template-modal').style.display = 'flex';
}

function closeSaveTemplateModal() {
    document.getElementById('save-template-modal').style.display = 'none';
}

function loadTemplate(template) {
    document.getElementById('email_subject').value = template.subject;
    
    // Set content in TinyMCE or textarea
    if (typeof tinymce !== 'undefined' && tinymce.get('email_message')) {
        tinymce.get('email_message').setContent(template.content);
    } else {
        document.getElementById('email_message').value = template.content;
    }
}

// Close modal on outside click
document.getElementById('save-template-modal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeSaveTemplateModal();
    }
});
</script>
