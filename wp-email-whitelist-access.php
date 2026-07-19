<?php
/**
 * Plugin Name: WP Email Whitelist Access
 * Description: Plugin de restriction d'accès par liste blanche d'emails.
 * Version: 1.0.0
 * Author: mimo
 */

// Sécurité : empêche l'accès direct au fichier
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1. Définition du chemin absolu du plugin (C'est ce qui règle l'erreur de ton 2e onglet)
if ( ! defined( 'EWLA_PLUGIN_DIR' ) ) {
    define( 'EWLA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}

// 2. Chargement de tous les fichiers "moteurs" (C'est ce qui règle les erreurs de tes autres onglets)
require_once EWLA_PLUGIN_DIR . 'includes/whitelist.php';
require_once EWLA_PLUGIN_DIR . 'includes/access-guard.php';
require_once EWLA_PLUGIN_DIR . 'includes/auth.php';
require_once EWLA_PLUGIN_DIR . 'includes/email-code.php';
require_once EWLA_PLUGIN_DIR . 'includes/email-templates.php';
require_once EWLA_PLUGIN_DIR . 'includes/new-post-notification.php';
require_once EWLA_PLUGIN_DIR . 'includes/sidebar-message.php';
require_once EWLA_PLUGIN_DIR . 'includes/users-list-shortcode.php';

// 3. Chargement de l'interface d'administration
require_once EWLA_PLUGIN_DIR . 'admin/whitelist-page.php';

// 4. Chargement de l'interface publique
require_once EWLA_PLUGIN_DIR . 'public/email-form.php';
require_once EWLA_PLUGIN_DIR . 'public/code-form.php';
