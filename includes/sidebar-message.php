<?php
/**
 * Sidebar Custom Message Feature
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get sidebar message
 */
function ewla_get_sidebar_message() {
    return get_option( 'ewla_sidebar_message', '' );
}

/**
 * Save sidebar message
 */
function ewla_save_sidebar_message( $message ) {
    return update_option( 'ewla_sidebar_message', wp_kses_post( $message ) );
}

/**
 * Display sidebar message at the bottom of sidebar-menus
 */
function ewla_display_sidebar_message() {
    $message = ewla_get_sidebar_message();
    
    if ( empty( $message ) ) {
        return;
    }
    
    echo '<div class="ewla-sidebar-message" style="padding: 1.5rem; margin-top: auto; border-top: 0.0625rem solid oklch(87.2% 0.01 258.338); font-size: 0.875rem; line-height: 1.6; color: oklch(44.6% 0.03 256.802);">';
    echo wp_kses_post( $message );
    echo '</div>';
}

// Hook to display message in sidebar (using wp_footer as fallback, will need theme support for better positioning)
add_action( 'wp_footer', 'ewla_inject_sidebar_message_script', 100 );

/**
 * Inject JavaScript to append message to sidebar
 */
function ewla_inject_sidebar_message_script() {
    $message = ewla_get_sidebar_message();
    
    if ( empty( $message ) ) {
        return;
    }
    
    // Escape for JavaScript
    $message_escaped = wp_kses_post( $message );
    $message_json = json_encode( $message_escaped );
    
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var sidebar = document.getElementById('sidebar');
        if (sidebar) {
            var messageDiv = document.createElement('div');
            messageDiv.className = 'ewla-sidebar-message';
            messageDiv.style.cssText = 'padding: 1.5rem; margin-top: auto; border-top: 0.0625rem solid #ddd; font-size: 0.875rem; line-height: 1.6; color: #717171;';
            messageDiv.innerHTML = <?php echo $message_json; ?>;
            sidebar.appendChild(messageDiv);
        }
    });
    </script>
    <?php
}
