<?php
/**
 * Settings Template
 *
 * @package ZimAdsenseIntegration
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap zimadsense-wrap">
    <h1><?php esc_html_e('ZimAdsense Settings', 'zimadsense-integration'); ?></h1>
    
    <form id="zimadsense-settings-form" method="post" action="">
        <?php wp_nonce_field('zimadsense_admin_nonce', 'zimadsense_nonce'); ?>
        <input type="hidden" name="action" value="zimadsense_save_settings">
        
        <div class="zimadsense-settings">
            <!-- API Settings -->
            <div class="zimadsense-card">
                <div class="zimadsense-card-header">
                    <h2><?php esc_html_e('API Settings', 'zimadsense-integration'); ?></h2>
                </div>
                <div class="zimadsense-card-body">
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="zimadsense-api-url"><?php esc_html_e('ZimAdsense URL', 'zimadsense-integration'); ?></label>
                            </th>
                            <td>
                                <input type="url" id="zimadsense-api-url" name="api_url" value="<?php echo esc_attr($settings['api_url'] ?? 'https://zimadsense.com'); ?>" class="regular-text" readonly required>
                                <p class="description">
                                    <?php esc_html_e('The base URL of your ZimAdsense installation. This cannot be changed.', 'zimadsense-integration'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Authentication -->
            <div class="zimadsense-card" style="margin-top: 20px;">
                <div class="zimadsense-card-header">
                    <h2><?php esc_html_e('Authentication', 'zimadsense-integration'); ?></h2>
                </div>
                <div class="zimadsense-card-body">
                    <p class="description">
                        <?php esc_html_e('Enter your ZimAdsense publisher credentials to connect your account.', 'zimadsense-integration'); ?>
                    </p>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="zimadsense-username"><?php esc_html_e('Username or Email', 'zimadsense-integration'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="zimadsense-username" name="username" value="" class="regular-text" autocomplete="off">
                                <p class="description">
                                    <?php esc_html_e('Your ZimAdsense publisher username or email address.', 'zimadsense-integration'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="zimadsense-password"><?php esc_html_e('Password', 'zimadsense-integration'); ?></label>
                            </th>
                            <td>
                                <input type="password" id="zimadsense-password" name="password" value="" class="regular-text" autocomplete="off">
                                <p class="description">
                                    <?php esc_html_e('Your ZimAdsense publisher password.', 'zimadsense-integration'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row"></th>
                            <td>
                                <button type="button" class="button zimadsense-authenticate">
                                    <?php esc_html_e('Authenticate', 'zimadsense-integration'); ?>
                                </button>
                                <span class="spinner" style="float: none; margin-left: 10px;"></span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Publisher Settings -->
            <div class="zimadsense-card" style="margin-top: 20px;">
                <div class="zimadsense-card-header">
                    <h2><?php esc_html_e('Publisher Settings', 'zimadsense-integration'); ?></h2>
                </div>
                <div class="zimadsense-card-body">
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="zimadsense-publisher-id"><?php esc_html_e('Publisher ID', 'zimadsense-integration'); ?></label>
                            </th>
                            <td>
                                <?php $is_authenticated = !empty($settings['publisher_id'] ?? ''); ?>
                                <input type="text" id="zimadsense-publisher-id" name="publisher_id" value="<?php echo esc_attr($settings['publisher_id'] ?? ''); ?>" class="regular-text" <?php echo $is_authenticated ? 'readonly' : ''; ?>>
                                <p class="description">
                                    <?php if ($is_authenticated) : ?>
                                        <?php esc_html_e('Publisher ID is automatically set after authentication and cannot be changed manually.', 'zimadsense-integration'); ?>
                                    <?php else : ?>
                                        <?php esc_html_e('This will be automatically set after successful authentication.', 'zimadsense-integration'); ?>
                                    <?php endif; ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="zimadsense-encrypted-publisher-id"><?php esc_html_e('Encrypted Publisher ID', 'zimadsense-integration'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="zimadsense-encrypted-publisher-id" name="encrypted_publisher_id" value="<?php echo esc_attr($settings['encrypted_publisher_id'] ?? ''); ?>" class="regular-text large-text" <?php echo $is_authenticated ? 'readonly' : ''; ?>>
                                <p class="description">
                                    <?php if ($is_authenticated) : ?>
                                        <?php esc_html_e('Encrypted Publisher ID is automatically set after authentication and cannot be changed manually.', 'zimadsense-integration'); ?>
                                    <?php else : ?>
                                        <?php esc_html_e('This will be automatically set after successful authentication.', 'zimadsense-integration'); ?>
                                    <?php endif; ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- General Settings -->
            <div class="zimadsense-card" style="margin-top: 20px;">
                <div class="zimadsense-card-header">
                    <h2><?php esc_html_e('General Settings', 'zimadsense-integration'); ?></h2>
                </div>
                <div class="zimadsense-card-body">
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="zimadsense-auto-inject"><?php esc_html_e('Auto Inject Ads', 'zimadsense-integration'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" id="zimadsense-auto-inject" name="auto_inject" value="1" <?php checked(isset($settings['auto_inject']) ? $settings['auto_inject'] : true); ?>>
                                    <?php esc_html_e('Automatically inject ads based on position settings', 'zimadsense-integration'); ?>
                                </label>
                                <p class="description">
                                    <?php esc_html_e('If disabled, ads will only appear when using the shortcode [zimadsense].', 'zimadsense-integration'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <p class="submit">
                <button type="submit" class="button button-primary">
                    <?php esc_html_e('Save Settings', 'zimadsense-integration'); ?>
                </button>
            </p>
        </div>
    </form>
</div>

