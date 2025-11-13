<?php
/**
 * ZimAdsense Admin Class
 *
 * Handles admin interface and dashboard
 *
 * @package ZimAdsenseIntegration
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ZimAdsense_Admin {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'handle_activation_redirect'));
        add_action('wp_ajax_zimadsense_save_settings', array($this, 'ajax_save_settings'));
        add_action('wp_ajax_zimadsense_test_connection', array($this, 'ajax_test_connection'));
        add_action('wp_ajax_zimadsense_authenticate', array($this, 'ajax_authenticate'));
        add_action('wp_ajax_zimadsense_get_ad_types', array($this, 'ajax_get_ad_types'));
        add_action('wp_ajax_zimadsense_get_settings', array($this, 'ajax_get_settings'));
        add_action('wp_ajax_zimadsense_delete_ad', array($this, 'ajax_delete_ad'));
    }
    
    /**
     * Handle activation redirect
     */
    public function handle_activation_redirect() {
        if (!get_transient('zimadsense_activation_redirect')) {
            return;
        }
        
        delete_transient('zimadsense_activation_redirect');
        
        if (isset($_GET['activate-multi']) || is_network_admin()) {
            return;
        }
        
        // Redirect to onboarding
        wp_safe_redirect(admin_url('admin.php?page=zimadsense&zimadsense_onboarding=1'));
        exit;
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('ZimAdsense', 'zimadsense-integration'),
            __('ZimAdsense', 'zimadsense-integration'),
            'manage_options',
            'zimadsense',
            array($this, 'render_dashboard'),
            'dashicons-chart-line',
            30
        );
        
        add_submenu_page(
            'zimadsense',
            __('Dashboard', 'zimadsense-integration'),
            __('Dashboard', 'zimadsense-integration'),
            'manage_options',
            'zimadsense',
            array($this, 'render_dashboard')
        );
        
        add_submenu_page(
            'zimadsense',
            __('Ad Management', 'zimadsense-integration'),
            __('Ad Management', 'zimadsense-integration'),
            'manage_options',
            'zimadsense-ads',
            array($this, 'render_ad_management')
        );
        
        add_submenu_page(
            'zimadsense',
            __('Settings', 'zimadsense-integration'),
            __('Settings', 'zimadsense-integration'),
            'manage_options',
            'zimadsense-settings',
            array($this, 'render_settings')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     *
     * @param string $hook Current admin page hook
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'zimadsense') === false) {
            return;
        }
        
        wp_enqueue_style(
            'zimadsense-admin',
            ZIMADSENSE_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            ZIMADSENSE_VERSION
        );
        
        wp_enqueue_script(
            'zimadsense-admin',
            ZIMADSENSE_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            ZIMADSENSE_VERSION,
            true
        );
        
        wp_localize_script('zimadsense-admin', 'zimadsenseAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('zimadsense_admin_nonce'),
            'strings' => array(
                'saving' => __('Saving...', 'zimadsense-integration'),
                'saved' => __('Settings saved!', 'zimadsense-integration'),
                'error' => __('An error occurred. Please try again.', 'zimadsense-integration'),
                'confirmDelete' => __('Are you sure you want to delete this ad?', 'zimadsense-integration'),
            ),
        ));
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('zimadsense_settings', 'zimadsense_settings', array(
            'sanitize_callback' => array('ZimAdsense_Settings', 'sanitize_settings'),
        ));
    }
    
    /**
     * Render dashboard page
     */
    public function render_dashboard() {
        $settings = ZimAdsense_Settings::get_settings();
        $api = new ZimAdsense_API();
        
        include ZIMADSENSE_PLUGIN_DIR . 'templates/admin/dashboard.php';
    }
    
    /**
     * Render ad management page
     */
    public function render_ad_management() {
        $settings = ZimAdsense_Settings::get_settings();
        $api = new ZimAdsense_API();
        $ad_types = $api->get_ad_types();
        $ads = isset($settings['ads']) ? $settings['ads'] : array();
        
        include ZIMADSENSE_PLUGIN_DIR . 'templates/admin/ad-management.php';
    }
    
    /**
     * Render settings page
     */
    public function render_settings() {
        $settings = ZimAdsense_Settings::get_settings();
        $api = new ZimAdsense_API();
        
        include ZIMADSENSE_PLUGIN_DIR . 'templates/admin/settings.php';
    }
    
    /**
     * AJAX: Save settings
     */
    public function ajax_save_settings() {
        check_ajax_referer('zimadsense_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'zimadsense-integration')));
        }
        
        // Handle both direct settings POST and AJAX settings POST
        if (isset($_POST['settings']) && is_array($_POST['settings'])) {
            $settings = $_POST['settings'];
            // Preserve API URL - it should not be changed
            $current_settings = ZimAdsense_Settings::get_settings();
            if (isset($current_settings['api_url'])) {
                $settings['api_url'] = $current_settings['api_url'];
            }
        } else {
            // Handle form submission
            $settings = ZimAdsense_Settings::get_settings();
            
            // API URL is read-only, don't allow changes
            // Keep existing API URL if it exists, otherwise use default
            if (!isset($settings['api_url']) || empty($settings['api_url'])) {
                $settings['api_url'] = 'https://zimadsense.com';
            }
            
            // Publisher ID and encrypted publisher ID are read-only after authentication
            // Only allow changes if they're empty (not yet authenticated)
            if (isset($_POST['publisher_id']) && empty($settings['publisher_id'])) {
                $settings['publisher_id'] = sanitize_text_field($_POST['publisher_id']);
            }
            if (isset($_POST['encrypted_publisher_id']) && empty($settings['encrypted_publisher_id'])) {
                $settings['encrypted_publisher_id'] = sanitize_text_field($_POST['encrypted_publisher_id']);
            }
            if (isset($_POST['auto_inject'])) {
                $settings['auto_inject'] = true;
            } else {
                $settings['auto_inject'] = false;
            }
        }
        
        $result = ZimAdsense_Settings::update_settings($settings);
        
        if ($result) {
            wp_send_json_success(array('message' => __('Settings saved successfully', 'zimadsense-integration')));
        } else {
            wp_send_json_error(array('message' => __('Failed to save settings', 'zimadsense-integration')));
        }
    }
    
    /**
     * AJAX: Test connection
     */
    public function ajax_test_connection() {
        check_ajax_referer('zimadsense_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'zimadsense-integration')));
        }
        
        $api = new ZimAdsense_API();
        $result = $api->test_connection();
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success(array('message' => __('Connection successful!', 'zimadsense-integration')));
        }
    }
    
    /**
     * AJAX: Authenticate
     */
    public function ajax_authenticate() {
        check_ajax_referer('zimadsense_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'zimadsense-integration')));
        }
        
        $username = isset($_POST['username']) ? sanitize_text_field($_POST['username']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        
        if (empty($username) || empty($password)) {
            wp_send_json_error(array('message' => __('Username and password are required', 'zimadsense-integration')));
        }
        
        $api = new ZimAdsense_API();
        $result = $api->authenticate($username, $password);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            // Auto-save publisher ID and encrypted publisher ID
            $settings = ZimAdsense_Settings::get_settings();
            
            if (isset($result['publisher_id']) && !empty($result['publisher_id'])) {
                $settings['publisher_id'] = sanitize_text_field($result['publisher_id']);
            }
            
            if (isset($result['encrypted_publisher_id']) && !empty($result['encrypted_publisher_id'])) {
                $settings['encrypted_publisher_id'] = sanitize_text_field($result['encrypted_publisher_id']);
            }
            
            // Save settings
            ZimAdsense_Settings::update_settings($settings);
            
            wp_send_json_success(array(
                'message' => __('Authentication successful', 'zimadsense-integration'),
                'publisher_id' => isset($result['publisher_id']) ? $result['publisher_id'] : '',
                'encrypted_publisher_id' => isset($result['encrypted_publisher_id']) ? $result['encrypted_publisher_id'] : '',
            ));
        }
    }
    
    /**
     * AJAX: Get ad types
     */
    public function ajax_get_ad_types() {
        check_ajax_referer('zimadsense_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'zimadsense-integration')));
        }
        
        $api = new ZimAdsense_API();
        $ad_types = $api->get_ad_types();
        
        if (is_wp_error($ad_types)) {
            wp_send_json_error(array('message' => $ad_types->get_error_message()));
        } else {
            wp_send_json_success(array('ad_types' => $ad_types));
        }
    }
    
    /**
     * AJAX: Get settings
     */
    public function ajax_get_settings() {
        check_ajax_referer('zimadsense_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'zimadsense-integration')));
        }
        
        $settings = ZimAdsense_Settings::get_settings();
        wp_send_json_success($settings);
    }
    
    /**
     * AJAX: Delete ad
     */
    public function ajax_delete_ad() {
        check_ajax_referer('zimadsense_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'zimadsense-integration')));
        }
        
        $ad_id = isset($_POST['ad_id']) ? absint($_POST['ad_id']) : 0;
        
        if (!$ad_id) {
            wp_send_json_error(array('message' => __('Invalid ad ID', 'zimadsense-integration')));
        }
        
        $settings = ZimAdsense_Settings::get_settings();
        $ads = isset($settings['ads']) ? $settings['ads'] : array();
        
        // Remove ad with matching ID
        $ads = array_filter($ads, function($ad) use ($ad_id) {
            return isset($ad['id']) && $ad['id'] != $ad_id;
        });
        
        // Re-index array
        $ads = array_values($ads);
        
        $settings['ads'] = $ads;
        $result = ZimAdsense_Settings::update_settings($settings);
        
        if ($result) {
            wp_send_json_success(array('message' => __('Ad deleted successfully', 'zimadsense-integration')));
        } else {
            wp_send_json_error(array('message' => __('Failed to delete ad', 'zimadsense-integration')));
        }
    }
}

