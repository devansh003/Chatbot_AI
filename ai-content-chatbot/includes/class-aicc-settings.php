<?php
if (!defined('ABSPATH')) { exit; }

class AICC_Settings {
    const OPTION_GROUP = 'aicc_settings_group';
    const OPTION_NAME  = 'aicc_settings';

    public static function register_settings_page() {
        add_menu_page(
            __('AI Chatbot', 'aicc'),
            __('AI Chatbot', 'aicc'),
            'manage_options',
            'aicc-settings',
            [__CLASS__, 'render_settings_page'],
            'dashicons-format-chat'
        );
    }

    public static function register_settings() {
        register_setting(self::OPTION_GROUP, self::OPTION_NAME, [
            'type' => 'array',
            'sanitize_callback' => [__CLASS__, 'sanitize_settings'],
            'default' => []
        ]);

        add_settings_section('aicc_api', __('API Settings', 'aicc'), '__return_false', 'aicc-settings');

        add_settings_field('openai_api_key', __('OpenAI API Key', 'aicc'), [__CLASS__, 'field_text'], 'aicc-settings', 'aicc_api', [
            'key' => 'openai_api_key', 'type' => 'password', 'placeholder' => 'sk-...'
        ]);
        add_settings_field('supabase_url', __('Supabase URL', 'aicc'), [__CLASS__, 'field_text'], 'aicc-settings', 'aicc_api', [
            'key' => 'supabase_url', 'type' => 'text', 'placeholder' => 'https://xyz.supabase.co'
        ]);
        add_settings_field('supabase_key', __('Supabase Service Role Key', 'aicc'), [__CLASS__, 'field_text'], 'aicc-settings', 'aicc_api', [
            'key' => 'supabase_key', 'type' => 'password', 'placeholder' => 'service_role_key'
        ]);
        add_settings_field('embedding_model', __('Embedding Model', 'aicc'), [__CLASS__, 'field_text'], 'aicc-settings', 'aicc_api', [
            'key' => 'embedding_model', 'type' => 'text', 'placeholder' => 'text-embedding-3-large'
        ]);
        add_settings_field('chat_model', __('Chat Model', 'aicc'), [__CLASS__, 'field_text'], 'aicc-settings', 'aicc_api', [
            'key' => 'chat_model', 'type' => 'text', 'placeholder' => 'gpt-4o-mini'
        ]);
    }

    public static function sanitize_settings($input) {
        $out = [];
        $fields = ['openai_api_key','supabase_url','supabase_key','embedding_model','chat_model'];
        foreach ($fields as $f) {
            if (isset($input[$f])) {
                $out[$f] = sanitize_text_field($input[$f]);
            }
        }
        return $out;
    }

    public static function get($key, $default = '') {
        $opts = get_option(self::OPTION_NAME, []);
        return isset($opts[$key]) ? $opts[$key] : $default;
    }

    public static function render_settings_page() {
        if (!current_user_can('manage_options')) { return; }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(__('AI Content Chatbot', 'aicc')); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields(self::OPTION_GROUP); ?>
                <?php do_settings_sections('aicc-settings'); ?>
                <?php submit_button(__('Save Settings', 'aicc')); ?>
            </form>

            <hr />

            <h2><?php echo esc_html(__('Indexing', 'aicc')); ?></h2>
            <p><?php echo esc_html(__('Click to index all site content into Supabase for retrieval.', 'aicc')); ?></p>
            <button id="aicc-index-all" class="button button-primary"><?php echo esc_html(__('Index All Content', 'aicc')); ?></button>
            <div id="aicc-index-status"></div>
        </div>
        <script>
        (function(){
            const btn = document.getElementById('aicc-index-all');
            const statusEl = document.getElementById('aicc-index-status');
            if (!btn) return;
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                statusEl.textContent = 'Indexing started...';
                try {
                    const res = await fetch('<?php echo esc_url_raw( rest_url('aicc/v1/index-all') ); ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-WP-Nonce': '<?php echo esc_js( wp_create_nonce('wp_rest') ); ?>'
                        }
                    });
                    if (!res.ok) throw new Error('Indexing failed');
                    const data = await res.json();
                    statusEl.textContent = 'Indexed: ' + (data.indexed || 0) + ' items.';
                } catch (e) {
                    statusEl.textContent = 'Error: ' + e.message;
                } finally {
                    btn.disabled = false;
                }
            });
        })();
        </script>
        <?php
    }

    public static function field_text($args) {
        $key = $args['key'];
        $type = $args['type'];
        $placeholder = isset($args['placeholder']) ? $args['placeholder'] : '';
        $val = esc_attr(self::get($key, ''));
        echo '<input style="width:480px" type="' . esc_attr($type) . '" name="' . self::OPTION_NAME . '[' . esc_attr($key) . ']" value="' . $val . '" placeholder="' . esc_attr($placeholder) . '" />';
    }
}
