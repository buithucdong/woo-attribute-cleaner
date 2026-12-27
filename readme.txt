=== WooCommerce Attribute Cleaner ===
Contributors: buithucdong
Tags: woocommerce, attributes, cleanup, delete, bulk
Requires at least: 5.0
Tested up to: 6.3
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Công cụ an toàn để xóa toàn bộ thuộc tính WooCommerce và dữ liệu liên quan. Hỗ trợ dry-run và backup khuyến nghị.

== Description ==

WooCommerce Attribute Cleaner là plugin chuyên dụng giúp bạn xóa sạch toàn bộ thuộc tính (attributes) trong WooCommerce một cách an toàn và triệt để.

= Tính năng chính =

* **Xóa triệt để**: Loại bỏ hoàn toàn tất cả thuộc tính và metadata liên quan
* **Dry-run mode**: Xem trước những gì sẽ bị xóa trước khi thực thi
* **An toàn tuyệt đối**: Sử dụng database transactions với rollback
* **Báo cáo chi tiết**: Hiển thị số lượng dữ liệu được xóa
* **Giao diện thân thiện**: Dễ sử dụng với các cảnh báo rõ ràng
* **Tuân thủ chuẩn WordPress**: Code quality cao, bảo mật tốt

= Dữ liệu được xóa =

Plugin sẽ xóa các loại dữ liệu sau:

* Term relationships cho thuộc tính (pa_*)
* Term taxonomies thuộc tính
* Terms thuộc tính
* Term metadata
* Cấu hình thuộc tính global
* Product attributes metadata
* Attribute values metadata  
* Variation attributes metadata
* Cache và transients liên quan

= Khuyến nghị sử dụng =

* **Backup database** trước khi sử dụng (BẮT BUỘC)
* Test trên staging site trước
* Chạy dry-run để xem trước
* Gỡ plugin sau khi sử dụng xong

= Yêu cầu =

* WordPress 5.0+
* WooCommerce 5.0+
* PHP 7.4+
* Quyền manage_options

== Installation ==

1. Upload plugin files vào thư mục `/wp-content/plugins/woo-attribute-cleaner/`
2. Activate plugin thông qua WordPress admin
3. Đi tới Tools > Attribute Cleaner để sử dụng

= Manual Installation =

1. Download plugin zip file
2. Đi tới WordPress admin > Plugins > Add New > Upload Plugin
3. Chọn file zip và click Install Now
4. Activate plugin

== Frequently Asked Questions ==

= Plugin này có an toàn không? =

Plugin được thiết kế với các biện pháp bảo mật cao nhất:
- Database transactions với rollback
- Dry-run mode để xem trước
- Multiple confirmations
- Error handling comprehensive

Tuy nhiên, backup database vẫn là BẮT BUỘC.

= Tôi có thể khôi phục dữ liệu sau khi xóa không? =

KHÔNG. Dữ liệu sẽ bị xóa vĩnh viễn. Đó là lý do tại sao backup database là bắt buộc.

= Plugin có ảnh hưởng đến sản phẩm không? =

Plugin chỉ xóa thuộc tính và metadata liên quan. Sản phẩm vẫn tồn tại nhưng sẽ mất thông tin thuộc tính.

= Tôi nên làm gì sau khi sử dụng? =

Sau khi hoàn tất việc xóa thuộc tính, bạn nên:
1. Kiểm tra website hoạt động bình thường
2. Deactivate và delete plugin
3. Import thuộc tính mới nếu cần

= Plugin có hoạt động với multisite không? =

Plugin được thiết kế cho single site. Chưa test với multisite network.

== Screenshots ==

1. Giao diện chính với các cảnh báo bảo mật
2. Chế độ dry-run để xem trước
3. Báo cáo kết quả chi tiết
4. Confirmation dialog trước khi xóa

== Changelog ==

= 1.0.0 =
* Initial release
* Dry-run mode implementation
* Complete attribute cleanup functionality
* Safety measures và error handling
* Internationalization support
* WordPress coding standards compliance

== Upgrade Notice ==

= 1.0.0 =
Phiên bản đầu tiên của plugin. Đảm bảo backup database trước khi sử dụng.

== Support ==

Để được hỗ trợ:

1. Kiểm tra FAQ section
2. Tạo support ticket trên WordPress.org
3. Provide detailed information về issue

**Lưu ý**: Plugin này chỉ nên được sử dụng bởi những người có kinh nghiệm với WordPress và WooCommerce.

== Privacy Policy ==

Plugin này không thu thập, lưu trữ hoặc chia sẻ bất kỳ dữ liệu cá nhân nào. Tất cả hoạt động đều diễn ra local trên server của bạn.

== Developer ==

Được phát triển bởi Bui Thuc Dong
Website: https://buithucdong.com
Plugin URI: https://d-solutions.vn/woo-attribute-cleaner