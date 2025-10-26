<?php
/**
 * Plugin Name: AI Content Chatbot (RAG)
 * Description: AI-powered chatbot that answers questions using your site's content with Supabase vector search and OpenAI 4o-mini, including streaming responses.
 * Version: 0.1.0
 * Author: Your Name
 * License: GPL-2.0+
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

// Define constants
if (!defined('AICC_PLUGIN_FILE')) {
    define('AICC_PLUGIN_FILE', __FILE__);
}
if (!defined('AICC_PLUGIN_DIR')) {
    define('AICC_PLUGIN_DIR', plugin_dir_path(__FILE__));
}
if (!defined('AICC_PLUGIN_URL')) {
    define('AICC_PLUGIN_URL', plugin_dir_url(__FILE__));
}

// Autoload includes
require_once AICC_PLUGIN_DIR . 'includes/class-aicc-plugin.php';

function aicc_run_plugin() {
    $plugin = new AICC_Plugin();
    $plugin->init();
}
add_action('plugins_loaded', 'aicc_run_plugin');
