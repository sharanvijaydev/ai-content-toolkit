<?php
/**
 * Settings Page — AI Content Toolkit.
 *
 * Registers an admin settings page under Settings → AI Content Toolkit
 * for storing the OpenAI API key, model selection, and token limits.
 *
 * @package AI_Content_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AICT_Settings {

    /** @var string Option group name for Settings API. */
    private $option_group = 'aict_settings';

    /** @var string Option name stored in wp_options table. */
    private $option_name = 'aict_options';

    /** @var string Settings page slug. */
    private $page_slug = 'ai-content-toolkit';

    /**
     * Constructor — register hooks.
     */
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /**
     * Add settings page under Settings menu.
     */
    public function add_settings_page() {
        add_options_page(
            __( 'AI Content Toolkit', 'ai-content-toolkit' ),
            __( 'AI Content Toolkit', 'ai-content-toolkit' ),
            'manage_options',
            $this->page_slug,
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Register settings, sections, and fields.
     */
    public function register_settings() {
        register_setting(
            $this->option_group,
            $this->option_name,
            array( $this, 'sanitize_options' )
        );

        // --- API Configuration Section ---
        add_settings_section(
            'aict_api_section',
            __( 'API Configuration', 'ai-content-toolkit' ),
            array( $this, 'render_api_section_description' ),
            $this->page_slug
        );

        add_settings_field(
            'api_key',
            __( 'OpenAI API Key', 'ai-content-toolkit' ),
            array( $this, 'render_api_key_field' ),
            $this->page_slug,
            'aict_api_section'
        );

        add_settings_field(
            'model',
            __( 'Model', 'ai-content-toolkit' ),
            array( $this, 'render_model_field' ),
            $this->page_slug,
            'aict_api_section'
        );

        add_settings_field(
            'max_tokens',
            __( 'Max Tokens', 'ai-content-toolkit' ),
            array( $this, 'render_max_tokens_field' ),
            $this->page_slug,
            'aict_api_section'
        );
    }

    /**
     * Sanitize all options before saving.
     *
     * @param array $input Raw form input.
     * @return array Sanitized values.
     */
    public function sanitize_options( $input ) {
        $clean = array();

        // API Key — plain text sanitization.
        if ( isset( $input['api_key'] ) ) {
            $clean['api_key'] = sanitize_text_field( $input['api_key'] );
        }

        // Model — whitelist check.
        $allowed_models = array( 'gpt-3.5-turbo', 'gpt-4', 'gpt-4o', 'gpt-4o-mini' );
        if ( isset( $input['model'] ) && in_array( $input['model'], $allowed_models, true ) ) {
            $clean['model'] = $input['model'];
        } else {
            $clean['model'] = 'gpt-4o-mini';
        }

        // Max Tokens — clamp between 50 and 2000.
        if ( isset( $input['max_tokens'] ) ) {
            $clean['max_tokens'] = max( 50, min( 2000, absint( $input['max_tokens'] ) ) );
        } else {
            $clean['max_tokens'] = 500;
        }

        return $clean;
    }

    /* ------------------------------------------------------------------
     * Render Callbacks
     * ----------------------------------------------------------------*/

    public function render_api_section_description() {
        echo '<p>' . esc_html__( 'Enter your OpenAI API credentials. The key is stored in the database and is never exposed on the frontend.', 'ai-content-toolkit' ) . '</p>';
    }

    public function render_api_key_field() {
        $options = get_option( $this->option_name, array() );
        $value   = isset( $options['api_key'] ) ? $options['api_key'] : '';

        printf(
            '<input type="password" id="aict_api_key" name="%s[api_key]" value="%s" class="regular-text" placeholder="sk-..." autocomplete="off" />',
            esc_attr( $this->option_name ),
            esc_attr( $value )
        );
        echo '<p class="description">' . esc_html__( 'Get your key from https://platform.openai.com/api-keys', 'ai-content-toolkit' ) . '</p>';
    }

    public function render_model_field() {
        $options = get_option( $this->option_name, array() );
        $current = isset( $options['model'] ) ? $options['model'] : 'gpt-4o-mini';

        $models = array(
            'gpt-4o-mini'   => 'GPT-4o Mini (Fast & Cost-effective)',
            'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
            'gpt-4'         => 'GPT-4',
            'gpt-4o'        => 'GPT-4o (Latest)',
        );

        echo '<select name="' . esc_attr( $this->option_name ) . '[model]" id="aict_model">';
        foreach ( $models as $value => $label ) {
            printf(
                '<option value="%s" %s>%s</option>',
                esc_attr( $value ),
                selected( $current, $value, false ),
                esc_html( $label )
            );
        }
        echo '</select>';
    }

    public function render_max_tokens_field() {
        $options    = get_option( $this->option_name, array() );
        $max_tokens = isset( $options['max_tokens'] ) ? absint( $options['max_tokens'] ) : 500;

        printf(
            '<input type="number" name="%s[max_tokens]" value="%d" min="50" max="2000" step="50" class="small-text" />',
            esc_attr( $this->option_name ),
            $max_tokens
        );
        echo '<p class="description">' . esc_html__( 'Controls the maximum response length (50–2000).', 'ai-content-toolkit' ) . '</p>';
    }

    /**
     * Render the full settings page.
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( $this->option_group );
                do_settings_sections( $this->page_slug );
                submit_button( __( 'Save Settings', 'ai-content-toolkit' ) );
                ?>
            </form>
        </div>
        <?php
    }

    /* ------------------------------------------------------------------
     * Public Helper — used by other classes to read options.
     * ----------------------------------------------------------------*/

    /**
     * Retrieve a single plugin option.
     *
     * @param string $key     Option key.
     * @param mixed  $default Fallback value.
     * @return mixed
     */
    public static function get_option( $key, $default = '' ) {
        $options = get_option( 'aict_options', array() );
        return isset( $options[ $key ] ) ? $options[ $key ] : $default;
    }
}