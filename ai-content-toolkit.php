<?php
/**
 * Plugin Name: AI Content Toolkit
 * Plugin URI:  https://github.com/sharanvijay/ai-content-toolkit
 * Description: A Gutenberg sidebar plugin that integrates with OpenAI API to generate meta descriptions, suggest tags, and summarize posts directly from the WordPress editor.
 * Version:     1.0.0
 * Author:      R Saravanan
 * Author URI:  https://www.linkedin.com/in/sharanvijay/
 * License:     GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: ai-content-toolkit
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants.
define( 'AICT_VERSION', '1.0.0' );
define( 'AICT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AICT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AICT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Load required classes.
require_once AICT_PLUGIN_DIR . 'includes/class-settings.php';
require_once AICT_PLUGIN_DIR . 'includes/class-openai-client.php';
require_once AICT_PLUGIN_DIR . 'includes/class-ajax-handler.php';

/**
 * Main Plugin Class — Singleton Pattern.
 *
 * Initializes settings, AJAX handlers, and editor assets.
 */
final class AI_Content_Toolkit {

    /**
     * Single instance of the plugin.
     *
     * @var AI_Content_Toolkit|null
     */
    private static $instance = null;

    /**
     * Returns the singleton instance.
     *
     * @return AI_Content_Toolkit
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor — hooks everything up.
     */
    private function __construct() {
        new AICT_Settings();
        new AICT_Ajax_Handler();

        add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
        add_filter( 'plugin_action_links_' . AICT_PLUGIN_BASENAME, array( $this, 'add_settings_link' ) );
    }

    /**
     * Enqueue Gutenberg sidebar script and styles.
     */
    public function enqueue_editor_assets() {
        $asset_file = AICT_PLUGIN_DIR . 'build/index.asset.php';

        if ( ! file_exists( $asset_file ) ) {
            return;
        }

        $asset = include $asset_file;

        wp_enqueue_script(
            'aict-editor-sidebar',
            AICT_PLUGIN_URL . 'build/index.js',
            $asset['dependencies'],
            $asset['version'],
            true
        );

        wp_enqueue_style(
            'aict-editor-sidebar',
            AICT_PLUGIN_URL . 'build/style-index.css',
            array(),
            $asset['version']
        );

        // Pass AJAX URL and nonce to the frontend.
        wp_localize_script( 'aict-editor-sidebar', 'aictData', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'aict_nonce' ),
        ) );
    }

    /**
     * Add a "Settings" link on the Plugins page.
     *
     * @param array $links Existing plugin action links.
     * @return array Modified links.
     */
    public function add_settings_link( $links ) {
        $url  = admin_url( 'options-general.php?page=ai-content-toolkit' );
        $link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'ai-content-toolkit' ) . '</a>';
        array_unshift( $links, $link );
        return $links;
    }
}

// Boot the plugin after all plugins are loaded.
add_action( 'plugins_loaded', function () {
    AI_Content_Toolkit::get_instance();
} );