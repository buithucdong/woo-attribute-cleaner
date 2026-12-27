/**
 * Admin JavaScript for WooCommerce Attribute Cleaner
 */

jQuery(document).ready(function($) {
    'use strict';
    
    // Handle checkbox confirmation
    $('#wac-confirm-checkbox').on('change', function() {
        const executeBtn = $('#wac-execute-button');
        if ($(this).is(':checked')) {
            executeBtn.css({
                'pointer-events': 'auto', 
                'opacity': '1'
            });
        } else {
            executeBtn.css({
                'pointer-events': 'none', 
                'opacity': '0.5'
            });
        }
    });
    
    // Handle execute button click
    $('#wac-execute-button').on('click', function(e) {
        // Check if checkbox is checked
        if (!$('#wac-confirm-checkbox').is(':checked')) {
            e.preventDefault();
            alert('Vui lòng xác nhận bạn đã backup database.');
            return false;
        }
        
        // Double confirmation
        const confirmText = wacAjax.confirmText || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
        if (!confirm(confirmText)) {
            e.preventDefault();
            return false;
        }
        
        // Final confirmation with more stern warning
        const finalWarning = 'CẢNH BÁO CUỐI CÙNG: Dữ liệu sẽ bị xóa VĨNH VIỄN và KHÔNG THỂ khôi phục!\n\nBạn có THỰC SỰ muốn tiếp tục?';
        if (!confirm(finalWarning)) {
            e.preventDefault();
            return false;
        }
        
        // Show loading state
        $(this).addClass('wac-loading').prop('disabled', true);
        $('.wac-admin-wrap').addClass('wac-loading');
        
        // Add visual feedback
        $(this).text('Đang xử lý...');
        
        return true;
    });
    
    // Handle preview button with loading state
    $('a[href*="action=preview"]').on('click', function() {
        $(this).addClass('wac-loading').text('Đang tải...');
        $('.wac-admin-wrap').addClass('wac-loading');
    });
    
    // Auto-scroll to results if present
    if ($('.wac-result-table').length) {
        $('html, body').animate({
            scrollTop: $('.wac-result-table').offset().top - 50
        }, 500);
    }
    
    // Enhanced form validation
    $('form').on('submit', function(e) {
        const requiredCheckbox = $(this).find('input[type="checkbox"][required]');
        if (requiredCheckbox.length && !requiredCheckbox.is(':checked')) {
            e.preventDefault();
            alert('Vui lòng xác nhận các điều kiện bắt buộc.');
            requiredCheckbox.focus();
            return false;
        }
    });
    
    // Keyboard shortcuts
    $(document).on('keydown', function(e) {
        // Escape key to go back
        if (e.key === 'Escape') {
            const backButton = $('a:contains("← Quay lại")');
            if (backButton.length) {
                window.location.href = backButton.attr('href');
            }
        }
    });
    
    // Add tooltips for better UX
    if ($.fn.tooltip) {
        $('[title]').tooltip({
            position: { my: "left+15 center", at: "right center" }
        });
    }
    
    // Table row highlighting
    $('.wac-result-table tbody tr').hover(
        function() {
            $(this).css('background-color', '#e8f4f8');
        },
        function() {
            $(this).css('background-color', '');
        }
    );
    
    // Copy result data functionality
    if ($('.wac-result-table').length) {
        const copyButton = $('<button type="button" class="button button-secondary" style="margin-top: 10px;">📋 Copy kết quả</button>');
        $('.wac-result-table').after(copyButton);
        
        copyButton.on('click', function() {
            let resultText = 'WooCommerce Attribute Cleaner - Kết quả:\n\n';
            $('.wac-result-table tbody tr').each(function() {
                const label = $(this).find('th').text().trim();
                const value = $(this).find('td').text().trim();
                resultText += label + ': ' + value + '\n';
            });
            
            // Copy to clipboard
            if (navigator.clipboard) {
                navigator.clipboard.writeText(resultText).then(function() {
                    copyButton.text('✅ Đã copy!');
                    setTimeout(function() {
                        copyButton.text('📋 Copy kết quả');
                    }, 2000);
                });
            } else {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = resultText;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                
                copyButton.text('✅ Đã copy!');
                setTimeout(function() {
                    copyButton.text('📋 Copy kết quả');
                }, 2000);
            }
        });
    }
    
    // Warning message for page leave
    let hasUnsavedChanges = false;
    
    $('#wac-confirm-checkbox').on('change', function() {
        hasUnsavedChanges = $(this).is(':checked');
    });
    
    $(window).on('beforeunload', function(e) {
        if (hasUnsavedChanges && !$('.wac-result-table').length) {
            const message = 'Bạn có thay đổi chưa được lưu. Bạn có chắc muốn rời khỏi trang?';
            e.returnValue = message;
            return message;
        }
    });
    
    // Clear warning when form is submitted successfully
    $('form').on('submit', function() {
        hasUnsavedChanges = false;
    });
    
    console.log('WooCommerce Attribute Cleaner admin scripts loaded successfully.');
});