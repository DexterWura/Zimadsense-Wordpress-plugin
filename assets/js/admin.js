/**
 * ZimAdsense Admin JavaScript
 *
 * @package ZimAdsenseIntegration
 */

(function($) {
    'use strict';
    
    const ZimAdsenseAdmin = {
        
        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
            this.loadAdData();
        },
        
        /**
         * Bind events
         */
        bindEvents: function() {
            // Test connection
            $(document).on('click', '.zimadsense-test-connection', this.testConnection.bind(this));
            
            // Authenticate
            $(document).on('click', '.zimadsense-authenticate', this.authenticate.bind(this));
            
            // Save settings
            $(document).on('submit', '#zimadsense-settings-form', this.saveSettings.bind(this));
            
            // Ad management
            $(document).on('click', '.zimadsense-add-ad', this.showAddAdForm.bind(this));
            $(document).on('click', '.zimadsense-cancel-form', this.hideAdForm.bind(this));
            $(document).on('click', '.zimadsense-edit-ad', this.editAd.bind(this));
            $(document).on('click', '.zimadsense-delete-ad', this.deleteAd.bind(this));
            $(document).on('submit', '#zimadsense-ad-form-inner', this.saveAd.bind(this));
        },
        
        /**
         * Test connection
         */
        testConnection: function(e) {
            e.preventDefault();
            
            const $button = $(e.target);
            const originalText = $button.text();
            $button.prop('disabled', true).text(zimadsenseAdmin.strings.saving);
            
            $.ajax({
                url: zimadsenseAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'zimadsense_test_connection',
                    nonce: zimadsenseAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        ZimAdsenseAdmin.showNotice(response.data.message, 'success');
                        // Update status indicator
                        $('.zimadsense-status-indicator').removeClass('disconnected').addClass('connected');
                        $('.zimadsense-status-text').text('Connected to ZimAdsense');
                    } else {
                        ZimAdsenseAdmin.showNotice(response.data.message, 'error');
                    }
                },
                error: function() {
                    ZimAdsenseAdmin.showNotice(zimadsenseAdmin.strings.error, 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).text(originalText);
                }
            });
        },
        
        /**
         * Authenticate
         */
        authenticate: function(e) {
            e.preventDefault();
            
            const $button = $(e.target);
            const $spinner = $button.next('.spinner');
            const username = $('#zimadsense-username').val();
            const password = $('#zimadsense-password').val();
            
            if (!username || !password) {
                ZimAdsenseAdmin.showNotice('Please enter both username and password.', 'error');
                return;
            }
            
            $button.prop('disabled', true);
            $spinner.addClass('is-active');
            
            $.ajax({
                url: zimadsenseAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'zimadsense_authenticate',
                    nonce: zimadsenseAdmin.nonce,
                    username: username,
                    password: password
                },
                success: function(response) {
                    if (response.success) {
                        ZimAdsenseAdmin.showNotice(response.data.message, 'success');
                        
                        // Auto-populate publisher ID and encrypted publisher ID
                        if (response.data.publisher_id) {
                            $('#zimadsense-publisher-id').val(response.data.publisher_id).prop('readonly', true);
                        }
                        if (response.data.encrypted_publisher_id) {
                            $('#zimadsense-encrypted-publisher-id').val(response.data.encrypted_publisher_id).prop('readonly', true);
                        }
                        
                        // Clear password field for security
                        $('#zimadsense-password').val('');
                        
                        // Reload page after 1 second to show updated fields
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    } else {
                        ZimAdsenseAdmin.showNotice(response.data.message, 'error');
                    }
                },
                error: function() {
                    ZimAdsenseAdmin.showNotice(zimadsenseAdmin.strings.error, 'error');
                },
                complete: function() {
                    $button.prop('disabled', false);
                    $spinner.removeClass('is-active');
                }
            });
        },
        
        /**
         * Save settings
         */
        saveSettings: function(e) {
            e.preventDefault();
            
            const $form = $(e.target);
            const $button = $form.find('button[type="submit"]');
            const originalText = $button.text();
            
            $button.prop('disabled', true).text(zimadsenseAdmin.strings.saving);
            
            const formData = $form.serialize();
            
            $.ajax({
                url: zimadsenseAdmin.ajaxUrl,
                type: 'POST',
                data: formData + '&action=zimadsense_save_settings&nonce=' + zimadsenseAdmin.nonce,
                success: function(response) {
                    if (response.success) {
                        ZimAdsenseAdmin.showNotice(response.data.message, 'success');
                    } else {
                        ZimAdsenseAdmin.showNotice(response.data.message, 'error');
                    }
                },
                error: function() {
                    ZimAdsenseAdmin.showNotice(zimadsenseAdmin.strings.error, 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).text(originalText);
                }
            });
        },
        
        /**
         * Show add ad form
         */
        showAddAdForm: function(e) {
            e.preventDefault();
            $('#zimadsense-ad-form').slideDown();
            $('#zimadsense-form-title').text('Add New Ad');
            $('#zimadsense-ad-form-inner')[0].reset();
            $('#zimadsense-ad-id').val('');
            $('html, body').animate({
                scrollTop: $('#zimadsense-ad-form').offset().top - 100
            }, 500);
        },
        
        /**
         * Hide ad form
         */
        hideAdForm: function() {
            $('#zimadsense-ad-form').slideUp();
        },
        
        /**
         * Edit ad
         */
        editAd: function(e) {
            e.preventDefault();
            const adId = $(e.target).closest('button').data('ad-id');
            
            // Get settings to find ad
            $.ajax({
                url: zimadsenseAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'zimadsense_get_settings',
                    nonce: zimadsenseAdmin.nonce
                },
                success: function(response) {
                    if (response.success && response.data.ads) {
                        const ad = response.data.ads.find(a => a.id == adId);
                        if (ad) {
                            // Populate form
                            $('#zimadsense-ad-id').val(ad.id);
                            $('#zimadsense-ad-size').val(ad.ad_size);
                            $('#zimadsense-ad-position').val(ad.position);
                            $('#zimadsense-ad-priority').val(ad.priority);
                            $('#zimadsense-ad-enabled').prop('checked', ad.enabled);
                            
                            // Clear and set post types
                            $('.zimadsense-post-type-checkbox').prop('checked', false);
                            if (ad.post_types && ad.post_types.length > 0) {
                                ad.post_types.forEach(function(type) {
                                    $('.zimadsense-post-type-checkbox[value="' + type + '"]').prop('checked', true);
                                });
                            }
                            
                            $('#zimadsense-ad-form').slideDown();
                            $('#zimadsense-form-title').text('Edit Ad');
                            $('html, body').animate({
                                scrollTop: $('#zimadsense-ad-form').offset().top - 100
                            }, 500);
                        }
                    }
                }
            });
        },
        
        /**
         * Delete ad
         */
        deleteAd: function(e) {
            e.preventDefault();
            
            if (!confirm(zimadsenseAdmin.strings.confirmDelete)) {
                return;
            }
            
            const $button = $(e.target).closest('button');
            const adId = $button.data('ad-id');
            
            $button.prop('disabled', true);
            
            $.ajax({
                url: zimadsenseAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'zimadsense_delete_ad',
                    nonce: zimadsenseAdmin.nonce,
                    ad_id: adId
                },
                success: function(response) {
                    if (response.success) {
                        ZimAdsenseAdmin.showNotice(response.data.message, 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    } else {
                        ZimAdsenseAdmin.showNotice(response.data.message, 'error');
                        $button.prop('disabled', false);
                    }
                },
                error: function() {
                    ZimAdsenseAdmin.showNotice(zimadsenseAdmin.strings.error, 'error');
                    $button.prop('disabled', false);
                }
            });
        },
        
        /**
         * Save ad
         */
        saveAd: function(e) {
            e.preventDefault();
            
            const $form = $(e.target);
            const $button = $form.find('button[type="submit"]');
            const originalText = $button.text();
            
            $button.prop('disabled', true).text(zimadsenseAdmin.strings.saving);
            
            const formData = $form.serializeArray();
            const adData = {
                ads: []
            };
            
            // Get current settings
            $.ajax({
                url: zimadsenseAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'zimadsense_get_settings',
                    nonce: zimadsenseAdmin.nonce
                },
                success: function(response) {
                    let ads = response.success && response.data.ads ? response.data.ads : [];
                    
                    // Build new ad object
                    const newAd = {
                        id: parseInt($('#zimadsense-ad-id').val()) || Date.now(),
                        ad_size: $('#zimadsense-ad-size').val(),
                        position: $('#zimadsense-ad-position').val(),
                        priority: parseInt($('#zimadsense-ad-priority').val()) || 10,
                        enabled: $('#zimadsense-ad-enabled').is(':checked'),
                        post_types: [],
                        exclude_pages: []
                    };
                    
                    // Get selected post types
                    $('.zimadsense-post-type-checkbox:checked').each(function() {
                        newAd.post_types.push($(this).val());
                    });
                    
                    // Update or add ad
                    const adId = newAd.id;
                    const existingIndex = ads.findIndex(ad => ad.id == adId);
                    
                    if (existingIndex >= 0) {
                        ads[existingIndex] = newAd;
                    } else {
                        ads.push(newAd);
                    }
                    
                    // Save settings
                    const settings = response.success ? response.data : {};
                    settings.ads = ads;
                    
                    $.ajax({
                        url: zimadsenseAdmin.ajaxUrl,
                        type: 'POST',
                        data: {
                            action: 'zimadsense_save_settings',
                            nonce: zimadsenseAdmin.nonce,
                            settings: settings
                        },
                        success: function(saveResponse) {
                            if (saveResponse.success) {
                                ZimAdsenseAdmin.showNotice('Ad saved successfully!', 'success');
                                setTimeout(function() {
                                    location.reload();
                                }, 1000);
                            } else {
                                ZimAdsenseAdmin.showNotice(saveResponse.data.message, 'error');
                                $button.prop('disabled', false).text(originalText);
                            }
                        },
                        error: function() {
                            ZimAdsenseAdmin.showNotice(zimadsenseAdmin.strings.error, 'error');
                            $button.prop('disabled', false).text(originalText);
                        }
                    });
                },
                error: function() {
                    ZimAdsenseAdmin.showNotice(zimadsenseAdmin.strings.error, 'error');
                    $button.prop('disabled', false).text(originalText);
                }
            });
        },
        
        /**
         * Load ad data
         */
        loadAdData: function() {
            // Load existing ad data if editing
            // This would be populated from server-side data
        },
        
        /**
         * Show notice
         */
        showNotice: function(message, type) {
            type = type || 'info';
            const $notice = $('<div class="zimadsense-notice zimadsense-notice-' + type + '"><p>' + message + '</p></div>');
            $('.zimadsense-wrap').prepend($notice);
            
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
        }
    };
    
    // Initialize on document ready
    $(document).ready(function() {
        ZimAdsenseAdmin.init();
    });
    
})(jQuery);

