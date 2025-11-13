<?php
/**
 * ZimAdsense Onboarding Wizard Class
 *
 * Handles the step-by-step onboarding process for new users
 *
 * @package ZimAdsenseIntegration
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ZimAdsense_Onboarding {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_onboarding_notice'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_onboarding_scripts'));
        add_action('wp_ajax_zimadsense_complete_step', array($this, 'ajax_complete_step'));
        add_action('wp_ajax_zimadsense_skip_onboarding', array($this, 'ajax_skip_onboarding'));
        add_action('admin_footer', array($this, 'render_onboarding_overlay'));
    }
    
    /**
     * Check if onboarding is needed
     *
     * @return bool
     */
    public static function is_onboarding_needed() {
        $settings = ZimAdsense_Settings::get_settings();
        $onboarding_completed = get_option('zimadsense_onboarding_completed', false);
        
        // Check if essential settings are missing
        $needs_onboarding = !$onboarding_completed && (
            empty($settings['publisher_id']) ||
            empty($settings['encrypted_publisher_id']) ||
            empty($settings['api_url'])
        );
        
        return $needs_onboarding;
    }
    
    /**
     * Get current onboarding step
     *
     * @return int
     */
    public static function get_current_step() {
        $settings = ZimAdsense_Settings::get_settings();
        $step = get_option('zimadsense_onboarding_step', 1);
        
        // Auto-advance based on completed steps
        if ($step == 1 && !empty($settings['api_url'])) {
            $step = 2;
            update_option('zimadsense_onboarding_step', $step);
        }
        
        if ($step == 2 && !empty($settings['publisher_id']) && !empty($settings['encrypted_publisher_id'])) {
            $step = 3;
            update_option('zimadsense_onboarding_step', $step);
        }
        
        if ($step == 3) {
            $ads = isset($settings['ads']) ? $settings['ads'] : array();
            if (!empty($ads)) {
                $step = 4;
                update_option('zimadsense_onboarding_step', $step);
            }
        }
        
        return $step;
    }
    
    /**
     * Add onboarding notice
     */
    public function add_onboarding_notice() {
        if (self::is_onboarding_needed() && isset($_GET['page']) && strpos($_GET['page'], 'zimadsense') !== false) {
            add_action('admin_notices', array($this, 'show_onboarding_notice'));
        }
    }
    
    /**
     * Show onboarding notice
     */
    public function show_onboarding_notice() {
        $current_step = self::get_current_step();
        ?>
        <div class="notice notice-info zimadsense-onboarding-notice is-dismissible" data-step="<?php echo esc_attr($current_step); ?>">
            <p>
                <strong><?php esc_html_e('Welcome to ZimAdsense!', 'zimadsense-integration'); ?></strong>
                <?php esc_html_e('Let\'s get you set up in just a few steps.', 'zimadsense-integration'); ?>
                <a href="#" class="zimadsense-start-onboarding" data-step="<?php echo esc_attr($current_step); ?>">
                    <?php esc_html_e('Start Setup Wizard', 'zimadsense-integration'); ?>
                </a>
            </p>
        </div>
        <?php
    }
    
    /**
     * Enqueue onboarding scripts
     */
    public function enqueue_onboarding_scripts($hook) {
        if (strpos($hook, 'zimadsense') === false && !self::is_onboarding_needed()) {
            return;
        }
        
        wp_enqueue_style(
            'zimadsense-onboarding',
            ZIMADSENSE_PLUGIN_URL . 'assets/css/onboarding.css',
            array(),
            ZIMADSENSE_VERSION
        );
        
        wp_enqueue_script(
            'zimadsense-onboarding',
            ZIMADSENSE_PLUGIN_URL . 'assets/js/onboarding.js',
            array('jquery'),
            ZIMADSENSE_VERSION,
            true
        );
        
        wp_localize_script('zimadsense-onboarding', 'zimadsenseOnboarding', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('zimadsense_onboarding_nonce'),
            'currentStep' => self::get_current_step(),
            'steps' => array(
                1 => array(
                    'title' => __('Connect to ZimAdsense', 'zimadsense-integration'),
                    'description' => __('Enter your ZimAdsense URL to connect your account.', 'zimadsense-integration'),
                    'page' => 'zimadsense-settings',
                    'selector' => '#zimadsense-api-url',
                ),
                2 => array(
                    'title' => __('Enter Your Publisher Credentials', 'zimadsense-integration'),
                    'description' => __('Add your Publisher ID and Encrypted Publisher ID from your ZimAdsense dashboard.', 'zimadsense-integration'),
                    'page' => 'zimadsense-settings',
                    'selector' => '#zimadsense-publisher-id',
                ),
                3 => array(
                    'title' => __('Add Your First Ad', 'zimadsense-integration'),
                    'description' => __('Create your first ad unit to start displaying ads on your site.', 'zimadsense-integration'),
                    'page' => 'zimadsense-ads',
                    'selector' => '.zimadsense-add-ad',
                ),
                4 => array(
                    'title' => __('You\'re All Set!', 'zimadsense-integration'),
                    'description' => __('Your ZimAdsense integration is complete. Start earning!', 'zimadsense-integration'),
                    'page' => 'zimadsense',
                    'selector' => '',
                ),
            ),
        ));
    }
    
    /**
     * Render onboarding overlay
     */
    public function render_onboarding_overlay() {
        if (!self::is_onboarding_needed()) {
            return;
        }
        
        $current_step = self::get_current_step();
        $steps = array(
            1 => __('Connect to ZimAdsense', 'zimadsense-integration'),
            2 => __('Enter Publisher Credentials', 'zimadsense-integration'),
            3 => __('Add Your First Ad', 'zimadsense-integration'),
            4 => __('Complete!', 'zimadsense-integration'),
        );
        
        ?>
        <div id="zimadsense-onboarding-overlay" class="zimadsense-onboarding-overlay" style="display: none;">
            <div class="zimadsense-onboarding-backdrop"></div>
            <div class="zimadsense-onboarding-modal">
                <div class="zimadsense-onboarding-header">
                    <h2><?php esc_html_e('ZimAdsense Setup Wizard', 'zimadsense-integration'); ?></h2>
                    <button class="zimadsense-onboarding-close" aria-label="<?php esc_attr_e('Close', 'zimadsense-integration'); ?>">×</button>
                </div>
                <div class="zimadsense-onboarding-progress">
                    <?php foreach ($steps as $step_num => $step_title) : ?>
                        <div class="zimadsense-onboarding-step <?php echo $step_num <= $current_step ? 'active' : ''; ?> <?php echo $step_num < $current_step ? 'completed' : ''; ?>" data-step="<?php echo esc_attr($step_num); ?>">
                            <div class="zimadsense-onboarding-step-number"><?php echo esc_html($step_num); ?></div>
                            <div class="zimadsense-onboarding-step-title"><?php echo esc_html($step_title); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="zimadsense-onboarding-content">
                    <div class="zimadsense-onboarding-step-content" data-step="1">
                        <h3><?php esc_html_e('Step 1: Connect to ZimAdsense', 'zimadsense-integration'); ?></h3>
                        <p><?php esc_html_e('First, we need to connect to your ZimAdsense account. Enter your ZimAdsense URL below.', 'zimadsense-integration'); ?></p>
                        <p><strong><?php esc_html_e('Default URL:', 'zimadsense-integration'); ?></strong> https://zimadsense.com</p>
                    </div>
                    <div class="zimadsense-onboarding-step-content" data-step="2" style="display: none;">
                        <h3><?php esc_html_e('Step 2: Enter Your Publisher Credentials', 'zimadsense-integration'); ?></h3>
                        <p><?php esc_html_e('You need to get your Publisher ID and Encrypted Publisher ID from your ZimAdsense dashboard.', 'zimadsense-integration'); ?></p>
                        <div class="zimadsense-onboarding-instructions">
                            <h4><?php esc_html_e('How to find your Publisher ID:', 'zimadsense-integration'); ?></h4>
                            <ol>
                                <li><?php esc_html_e('Log in to your ZimAdsense account', 'zimadsense-integration'); ?></li>
                                <li><?php esc_html_e('Go to Publisher → Advertisements', 'zimadsense-integration'); ?></li>
                                <li><?php esc_html_e('Click "Copy Script" on any ad unit', 'zimadsense-integration'); ?></li>
                                <li><?php esc_html_e('In the script, find: data-publisher="..."', 'zimadsense-integration'); ?></li>
                                <li><?php esc_html_e('The value between quotes is your Encrypted Publisher ID', 'zimadsense-integration'); ?></li>
                                <li><?php esc_html_e('Your Publisher ID is your user ID (usually a number) - you can find it in your account or contact support', 'zimadsense-integration'); ?></li>
                            </ol>
                        </div>
                    </div>
                    <div class="zimadsense-onboarding-step-content" data-step="3" style="display: none;">
                        <h3><?php esc_html_e('Step 3: Add Your First Ad', 'zimadsense-integration'); ?></h3>
                        <p><?php esc_html_e('Now let\'s create your first ad unit. You can choose the size and position.', 'zimadsense-integration'); ?></p>
                        <p><?php esc_html_e('Click the "Add New Ad" button to get started.', 'zimadsense-integration'); ?></p>
                    </div>
                    <div class="zimadsense-onboarding-step-content" data-step="4" style="display: none;">
                        <h3><?php esc_html_e('Congratulations! 🎉', 'zimadsense-integration'); ?></h3>
                        <p><?php esc_html_e('Your ZimAdsense integration is complete! Your ads will now appear on your website.', 'zimadsense-integration'); ?></p>
                        <p><?php esc_html_e('You can manage your ads, view reports, and configure settings from the ZimAdsense menu.', 'zimadsense-integration'); ?></p>
                    </div>
                </div>
                <div class="zimadsense-onboarding-footer">
                    <button class="button zimadsense-onboarding-skip"><?php esc_html_e('Skip Setup', 'zimadsense-integration'); ?></button>
                    <div class="zimadsense-onboarding-actions">
                        <button class="button zimadsense-onboarding-prev" style="display: none;"><?php esc_html_e('Previous', 'zimadsense-integration'); ?></button>
                        <button class="button button-primary zimadsense-onboarding-next"><?php esc_html_e('Next Step', 'zimadsense-integration'); ?></button>
                        <button class="button button-primary zimadsense-onboarding-complete" style="display: none;"><?php esc_html_e('Complete Setup', 'zimadsense-integration'); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * AJAX: Complete step
     */
    public function ajax_complete_step() {
        check_ajax_referer('zimadsense_onboarding_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'zimadsense-integration')));
        }
        
        $step = isset($_POST['step']) ? absint($_POST['step']) : 0;
        $next_step = $step + 1;
        
        update_option('zimadsense_onboarding_step', $next_step);
        
        wp_send_json_success(array(
            'next_step' => $next_step,
            'message' => __('Step completed', 'zimadsense-integration'),
        ));
    }
    
    /**
     * AJAX: Skip onboarding
     */
    public function ajax_skip_onboarding() {
        check_ajax_referer('zimadsense_onboarding_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'zimadsense-integration')));
        }
        
        update_option('zimadsense_onboarding_completed', true);
        delete_option('zimadsense_onboarding_step');
        
        wp_send_json_success(array('message' => __('Onboarding skipped', 'zimadsense-integration')));
    }
}

