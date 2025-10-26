<?php
if (!defined('ABSPATH')) { exit; }

class AICC_Indexer {
    public static function get_all_content_items() {
        $post_types = get_post_types(['public' => true], 'names');
        $args = [
            'post_type' => $post_types,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
        ];
        $q = new WP_Query($args);
        $items = [];
        foreach ($q->posts as $post_id) {
            $post = get_post($post_id);
            if (!$post) continue;
            $content = wp_strip_all_tags( apply_filters('the_content', $post->post_content) );
            $title = get_the_title($post_id);
            $permalink = get_permalink($post_id);
            $items[] = [
                'id' => (string)$post_id,
                'title' => $title,
                'url' => $permalink,
                'type' => $post->post_type,
                'content' => $content,
            ];
        }
        return $items;
    }

    public static function chunk_text($text, $maxTokens = 700) {
        // naive chunk by characters as proxy for tokens
        $maxChars = $maxTokens * 4; // approx
        $chunks = [];
        $len = strlen($text);
        for ($i = 0; $i < $len; $i += $maxChars) {
            $chunks[] = substr($text, $i, $maxChars);
        }
        return $chunks;
    }

    public static function embed_and_store_items($items) {
        $supabase_url = AICC_Settings::get('supabase_url');
        $supabase_key = AICC_Settings::get('supabase_key');
        $embedding_model = AICC_Settings::get('embedding_model', 'text-embedding-3-large');
        $openai_api_key = AICC_Settings::get('openai_api_key');

        if (!$supabase_url || !$supabase_key || !$openai_api_key) {
            return ['error' => 'Supabase or OpenAI keys are missing'];
        }

        $total_chunks = 0;
        foreach ($items as $item) {
            $chunks = self::chunk_text($item['content']);
            foreach ($chunks as $idx => $chunk) {
                $embedding = self::create_embedding($openai_api_key, $embedding_model, $chunk);
                if ($embedding === null) { continue; }
                $ok = self::upsert_embedding($supabase_url, $supabase_key, [
                    'content_id' => $item['id'],
                    'content_type' => $item['type'],
                    'title' => $item['title'],
                    'url' => $item['url'],
                    'chunk_index' => $idx,
                    'chunk_text' => $chunk,
                    'embedding' => $embedding,
                ]);
                if ($ok) { $total_chunks++; }
            }
        }
        return ['indexed' => $total_chunks];
    }

    private static function create_embedding($api_key, $model, $text) {
        $url = 'https://api.openai.com/v1/embeddings';
        $payload = json_encode([
            'model' => $model,
            'input' => $text,
        ]);
        $args = [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => $payload,
            'timeout' => 90
        ];
        $res = wp_remote_post($url, $args);
        if (is_wp_error($res)) { return null; }
        $code = wp_remote_retrieve_response_code($res);
        $body = wp_remote_retrieve_body($res);
        if ($code !== 200) { return null; }
        $json = json_decode($body, true);
        if (!isset($json['data'][0]['embedding'])) { return null; }
        return $json['data'][0]['embedding'];
    }

    private static function upsert_embedding($supabase_url, $supabase_key, $record) {
        $url = rtrim($supabase_url, '/') . '/rest/v1/aicc_embeddings';
        $args = [
            'headers' => [
                'apikey' => $supabase_key,
                'Authorization' => 'Bearer ' . $supabase_key,
                'Content-Type' => 'application/json',
                'Prefer' => 'resolution=merge-duplicates'
            ],
            'body' => json_encode([$record]),
            'timeout' => 90
        ];
        $res = wp_remote_post($url, $args);
        return !is_wp_error($res) && in_array(wp_remote_retrieve_response_code($res), [200,201,204], true);
    }
}
