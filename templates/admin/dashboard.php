<?php
/**
 * Dashboard Template
 *
 * @package ZimAdsenseIntegration
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap zimadsense-wrap">
    <h1 class="wp-heading-inline">
        <?php esc_html_e('ZimAdsense Dashboard', 'zimadsense-integration'); ?>
    </h1>
    
    <div class="zimadsense-dashboard">
        <div class="zimadsense-dashboard-grid">
            <!-- Connection Status -->
            <div class="zimadsense-card">
                <div class="zimadsense-card-header">
                    <h2><?php esc_html_e('Connection Status', 'zimadsense-integration'); ?></h2>
                </div>
                <div class="zimadsense-card-body">
                    <?php
                    $api = new ZimAdsense_API();
                    $connection_test = $api->test_connection();
                    $is_connected = !is_wp_error($connection_test);
                    ?>
                    <div class="zimadsense-status">
                        <span class="zimadsense-status-indicator <?php echo $is_connected ? 'connected' : 'disconnected'; ?>"></span>
                        <span class="zimadsense-status-text">
                            <?php
                            if ($is_connected) {
                                esc_html_e('Connected to ZimAdsense', 'zimadsense-integration');
                            } else {
                                esc_html_e('Not Connected', 'zimadsense-integration');
                            }
                            ?>
                        </span>
                    </div>
                    <button type="button" class="button button-secondary zimadsense-test-connection" style="margin-top: 10px;">
                        <?php esc_html_e('Test Connection', 'zimadsense-integration'); ?>
                    </button>
                </div>
            </div>
            
            <!-- Account Info -->
            <div class="zimadsense-card">
                <div class="zimadsense-card-header">
                    <h2><?php esc_html_e('Account Information', 'zimadsense-integration'); ?></h2>
                </div>
                <div class="zimadsense-card-body">
                    <?php if (!empty($settings['publisher_id'])) : ?>
                        <p>
                            <strong><?php esc_html_e('Publisher ID:', 'zimadsense-integration'); ?></strong>
                            <code><?php echo esc_html($settings['publisher_id']); ?></code>
                        </p>
                    <?php else : ?>
                        <p class="zimadsense-notice zimadsense-notice-warning">
                            <?php esc_html_e('Publisher ID not configured. Please go to Settings to configure your account.', 'zimadsense-integration'); ?>
                        </p>
                    <?php endif; ?>
                    
                    <?php if (!empty($settings['api_url'])) : ?>
                        <p>
                            <strong><?php esc_html_e('API URL:', 'zimadsense-integration'); ?></strong>
                            <code><?php echo esc_html($settings['api_url']); ?></code>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Active Ads -->
            <div class="zimadsense-card">
                <div class="zimadsense-card-header">
                    <h2><?php esc_html_e('Active Ads', 'zimadsense-integration'); ?></h2>
                </div>
                <div class="zimadsense-card-body">
                    <?php
                    $ads = isset($settings['ads']) ? $settings['ads'] : array();
                    $active_ads = array_filter($ads, function($ad) {
                        return isset($ad['enabled']) && $ad['enabled'];
                    });
                    ?>
                    <div class="zimadsense-stat">
                        <span class="zimadsense-stat-number"><?php echo count($active_ads); ?></span>
                        <span class="zimadsense-stat-label"><?php esc_html_e('Active Ad Units', 'zimadsense-integration'); ?></span>
                    </div>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=zimadsense-ads')); ?>" class="button button-primary" style="margin-top: 10px;">
                        <?php esc_html_e('Manage Ads', 'zimadsense-integration'); ?>
                    </a>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="zimadsense-card">
                <div class="zimadsense-card-header">
                    <h2><?php esc_html_e('Quick Actions', 'zimadsense-integration'); ?></h2>
                </div>
                <div class="zimadsense-card-body">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=zimadsense-ads')); ?>" class="button">
                        <?php esc_html_e('Add New Ad', 'zimadsense-integration'); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=zimadsense-settings')); ?>" class="button">
                        <?php esc_html_e('Settings', 'zimadsense-integration'); ?>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Help Section -->
        <div class="zimadsense-card" style="margin-top: 20px;">
            <div class="zimadsense-card-header">
                <h2><?php esc_html_e('Getting Started', 'zimadsense-integration'); ?></h2>
            </div>
            <div class="zimadsense-card-body">
                <ol>
                    <li><?php esc_html_e('Go to Settings and enter your ZimAdsense credentials', 'zimadsense-integration'); ?></li>
                    <li><?php esc_html_e('Navigate to Ad Management to add ad units', 'zimadsense-integration'); ?></li>
                    <li><?php esc_html_e('Configure ad positions and visibility settings', 'zimadsense-integration'); ?></li>
                    <li><?php esc_html_e('Use the shortcode [zimadsense size="300x250"] to manually place ads', 'zimadsense-integration'); ?></li>
                </ol>
            </div>
        </div>
    </div>
</div>

