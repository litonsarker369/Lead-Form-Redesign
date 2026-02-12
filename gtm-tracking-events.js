/**
 * Google Tag Manager Enhanced Tracking
 * High-Conversion Landing Page Events
 * 
 * Add this to your GTM container or include in your theme's footer
 */

// Initialize data layer if it doesn't exist
window.dataLayer = window.dataLayer || [];

// Enhanced form tracking
function initFormTracking() {
    const form = document.getElementById('quoteForm');
    if (!form) return;
    
    // Track form view
    gtag('event', 'form_view', {
        'event_category': 'engagement',
        'event_label': 'quote_form_hero',
        'value': 1
    });
    
    // Track field interactions
    const formFields = form.querySelectorAll('input, select, textarea');
    formFields.forEach(field => {
        field.addEventListener('focus', () => {
            gtag('event', 'form_field_focus', {
                'event_category': 'engagement',
                'event_label': field.name,
                'value': 1
            });
        });
        
        field.addEventListener('blur', () => {
            gtag('event', 'form_field_blur', {
                'event_category': 'engagement',
                'event_label': field.name,
                'value': 1
            });
        });
    });
    
    // Track form abandonment (user leaves page without submitting)
    let formInteractionStarted = false;
    
    formFields.forEach(field => {
        field.addEventListener('input', () => {
            if (!formInteractionStarted) {
                formInteractionStarted = true;
                gtag('event', 'form_start', {
                    'event_category': 'engagement',
                    'event_label': 'quote_form',
                    'value': 1
                });
            }
        });
    });
    
    // Track page unload (form abandonment)
    window.addEventListener('beforeunload', () => {
        if (formInteractionStarted && !form.dataset.submitted) {
            gtag('event', 'form_abandonment', {
                'event_category': 'engagement',
                'event_label': 'quote_form',
                'value': 1
            });
        }
    });
}

// Scroll depth tracking
function initScrollTracking() {
    let maxScroll = 0;
    const milestones = [25, 50, 75, 90, 100];
    const reached = new Set();
    
    function trackScrollDepth() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        const scrollHeight = document.documentElement.scrollHeight - window.innerHeight;
        const scrollPercent = Math.round((scrollTop / scrollHeight) * 100);
        
        maxScroll = Math.max(maxScroll, scrollPercent);
        
        milestones.forEach(milestone => {
            if (scrollPercent >= milestone && !reached.has(milestone)) {
                reached.add(milestone);
                gtag('event', 'scroll_depth', {
                    'event_category': 'engagement',
                    'event_label': `${milestone}_percent`,
                    'value': milestone
                });
            }
        });
    }
    
    window.addEventListener('scroll', trackScrollDepth);
    
    // Track max scroll on page unload
    window.addEventListener('beforeunload', () => {
        gtag('event', 'max_scroll_depth', {
            'event_category': 'engagement',
            'event_label': 'max_scroll',
            'value': maxScroll
        });
    });
}

// Time on page tracking
function initTimeTracking() {
    const timeThresholds = [10, 30, 60, 120, 300]; // seconds
    let timeOnPage = 0;
    const startTime = Date.now();
    
    function updateTimeOnPage() {
        timeOnPage = Math.floor((Date.now() - startTime) / 1000);
        
        timeThresholds.forEach(threshold => {
            if (timeOnPage === threshold) {
                gtag('event', 'time_on_page', {
                    'event_category': 'engagement',
                    'event_label': `${threshold}_seconds`,
                    'value': threshold
                });
            }
        });
    }
    
    setInterval(updateTimeOnPage, 1000);
}

// CTA button tracking
function initCTATracking() {
    const ctaButtons = document.querySelectorAll('.cta-button, .pricing-btn, .header-cta');
    
    ctaButtons.forEach(button => {
        button.addEventListener('click', (e) => {
            const buttonType = button.classList.contains('cta-button') ? 'main_cta' :
                            button.classList.contains('pricing-btn') ? 'pricing_cta' :
                            'header_cta';
            
            gtag('event', 'cta_click', {
                'event_category': 'conversion',
                'event_label': buttonType,
                'value': 1
            });
            
            // Track button text
            const buttonText = button.textContent.trim();
            gtag('event', 'cta_text_click', {
                'event_category': 'conversion',
                'event_label': buttonText,
                'value': 1
            });
        });
    });
}

// Phone number click tracking
function initPhoneTracking() {
    const phoneLinks = document.querySelectorAll('a[href^="tel:"]');
    
    phoneLinks.forEach(link => {
        link.addEventListener('click', () => {
            gtag('event', 'phone_call', {
                'event_category': 'conversion',
                'event_label': 'phone_click',
                'value': 1
            });
        });
    });
}

// Testimonial interaction tracking
function initTestimonialTracking() {
    const testimonialCards = document.querySelectorAll('.testimonial-card');
    
    testimonialCards.forEach((card, index) => {
        // Track hover for engagement
        card.addEventListener('mouseenter', () => {
            gtag('event', 'testimonial_hover', {
                'event_category': 'engagement',
                'event_label': `testimonial_${index + 1}`,
                'value': 1
            });
        });
        
        // Track click for expansion if implemented
        card.addEventListener('click', () => {
            gtag('event', 'testimonial_click', {
                'event_category': 'engagement',
                'event_label': `testimonial_${index + 1}`,
                'value': 1
            });
        });
    });
}

// ROI Calculator interaction tracking
function initCalculatorTracking() {
    const slider = document.getElementById('hoursSlider');
    if (!slider) return;
    
    slider.addEventListener('input', () => {
        gtag('event', 'roi_calculator_use', {
            'event_category': 'engagement',
            'event_label': 'slider_interaction',
            'value': 1
        });
    });
}

// Form submission tracking with enhanced data
function initSubmissionTracking() {
    const form = document.getElementById('quoteForm');
    if (!form) return;
    
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        
        // Collect form data for analytics (exclude PII)
        const formData = new FormData(form);
        const submissionData = {
            units: formData.get('units'),
            volume: formData.get('volume'),
            frequency: formData.get('frequency'),
            has_email: !!formData.get('email'),
            form_step: currentStep,
            time_to_submit: Math.floor((Date.now() - window.startTime) / 1000)
        };
        
        // Track successful form submission
        gtag('event', 'form_submission', {
            'event_category': 'conversion',
            'event_label': 'quote_request',
            'value': 1,
            'custom_map': {
                'units': submissionData.units,
                'volume': submissionData.volume,
                'frequency': submissionData.frequency,
                'has_email': submissionData.has_email,
                'time_to_submit': submissionData.time_to_submit
            }
        });
        
        // Track lead quality based on form data
        let leadQuality = 'low';
        if (submissionData.units === '7-10' || submissionData.units === '11+') {
            leadQuality = 'high';
        } else if (submissionData.units === '4-6') {
            leadQuality = 'medium';
        }
        
        gtag('event', 'lead_quality', {
            'event_category': 'conversion',
            'event_label': leadQuality,
            'value': leadQuality === 'high' ? 3 : leadQuality === 'medium' ? 2 : 1
        });
        
        // Mark form as submitted to prevent abandonment tracking
        form.dataset.submitted = 'true';
        
        // Continue with actual form submission
        // Your existing form submission code here...
    });
}

// Error tracking
function initErrorTracking() {
    window.addEventListener('error', (e) => {
        gtag('event', 'javascript_error', {
            'event_category': 'error',
            'event_label': e.message,
            'value': 1
        });
    });
}

// Performance tracking
function initPerformanceTracking() {
    // Track page load time
    window.addEventListener('load', () => {
        const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
        
        gtag('event', 'page_load_time', {
            'event_category': 'performance',
            'event_label': 'page_load',
            'value': Math.round(loadTime / 1000) // Convert to seconds
        });
        
        // Track if page loaded within acceptable time
        const isFastLoad = loadTime < 3000; // 3 seconds
        gtag('event', 'page_load_performance', {
            'event_category': 'performance',
            'event_label': isFastLoad ? 'fast' : 'slow',
            'value': isFastLoad ? 1 : 0
        });
    });
}

// Initialize all tracking when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.startTime = Date.now();
    
    initFormTracking();
    initScrollTracking();
    initTimeTracking();
    initCTATracking();
    initPhoneTracking();
    initTestimonialTracking();
    initCalculatorTracking();
    initSubmissionTracking();
    initErrorTracking();
    initPerformanceTracking();
    
    // Track page view with enhanced data
    gtag('event', 'page_view', {
        'event_category': 'page_view',
        'event_label': 'airbnb_landing',
        'value': 1,
        'custom_map': {
            'page_type': 'landing_page',
            'industry': 'airbnb_laundry',
            'location': 'dallas'
        }
    });
});

// Custom dimensions for enhanced analytics (configure in GTM/GA4)
const customDimensions = {
    visitor_type: 'new_visitor', // Set based on cookie/session data
    traffic_source: 'organic',    // Set based on UTM parameters
    device_category: 'desktop',   // Set based on user agent
    landing_page_variant: 'original' // For A/B testing
};

// Enhanced Ecommerce tracking (if pricing leads to purchases)
function trackPurchase(orderData) {
    gtag('event', 'purchase', {
        'event_category': 'ecommerce',
        'event_label': 'laundry_service',
        'value': orderData.total,
        'currency': 'USD',
        'transaction_id': orderData.orderId,
        'items': [{
            'item_id': orderData.serviceTier,
            'item_name': orderData.serviceName,
            'category': 'laundry_service',
            'quantity': 1,
            'price': orderData.total
        }]
    });
}

// Export functions for use in other scripts if needed
window.AnalyticsTracking = {
    trackFormStart: () => gtag('event', 'form_start', {'event_category': 'engagement', 'value': 1}),
    trackCustomEvent: (eventName, parameters = {}) => {
        gtag('event', eventName, {
            'event_category': 'custom',
            ...parameters
        });
    },
    trackError: (error) => gtag('event', 'custom_error', {'event_category': 'error', 'event_label': error, 'value': 1})
};