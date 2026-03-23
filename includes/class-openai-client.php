<?php
/**
 * OpenAI API Client — AI Content Toolkit.
 *
 * Encapsulates all communication with the OpenAI Chat Completions API.
 * Each public method crafts a purpose-specific prompt and returns the
 * parsed response or a WP_Error on failure.
 *
 * @package AI_Content_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AICT_OpenAI_Client {

    /** @var string OpenAI API key. */
    private $api_key;

    /** @var string Model identifier (e.g., gpt-4o-mini). */
    private $model;

    /** @var int Maximum tokens for responses. */
    private $max_tokens;

    /** @var string Chat Completions endpoint. */
    private $api_url = 'https://api.openai.com/v1/chat/completions';

    /**
     * Constructor — reads settings once.
     */
    public function __construct() {
        $this->api_key    = AICT_Settings::get_option( 'api_key' );
        $this->model      = AICT_Settings::get_option( 'model', 'gpt-4o-mini' );
        $this->max_tokens = (int) AICT_Settings::get_option( 'max_tokens', 500 );
    }

    /**
     * Whether the API key has been configured.
     *
     * @return bool
     */
    public function is_configured() {
        return ! empty( $this->api_key );
    }

    /* ------------------------------------------------------------------
     * Public Feature Methods
     * ----------------------------------------------------------------*/

    /**
     * Generate an SEO meta description (150-160 chars).
     *
     * @param string $content Post body text.
     * @param string $title   Post title.
     * @return string|WP_Error
     */
    public function generate_meta_description( $content, $title = '' ) {
        $prompt  = "You are an SEO expert. Generate a single compelling meta description for the following blog post.\n\n";
        $prompt .= "Rules:\n";
        $prompt .= "- Length must be between 150 and 160 characters.\n";
        $prompt .= "- Include relevant keywords naturally.\n";
        $prompt .= "- Write in an engaging tone that encourages clicks.\n";
        $prompt .= "- Return ONLY the meta description text. No quotes, no labels.\n\n";
        $prompt .= "Title: {$title}\n\nContent:\n{$content}";

        return $this->send_request( $prompt, 100 );
    }

    /**
     * Suggest relevant tags for the post.
     *
     * @param string $content Post body text.
     * @param string $title   Post title.
     * @return string|WP_Error
     */
    public function suggest_tags( $content, $title = '' ) {
        $prompt  = "You are a content strategist. Analyze the following blog post and suggest 5 to 8 relevant tags.\n\n";
        $prompt .= "Rules:\n";
        $prompt .= "- Tags should be specific and commonly searched.\n";
        $prompt .= "- Return ONLY a comma-separated list. No numbering, no explanation.\n\n";
        $prompt .= "Title: {$title}\n\nContent:\n{$content}";

        return $this->send_request( $prompt, 150 );
    }

    /**
     * Summarize the post in 2-3 sentences (excerpt-ready).
     *
     * @param string $content Post body text.
     * @param string $title   Post title.
     * @return string|WP_Error
     */
    public function summarize_post( $content, $title = '' ) {
        $prompt  = "You are a content editor. Write a concise 2-3 sentence summary of the following blog post.\n\n";
        $prompt .= "Rules:\n";
        $prompt .= "- Capture the key points clearly.\n";
        $prompt .= "- Suitable for use as a post excerpt.\n";
        $prompt .= "- Return ONLY the summary. No labels, no intro.\n\n";
        $prompt .= "Title: {$title}\n\nContent:\n{$content}";

        return $this->send_request( $prompt, 200 );
    }

    /* ------------------------------------------------------------------
     * Private — HTTP Request to OpenAI
     * ----------------------------------------------------------------*/

    /**
     * Send a chat completion request to OpenAI.
     *
     * @param string   $prompt     The user prompt.
     * @param int|null $max_tokens Override token limit for this request.
     * @return string|WP_Error Parsed text or error.
     */
    private function send_request( $prompt, $max_tokens = null ) {
        if ( ! $this->is_configured() ) {
            return new WP_Error(
                'no_api_key',
                __( 'OpenAI API key is not configured. Go to Settings → AI Content Toolkit.', 'ai-content-toolkit' )
            );
        }

        $tokens = $max_tokens ? min( $max_tokens, $this->max_tokens ) : $this->max_tokens;

        $body = wp_json_encode( array(
            'model'       => $this->model,
            'messages'    => array(
                array(
                    'role'    => 'user',
                    'content' => $prompt,
                ),
            ),
            'max_tokens'  => $tokens,
            'temperature' => 0.7,
        ) );

        $response = wp_remote_post( $this->api_url, array(
            'timeout' => 30,
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type'  => 'application/json',
            ),
            'body' => $body,
        ) );

        // Network-level error.
        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'request_failed', $response->get_error_message() );
        }

        $code         = wp_remote_retrieve_response_code( $response );
        $decoded_body = json_decode( wp_remote_retrieve_body( $response ), true );

        // API returned an error status.
        if ( 200 !== $code ) {
            $message = isset( $decoded_body['error']['message'] )
                ? $decoded_body['error']['message']
                : __( 'OpenAI API returned an unexpected error.', 'ai-content-toolkit' );
            return new WP_Error( 'api_error', $message );
        }

        // Extract the assistant's reply.
        if ( isset( $decoded_body['choices'][0]['message']['content'] ) ) {
            return trim( $decoded_body['choices'][0]['message']['content'] );
        }

        return new WP_Error( 'parse_error', __( 'Could not parse the API response.', 'ai-content-toolkit' ) );
    }
}