=== DS Product Reviews ===
Contributors: buithucdong
Tags: product reviews, woocommerce reviews, đánh giá sản phẩm, bricks builder, elementor, flatsome
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hệ thống đánh giá sản phẩm tùy chỉnh với giao diện đẹp, hỗ trợ upload ảnh, tương thích WooCommerce và mọi page builder.

== Description ==

**DS Product Reviews** là plugin đánh giá sản phẩm được phát triển bởi [D-Solutions](https://d-solutions.vn), thay thế hoàn toàn hệ thống đánh giá mặc định của WooCommerce với giao diện hiện đại, tối ưu cho thị trường Việt Nam.

= Tính năng chính =

* **Giao diện đẹp, hiện đại** — Stats panel với biểu đồ tỷ lệ đánh giá, review cards với avatar, badge người mua hàng
* **Tùy chỉnh màu sắc** — 8 color pickers với live preview trực tiếp trong trang cài đặt
* **Upload ảnh** — Khách hàng có thể đính kèm ảnh khi đánh giá (7 lớp bảo mật)
* **Lightbox xem ảnh** — Click vào ảnh để xem full size
* **Tự động thay thế WooCommerce Reviews** — Bật plugin là hoạt động, không cần cấu hình
* **Shortcode linh hoạt** — `[ds_product_reviews]` hoạt động với mọi page builder
* **Bộ lọc đánh giá** — Mới nhất, Đánh giá cao nhất, Người mua hàng
* **Xác minh người mua** — Tự động hiển thị badge "Người mua hàng" cho khách đã mua sản phẩm
* **Chống spam** — Giới hạn 1 đánh giá / IP / sản phẩm / 24 giờ (có thể tắt để seeding)
* **Responsive** — Tối ưu cho mobile và tablet
* **Tiếng Việt** — Toàn bộ giao diện tiếng Việt

= Tương thích =

* WooCommerce 7.0+
* Bricks Builder
* Elementor
* Flatsome
* Storefront, Astra, OceanWP, và bất kỳ theme WooCommerce nào

= Bảo mật upload ảnh =

Plugin áp dụng 7 lớp bảo mật khi upload ảnh:

1. Xác minh nonce
2. Giới hạn số lượng file
3. Giới hạn kích thước file
4. Kiểm tra phần mở rộng file (chỉ jpg/png/webp)
5. Xác minh MIME type thật (chống đổi đuôi file)
6. Sanitize tên file
7. Sử dụng wp_handle_upload() chuẩn WordPress

= Lưu trữ dữ liệu =

Reviews được lưu trong bảng `wp_comments` (comment_type = 'review') với metadata trong `wp_commentmeta`, tương thích hoàn toàn với hệ thống review của WooCommerce. Reviews hiển thị trong WooCommerce admin và được tính vào product rating.

== Installation ==

1. Tải plugin và giải nén vào thư mục `/wp-content/plugins/ds-product-reviews/`
2. Kích hoạt plugin từ menu **Plugins** trong WordPress
3. Plugin sẽ tự động thay thế tab Reviews trên trang sản phẩm WooCommerce
4. Tùy chỉnh tại **WooCommerce → DS Reviews** (hoặc **Settings → DS Reviews** nếu không có WooCommerce)

= Sử dụng Shortcode (tùy chọn) =

Nếu muốn đặt đánh giá ở vị trí tùy ý:

`[ds_product_reviews]` — Tự động lấy ID bài viết hiện tại

`[ds_product_reviews post_id="123"]` — Chỉ định ID sản phẩm cụ thể

== Frequently Asked Questions ==

= Plugin có cần WooCommerce không? =

Không bắt buộc. Plugin hoạt động độc lập với shortcode trên bất kỳ post/page nào. WooCommerce chỉ cần thiết nếu muốn tự động thay thế tab Reviews và xác minh người mua hàng.

= Có thể dùng cùng lúc với review mặc định của WooCommerce không? =

Có. Tắt tùy chọn "Thay thế đánh giá WooCommerce" trong cài đặt, sau đó dùng shortcode `[ds_product_reviews]` ở vị trí mong muốn.

= Reviews cũ có bị mất khi cài plugin không? =

Không. Plugin sẽ tự động migrate reviews từ hệ thống cũ (nếu có) sang format mới khi kích hoạt lần đầu.

= Có thể tạo review ảo (seeding) không? =

Có. Tắt tùy chọn "Giới hạn gửi đánh giá" trong cài đặt để bỏ giới hạn 1 review / IP / 24 giờ.

= Plugin hỗ trợ ngôn ngữ nào? =

Hiện tại plugin hỗ trợ tiếng Việt. Các chuỗi văn bản được hardcode tiếng Việt.

== Screenshots ==

1. Giao diện đánh giá trên trang sản phẩm
2. Trang cài đặt với live preview
3. Modal gửi đánh giá với upload ảnh
4. Đánh giá với ảnh đính kèm và badge người mua hàng

== Changelog ==

= 2.0.0 - 2026-04-13 =
* **Nâng cấp lớn** — Tái cấu trúc hoàn toàn plugin
* Mới: Trang cài đặt với 8 color pickers và live preview
* Mới: Upload ảnh khi đánh giá (7 lớp bảo mật)
* Mới: Lightbox xem ảnh full size
* Mới: Shortcode `[ds_product_reviews]` — tương thích Bricks, Elementor, Flatsome
* Mới: Tự động thay thế tab Reviews WooCommerce (không cần shortcode)
* Mới: Link "Cài đặt" ở trang Plugins
* Mới: Thông báo hướng dẫn sau khi kích hoạt
* Mới: Tùy chọn tắt giới hạn gửi đánh giá (hỗ trợ seeding)
* Mới: Tùy chọn tự động duyệt / duyệt thủ công
* Mới: Uninstall handler — dọn dẹp settings khi xóa plugin
* Cải tiến: Chuyển data storage sang wp_comments (tương thích WooCommerce admin)
* Cải tiến: Migration tự động từ format cũ (post_meta) sang format mới
* Cải tiến: Toàn bộ giao diện tiếng Việt
* Cải tiến: Tách code thành nhiều file có tổ chức
* Cải tiến: CSS variables cho theming linh hoạt
* Cải tiến: Assets chỉ load khi shortcode có mặt trên trang

= 1.0.0 =
* Phiên bản đầu tiên
* AJAX handlers cho submit và get reviews
* Rate limiting 1 review / IP / sản phẩm / 24 giờ
* Xác minh người mua WooCommerce
* Bộ lọc: Mới nhất, Đánh giá cao nhất, Người mua

== Upgrade Notice ==

= 2.0.0 =
Nâng cấp lớn: trang cài đặt, upload ảnh, shortcode, tự động thay thế WooCommerce reviews. Reviews cũ được migrate tự động.
