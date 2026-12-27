<?php
/**
 * Plugin Name: WooCommerce Attribute Cleaner
 * Plugin URI: https://d-solutions.vn/woo-attribute-cleaner
 * Description: Công cụ an toàn để xóa toàn bộ thuộc tính WooCommerce và dữ liệu liên quan. Hỗ trợ dry-run và backup khuyến nghị.
 * Version: 1.0.0
 * Author: Bui Thuc Dong
 * Author URI: https://buithucdong.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: woo-attribute-cleaner
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.3
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * Network: false
 *
 * @package WooAttributeCleaner
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WAC_VERSION', '1.0.0');
define('WAC_PLUGIN_FILE', __FILE__);
define('WAC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WAC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WAC_TEXT_DOMAIN', 'woo-attribute-cleaner');

/**
 * Main plugin class
 */
class WooAttributeCleaner {
    
    private static $instance = null;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        add_action('plugins_loaded', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        register_uninstall_hook(__FILE__, array('WooAttributeCleaner', 'uninstall'));
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain
        load_plugin_textdomain(WAC_TEXT_DOMAIN, false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Check WooCommerce dependency
        if (!$this->is_woocommerce_active()) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }
        
        // Initialize admin
        if (is_admin()) {
            add_action('admin_menu', array($this, 'add_admin_menu'));
            add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
            add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'add_action_links'));
        }
    }
    
    /**
     * Check if WooCommerce is active
     */
    private function is_woocommerce_active() {
        return class_exists('WooCommerce');
    }
    
    /**
     * Show WooCommerce missing notice
     */
    public function woocommerce_missing_notice() {
        $message = sprintf(
            /* translators: %s: WooCommerce plugin name */
            esc_html__('WooCommerce Attribute Cleaner yêu cầu %s để hoạt động.', WAC_TEXT_DOMAIN),
            '<strong>WooCommerce</strong>'
        );
        
        printf('<div class="notice notice-error"><p>%s</p></div>', wp_kses_post($message));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_management_page(
            esc_html__('WooCommerce Attribute Cleaner', WAC_TEXT_DOMAIN),
            esc_html__('Attribute Cleaner', WAC_TEXT_DOMAIN),
            'manage_options',
            'woo-attribute-cleaner',
            array($this, 'admin_page_callback')
        );
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if ('tools_page_woo-attribute-cleaner' !== $hook) {
            return;
        }
        
        wp_enqueue_style(
            'wac-admin-style',
            WAC_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            WAC_VERSION
        );
        
        wp_enqueue_script(
            'wac-admin-script',
            WAC_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            WAC_VERSION,
            true
        );
        
        wp_localize_script('wac-admin-script', 'wacAjax', array(
            'nonce' => wp_create_nonce('wac_nonce'),
            'confirmText' => esc_html__('Bạn có chắc chắn muốn thực hiện thao tác này? Dữ liệu sẽ không thể khôi phục!', WAC_TEXT_DOMAIN)
        ));
    }
    
    /**
     * Add action links to plugin list
     */
    public function add_action_links($links) {
        $action_links = array(
            'settings' => sprintf(
                '<a href="%s">%s</a>',
                esc_url(admin_url('tools.php?page=woo-attribute-cleaner')),
                esc_html__('Cài đặt', WAC_TEXT_DOMAIN)
            ),
        );
        
        return array_merge($action_links, $links);
    }
    
    /**
     * Admin page callback
     */
    public function admin_page_callback() {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Bạn không có quyền truy cập trang này.', WAC_TEXT_DOMAIN));
        }
        
        $this->render_admin_page();
    }
    
    /**
     * Render admin page
     */
    private function render_admin_page() {
        ?>
        <div class="wrap wac-admin-wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <div class="wac-notice-warning">
                <h3><?php esc_html_e('⚠️ Cảnh báo quan trọng', WAC_TEXT_DOMAIN); ?></h3>
                <ul>
                    <li><?php esc_html_e('Công cụ này sẽ xóa TOÀN BỘ thuộc tính WooCommerce và dữ liệu liên quan', WAC_TEXT_DOMAIN); ?></li>
                    <li><?php esc_html_e('Dữ liệu sẽ KHÔNG THỂ khôi phục sau khi xóa', WAC_TEXT_DOMAIN); ?></li>
                    <li><?php esc_html_e('Bắt buộc phải backup database trước khi sử dụng', WAC_TEXT_DOMAIN); ?></li>
                    <li><?php esc_html_e('Khuyến nghị test trên staging site trước', WAC_TEXT_DOMAIN); ?></li>
                </ul>
            </div>
            
            <?php
            // Handle form submissions
            if (isset($_GET['action'])) {
                $this->handle_actions();
            } else {
                $this->render_default_form();
            }
            ?>
        </div>
        <?php
    }
    
    /**
     * Handle form actions
     */
    private function handle_actions() {
        $action = sanitize_text_field($_GET['action']);
        
        // Verify nonce
        if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'wac_action_' . $action)) {
            wp_die(esc_html__('Security check failed.', WAC_TEXT_DOMAIN));
        }
        
        switch ($action) {
            case 'preview':
                $this->handle_preview();
                break;
            case 'execute':
                $this->handle_execute();
                break;
            default:
                wp_die(esc_html__('Invalid action.', WAC_TEXT_DOMAIN));
        }
    }
    
    /**
     * Handle preview action
     */
    private function handle_preview() {
        $report = $this->run_cleanup(true);
        ?>
        <h2><?php esc_html_e('Xem trước (Dry-run)', WAC_TEXT_DOMAIN); ?></h2>
        <p><?php esc_html_e('Dưới đây là những gì sẽ bị xóa khi bạn thực thi:', WAC_TEXT_DOMAIN); ?></p>
        <?php
        $this->render_report($report);
        ?>
        <p>
            <a href="<?php echo esc_url(admin_url('tools.php?page=woo-attribute-cleaner')); ?>" class="button">
                <?php esc_html_e('← Quay lại', WAC_TEXT_DOMAIN); ?>
            </a>
        </p>
        <?php
    }
    
    /**
     * Handle execute action
     */
    private function handle_execute() {
        $report = $this->run_cleanup(false);
        ?>
        <h2><?php esc_html_e('Kết quả thực thi', WAC_TEXT_DOMAIN); ?></h2>
        <?php
        $this->render_report($report);
        ?>
        <p>
            <a href="<?php echo esc_url(admin_url('tools.php?page=woo-attribute-cleaner')); ?>" class="button">
                <?php esc_html_e('← Quay lại', WAC_TEXT_DOMAIN); ?>
            </a>
        </p>
        <?php
    }
    
    /**
     * Render default form
     */
    private function render_default_form() {
        $preview_url = wp_nonce_url(
            admin_url('tools.php?page=woo-attribute-cleaner&action=preview'),
            'wac_action_preview'
        );
        
        $execute_url = wp_nonce_url(
            admin_url('tools.php?page=woo-attribute-cleaner&action=execute'),
            'wac_action_execute'
        );
        ?>
        
        <h2><?php esc_html_e('Hành động', WAC_TEXT_DOMAIN); ?></h2>
        
        <p>
            <a href="<?php echo esc_url($preview_url); ?>" class="button button-secondary button-large">
                <?php esc_html_e('🔍 Xem trước (Dry-run)', WAC_TEXT_DOMAIN); ?>
            </a>
        </p>
        <p class="description">
            <?php esc_html_e('Xem những gì sẽ bị xóa mà không thực sự xóa dữ liệu', WAC_TEXT_DOMAIN); ?>
        </p>
        
        <hr>
        
        <h3><?php esc_html_e('Thực thi xóa dữ liệu', WAC_TEXT_DOMAIN); ?></h3>
        <p>
            <label>
                <input type="checkbox" id="wac-confirm-checkbox" value="1" required>
                <?php esc_html_e('Tôi xác nhận đã backup database và hiểu rủi ro', WAC_TEXT_DOMAIN); ?>
            </label>
        </p>
        
        <p>
            <a href="<?php echo esc_url($execute_url); ?>" 
               class="button button-primary button-large wac-button-danger" 
               id="wac-execute-button" 
               style="pointer-events: none; opacity: 0.5;">
                <?php esc_html_e('🗑️ XÓA NGAY', WAC_TEXT_DOMAIN); ?>
            </a>
        </p>
        
        <script>
        jQuery(document).ready(function($) {
            $('#wac-confirm-checkbox').on('change', function() {
                const executeBtn = $('#wac-execute-button');
                if ($(this).is(':checked')) {
                    executeBtn.css({'pointer-events': 'auto', 'opacity': '1'});
                } else {
                    executeBtn.css({'pointer-events': 'none', 'opacity': '0.5'});
                }
            });
            
            $('#wac-execute-button').on('click', function(e) {
                if (!$('#wac-confirm-checkbox').is(':checked')) {
                    e.preventDefault();
                    return false;
                }
                
                if (!confirm('<?php echo esc_js(__('Bạn có THỰC SỰ chắc chắn? Dữ liệu sẽ mất vĩnh viễn!', WAC_TEXT_DOMAIN)); ?>')) {
                    e.preventDefault();
                    return false;
                }
            });
        });
        </script>
        <?php
    }
    
    /**
     * Run cleanup operation
     */
    private function run_cleanup($dry_run = true) {
        global $wpdb;
        
        if (!$this->is_woocommerce_active()) {
            return array('error' => esc_html__('WooCommerce không được kích hoạt.', WAC_TEXT_DOMAIN));
        }
        
        $prefix = $wpdb->prefix;
        $tbl_terms = $wpdb->terms;
        $tbl_taxo = $wpdb->term_taxonomy;
        $tbl_rels = $wpdb->term_relationships;
        $tbl_postmeta = $wpdb->postmeta;
        $tbl_termmeta = $wpdb->termmeta;
        $tbl_wc_attr = $prefix . 'woocommerce_attribute_taxonomies';
        
        // Get taxonomy and term IDs
        $tt_ids = $wpdb->get_col("SELECT term_taxonomy_id FROM {$tbl_taxo} WHERE taxonomy LIKE 'pa\_%' ESCAPE '\\\\'");
        $t_ids = $wpdb->get_col("SELECT term_id FROM {$tbl_taxo} WHERE taxonomy LIKE 'pa\_%' ESCAPE '\\\\'");
        
        $counts = array(
            'relationships_to_delete' => 0,
            'taxonomies_to_delete' => 0,
            'terms_to_delete' => 0,
            'wc_attr_rows' => 0,
            'postmeta_rows' => 0,
            'attribute_meta_rows' => 0,
            'variation_meta_rows' => 0,
            'termmeta_rows' => 0,
            'after_orphan_rels' => 0,
            'errors' => array(),
            'dry_run' => $dry_run,
        );
        
        // Count before deletion
        if (!empty($tt_ids)) {
            $in_tt = implode(',', array_map('intval', $tt_ids));
            $counts['relationships_to_delete'] = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$tbl_rels} WHERE term_taxonomy_id IN ($in_tt)");
            $counts['taxonomies_to_delete'] = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$tbl_taxo} WHERE term_taxonomy_id IN ($in_tt)");
        }
        
        if (!empty($t_ids)) {
            $in_t = implode(',', array_map('intval', $t_ids));
            $counts['terms_to_delete'] = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$tbl_terms} WHERE term_id IN ($in_t)");
            $counts['termmeta_rows'] = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$tbl_termmeta} WHERE term_id IN ($in_t)");
        }
        
        // Count attribute table rows
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $tbl_wc_attr)) === $tbl_wc_attr) {
            $counts['wc_attr_rows'] = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$tbl_wc_attr}");
        }
        
        // Count postmeta
        $counts['postmeta_rows'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$tbl_postmeta} WHERE meta_key = %s", '_product_attributes'
        ));
        $counts['attribute_meta_rows'] = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$tbl_postmeta} WHERE meta_key LIKE 'attribute_pa_%'");
        $counts['variation_meta_rows'] = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$tbl_postmeta} WHERE meta_key LIKE '_product_attribute_%'");
        
        if ($dry_run) {
            return $counts;
        }
        
        // Start deletion process
        $wpdb->query('START TRANSACTION');
        
        try {
            // Delete relationships
            if (!empty($tt_ids)) {
                $in_tt = implode(',', array_map('intval', $tt_ids));
                $result = $wpdb->query("DELETE FROM {$tbl_rels} WHERE term_taxonomy_id IN ($in_tt)");
                if ($result === false) {
                    throw new Exception(esc_html__('Lỗi khi xóa term relationships', WAC_TEXT_DOMAIN));
                }
            }
            
            // Delete termmeta
            if (!empty($t_ids)) {
                $in_t = implode(',', array_map('intval', $t_ids));
                $result = $wpdb->query("DELETE FROM {$tbl_termmeta} WHERE term_id IN ($in_t)");
                if ($result === false) {
                    throw new Exception(esc_html__('Lỗi khi xóa termmeta', WAC_TEXT_DOMAIN));
                }
            }
            
            // Delete term_taxonomy
            $result = $wpdb->query("DELETE FROM {$tbl_taxo} WHERE taxonomy LIKE 'pa\_%' ESCAPE '\\\\'");
            if ($result === false) {
                throw new Exception(esc_html__('Lỗi khi xóa term_taxonomy', WAC_TEXT_DOMAIN));
            }
            
            // Delete terms
            if (!empty($t_ids)) {
                $in_t = implode(',', array_map('intval', $t_ids));
                $result = $wpdb->query("DELETE FROM {$tbl_terms} WHERE term_id IN ($in_t)");
                if ($result === false) {
                    throw new Exception(esc_html__('Lỗi khi xóa terms', WAC_TEXT_DOMAIN));
                }
            }
            
            // Clean orphan relationships
            $wpdb->query("
                DELETE tr FROM {$tbl_rels} tr
                LEFT JOIN {$tbl_taxo} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                WHERE tt.term_taxonomy_id IS NULL
            ");
            $counts['after_orphan_rels'] = (int) $wpdb->rows_affected;
            
            // Delete attribute configuration
            if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $tbl_wc_attr)) === $tbl_wc_attr) {
                $result = $wpdb->query("DELETE FROM {$tbl_wc_attr}");
                if ($result === false) {
                    throw new Exception(esc_html__('Lỗi khi xóa bảng woocommerce_attribute_taxonomies', WAC_TEXT_DOMAIN));
                }
            }
            
            // Delete postmeta
            $wpdb->query($wpdb->prepare("DELETE FROM {$tbl_postmeta} WHERE meta_key = %s", '_product_attributes'));
            $wpdb->query("DELETE FROM {$tbl_postmeta} WHERE meta_key LIKE 'attribute_pa_%'");
            $wpdb->query("DELETE FROM {$tbl_postmeta} WHERE meta_key LIKE '_product_attribute_%'");
            
            // Clear caches
            delete_option('woocommerce_attribute_lookup_enabled');
            delete_transient('wc_attribute_taxonomies');
            wp_cache_flush();
            
            if (function_exists('wc_delete_product_transients')) {
                wc_delete_product_transients();
            }
            
            $wpdb->query('COMMIT');
            flush_rewrite_rules();
            
        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            $counts['errors'][] = $e->getMessage();
        } catch (Error $e) {
            $wpdb->query('ROLLBACK');
            $counts['errors'][] = 'PHP Error: ' . $e->getMessage();
        }
        
        return $counts;
    }
    
    /**
     * Render report
     */
    private function render_report($report) {
        if (isset($report['error'])) {
            printf('<div class="wac-error"><strong>%s:</strong> %s</div>', 
                esc_html__('Lỗi', WAC_TEXT_DOMAIN), 
                esc_html($report['error'])
            );
            return;
        }
        
        $is_success = !$report['dry_run'] && empty($report['errors']);
        
        if ($is_success) {
            printf('<div class="wac-success"><strong>%s!</strong> %s</div>',
                esc_html__('Thành công', WAC_TEXT_DOMAIN),
                esc_html__('Tất cả thuộc tính WooCommerce đã được xóa hoàn toàn.', WAC_TEXT_DOMAIN)
            );
        }
        ?>
        
        <table class="widefat striped wac-result-table">
            <tbody>
                <tr>
                    <th><?php esc_html_e('Chế độ', WAC_TEXT_DOMAIN); ?></th>
                    <td><?php echo $report['dry_run'] ? esc_html__('Xem trước (không xóa)', WAC_TEXT_DOMAIN) : esc_html__('Thực thi (đã xóa)', WAC_TEXT_DOMAIN); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Term relationships', WAC_TEXT_DOMAIN); ?></th>
                    <td><?php echo intval($report['relationships_to_delete']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Term taxonomies (pa_*)', WAC_TEXT_DOMAIN); ?></th>
                    <td><?php echo intval($report['taxonomies_to_delete']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Terms (pa_*)', WAC_TEXT_DOMAIN); ?></th>
                    <td><?php echo intval($report['terms_to_delete']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Term metadata', WAC_TEXT_DOMAIN); ?></th>
                    <td><?php echo intval($report['termmeta_rows']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Cấu hình thuộc tính global', WAC_TEXT_DOMAIN); ?></th>
                    <td><?php echo intval($report['wc_attr_rows']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Product attributes metadata', WAC_TEXT_DOMAIN); ?></th>
                    <td><?php echo intval($report['postmeta_rows']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Attribute values metadata', WAC_TEXT_DOMAIN); ?></th>
                    <td><?php echo intval($report['attribute_meta_rows']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Variation attributes metadata', WAC_TEXT_DOMAIN); ?></th>
                    <td><?php echo intval($report['variation_meta_rows']); ?></td>
                </tr>
                <?php if (!empty($report['after_orphan_rels'])): ?>
                <tr>
                    <th><?php esc_html_e('Relationships mồ côi đã dọn', WAC_TEXT_DOMAIN); ?></th>
                    <td><?php echo intval($report['after_orphan_rels']); ?></td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($report['errors'])): ?>
                <tr>
                    <th style="color: #721c24;"><?php esc_html_e('Lỗi', WAC_TEXT_DOMAIN); ?></th>
                    <td style="color: #721c24;">
                        <pre><?php echo esc_html(implode("\n", (array) $report['errors'])); ?></pre>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Check WooCommerce dependency
        if (!$this->is_woocommerce_active()) {
            deactivate_plugins(plugin_basename(__FILE__));
            wp_die(
                esc_html__('WooCommerce Attribute Cleaner yêu cầu WooCommerce để hoạt động.', WAC_TEXT_DOMAIN),
                esc_html__('Plugin Activation Error', WAC_TEXT_DOMAIN),
                array('back_link' => true)
            );
        }
        
        // Set activation flag
        add_option('wac_activated', time());
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        delete_option('wac_activated');
    }
    
    /**
     * Plugin uninstall
     */
    public static function uninstall() {
        delete_option('wac_activated');
        // Note: We don't delete any WooCommerce data during uninstall
        // as that should only be done manually by the user
    }
}

// Initialize plugin
WooAttributeCleaner::get_instance();