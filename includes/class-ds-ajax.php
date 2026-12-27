<?php
if (!defined('ABSPATH')) exit;

class DS_Reviews_Ajax {

    public function __construct() {
        add_action('wp_ajax_ds_submit_review', [$this, 'submit_review']);
        add_action('wp_ajax_nopriv_ds_submit_review', [$this, 'submit_review']);
        add_action('wp_ajax_ds_get_reviews', [$this, 'get_reviews']);
        add_action('wp_ajax_nopriv_ds_get_reviews', [$this, 'get_reviews']);
    }

    /**
     * Lấy danh sách reviews + thống kê
     */
    public function get_reviews() {
        $post_id = absint($_POST['post_id'] ?? 0);
        $filter  = sanitize_text_field($_POST['filter'] ?? 'latest');

        if (!$post_id) {
            wp_send_json_error('ID bài viết không hợp lệ');
        }

        $args = [
            'post_id' => $post_id,
            'type'    => 'review',
            'status'  => 'approve',
        ];

        switch ($filter) {
            case 'top':
                $args['meta_key'] = 'rating';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;

            case 'buyers':
                $args['meta_query'] = [
                    ['key' => 'verified', 'value' => '1', 'compare' => '='],
                ];
                $args['orderby'] = 'comment_date';
                $args['order']   = 'DESC';
                break;

            case 'latest':
            default:
                $args['orderby'] = 'comment_date';
                $args['order']   = 'DESC';
                break;
        }

        $comments = get_comments($args);
        $reviews  = array_map([$this, 'format_review'], $comments);

        // Stats từ tất cả approved reviews
        $all_comments = get_comments([
            'post_id' => $post_id,
            'type'    => 'review',
            'status'  => 'approve',
        ]);
        $stats = $this->calc_stats($all_comments);

        wp_send_json_success([
            'reviews' => $reviews,
            'stats'   => $stats,
        ]);
    }

    /**
     * Format comment thành review object cho frontend
     */
    private function format_review($comment) {
        $image_ids = get_comment_meta($comment->comment_ID, 'ds_review_images', true);
        $images = [];

        if (is_array($image_ids)) {
            foreach ($image_ids as $id) {
                $thumb = wp_get_attachment_image_url($id, 'medium');
                $full  = wp_get_attachment_image_url($id, 'full');
                if ($thumb && $full) {
                    $images[] = ['thumb' => $thumb, 'full' => $full];
                }
            }
        }

        return [
            'name'     => $comment->comment_author,
            'content'  => $comment->comment_content,
            'rating'   => floatval(get_comment_meta($comment->comment_ID, 'rating', true)),
            'date'     => $comment->comment_date,
            'is_buyer' => (bool) get_comment_meta($comment->comment_ID, 'verified', true),
            'images'   => $images,
        ];
    }

    /**
     * Tính thống kê đánh giá
     */
    private function calc_stats(array $comments): array {
        $total = count($comments);
        if ($total === 0) {
            return ['average' => 0, 'total' => 0, 'breakdown' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]];
        }

        $sum = 0;
        $breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

        foreach ($comments as $comment) {
            $rating = floatval(get_comment_meta($comment->comment_ID, 'rating', true));
            $sum += $rating;
            $star = (int) round($rating);
            if (isset($breakdown[$star])) {
                $breakdown[$star]++;
            }
        }

        $avg = round($sum / $total, 1);

        foreach ($breakdown as &$count) {
            $count = round(($count / $total) * 100);
        }

        return ['average' => $avg, 'total' => $total, 'breakdown' => $breakdown];
    }

    /**
     * Gửi đánh giá mới (với hỗ trợ upload ảnh)
     */
    public function submit_review() {
        check_ajax_referer('ds_reviews_nonce', 'nonce');

        $post_id = absint($_POST['post_id'] ?? 0);
        $name    = sanitize_text_field($_POST['name'] ?? '');
        $content = sanitize_textarea_field($_POST['content'] ?? '');
        $rating  = floatval($_POST['rating'] ?? 0);

        if (!$post_id || !$name || !$content || $rating < 1 || $rating > 5) {
            wp_send_json_error('Vui lòng điền đầy đủ thông tin.');
        }

        // Rate limiting: 1 review / IP / sản phẩm / 24h (có thể tắt trong Settings để seeding)
        $settings   = get_option('ds_reviews_settings', []);
        $rate_limit = isset($settings['rate_limit']) ? (bool) $settings['rate_limit'] : true;
        $ip         = $_SERVER['REMOTE_ADDR'] ?? '';

        if ($rate_limit) {
            $recent = get_comments([
                'post_id'    => $post_id,
                'type'       => 'review',
                'author_ip'  => $ip,
                'date_query' => [['after' => '24 hours ago']],
                'count'      => true,
                'status'     => 'any',
            ]);

            if ($recent > 0) {
                wp_send_json_error('Bạn đã gửi đánh giá cho sản phẩm này rồi. Vui lòng thử lại sau 24 giờ.');
            }
        }

        // Kiểm tra người mua (WooCommerce)
        $is_buyer = false;
        if (function_exists('wc_customer_bought_product') && is_user_logged_in()) {
            $user = wp_get_current_user();
            $is_buyer = wc_customer_bought_product($user->user_email, $user->ID, $post_id);
        }

        $auto_approve = isset($settings['auto_approve']) ? (bool) $settings['auto_approve'] : true;

        $comment_id = wp_insert_comment([
            'comment_post_ID'   => $post_id,
            'comment_author'    => $name,
            'comment_content'   => $content,
            'comment_date'      => current_time('mysql'),
            'comment_approved'  => $auto_approve ? 1 : 0,
            'comment_type'      => 'review',
            'comment_author_IP' => $ip,
            'user_id'           => get_current_user_id(),
        ]);

        if (!$comment_id) {
            wp_send_json_error('Không thể lưu đánh giá. Vui lòng thử lại.');
        }

        add_comment_meta($comment_id, 'rating', $rating);
        add_comment_meta($comment_id, 'verified', $is_buyer ? 1 : 0);

        // Upload ảnh
        if (!empty($_FILES['images'])) {
            $image_ids = $this->handle_image_upload($_FILES['images'], $post_id, $settings);
            if (!empty($image_ids)) {
                add_comment_meta($comment_id, 'ds_review_images', $image_ids);
            }
        }

        $message = $auto_approve
            ? 'Cảm ơn bạn đã đánh giá!'
            : 'Cảm ơn bạn! Đánh giá sẽ được hiển thị sau khi được duyệt.';

        wp_send_json_success($message);
    }

    /**
     * Xử lý upload ảnh với 7 lớp bảo mật
     */
    private function handle_image_upload(array $files, int $post_id, array $settings): array {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $max_images   = absint($settings['max_images'] ?? 3);
        $max_size_kb  = absint($settings['max_image_size'] ?? 2048);
        $max_size     = $max_size_kb * 1024; // bytes
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
        $allowed_exts  = ['jpg', 'jpeg', 'png', 'webp'];

        $attachment_ids = [];

        // Normalize $_FILES array (multiple files)
        $file_count = is_array($files['name']) ? count($files['name']) : 1;

        // Lớp 2: Giới hạn số file
        if ($file_count > $max_images) {
            return [];
        }

        for ($i = 0; $i < $file_count; $i++) {
            $file = [
                'name'     => is_array($files['name']) ? $files['name'][$i] : $files['name'],
                'type'     => is_array($files['type']) ? $files['type'][$i] : $files['type'],
                'tmp_name' => is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'],
                'error'    => is_array($files['error']) ? $files['error'][$i] : $files['error'],
                'size'     => is_array($files['size']) ? $files['size'][$i] : $files['size'],
            ];

            if ($file['error'] !== UPLOAD_ERR_OK) continue;

            // Lớp 3: Giới hạn kích thước
            if ($file['size'] > $max_size) continue;

            // Lớp 4: Validate file extension
            $file['name'] = sanitize_file_name($file['name']); // Lớp 6: Sanitize filename
            $filetype = wp_check_filetype_and_ext($file['tmp_name'], $file['name']);

            if (empty($filetype['ext']) || !in_array($filetype['ext'], $allowed_exts, true)) continue;
            if (empty($filetype['type']) || !in_array($filetype['type'], $allowed_types, true)) continue;

            // Lớp 5: Verify MIME thật bằng getimagesize()
            $image_info = @getimagesize($file['tmp_name']);
            if (!$image_info || !in_array($image_info['mime'], $allowed_types, true)) continue;

            // Lớp 7: Dùng wp_handle_upload
            $upload_overrides = ['test_form' => false, 'mimes' => [
                'jpg|jpeg' => 'image/jpeg',
                'png'      => 'image/png',
                'webp'     => 'image/webp',
            ]];

            $_FILES['ds_review_image'] = $file;
            $uploaded = wp_handle_upload($file, $upload_overrides);

            if (isset($uploaded['error'])) continue;

            $attachment = [
                'post_mime_type' => $uploaded['type'],
                'post_title'     => pathinfo($uploaded['file'], PATHINFO_FILENAME),
                'post_content'   => '',
                'post_status'    => 'inherit',
                'post_parent'    => $post_id,
            ];

            $attach_id = wp_insert_attachment($attachment, $uploaded['file'], $post_id);
            if (!is_wp_error($attach_id)) {
                $metadata = wp_generate_attachment_metadata($attach_id, $uploaded['file']);
                wp_update_attachment_metadata($attach_id, $metadata);
                $attachment_ids[] = $attach_id;
            }
        }

        return $attachment_ids;
    }
}
