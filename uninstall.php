<?php
/**
 * DS Product Reviews — Uninstall
 * Chạy khi plugin bị xóa từ WP Admin.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) exit;

// Xóa settings
delete_option('ds_reviews_settings');
delete_option('ds_reviews_migrated');

// Xóa transient
delete_transient('ds_reviews_activated');
