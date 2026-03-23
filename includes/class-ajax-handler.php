<?php
/**
 * AJAX Handler — AI Content Toolkit.
 *
 * Receives AJAX requests from the Gutenberg sidebar,
 * validates them, and delegates to AICT_OpenAI_Client.
 *
 * @package AI_Content_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AICT_Ajax_Handler {

    /**
     * Constructor — register AJAX actions (logged-in users only).
     */
    public function __construct() {
        add_action( 'wp_ajax_aict_generate_meta', array( $this, 'handle_generate_meta' ) );
        add_action( 'wp_ajax_aict_suggest_tags', array( $this, 'handle_suggest_tags' ) );
        add_action( 'wp_ajax_aict_summarize_post', array( $this, 'handle_summarize_post' ) );
    }

    /* ------------------------------------------------------------------
     * Security & Input Helpers
     * ----------------------------------------------------------------*/

    /**
     * Verify nonce and user capability. Sends JSON error and dies on failure.
     */
    private function verify_request() {
        if ( ! check_ajax_referer( 'aict_nonce', 'nonce', false ) ) {
            wp_send_json_error( array(
                'message' => __( 'Security verification failed. Please reload the editor.', 'ai-content-toolkit' ),
            ), 403 );
        }

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array(
                'message' => __( 'You do not have permission to use this feature.', 'ai-content-toolkit' ),
            ), 403 );
        }
    }

    /**
     * Extract, sanitize, and validate content from the request.
     *
     * @return array { content: string, title: string }
     */
    private function get_sanitized_input() {
        $content = isset( $_POST['content'] )
            ? sanitize_textarea_field( wp_unslash( $_POST['content'] ) )
            : '';

        $title = isset( $_POST['title'] )
            ? sanitize_text_field( wp_unslash( $_POST['title'] ) )
            : '';

        if ( empty( $content ) ) {
            wp_send_json_error( array(
                'message' => __( 'Post content is empty. Write some content first.', 'ai-content-toolkit' ),
            ) );
        }

        // Trim to ~1000 words to avoid excessive API usage.
        $content = wp_trim_words( $content, 1000, '' );

        return array(
            'content' => $content,
            'title'   => $title,
        );
    }

    /* ------------------------------------------------------------------
     * AJAX Handlers
     * ----------------------------------------------------------------*/

    /**
     * Generate meta description.
     */
    public function handle_generate_meta() {
        $this->verify_request();
        $input  = $this->get_sanitized_input();
        $client = new AICT_OpenAI_Client();
        $result = $client->generate_meta_description( $input['content'], $input['title'] );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array( 'result' => $result ) );
    }

    /**
     * Suggest tags.
     */
    public function handle_suggest_tags() {
        $this->verify_request();
        $input  = $this->get_sanitized_input();
        $client = new AICT_OpenAI_Client();
        $result = $client->suggest_tags( $input['content'], $input['title'] );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        // Parse comma-separated string into a clean array.
        $tags = array_map( 'trim', explode( ',', $result ) );
        $tags = array_values( array_filter( $tags ) );

        wp_send_json_success( array(
            'result' => $result,
            'tags'   => $tags,
        ) );
    }

    /**
     * Summarize post.
     */
    public function handle_summarize_post() {
        $this->verify_request();
        $input  = $this->get_sanitized_input();
        $client = new AICT_OpenAI_Client();
        $result = $client->summarize_post( $input['content'], $input['title'] );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array( 'result' => $result ) );
    }
}