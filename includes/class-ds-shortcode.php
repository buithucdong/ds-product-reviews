<?php
if (!defined('ABSPATH')) exit;

class DS_Reviews_Shortcode {

    public function __construct() {
        add_shortcode('ds_product_reviews', [$this, 'render']);
    }

    public function render($atts) {
        $atts = shortcode_atts(['post_id' => get_the_ID()], $atts, 'ds_product_reviews');
        $post_id = absint($atts['post_id']);
        if (!$post_id) return '';

        // Enqueue assets
        wp_enqueue_style(
            'ds-reviews-css',
            DS_REVIEWS_URL . 'assets/css/ds-reviews.css',
            [],
            DS_REVIEWS_VERSION
        );
        wp_enqueue_script(
            'ds-reviews-js',
            DS_REVIEWS_URL . 'assets/js/ds-reviews.js',
            [],
            DS_REVIEWS_VERSION,
            true
        );
        wp_localize_script('ds-reviews-js', 'ds_reviews', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('ds_reviews_nonce'),
            'post_id'  => $post_id,
            'i18n'     => [
                'reviews'         => 'Đánh giá',
                'no_reviews'      => 'Chưa có đánh giá nào. Hãy là người đầu tiên!',
                'fill_all'        => 'Vui lòng điền đầy đủ thông tin và chọn đánh giá sao.',
                'submitting'      => 'Đang gửi...',
                'submit'          => 'Gửi đánh giá',
                'connection_error' => 'Lỗi kết nối. Vui lòng thử lại.',
                'buyer_badge'     => 'Người mua hàng',
                'max_images'      => 'Chỉ được tải tối đa {n} ảnh.',
            ],
        ]);

        // Inline CSS variables từ settings
        $settings = get_option('ds_reviews_settings', []);
        $css_vars = $this->build_css_vars($settings);
        if ($css_vars) {
            wp_add_inline_style('ds-reviews-css', "#ds-reviews { {$css_vars} }");
        }

        $max_images = absint($settings['max_images'] ?? 3);

        ob_start();
        ?>
        <div id="ds-reviews" data-post-id="<?php echo esc_attr($post_id); ?>">
          <div class="ds-reviews-wrapper">

            <!-- Bên trái: Thống kê -->
            <div class="ds-reviews-stats">
              <h3 class="ds-reviews-stats__title">Tỷ lệ đánh giá</h3>
              <div class="ds-reviews-stats__summary">
                <span class="ds-reviews-stats__avg">0</span>
                <div class="ds-reviews-stars ds-reviews-stars--avg" data-rating="0"></div>
                <span class="ds-reviews-stats__count">0 Đánh giá</span>
              </div>
              <div class="ds-reviews-stats__bars"></div>

              <div class="ds-reviews-write">
                <h4>Viết đánh giá của bạn</h4>
                <p>Chia sẻ đánh giá để giúp mọi người mua sắm tốt hơn.</p>
                <button class="ds-reviews-btn ds-reviews-btn--submit" data-action="open-modal">Gửi đánh giá</button>
              </div>
            </div>

            <!-- Bên phải: Danh sách đánh giá -->
            <div class="ds-reviews-list">
              <h3 class="ds-reviews-list__title">Đánh giá từ khách hàng</h3>
              <div class="ds-reviews-filters">
                <button class="ds-reviews-filter" data-filter="buyers">Người mua</button>
                <button class="ds-reviews-filter" data-filter="top">Đánh giá cao nhất</button>
                <button class="ds-reviews-filter active" data-filter="latest">Mới nhất</button>
              </div>
              <div class="ds-reviews-items"></div>
            </div>
          </div>

          <!-- Modal gửi đánh giá -->
          <div class="ds-reviews-modal" id="dsReviewModal">
            <div class="ds-reviews-modal__content">
              <button class="ds-reviews-modal__close" data-action="close-modal">&times;</button>
              <h3>Gửi đánh giá</h3>

              <label>HỌ TÊN</label>
              <input type="text" id="dsRevName" placeholder="Nhập tên của bạn" />

              <label>ĐÁNH GIÁ CỦA BẠN</label>
              <textarea id="dsRevContent" placeholder="Nhập nội dung đánh giá" rows="4"></textarea>

              <label>HÌNH ẢNH <span class="ds-reviews-label-hint">(tối đa <?php echo esc_html($max_images); ?> ảnh)</span></label>
              <div class="ds-reviews-upload">
                <input type="file" id="dsRevImages" accept="image/jpeg,image/png,image/webp" multiple />
                <div class="ds-reviews-upload__preview" id="dsRevImgPreview"></div>
              </div>

              <label>ĐÁNH GIÁ SAO</label>
              <div class="ds-reviews-rating-input" id="dsRevRating">
                <span data-v="1">&#9733;</span>
                <span data-v="2">&#9733;</span>
                <span data-v="3">&#9733;</span>
                <span data-v="4">&#9733;</span>
                <span data-v="5">&#9733;</span>
              </div>

              <button class="ds-reviews-btn ds-reviews-btn--submit ds-reviews-btn--full" id="dsRevSubmit">Gửi đánh giá</button>
              <div class="ds-reviews-modal__msg" id="dsRevMsg"></div>
            </div>
          </div>

          <!-- Lightbox -->
          <div class="ds-reviews-lightbox" id="dsReviewLightbox">
            <button class="ds-reviews-lightbox__close">&times;</button>
            <img class="ds-reviews-lightbox__img" src="" alt="" />
          </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function build_css_vars(array $settings): string {
        $map = [
            'color_primary'       => '--ds-primary',
            'color_primary_hover' => '--ds-primary-hover',
            'color_bg'            => '--ds-bg',
            'color_card_bg'       => '--ds-bg-card',
            'color_text'          => '--ds-text',
            'color_text_muted'    => '--ds-text-muted',
            'color_star'          => '--ds-star',
            'color_border'        => '--ds-border',
        ];

        $vars = [];
        foreach ($map as $key => $var) {
            if (!empty($settings[$key])) {
                $vars[] = "{$var}: " . sanitize_hex_color($settings[$key]);
            }
        }

        return implode('; ', $vars);
    }
}
