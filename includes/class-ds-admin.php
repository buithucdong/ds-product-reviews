<?php
if (!defined('ABSPATH')) exit;

class DS_Reviews_Admin {

    private $option_key = 'ds_reviews_settings';

    private $defaults = [
        'color_primary'       => '#f5c518',
        'color_primary_hover' => '#e6b800',
        'color_bg'            => '#fef9e7',
        'color_card_bg'       => '#ffffff',
        'color_text'          => '#1a1a1a',
        'color_text_muted'    => '#6b6b6b',
        'color_star'          => '#f5c518',
        'color_border'        => '#f0e6c8',
        'max_images'          => 3,
        'max_image_size'      => 2048,
        'auto_approve'        => 1,
        'rate_limit'          => 1,
        'woo_replace'         => 1,
    ];

    public function __construct() {
        add_action('admin_menu', [$this, 'add_menu'], 99);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_filter('plugin_action_links_' . plugin_basename(DS_REVIEWS_PATH . 'ds-product-reviews.php'), [$this, 'plugin_action_links']);
        add_action('admin_notices', [$this, 'activation_notice']);
    }

    public function add_menu() {
        // Nếu WooCommerce active → submenu dưới WooCommerce, ngược lại → submenu dưới Settings
        if (class_exists('WooCommerce')) {
            add_submenu_page(
                'woocommerce',
                'DS Product Reviews',
                'DS Reviews',
                'manage_options',
                'ds-product-reviews',
                [$this, 'render_page']
            );
        } else {
            add_options_page(
                'DS Product Reviews',
                'DS Reviews',
                'manage_options',
                'ds-product-reviews',
                [$this, 'render_page']
            );
        }
    }

    /**
     * Link "Cài đặt" ở trang Plugins
     */
    public function plugin_action_links($links) {
        $settings_url = class_exists('WooCommerce')
            ? admin_url('admin.php?page=ds-product-reviews')
            : admin_url('options-general.php?page=ds-product-reviews');

        array_unshift($links, '<a href="' . esc_url($settings_url) . '">Cài đặt</a>');
        return $links;
    }

    /**
     * Thông báo hướng dẫn sau khi activate
     */
    public function activation_notice() {
        if (!get_transient('ds_reviews_activated')) return;
        delete_transient('ds_reviews_activated');

        $settings_url = class_exists('WooCommerce')
            ? admin_url('admin.php?page=ds-product-reviews')
            : admin_url('options-general.php?page=ds-product-reviews');
        ?>
        <div class="notice notice-success is-dismissible">
            <p>
                <strong>DS Product Reviews</strong> đã được kích hoạt thành công! 🎉
                Truy cập <a href="<?php echo esc_url($settings_url); ?>"><strong>trang Cài đặt</strong></a> để tùy chỉnh màu sắc và cấu hình plugin.
                Sử dụng shortcode <code>[ds_product_reviews]</code> để hiển thị đánh giá trên trang sản phẩm.
            </p>
        </div>
        <?php
    }

    public function enqueue_admin_assets($hook) {
        if (!in_array($hook, ['settings_page_ds-product-reviews', 'woocommerce_page_ds-product-reviews'], true)) return;

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        wp_enqueue_style(
            'ds-reviews-css',
            DS_REVIEWS_URL . 'assets/css/ds-reviews.css',
            [],
            DS_REVIEWS_VERSION
        );
        wp_enqueue_style(
            'ds-admin-css',
            DS_REVIEWS_URL . 'assets/css/ds-admin.css',
            ['ds-reviews-css'],
            DS_REVIEWS_VERSION
        );
    }

    public function register_settings() {
        register_setting($this->option_key, $this->option_key, [
            'sanitize_callback' => [$this, 'sanitize_settings'],
        ]);

        // Section: Màu sắc
        add_settings_section(
            'ds_reviews_colors',
            'Tùy chỉnh màu sắc',
            function () {
                echo '<p>Chọn màu sắc cho giao diện đánh giá sản phẩm.</p>';
            },
            'ds-product-reviews'
        );

        $color_fields = [
            'color_primary'       => 'Màu chính',
            'color_primary_hover' => 'Màu chính (hover)',
            'color_bg'            => 'Màu nền',
            'color_card_bg'       => 'Màu nền card',
            'color_text'          => 'Màu chữ',
            'color_text_muted'    => 'Màu chữ phụ',
            'color_star'          => 'Màu sao',
            'color_border'        => 'Màu viền',
        ];

        foreach ($color_fields as $key => $label) {
            add_settings_field(
                $key,
                $label,
                [$this, 'render_color_field'],
                'ds-product-reviews',
                'ds_reviews_colors',
                ['key' => $key]
            );
        }

        // Section: Cài đặt ảnh & duyệt
        add_settings_section(
            'ds_reviews_general',
            'Cài đặt chung',
            function () {
                echo '<p>Cấu hình upload ảnh và duyệt đánh giá.</p>';
            },
            'ds-product-reviews'
        );

        add_settings_field(
            'max_images',
            'Số ảnh tối đa / đánh giá',
            [$this, 'render_number_field'],
            'ds-product-reviews',
            'ds_reviews_general',
            ['key' => 'max_images', 'min' => 0, 'max' => 10]
        );

        add_settings_field(
            'max_image_size',
            'Kích thước ảnh tối đa (KB)',
            [$this, 'render_number_field'],
            'ds-product-reviews',
            'ds_reviews_general',
            ['key' => 'max_image_size', 'min' => 100, 'max' => 10240]
        );

        add_settings_field(
            'auto_approve',
            'Tự động duyệt đánh giá',
            [$this, 'render_checkbox_field'],
            'ds-product-reviews',
            'ds_reviews_general',
            ['key' => 'auto_approve', 'desc' => 'Đánh giá mới sẽ được hiển thị ngay mà không cần duyệt thủ công.']
        );

        add_settings_field(
            'rate_limit',
            'Giới hạn gửi đánh giá',
            [$this, 'render_checkbox_field'],
            'ds-product-reviews',
            'ds_reviews_general',
            ['key' => 'rate_limit', 'desc' => 'Giới hạn 1 đánh giá / IP / sản phẩm / 24 giờ. Tắt để cho phép tạo review seeding.']
        );

        add_settings_field(
            'woo_replace',
            'Thay thế đánh giá WooCommerce',
            [$this, 'render_checkbox_field'],
            'ds-product-reviews',
            'ds_reviews_general',
            ['key' => 'woo_replace', 'desc' => 'Tự động thay thế tab Reviews mặc định của WooCommerce trên trang sản phẩm. Không cần thêm shortcode thủ công.']
        );
    }

    public function render_color_field($args) {
        $settings = get_option($this->option_key, []);
        $value = $settings[$args['key']] ?? $this->defaults[$args['key']];
        printf(
            '<input type="text" class="ds-color-picker" name="%s[%s]" value="%s" data-default-color="%s" />',
            esc_attr($this->option_key),
            esc_attr($args['key']),
            esc_attr($value),
            esc_attr($this->defaults[$args['key']])
        );
    }

    public function render_number_field($args) {
        $settings = get_option($this->option_key, []);
        $value = $settings[$args['key']] ?? $this->defaults[$args['key']];
        printf(
            '<input type="number" name="%s[%s]" value="%s" min="%d" max="%d" class="small-text" />',
            esc_attr($this->option_key),
            esc_attr($args['key']),
            esc_attr($value),
            $args['min'],
            $args['max']
        );
    }

    public function render_checkbox_field($args) {
        $settings = get_option($this->option_key, []);
        $value = $settings[$args['key']] ?? $this->defaults[$args['key']];
        printf(
            '<label><input type="checkbox" name="%s[%s]" value="1" %s /> %s</label>',
            esc_attr($this->option_key),
            esc_attr($args['key']),
            checked($value, 1, false),
            esc_html($args['desc'])
        );
    }

    public function sanitize_settings($input) {
        $output = [];

        // Colors
        $color_keys = ['color_primary', 'color_primary_hover', 'color_bg', 'color_card_bg', 'color_text', 'color_text_muted', 'color_star', 'color_border'];
        foreach ($color_keys as $key) {
            $output[$key] = sanitize_hex_color($input[$key] ?? $this->defaults[$key]) ?: $this->defaults[$key];
        }

        // Numbers
        $output['max_images']     = max(0, min(10, absint($input['max_images'] ?? $this->defaults['max_images'])));
        $output['max_image_size'] = max(100, min(10240, absint($input['max_image_size'] ?? $this->defaults['max_image_size'])));

        // Checkboxes
        $output['auto_approve'] = !empty($input['auto_approve']) ? 1 : 0;
        $output['rate_limit']   = !empty($input['rate_limit']) ? 1 : 0;
        $output['woo_replace']  = !empty($input['woo_replace']) ? 1 : 0;

        return $output;
    }

    public function render_page() {
        if (!current_user_can('manage_options')) return;
        global $wp_settings_sections, $wp_settings_fields;
        ?>
        <div class="wrap">
            <h1>DS Product Reviews — Cài đặt</h1>
            <p style="font-size:14px;color:#555;">Plugin được phát triển bởi <a href="https://d-solutions.vn" target="_blank" rel="noopener"><strong>D-Solutions</strong></a> — Giải pháp thiết kế website & phát triển plugin WordPress chuyên nghiệp.</p>

            <form method="post" action="options.php">
                <?php settings_fields($this->option_key); ?>

                <!-- Row 1: Màu sắc + Preview ngang hàng -->
                <div class="ds-admin-layout">
                    <div class="ds-admin-layout__colors">
                        <?php $this->render_section('ds_reviews_colors'); ?>
                    </div>

                    <div class="ds-admin-layout__preview">
                        <h2>Xem trước giao diện</h2>
                        <p style="color:#666;font-size:13px;">Thay đổi màu sắc bên trái để xem kết quả trực tiếp.</p>

                        <div id="ds-reviews" class="ds-admin-preview">
                            <div class="ds-reviews-wrapper">
                                <!-- Stats -->
                                <div class="ds-reviews-stats">
                                    <h3 class="ds-reviews-stats__title">Tỷ lệ đánh giá</h3>
                                    <div class="ds-reviews-stats__summary">
                                        <span class="ds-reviews-stats__avg">4.5</span>
                                        <div class="ds-reviews-stars">
                                            <span class="filled">&#9733;</span>
                                            <span class="filled">&#9733;</span>
                                            <span class="filled">&#9733;</span>
                                            <span class="filled">&#9733;</span>
                                            <span class="half">&#9733;</span>
                                        </div>
                                        <span class="ds-reviews-stats__count">24 Đánh giá</span>
                                    </div>
                                    <div class="ds-reviews-stats__bars">
                                        <div class="ds-reviews-bar">
                                            <span class="ds-reviews-bar__label">5</span>
                                            <div class="ds-reviews-bar__track"><div class="ds-reviews-bar__fill" style="width:60%"></div></div>
                                            <span class="ds-reviews-bar__pct">60%</span>
                                        </div>
                                        <div class="ds-reviews-bar">
                                            <span class="ds-reviews-bar__label">4</span>
                                            <div class="ds-reviews-bar__track"><div class="ds-reviews-bar__fill" style="width:25%"></div></div>
                                            <span class="ds-reviews-bar__pct">25%</span>
                                        </div>
                                        <div class="ds-reviews-bar">
                                            <span class="ds-reviews-bar__label">3</span>
                                            <div class="ds-reviews-bar__track"><div class="ds-reviews-bar__fill" style="width:10%"></div></div>
                                            <span class="ds-reviews-bar__pct">10%</span>
                                        </div>
                                        <div class="ds-reviews-bar">
                                            <span class="ds-reviews-bar__label">2</span>
                                            <div class="ds-reviews-bar__track"><div class="ds-reviews-bar__fill" style="width:3%"></div></div>
                                            <span class="ds-reviews-bar__pct">3%</span>
                                        </div>
                                        <div class="ds-reviews-bar">
                                            <span class="ds-reviews-bar__label">1</span>
                                            <div class="ds-reviews-bar__track"><div class="ds-reviews-bar__fill" style="width:2%"></div></div>
                                            <span class="ds-reviews-bar__pct">2%</span>
                                        </div>
                                    </div>
                                    <div class="ds-reviews-write">
                                        <h4>Viết đánh giá của bạn</h4>
                                        <p>Chia sẻ đánh giá để giúp mọi người mua sắm tốt hơn.</p>
                                        <button class="ds-reviews-btn ds-reviews-btn--submit" type="button">Gửi đánh giá</button>
                                    </div>
                                </div>

                                <!-- Reviews -->
                                <div class="ds-reviews-list">
                                    <h3 class="ds-reviews-list__title">Đánh giá từ khách hàng</h3>
                                    <div class="ds-reviews-filters">
                                        <button class="ds-reviews-filter" type="button">Người mua</button>
                                        <button class="ds-reviews-filter" type="button">Đánh giá cao nhất</button>
                                        <button class="ds-reviews-filter active" type="button">Mới nhất</button>
                                    </div>
                                    <div class="ds-reviews-items">
                                        <div class="ds-reviews-card">
                                            <div class="ds-reviews-card__header">
                                                <div class="ds-reviews-card__avatar">N</div>
                                                <div class="ds-reviews-card__info">
                                                    <div class="ds-reviews-card__name">Nguyễn Văn A</div>
                                                    <div class="ds-reviews-card__date">13/04/2026</div>
                                                </div>
                                                <div class="ds-reviews-card__meta">
                                                    <span class="ds-reviews-card__badge">&#10003; Người mua hàng</span>
                                                    <div class="ds-reviews-card__rating"><span>&#9733;</span> 5</div>
                                                </div>
                                            </div>
                                            <div class="ds-reviews-card__content">Sản phẩm rất tốt, đóng gói cẩn thận. Giao hàng nhanh, đúng mô tả. Sẽ ủng hộ shop lần sau!</div>
                                        </div>
                                        <div class="ds-reviews-card">
                                            <div class="ds-reviews-card__header">
                                                <div class="ds-reviews-card__avatar">T</div>
                                                <div class="ds-reviews-card__info">
                                                    <div class="ds-reviews-card__name">Trần Thị B</div>
                                                    <div class="ds-reviews-card__date">10/04/2026</div>
                                                </div>
                                                <div class="ds-reviews-card__meta">
                                                    <div class="ds-reviews-card__rating"><span>&#9733;</span> 4</div>
                                                </div>
                                            </div>
                                            <div class="ds-reviews-card__content">Chất lượng ổn so với giá tiền. Màu sắc hơi khác so với hình một chút nhưng vẫn chấp nhận được.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Cài đặt chung (full width) -->
                <?php $this->render_section('ds_reviews_general'); ?>

                <?php submit_button('Lưu cài đặt'); ?>
            </form>

            <hr />
            <h2>Hướng dẫn sử dụng</h2>
            <p>Thêm shortcode sau vào trang sản phẩm:</p>
            <code>[ds_product_reviews]</code>
            <p>Hoặc chỉ định ID bài viết cụ thể:</p>
            <code>[ds_product_reviews post_id="123"]</code>
            <p><strong>Tương thích:</strong> Bricks Builder, Elementor, Flatsome, và bất kỳ theme nào hỗ trợ shortcode.</p>
        </div>

        <script>
        jQuery(document).ready(function($) {
            var colorMap = {
                'color_primary':       '--ds-primary',
                'color_primary_hover': '--ds-primary-hover',
                'color_bg':            '--ds-bg',
                'color_card_bg':       '--ds-bg-card',
                'color_text':          '--ds-text',
                'color_text_muted':    '--ds-text-muted',
                'color_star':          '--ds-star',
                'color_border':        '--ds-border'
            };

            var preview = document.getElementById('ds-reviews');

            function updatePreview(key, color) {
                if (colorMap[key] && preview) {
                    preview.style.setProperty(colorMap[key], color);
                }
            }

            // Init color pickers with live preview callback
            $('.ds-color-picker').each(function() {
                var $input = $(this);
                var name = $input.attr('name');
                var match = name.match(/\[(\w+)\]/);
                var key = match ? match[1] : '';

                $input.wpColorPicker({
                    change: function(event, ui) {
                        updatePreview(key, ui.color.toString());
                    },
                    clear: function() {
                        var def = $input.data('default-color');
                        if (def) updatePreview(key, def);
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Render một settings section cụ thể (thay vì do_settings_sections render tất cả)
     */
    private function render_section($section_id) {
        global $wp_settings_sections, $wp_settings_fields;

        if (!isset($wp_settings_sections['ds-product-reviews'][$section_id])) return;

        $section = $wp_settings_sections['ds-product-reviews'][$section_id];

        if ($section['title']) {
            echo '<h2>' . esc_html($section['title']) . '</h2>';
        }

        if ($section['callback']) {
            call_user_func($section['callback'], $section);
        }

        if (!isset($wp_settings_fields['ds-product-reviews'][$section_id])) return;

        echo '<table class="form-table" role="presentation">';
        do_settings_fields('ds-product-reviews', $section_id);
        echo '</table>';
    }
}
