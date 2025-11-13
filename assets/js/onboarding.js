/**
 * ZimAdsense Onboarding JavaScript
 *
 * @package ZimAdsenseIntegration
 */

(function($) {
    'use strict';
    
    const ZimAdsenseOnboarding = {
        
        currentStep: 1,
        steps: {},
        
        /**
         * Initialize
         */
        init: function() {
            this.currentStep = zimadsenseOnboarding.currentStep;
            this.steps = zimadsenseOnboarding.steps;
            
            this.bindEvents();
            this.checkAndShowOnboarding();
        },
        
        /**
         * Bind events
         */
        bindEvents: function() {
            // Start onboarding
            $(document).on('click', '.zimadsense-start-onboarding', this.showOnboarding.bind(this));
            
            // Close onboarding
            $(document).on('click', '.zimadsense-onboarding-close, .zimadsense-onboarding-backdrop', this.hideOnboarding.bind(this));
            
            // Navigation
            $(document).on('click', '.zimadsense-onboarding-next', this.nextStep.bind(this));
            $(document).on('click', '.zimadsense-onboarding-prev', this.prevStep.bind(this));
            $(document).on('click', '.zimadsense-onboarding-complete', this.completeOnboarding.bind(this));
            $(document).on('click', '.zimadsense-onboarding-skip', this.skipOnboarding.bind(this));
            
            // Auto-highlight current step element
            $(document).on('zimadsense:stepChanged', this.highlightStepElement.bind(this));
        },
        
        /**
         * Check and show onboarding
         */
        checkAndShowOnboarding: function() {
            const urlParams = new URLSearchParams(window.location.search);
            const showOnboarding = urlParams.get('zimadsense_onboarding') === '1';
            
            if (showOnboarding || (this.currentStep > 0 && this.currentStep < 4)) {
                setTimeout(() => {
                    this.showOnboarding();
                }, 500);
            }
        },
        
        /**
         * Show onboarding overlay
         */
        showOnboarding: function(e) {
            if (e) {
                e.preventDefault();
            }
            
            $('#zimadsense-onboarding-overlay').fadeIn(300);
            this.updateStep(this.currentStep);
            this.highlightStepElement();
        },
        
        /**
         * Hide onboarding overlay
         */
        hideOnboarding: function(e) {
            if (e && $(e.target).hasClass('zimadsense-onboarding-modal')) {
                return; // Don't close when clicking inside modal
            }
            
            $('#zimadsense-onboarding-overlay').fadeOut(300);
        },
        
        /**
         * Update step display
         */
        updateStep: function(step) {
            this.currentStep = step;
            
            // Update progress indicators
            $('.zimadsense-onboarding-step').each(function(index) {
                const stepNum = index + 1;
                $(this).removeClass('active completed');
                
                if (stepNum < step) {
                    $(this).addClass('completed');
                } else if (stepNum === step) {
                    $(this).addClass('active');
                }
            });
            
            // Show/hide step content
            $('.zimadsense-onboarding-step-content').hide();
            $(`.zimadsense-onboarding-step-content[data-step="${step}"]`).fadeIn(300);
            
            // Update buttons
            $('.zimadsense-onboarding-prev').toggle(step > 1);
            $('.zimadsense-onboarding-next').toggle(step < 4);
            $('.zimadsense-onboarding-complete').toggle(step === 4);
            
            // Trigger step change event
            $(document).trigger('zimadsense:stepChanged', [step]);
        },
        
        /**
         * Next step
         */
        nextStep: function() {
            if (this.currentStep < 4) {
                const nextStep = this.currentStep + 1;
                
                // Navigate to appropriate page if needed
                if (this.steps[nextStep] && this.steps[nextStep].page) {
                    const currentPage = this.getCurrentPage();
                    if (currentPage !== this.steps[nextStep].page) {
                        window.location.href = `admin.php?page=${this.steps[nextStep].page}&zimadsense_onboarding=1`;
                        return;
                    }
                }
                
                this.updateStep(nextStep);
                this.saveStep(nextStep);
            }
        },
        
        /**
         * Previous step
         */
        prevStep: function() {
            if (this.currentStep > 1) {
                const prevStep = this.currentStep - 1;
                
                // Navigate to appropriate page if needed
                if (this.steps[prevStep] && this.steps[prevStep].page) {
                    const currentPage = this.getCurrentPage();
                    if (currentPage !== this.steps[prevStep].page) {
                        window.location.href = `admin.php?page=${this.steps[prevStep].page}&zimadsense_onboarding=1`;
                        return;
                    }
                }
                
                this.updateStep(prevStep);
                this.saveStep(prevStep);
            }
        },
        
        /**
         * Complete onboarding
         */
        completeOnboarding: function() {
            $.ajax({
                url: zimadsenseOnboarding.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'zimadsense_skip_onboarding',
                    nonce: zimadsenseOnboarding.nonce
                },
                success: () => {
                    this.hideOnboarding();
                    location.reload();
                }
            });
        },
        
        /**
         * Skip onboarding
         */
        skipOnboarding: function() {
            if (confirm('Are you sure you want to skip the setup wizard? You can always access it later.')) {
                $.ajax({
                    url: zimadsenseOnboarding.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'zimadsense_skip_onboarding',
                        nonce: zimadsenseOnboarding.nonce
                    },
                    success: () => {
                        this.hideOnboarding();
                        location.reload();
                    }
                });
            }
        },
        
        /**
         * Save step
         */
        saveStep: function(step) {
            $.ajax({
                url: zimadsenseOnboarding.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'zimadsense_complete_step',
                    nonce: zimadsenseOnboarding.nonce,
                    step: step - 1
                }
            });
        },
        
        /**
         * Highlight step element
         */
        highlightStepElement: function(e, step) {
            step = step || this.currentStep;
            
            // Remove previous highlights
            $('.zimadsense-onboarding-highlight').removeClass('zimadsense-onboarding-highlight');
            $('.zimadsense-onboarding-pointer').remove();
            
            if (this.steps[step] && this.steps[step].selector) {
                const $element = $(this.steps[step].selector);
                
                if ($element.length) {
                    // Scroll to element
                    $('html, body').animate({
                        scrollTop: $element.offset().top - 100
                    }, 500);
                    
                    // Highlight element
                    $element.addClass('zimadsense-onboarding-highlight');
                    
                    // Add pointer arrow
                    const $pointer = $('<div class="zimadsense-onboarding-pointer">👉</div>');
                    $pointer.css({
                        top: $element.offset().top - 40,
                        left: $element.offset().left + ($element.outerWidth() / 2) - 15
                    });
                    $('body').append($pointer);
                    
                    // Remove highlight after 5 seconds
                    setTimeout(() => {
                        $element.removeClass('zimadsense-onboarding-highlight');
                        $pointer.fadeOut(300, function() {
                            $(this).remove();
                        });
                    }, 5000);
                }
            }
        },
        
        /**
         * Get current page
         */
        getCurrentPage: function() {
            const urlParams = new URLSearchParams(window.location.search);
            return urlParams.get('page') || '';
        }
    };
    
    // Initialize on document ready
    $(document).ready(function() {
        ZimAdsenseOnboarding.init();
    });
    
})(jQuery);

