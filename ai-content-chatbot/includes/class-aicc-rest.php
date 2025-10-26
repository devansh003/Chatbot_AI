<?php
if (!defined('ABSPATH')) { exit; }

class AICC_REST {
    public static function register_routes() {
        register_rest_route('aicc/v1', '/index-all', [
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'index_all'],
                'permission_callback' => function() { return current_user_can('manage_options'); }
            ],
        ]);

        register_rest_route('aicc/v1', '/chat', [
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'chat'],
                'permission_callback' => '__return_true'
            ],
        ]);
    }

    public static function index_all($request) {
        $items = AICC_Indexer::get_all_content_items();
        $result = AICC_Indexer::embed_and_store_items($items);
        if (isset($result['error'])) {
            return new WP_Error('aicc_index_error', $result['error'], ['status' => 400]);
        }
        return rest_ensure_response($result);
    }

    private static function search_supabase($query, $limit = 8) {
        $supabase_url = AICC_Settings::get('supabase_url');
        $supabase_key = AICC_Settings::get('supabase_key');
        $embedding_model = AICC_Settings::get('embedding_model', 'text-embedding-3-large');
        $openai_api_key = AICC_Settings::get('openai_api_key');
        if (!$supabase_url || !$supabase_key || !$openai_api_key) {
            return [];
        }
        // Create embedding for query
        $embedding = AICC_Indexer::create_embedding($openai_api_key, $embedding_model, $query);
        if (!$embedding) { return []; }

        // RPC on Supabase for vector search
        $url = rtrim($supabase_url, '/') . '/rest/v1/rpc/aicc_match';
        $payload = [
            'query_embedding' => $embedding,
            'match_count' => $limit,
        ];
        // Pricing bias: if query mentions pricing-related terms, add a flag
        $pricing = preg_match('/\b(price|pricing|cost|plans|subscription|fee|quote)\b/i', $query) === 1;
        if ($pricing) {
            $payload['prefer_pricing'] = true;
        }
        $args = [
            'headers' => [
                'apikey' => $supabase_key,
                'Authorization' => 'Bearer ' . $supabase_key,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($payload),
            'timeout' => 90
        ];
        $res = wp_remote_post($url, $args);
        if (is_wp_error($res)) { return []; }
        $code = wp_remote_retrieve_response_code($res);
        if ($code !== 200) { return []; }
        $data = json_decode(wp_remote_retrieve_body($res), true);
        return is_array($data) ? $data : [];
    }

    public static function chat($request) {
        $params = $request->get_json_params();
        $query = isset($params['query']) ? wp_strip_all_tags($params['query']) : '';
        if (!$query) {
            return new WP_Error('aicc_bad_request', 'Query is required', ['status' => 400]);
        }

        // Retrieve top matches
        $matches = self::search_supabase($query, 8);
        $context_blocks = array_map(function($m){
            $source = isset($m['url']) ? $m['url'] : '';
            $title = isset($m['title']) ? $m['title'] : '';
            $chunk = isset($m['chunk_text']) ? $m['chunk_text'] : '';
            return "Title: {$title}\nURL: {$source}\nContent: {$chunk}";
        }, $matches);

        $system_prompt = "You are a helpful assistant for this website. Answer using only the provided CONTEXT. If the answer isn't contained in the context, say you don't have enough information. Include brief citations to the source URLs when relevant. Keep answers concise.";
        $context_str = "\n\nCONTEXT:\n" . implode("\n---\n", $context_blocks);
        $messages = [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $query . $context_str],
        ];

        $model = AICC_Settings::get('chat_model', 'gpt-4o-mini');
        $api_key = AICC_Settings::get('openai_api_key');
        if (!$api_key) {
            return new WP_Error('aicc_config', 'OpenAI API key missing', ['status' => 400]);
        }

        // Stream via SSE
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        // CORS for frontend usage
        header('Access-Control-Allow-Origin: ' . esc_url_raw( get_site_url() ));

        $url = 'https://api.openai.com/v1/chat/completions';
        $payload = json_encode([
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.2,
            'stream' => true,
        ]);
        $args = [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => $payload,
            'timeout' => 0, // let it stream
            'stream' => true,
        ];

        $response = wp_remote_post($url, $args);
        if (is_wp_error($response)) {
            echo "data: {\"error\":\"" . esc_js($response->get_error_message()) . "\"}\n\n";
            exit;
        }
        $body = wp_remote_retrieve_body($response);

        if (function_exists('wp_send_json')) {
            // Fallback if stream not supported
            wp_send_json(['data' => $body]);
        } else {
            echo $body;
        }
        exit;
    }
}
