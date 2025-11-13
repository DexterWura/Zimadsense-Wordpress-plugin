<?php
/**
 * Uninstall ZimAdsense Integration Plugin
 *
 * @package ZimAdsenseIntegration
 */

// Exit if accessed directly
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('zimadsense_settings');

// Clear any cached data
wp_cache_flush();

