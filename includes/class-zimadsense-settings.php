<?php
/**
 * ZimAdsense Settings Class
 *
 * Handles plugin settings and options
 *
 * @package ZimAdsenseIntegration
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ZimAdsense_Settings {
    
    /**
     * Get plugin settings
     *
     * @return array Settings array
     */
    public static function get_settings() {
        return get_option('zimadsense_settings', array());
    }
    
    /**
     * Update plugin settings
     *
     * @param array $settings Settings array
     * @return bool True on success, false on failure
     */
    public static function update_settings($settings) {
        // Sanitize settings
        $sanitized = self::sanitize_settings($settings);
        return update_option('zimadsense_settings', $sanitized);
    }
    
    /**
     * Sanitize settings
     *
     * @param array $settings Raw settings
     * @return array Sanitized settings
     */
    public static function sanitize_settings($settings) {
        $sanitized = array();
        
        // API URL
        if (isset($settings['api_url'])) {
            $sanitized['api_url'] = esc_url_raw($settings['api_url']);
        }
        
        // API Key (encrypted storage)
        if (isset($settings['api_key'])) {
            $sanitized['api_key'] = sanitize_text_field($settings['api_key']);
        }
        
        // Publisher ID
        if (isset($settings['publisher_id'])) {
            $sanitized['publisher_id'] = sanitize_text_field($settings['publisher_id']);
        }
        
        // Encrypted Publisher ID
        if (isset($settings['encrypted_publisher_id'])) {
            $sanitized['encrypted_publisher_id'] = sanitize_text_field($settings['encrypted_publisher_id']);
        }
        
        // Ads array
        if (isset($settings['ads']) && is_array($settings['ads'])) {
            $sanitized['ads'] = array();
            foreach ($settings['ads'] as $ad) {
                $sanitized['ads'][] = array(
                    'id' => isset($ad['id']) ? absint($ad['id']) : 0,
                    'ad_size' => isset($ad['ad_size']) ? sanitize_text_field($ad['ad_size']) : '',
                    'position' => isset($ad['position']) ? sanitize_text_field($ad['position']) : 'manual',
                    'enabled' => isset($ad['enabled']) ? (bool) $ad['enabled'] : false,
                    'priority' => isset($ad['priority']) ? absint($ad['priority']) : 10,
                    'post_types' => isset($ad['post_types']) && is_array($ad['post_types']) 
                        ? array_map('sanitize_text_field', $ad['post_types']) 
                        : array(),
                    'exclude_pages' => isset($ad['exclude_pages']) && is_array($ad['exclude_pages'])
                        ? array_map('absint', $ad['exclude_pages'])
                        : array(),
                );
            }
        }
        
        // Auto inject
        if (isset($settings['auto_inject'])) {
            $sanitized['auto_inject'] = (bool) $settings['auto_inject'];
        }
        
        return $sanitized;
    }
    
    /**
     * Get a specific setting
     *
     * @param string $key Setting key
     * @param mixed $default Default value
     * @return mixed Setting value
     */
    public static function get($key, $default = null) {
        $settings = self::get_settings();
        return isset($settings[$key]) ? $settings[$key] : $default;
    }
    
    /**
     * Update a specific setting
     *
     * @param string $key Setting key
     * @param mixed $value Setting value
     * @return bool True on success, false on failure
     */
    public static function update($key, $value) {
        $settings = self::get_settings();
        $settings[$key] = $value;
        return self::update_settings($settings);
    }
}

