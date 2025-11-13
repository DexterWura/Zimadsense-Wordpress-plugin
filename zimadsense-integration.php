<?php
/**
 * Plugin Name: ZimAdsense Integration
 * Plugin URI: https://zimadsense.com
 * Description: Integrate ZimAdsense ad network with your WordPress site. Manage ad scripts, positions, and track performance directly from your WordPress dashboard.
 * Version: 1.0.0
 * Author: ZimAdsense
 * Author URI: https://zimadsense.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: zimadsense-integration
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Network: false
 *
 * @package ZimAdsenseIntegration
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('ZIMADSENSE_VERSION', '1.0.0');
define('ZIMADSENSE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ZIMADSENSE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ZIMADSENSE_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('ZIMADSENSE_PLUGIN_FILE', __FILE__);

/**
 * Main ZimAdsense Integration Class
 */
class ZimAdsense_Integration {
    
    /**
     * Single instance of the class
     *
     * @var ZimAdsense_Integration
     */
    private static $instance = null;
    
    /**
     * Get single instance
     *
     * @return ZimAdsense_Integration
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->load_dependencies();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Initialize plugin
        add_action('plugins_loaded', array($this, 'init'));
        
        // Load text domain
        add_action('init', array($this, 'load_textdomain'));
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        require_once ZIMADSENSE_PLUGIN_DIR . 'includes/class-zimadsense-api.php';
        require_once ZIMADSENSE_PLUGIN_DIR . 'includes/class-zimadsense-settings.php';
        require_once ZIMADSENSE_PLUGIN_DIR . 'includes/class-zimadsense-onboarding.php';
        require_once ZIMADSENSE_PLUGIN_DIR . 'includes/class-zimadsense-admin.php';
        require_once ZIMADSENSE_PLUGIN_DIR . 'includes/class-zimadsense-frontend.php';
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Initialize settings first
        new ZimAdsense_Settings();
        
        // Initialize onboarding
        if (is_admin()) {
            new ZimAdsense_Onboarding();
        }
        
        // Initialize admin
        if (is_admin()) {
            new ZimAdsense_Admin();
        }
        
        // Initialize frontend
        if (!is_admin()) {
            new ZimAdsense_Frontend();
        }
    }
    
    /**
     * Load plugin text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'zimadsense-integration',
            false,
            dirname(ZIMADSENSE_PLUGIN_BASENAME) . '/languages'
        );
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Set default options
        $default_options = array(
            'api_url' => 'https://zimadsense.com',
            'api_key' => '',
            'publisher_id' => '',
            'encrypted_publisher_id' => '',
            'ads' => array(),
            'auto_inject' => true,
        );
        
        add_option('zimadsense_settings', $default_options);
        
        // Initialize onboarding
        delete_option('zimadsense_onboarding_completed');
        add_option('zimadsense_onboarding_step', 1);
        
        // Redirect to onboarding on first activation
        set_transient('zimadsense_activation_redirect', true, 30);
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }
}

/**
 * Initialize the plugin
 */
function zimadsense_integration() {
    return ZimAdsense_Integration::get_instance();
}

// Start the plugin
zimadsense_integration();

