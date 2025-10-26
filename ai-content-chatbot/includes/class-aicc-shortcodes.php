<?php
if (!defined('ABSPATH')) { exit; }

class AICC_Shortcodes {
    public static function render_inline_widget($atts = []) {
        wp_enqueue_script('aicc-chat');
        wp_enqueue_style('aicc-style');
        ob_start();
        ?>
        <div class="aicc-chat aicc-inline">
            <div class="aicc-messages" id="aicc-messages"></div>
            <form class="aicc-input" id="aicc-form">
                <input type="text" id="aicc-query" placeholder="Ask a question about this site..." />
                <button type="submit">Send</button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function render_popup_widget($atts = []) {
        wp_enqueue_script('aicc-chat');
        wp_enqueue_style('aicc-style');
        ob_start();
        ?>
        <div class="aicc-popup">
            <button class="aicc-toggle" id="aicc-toggle">💬</button>
            <div class="aicc-chat aicc-hidden" id="aicc-popup">
                <div class="aicc-messages" id="aicc-messages"></div>
                <form class="aicc-input" id="aicc-form">
                    <input type="text" id="aicc-query" placeholder="Ask a question about this site..." />
                    <button type="submit">Send</button>
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
