<?php
if (!defined('ABSPATH')) { exit; }

class AICC_Plugin {
    public function init() {
        // Includes
        require_once AICC_PLUGIN_DIR . 'includes/class-aicc-settings.php';
        require_once AICC_PLUGIN_DIR . 'includes/class-aicc-indexer.php';
        require_once AICC_PLUGIN_DIR . 'includes/class-aicc-rest.php';
        require_once AICC_PLUGIN_DIR . 'includes/class-aicc-shortcodes.php';

        // Hooks
        add_action('admin_menu', ['AICC_Settings', 'register_settings_page']);
        add_action('admin_init', ['AICC_Settings', 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);

        add_action('rest_api_init', ['AICC_REST', 'register_routes']);

        // Shortcodes
        add_shortcode('ai_chatbot_widget', ['AICC_Shortcodes', 'render_inline_widget']);
        add_shortcode('ai_chatbot_popup', ['AICC_Shortcodes', 'render_popup_widget']);
    }

    public function enqueue_admin_assets() {
        // enqueue if needed later
    }

    public function enqueue_frontend_assets() {
        wp_register_script(
            'aicc-chat',
            AICC_PLUGIN_URL . 'assets/js/chat-widget.js',
            ['wp-i18n'],
            '0.1.0',
            true
        );
        wp_localize_script('aicc-chat', 'AICC_CFG', [
            'restUrl' => esc_url_raw( rest_url('aicc/v1') ),
            'nonce'   => wp_create_nonce('wp_rest')
        ]);

        wp_register_style(
            'aicc-style',
            AICC_PLUGIN_URL . 'assets/css/chat-widget.css',
            [],
            '0.1.0'
        );
    }
}
