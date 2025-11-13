<?php
/**
 * ZimAdsense Frontend Class
 *
 * Handles frontend ad injection
 *
 * @package ZimAdsenseIntegration
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ZimAdsense_Frontend {
    
    /**
     * Constructor
     */
    public function __construct() {
        $settings = ZimAdsense_Settings::get_settings();
        
        // Always initialize shortcode support
        add_shortcode('zimadsense', array($this, 'render_shortcode'));
        
        // Enqueue frontend styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_styles'));
        
        if (isset($settings['auto_inject']) && $settings['auto_inject']) {
            $this->init_hooks();
        }
    }
    
    /**
     * Enqueue frontend styles
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            'zimadsense-frontend',
            ZIMADSENSE_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            ZIMADSENSE_VERSION
        );
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        $settings = ZimAdsense_Settings::get_settings();
        $ads = isset($settings['ads']) ? $settings['ads'] : array();
        
        foreach ($ads as $ad) {
            if (!isset($ad['enabled']) || !$ad['enabled']) {
                continue;
            }
            
            $position = isset($ad['position']) ? $ad['position'] : 'manual';
            $priority = isset($ad['priority']) ? absint($ad['priority']) : 10;
            
            switch ($position) {
                case 'before_content':
                    add_filter('the_content', array($this, 'inject_before_content'), $priority);
                    break;
                    
                case 'after_content':
                    add_filter('the_content', array($this, 'inject_after_content'), $priority);
                    break;
                    
                case 'before_post':
                    add_action('the_post', array($this, 'inject_before_post'), $priority);
                    break;
                    
                case 'after_post':
                    add_action('the_post', array($this, 'inject_after_post'), $priority);
                    break;
                    
                case 'header':
                    add_action('wp_head', array($this, 'inject_header'), $priority);
                    break;
                    
                case 'footer':
                    add_action('wp_footer', array($this, 'inject_footer'), $priority);
                    break;
                    
                case 'sidebar':
                    add_action('dynamic_sidebar_before', array($this, 'inject_sidebar'), $priority);
                    break;
            }
        }
        
    }
    
    /**
     * Inject ad before content
     *
     * @param string $content Post content
     * @return string Modified content
     */
    public function inject_before_content($content) {
        if (!$this->should_inject_ad()) {
            return $content;
        }
        
        $ad_html = $this->get_ad_html('before_content');
        return $ad_html . $content;
    }
    
    /**
     * Inject ad after content
     *
     * @param string $content Post content
     * @return string Modified content
     */
    public function inject_after_content($content) {
        if (!$this->should_inject_ad()) {
            return $content;
        }
        
        $ad_html = $this->get_ad_html('after_content');
        return $content . $ad_html;
    }
    
    /**
     * Inject ad before post
     */
    public function inject_before_post() {
        if (!$this->should_inject_ad()) {
            return;
        }
        
        echo $this->get_ad_html('before_post');
    }
    
    /**
     * Inject ad after post
     */
    public function inject_after_post() {
        if (!$this->should_inject_ad()) {
            return;
        }
        
        echo $this->get_ad_html('after_post');
    }
    
    /**
     * Inject ad in header
     */
    public function inject_header() {
        echo $this->get_ad_html('header');
    }
    
    /**
     * Inject ad in footer
     */
    public function inject_footer() {
        echo $this->get_ad_html('footer');
    }
    
    /**
     * Inject ad in sidebar
     */
    public function inject_sidebar() {
        echo $this->get_ad_html('sidebar');
    }
    
    /**
     * Render shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string Ad HTML
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts(array(
            'size' => '',
            'id' => '',
        ), $atts, 'zimadsense');
        
        if (!empty($atts['id'])) {
            return $this->get_ad_html_by_id($atts['id']);
        }
        
        if (!empty($atts['size'])) {
            return $this->get_ad_html_by_size($atts['size']);
        }
        
        return '';
    }
    
    /**
     * Get ad HTML for a position
     *
     * @param string $position Ad position
     * @return string Ad HTML
     */
    private function get_ad_html($position) {
        $settings = ZimAdsense_Settings::get_settings();
        $ads = isset($settings['ads']) ? $settings['ads'] : array();
        
        foreach ($ads as $ad) {
            if (!isset($ad['enabled']) || !$ad['enabled']) {
                continue;
            }
            
            if (isset($ad['position']) && $ad['position'] === $position) {
                if (!$this->should_show_ad($ad)) {
                    continue;
                }
                
                return $this->render_ad($ad);
            }
        }
        
        return '';
    }
    
    /**
     * Get ad HTML by ID
     *
     * @param int $ad_id Ad ID
     * @return string Ad HTML
     */
    private function get_ad_html_by_id($ad_id) {
        $settings = ZimAdsense_Settings::get_settings();
        $ads = isset($settings['ads']) ? $settings['ads'] : array();
        
        foreach ($ads as $ad) {
            if (isset($ad['id']) && $ad['id'] == $ad_id) {
                return $this->render_ad($ad);
            }
        }
        
        return '';
    }
    
    /**
     * Get ad HTML by size
     *
     * @param string $size Ad size
     * @return string Ad HTML
     */
    private function get_ad_html_by_size($size) {
        $settings = ZimAdsense_Settings::get_settings();
        $ads = isset($settings['ads']) ? $settings['ads'] : array();
        
        foreach ($ads as $ad) {
            if (isset($ad['ad_size']) && $ad['ad_size'] === $size) {
                if (isset($ad['enabled']) && $ad['enabled']) {
                    return $this->render_ad($ad);
                }
            }
        }
        
        return '';
    }
    
    /**
     * Render ad HTML
     *
     * @param array $ad Ad configuration
     * @return string Ad HTML
     */
    private function render_ad($ad) {
        $settings = ZimAdsense_Settings::get_settings();
        $publisher_id = isset($settings['encrypted_publisher_id']) 
            ? $settings['encrypted_publisher_id'] 
            : (isset($settings['publisher_id']) ? $settings['publisher_id'] : '');
        
        if (empty($publisher_id) || empty($ad['ad_size'])) {
            return '';
        }
        
        $api = new ZimAdsense_API();
        $ad_html = $api->generate_ad_script($publisher_id, $ad['ad_size']);
        
        // Wrap in a container for styling
        $wrapper_class = 'zimadsense-ad-wrapper';
        $wrapper_class .= ' zimadsense-ad-' . esc_attr($ad['ad_size']);
        if (isset($ad['id'])) {
            $wrapper_class .= ' zimadsense-ad-id-' . absint($ad['id']);
        }
        
        return sprintf(
            '<div class="%s">%s</div>',
            esc_attr($wrapper_class),
            $ad_html
        );
    }
    
    /**
     * Check if ad should be injected
     *
     * @return bool True if ad should be injected
     */
    private function should_inject_ad() {
        // Don't inject in admin
        if (is_admin()) {
            return false;
        }
        
        // Don't inject in feeds
        if (is_feed()) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Check if specific ad should be shown
     *
     * @param array $ad Ad configuration
     * @return bool True if ad should be shown
     */
    private function should_show_ad($ad) {
        // Check post types
        if (isset($ad['post_types']) && is_array($ad['post_types']) && !empty($ad['post_types'])) {
            $current_post_type = get_post_type();
            if (!in_array($current_post_type, $ad['post_types'])) {
                return false;
            }
        }
        
        // Check excluded pages
        if (isset($ad['exclude_pages']) && is_array($ad['exclude_pages']) && !empty($ad['exclude_pages'])) {
            $current_page_id = get_the_ID();
            if (in_array($current_page_id, $ad['exclude_pages'])) {
                return false;
            }
        }
        
        return true;
    }
}

