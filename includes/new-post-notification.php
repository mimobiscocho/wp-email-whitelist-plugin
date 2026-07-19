<?php
/**
 * New Post Email Notification - Email compatible (table-based, inline CSS)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Send email notification when a new post is published
 */
function ewla_send_new_post_notification( $new_status, $old_status, $post ) {
    // Only trigger for posts (not pages or custom post types)
    if ( $post->post_type !== 'post' ) {
        return;
    }
    
    // Only send when transitioning to 'publish' status
    // And make sure it's not already published (to avoid sending on updates)
    if ( $new_status !== 'publish' || $old_status === 'publish' ) {
        return;
    }
    
    // Get whitelisted emails
    $whitelist = ewla_get_whitelist();
    
    if ( empty( $whitelist ) ) {
        return;
    }
    
    // Get post details
    $post_title = get_the_title( $post->ID );
    $post_url = get_permalink( $post->ID );
    $post_excerpt = get_the_excerpt( $post->ID );
    if ( empty( $post_excerpt ) ) {
        $post_excerpt = wp_trim_words( strip_tags( $post->post_content ), 30, '...' );
    }
    $post_author = get_the_author_meta( 'display_name', $post->post_author );
    $site_name = get_bloginfo( 'name' );
    $site_url = home_url();
    
    // Email subject
    $subject = sprintf( '[%s] Nouvel article : %s', $site_name, $post_title );
    
    // Email HTML - Compatible Gmail/Outlook/Apple Mail (table-based, inline CSS)
    $message = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>' . esc_html( $post_title ) . '</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f5f5f5; font-family: Consolas, Monaco, monospace;">
    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f5f5f5;">
        <tr>
            <td align="center" style="padding: 30px 15px;">
                
                <!-- Main Container -->
                <table border="0" cellpadding="0" cellspacing="0" width="600" style="background-color: #ffffff; border: 1px solid #e0e0e0;">
                    
                    <!-- Header -->
                    <tr>
                        <td style="padding: 25px 30px; border-bottom: 1px solid #e0e0e0;">
                            <a href="' . esc_url( $site_url ) . '" style="color: #353535; text-decoration: none; font-size: 14px; font-weight: 600; letter-spacing: 0.5px;">' . esc_html( $site_name ) . '</a>
                        </td>
                    </tr>
                    
                    <!-- Body -->
                    <tr>
                        <td style="padding: 35px 30px;">
                            
                            <!-- Label -->
                            <table border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="background-color: #f0f0f0; padding: 6px 12px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; color: #717171;">
                                        NOUVEL ARTICLE
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Spacer -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td style="height: 20px; font-size: 1px; line-height: 1px;">&nbsp;</td>
                                </tr>
                            </table>
                            
                            <!-- Title -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td style="font-size: 24px; font-weight: 700; line-height: 1.3; color: #353535; padding-bottom: 15px;">
                                        ' . esc_html( $post_title ) . '
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Meta -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td style="font-size: 13px; color: #717171; padding-bottom: 20px;">
                                        Par ' . esc_html( $post_author ) . '
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Excerpt -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td style="font-size: 15px; line-height: 1.6; color: #474747; padding-bottom: 25px;">
                                        ' . esc_html( $post_excerpt ) . '
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Button -->
                            <table border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="background-color: #474747; text-align: center;">
                                        <a href="' . esc_url( $post_url ) . '" style="display: block; padding: 12px 28px; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 600; letter-spacing: 0.3px;">
                                            Lire l\'article →
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="padding: 25px 30px; background-color: #fafafa; border-top: 1px solid #e0e0e0; text-align: center;">
                            <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td style="font-size: 12px; color: #717171; line-height: 1.5;">
                                        si vous voulez plus recevoir des emails dites le moi
                                        <a href="' . esc_url( $site_url ) . '" style="color: #474747; text-decoration: none; font-weight: 500;">' . esc_html( $site_name ) . '</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                </table>
                <!-- End Main Container -->
                
            </td>
        </tr>
    </table>
</body>
</html>';
    
    // Headers
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
    );
    
    // Send email to all whitelisted users
    foreach ( $whitelist as $email ) {
        wp_mail( $email, $subject, $message, $headers );
    }
}

// Hook into post status transition
add_action( 'transition_post_status', 'ewla_send_new_post_notification', 10, 3 );
