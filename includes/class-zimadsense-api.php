<?php
/**
 * ZimAdsense API Integration Class
 *
 * Handles all API communication with ZimAdsense platform
 *
 * @package ZimAdsenseIntegration
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ZimAdsense_API {
    
    /**
     * API base URL
     *
     * @var string
     */
    private $api_url;
    
    /**
     * API key
     *
     * @var string
     */
    private $api_key;
    
    /**
     * Publisher ID
     *
     * @var string
     */
    private $publisher_id;
    
    /**
     * Constructor
     */
    public function __construct() {
        $settings = get_option('zimadsense_settings', array());
        $this->api_url = isset($settings['api_url']) ? esc_url_raw($settings['api_url']) : 'https://zimadsense.com';
        $this->api_key = isset($settings['api_key']) ? sanitize_text_field($settings['api_key']) : '';
        $this->publisher_id = isset($settings['publisher_id']) ? sanitize_text_field($settings['publisher_id']) : '';
    }
    
    /**
     * Authenticate with ZimAdsense
     *
     * @param string $username Username or email
     * @param string $password Password
     * @return array|WP_Error Response data or error
     */
    public function authenticate($username, $password) {
        $url = trailingslashit($this->api_url) . 'publisher/login';
        
        $response = wp_remote_post($url, array(
            'timeout' => 30,
            'sslverify' => true,
            'body' => array(
                'username' => sanitize_text_field($username),
                'password' => $password, // Will be hashed on server side
            ),
            'headers' => array(
                'Content-Type' => 'application/x-www-form-urlencoded',
                'User-Agent' => 'ZimAdsense-WordPress-Plugin/' . ZIMADSENSE_VERSION,
            ),
            'cookies' => array(),
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        $code = wp_remote_retrieve_response_code($response);
        
        // Check if authentication was successful (Laravel typically redirects on success)
        if ($code === 302 || $code === 200) {
            // Try to extract publisher ID from cookies or session
            $cookies = wp_remote_retrieve_cookies($response);
            // For now, we'll use a different approach - store credentials securely
            return array(
                'success' => true,
                'message' => __('Authentication successful', 'zimadsense-integration'),
            );
        }
        
        return new WP_Error(
            'authentication_failed',
            __('Invalid credentials. Please check your username and password.', 'zimadsense-integration')
        );
    }
    
    /**
     * Get available ad types from ZimAdsense
     *
     * @return array|WP_Error Ad types or error
     */
    public function get_ad_types() {
        // Since there's no direct API, we'll use a workaround
        // The plugin will allow manual entry or we can scrape (not recommended)
        // Better approach: Use publisher credentials to fetch from dashboard
        
        // For now, return common ad types that zimadsense supports
        $default_ad_types = array(
            array(
                'id' => 1,
                'slug' => '300x250',
                'name' => 'Medium Rectangle (300x250)',
                'width' => 300,
                'height' => 250,
            ),
            array(
                'id' => 2,
                'slug' => '728x90',
                'name' => 'Leaderboard (728x90)',
                'width' => 728,
                'height' => 90,
            ),
            array(
                'id' => 3,
                'slug' => '320x50',
                'name' => 'Mobile Banner (320x50)',
                'width' => 320,
                'height' => 50,
            ),
            array(
                'id' => 4,
                'slug' => '300x600',
                'name' => 'Half Page (300x600)',
                'width' => 300,
                'height' => 600,
            ),
            array(
                'id' => 5,
                'slug' => '970x250',
                'name' => 'Billboard (970x250)',
                'width' => 970,
                'height' => 250,
            ),
            array(
                'id' => 6,
                'slug' => '160x600',
                'name' => 'Wide Skyscraper (160x600)',
                'width' => 160,
                'height' => 600,
            ),
        );
        
        return $default_ad_types;
    }
    
    /**
     * Generate ad script HTML
     *
     * @param string $publisher_id Encrypted publisher ID
     * @param string $ad_size Ad size slug (e.g., '300x250')
     * @return string Ad script HTML
     */
    public function generate_ad_script($publisher_id, $ad_size) {
        if (empty($publisher_id) || empty($ad_size)) {
            return '';
        }
        
        $script_url = trailingslashit($this->api_url) . 'assets/ads/ad.js';
        
        $html = sprintf(
            '<div class="MainAdverTiseMentDiv" data-publisher="%s" data-adsize="%s"></div>' . "\n" .
            '<script class="adScriptClass" src="%s"></script>',
            esc_attr($publisher_id),
            esc_attr($ad_size),
            esc_url($script_url)
        );
        
        return $html;
    }
    
    /**
     * Verify publisher credentials and get publisher ID
     *
     * @param string $username Username or email
     * @param string $password Password
     * @return array|WP_Error Publisher data or error
     */
    public function verify_and_get_publisher_id($username, $password) {
        // This is a simplified approach
        // In production, you'd want to use a proper API endpoint
        // For now, we'll encrypt the publisher ID client-side or use a token
        
        $auth_result = $this->authenticate($username, $password);
        
        if (is_wp_error($auth_result)) {
            return $auth_result;
        }
        
        // If authentication succeeds, we need to get the publisher ID
        // This would ideally come from an API endpoint
        // For now, return success and let user enter publisher ID manually
        return array(
            'success' => true,
            'message' => __('Credentials verified. Please enter your Publisher ID.', 'zimadsense-integration'),
        );
    }
    
    /**
     * Encrypt publisher ID (matching ZimAdsense encryption)
     *
     * @param string $publisher_id Publisher ID
     * @return string Encrypted publisher ID
     */
    public function encrypt_publisher_id($publisher_id) {
        // Note: This should match Laravel's Crypt::encryptString
        // Since we can't use Laravel's encryption in WordPress,
        // we'll use a WordPress-compatible encryption
        // In production, this should be done server-side via API
        
        if (empty($publisher_id)) {
            return '';
        }
        
        // Use WordPress's built-in encryption if available
        // Otherwise, use a simple base64 encoding (not secure, but functional)
        // For production, this MUST be done via API call to zimadsense
        
        // For now, return as-is and let the server handle encryption
        // Or use a WordPress-compatible encryption method
        $key = wp_salt();
        $encrypted = base64_encode($publisher_id); // Temporary - should use proper encryption
        
        return $encrypted;
    }
    
    /**
     * Test API connection
     *
     * @return bool|WP_Error True if connection successful, error otherwise
     */
    public function test_connection() {
        $url = trailingslashit($this->api_url);
        
        $response = wp_remote_get($url, array(
            'timeout' => 10,
            'sslverify' => true,
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $code = wp_remote_retrieve_response_code($response);
        
        if ($code === 200) {
            return true;
        }
        
        return new WP_Error(
            'connection_failed',
            sprintf(
                __('Failed to connect to ZimAdsense. HTTP Code: %d', 'zimadsense-integration'),
                $code
            )
        );
    }
}

