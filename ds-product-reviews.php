<?php
/**
 * Plugin Name: DS Product Reviews
 * Description: Hệ thống đánh giá sản phẩm tùy chỉnh — tương thích WooCommerce, Bricks Builder, Elementor, Flatsome
 * Version: 2.0.0
 * Author: Bui Thuc Dong
 * Author URI: https://buithucdong.com
 * Plugin URI: https://d-solutions.vn/ds-product-reviews
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ds-product-reviews
 */

if (!defined('ABSPATH')) exit;

define('DS_REVIEWS_VERSION', '2.0.0');
define('DS_REVIEWS_PATH', plugin_dir_path(__FILE__));
define('DS_REVIEWS_URL', plugin_dir_url(__FILE__));

require_once DS_REVIEWS_PATH . 'includes/class-ds-ajax.php';
require_once DS_REVIEWS_PATH . 'includes/class-ds-shortcode.php';
require_once DS_REVIEWS_PATH . 'includes/class-ds-admin.php';

class DS_Product_Reviews {

    private static $instance = null;

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        new DS_Reviews_Ajax();
        new DS_Reviews_Shortcode();

        if (is_admin()) {
            new DS_Reviews_Admin();
        }

        // Tự động thay thế tab Reviews WooCommerce
        add_filter('woocommerce_product_tabs', [$this, 'replace_woo_reviews_tab'], 98);
    }

    /**
     * Thay thế tab Reviews mặc định của WooCommerce bằng DS Reviews
     * Hoạt động với mọi WooCommerce theme: Flatsome, Storefront, Astra, OceanWP...
     */
    public function replace_woo_reviews_tab($tabs) {
        $settings = get_option('ds_reviews_settings', []);
        $enabled  = isset($settings['woo_replace']) ? (bool) $settings['woo_replace'] : true;

        if (!$enabled) return $tabs;

        // Xóa tab reviews mặc định
        unset($tabs['reviews']);

        // Thêm tab mới với DS Reviews
        $tabs['ds_reviews'] = [
            'title'    => 'Đánh giá',
            'priority' => 30,
            'callback' => [$this, 'render_woo_reviews_tab'],
        ];

        return $tabs;
    }

    /**
     * Render nội dung tab DS Reviews trong WooCommerce product page
     */
    public function render_woo_reviews_tab() {
        global $product;
        $post_id = $product ? $product->get_id() : get_the_ID();
        echo do_shortcode('[ds_product_reviews post_id="' . absint($post_id) . '"]');
    }

    /**
     * Migration: chuyển data cũ từ post_meta sang wp_comments (chạy 1 lần)
     */
    public static function activate() {
        set_transient('ds_reviews_activated', true, 60);

        if (get_option('ds_reviews_migrated')) return;

        global $wpdb;
        $post_ids = $wpdb->get_col(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ds_product_reviews'"
        );

        foreach ($post_ids as $post_id) {
            $reviews = get_post_meta($post_id, '_ds_product_reviews', true);
            if (!is_array($reviews)) continue;

            foreach ($reviews as $review) {
                if (empty($review['name']) || empty($review['content'])) continue;

                $comment_id = wp_insert_comment([
                    'comment_post_ID'  => $post_id,
                    'comment_author'   => sanitize_text_field($review['name']),
                    'comment_content'  => sanitize_textarea_field($review['content']),
                    'comment_date'     => $review['date'] ?? current_time('mysql'),
                    'comment_approved' => !empty($review['approved']) ? 1 : 0,
                    'comment_type'     => 'review',
                    'comment_author_IP' => $review['ip'] ?? '',
                ]);

                if ($comment_id) {
                    add_comment_meta($comment_id, 'rating', floatval($review['rating'] ?? 0));
                    add_comment_meta($comment_id, 'verified', !empty($review['is_buyer']) ? 1 : 0);
                }
            }
        }

        update_option('ds_reviews_migrated', true);
    }
}

// Hooks đăng ký ở scope ngoài cùng (bắt buộc theo WordPress)
register_activation_hook(__FILE__, ['DS_Product_Reviews', 'activate']);

// Init plugin
DS_Product_Reviews::instance();
