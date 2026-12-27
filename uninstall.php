<?php
/**
 * Uninstall script for WooCommerce Attribute Cleaner
 *
 * @package WooAttributeCleaner
 */

// If uninstall not called from WordPress, then exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('wac_activated');

// Clean up any remaining transients (if any)
delete_transient('wac_cleanup_report');

// Note: We intentionally DO NOT delete any WooCommerce attribute data here
// as that should only be done manually by the user through the plugin interface.
// The uninstall process should only clean up plugin-specific options and data.