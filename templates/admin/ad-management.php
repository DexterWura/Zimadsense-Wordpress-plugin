<?php
/**
 * Ad Management Template
 *
 * @package ZimAdsenseIntegration
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

$ads = isset($settings['ads']) ? $settings['ads'] : array();
$next_ad_id = !empty($ads) ? max(array_column($ads, 'id')) + 1 : 1;
?>

<div class="wrap zimadsense-wrap">
    <h1 class="wp-heading-inline">
        <?php esc_html_e('Ad Management', 'zimadsense-integration'); ?>
    </h1>
    <a href="#" class="page-title-action zimadsense-add-ad">
        <?php esc_html_e('Add New Ad', 'zimadsense-integration'); ?>
    </a>
    
    <div class="zimadsense-ad-management">
        <!-- Add/Edit Ad Form (Hidden by default) -->
        <div id="zimadsense-ad-form" class="zimadsense-card" style="display: none; margin-top: 20px;">
            <div class="zimadsense-card-header">
                <h2 id="zimadsense-form-title"><?php esc_html_e('Add New Ad', 'zimadsense-integration'); ?></h2>
            </div>
            <div class="zimadsense-card-body">
                <form id="zimadsense-ad-form-inner">
                    <input type="hidden" id="zimadsense-ad-id" name="ad_id" value="">
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="zimadsense-ad-size"><?php esc_html_e('Ad Size', 'zimadsense-integration'); ?></label>
                            </th>
                            <td>
                                <select id="zimadsense-ad-size" name="ad_size" class="regular-text" required>
                                    <option value=""><?php esc_html_e('Select Ad Size', 'zimadsense-integration'); ?></option>
                                    <?php foreach ($ad_types as $ad_type) : ?>
                                        <option value="<?php echo esc_attr($ad_type['slug']); ?>">
                                            <?php echo esc_html($ad_type['name'] . ' (' . $ad_type['slug'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description">
                                    <?php esc_html_e('Select the size of the ad unit you want to display.', 'zimadsense-integration'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="zimadsense-ad-position"><?php esc_html_e('Position', 'zimadsense-integration'); ?></label>
                            </th>
                            <td>
                                <select id="zimadsense-ad-position" name="position" class="regular-text">
                                    <option value="manual"><?php esc_html_e('Manual (Shortcode)', 'zimadsense-integration'); ?></option>
                                    <option value="before_content"><?php esc_html_e('Before Content', 'zimadsense-integration'); ?></option>
                                    <option value="after_content"><?php esc_html_e('After Content', 'zimadsense-integration'); ?></option>
                                    <option value="before_post"><?php esc_html_e('Before Post', 'zimadsense-integration'); ?></option>
                                    <option value="after_post"><?php esc_html_e('After Post', 'zimadsense-integration'); ?></option>
                                    <option value="header"><?php esc_html_e('Header', 'zimadsense-integration'); ?></option>
                                    <option value="footer"><?php esc_html_e('Footer', 'zimadsense-integration'); ?></option>
                                    <option value="sidebar"><?php esc_html_e('Sidebar', 'zimadsense-integration'); ?></option>
                                </select>
                                <p class="description">
                                    <?php esc_html_e('Choose where to automatically place this ad, or use Manual for shortcode placement.', 'zimadsense-integration'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="zimadsense-ad-priority"><?php esc_html_e('Priority', 'zimadsense-integration'); ?></label>
                            </th>
                            <td>
                                <input type="number" id="zimadsense-ad-priority" name="priority" value="10" min="1" max="100" class="small-text">
                                <p class="description">
                                    <?php esc_html_e('Lower numbers execute first. Default is 10.', 'zimadsense-integration'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="zimadsense-ad-post-types"><?php esc_html_e('Post Types', 'zimadsense-integration'); ?></label>
                            </th>
                            <td>
                                <?php
                                $post_types = get_post_types(array('public' => true), 'objects');
                                foreach ($post_types as $post_type) :
                                ?>
                                    <label style="display: block; margin-bottom: 5px;">
                                        <input type="checkbox" name="post_types[]" value="<?php echo esc_attr($post_type->name); ?>" class="zimadsense-post-type-checkbox">
                                        <?php echo esc_html($post_type->label); ?>
                                    </label>
                                <?php endforeach; ?>
                                <p class="description">
                                    <?php esc_html_e('Select post types where this ad should appear. Leave empty for all.', 'zimadsense-integration'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="zimadsense-ad-enabled"><?php esc_html_e('Enabled', 'zimadsense-integration'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" id="zimadsense-ad-enabled" name="enabled" value="1" checked>
                                    <?php esc_html_e('Enable this ad unit', 'zimadsense-integration'); ?>
                                </label>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary">
                            <?php esc_html_e('Save Ad', 'zimadsense-integration'); ?>
                        </button>
                        <button type="button" class="button zimadsense-cancel-form">
                            <?php esc_html_e('Cancel', 'zimadsense-integration'); ?>
                        </button>
                    </p>
                </form>
            </div>
        </div>
        
        <!-- Ads List -->
        <div class="zimadsense-ads-list" style="margin-top: 20px;">
            <?php if (empty($ads)) : ?>
                <div class="zimadsense-card">
                    <div class="zimadsense-card-body">
                        <p><?php esc_html_e('No ads configured yet. Click "Add New Ad" to get started.', 'zimadsense-integration'); ?></p>
                    </div>
                </div>
            <?php else : ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('ID', 'zimadsense-integration'); ?></th>
                            <th><?php esc_html_e('Ad Size', 'zimadsense-integration'); ?></th>
                            <th><?php esc_html_e('Position', 'zimadsense-integration'); ?></th>
                            <th><?php esc_html_e('Priority', 'zimadsense-integration'); ?></th>
                            <th><?php esc_html_e('Status', 'zimadsense-integration'); ?></th>
                            <th><?php esc_html_e('Actions', 'zimadsense-integration'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ads as $ad) : ?>
                            <tr data-ad-id="<?php echo esc_attr($ad['id']); ?>">
                                <td><?php echo esc_html($ad['id']); ?></td>
                                <td><strong><?php echo esc_html($ad['ad_size']); ?></strong></td>
                                <td><?php echo esc_html(ucfirst(str_replace('_', ' ', $ad['position']))); ?></td>
                                <td><?php echo esc_html($ad['priority']); ?></td>
                                <td>
                                    <?php if (isset($ad['enabled']) && $ad['enabled']) : ?>
                                        <span class="zimadsense-badge zimadsense-badge-success"><?php esc_html_e('Enabled', 'zimadsense-integration'); ?></span>
                                    <?php else : ?>
                                        <span class="zimadsense-badge zimadsense-badge-disabled"><?php esc_html_e('Disabled', 'zimadsense-integration'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="button button-small zimadsense-edit-ad" data-ad-id="<?php echo esc_attr($ad['id']); ?>">
                                        <?php esc_html_e('Edit', 'zimadsense-integration'); ?>
                                    </button>
                                    <button type="button" class="button button-small button-link-delete zimadsense-delete-ad" data-ad-id="<?php echo esc_attr($ad['id']); ?>">
                                        <?php esc_html_e('Delete', 'zimadsense-integration'); ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

