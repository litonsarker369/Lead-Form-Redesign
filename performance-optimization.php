<?php
/**
 * Performance Optimization Functions for WordPress + Divi
 * Add to your theme's functions.php file or create as separate plugin
 */

// Remove unnecessary WordPress features for better performance
function laundrystore_optimize_wp_head() {
    remove_action('wp_head', 'wp_generator'); // Remove WordPress version
    remove_action('wp_head', 'wlwmanifest_link'); // Remove Windows Live Writer manifest
    remove_action('wp_head', 'rsd_link'); // Remove Really Simple Discovery link
    remove_action('wp_head', 'wp_shortlink_wp_head'); // Remove shortlink
    remove_action('wp_head', 'feed_links_extra', 3); // Remove extra feeds
    remove_action('wp_head', 'feed_links', 2); // Remove primary feeds
    remove_action('wp_head', 'index_rel_link'); // Remove index link
    remove_action('wp_head', 'parent_post_rel_link', 10, 0); // Remove parent post link
    remove_action('wp_head', 'start_post_rel_link', 10, 0); // Remove start post link
    remove_action('wp_head', 'adjacent_posts_rel_link_wp_head', 10, 0); // Remove adjacent post links
    remove_action('wp_head', 'print_emoji_detection_script', 7); // Remove emoji detection
    remove_action('wp_print_styles', 'print_emoji_styles'); // Remove emoji styles
    
    // Remove DNS prefetch for s.w.org
    remove_action('wp_head', 'wp_resource_hints', 2);
}
add_action('init', 'laundrystore_optimize_wp_head');

// Disable WordPress emojis (improves load speed)
function disable_wp_emojis() {
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
    add_filter('tiny_mce_plugins', 'disable_emojis_tinymce');
    add_filter('wp_resource_hints', 'disable_emojis_remove_dns_prefetch', 10, 2);
}
add_action('init', 'disable_wp_emojis');

function disable_emojis_tinymce($plugins) {
    if (is_array($plugins)) {
        return array_diff($plugins, array('wpemoji'));
    }
    return array();
}

function disable_emojis_remove_dns_prefetch($urls, $relation_type) {
    if ('dns-prefetch' == $relation_type) {
        $emoji_svg_url = apply_filters('emoji_svg_url', 'https://s.w.org/images/core/emoji/2/svg/');
        $urls = array_diff($urls, array($emoji_svg_url));
    }
    return $urls;
}

// Optimize Divi performance
function optimize_divi_performance() {
    // Remove Divi's jQuery Migrate if not needed
    add_action('wp_default_scripts', function($scripts) {
        if (!is_admin() && isset($scripts->registered['jquery'])) {
            $scripts->registered['jquery']->deps = array_diff($scripts->registered['jquery']->deps, array('jquery-migrate'));
        }
    });
    
    // Defer non-critical Divi JavaScript
    add_filter('script_loader_tag', 'defer_non_critical_scripts', 10, 2);
}
add_action('after_setup_theme', 'optimize_divi_performance');

// Defer non-critical scripts
function defer_non_critical_scripts($tag, $handle) {
    $defer_scripts = array(
        'divi-custom-script',
        'et-jquery-touch-mobile',
        'comment-reply'
    );
    
    if (in_array($handle, $defer_scripts)) {
        return str_replace(' src', ' defer src', $tag);
    }
    return $tag;
}

// Preload critical resources
function laundrystore_preload_critical_resources() {
    if (is_page('dallas-airbnb-laundry-service')) {
        echo '<link rel="preload" href="' . get_stylesheet_directory_uri() . '/conversion-optimized-styles.css" as="style" />' . "\n";
        echo '<link rel="preload" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" as="style" />' . "\n";
        echo '<link rel="preload" href="' . get_stylesheet_directory_uri() . '/gtm-tracking-events.js" as="script" />' . "\n";
    }
}
add_action('wp_head', 'laundrystore_preload_critical_resources', 1);

// Minify HTML output
function laundrystore_html_minify($buffer) {
    if (is_page('dallas-airbnb-laundry-service') && !is_admin() && !is_user_logged_in()) {
        $buffer = preg_replace('/<!--(?!(\s*(?:\[if [^\]]+]|<!|>))(?:(?!-->).)*-->/', '', $buffer);
        $buffer = preg_replace('/\s+/', ' ', $buffer);
        $buffer = preg_replace('/>\s+</', '><', $buffer);
    }
    return $buffer;
}
function laundrystore_html_minify_start() {
    ob_start('laundrystore_html_minify');
}
function laundrystore_html_minify_end() {
    if (ob_get_level()) {
        ob_end_flush();
    }
}
add_action('wp_loaded', 'laundrystore_html_minify_start');
add_action('shutdown', 'laundrystore_html_minify_end');

// Optimize images with WebP support
function laundrystore_webp_support($content) {
    if (is_page('dallas-airbnb-laundry-service')) {
        // Add WebP source elements for picture tags
        $content = preg_replace_callback(
            '/<img[^>]+src="([^"]+)"[^>]*>/i',
            function($matches) {
                $img_tag = $matches[0];
                $src = $matches[1];
                
                // Skip external images
                if (strpos($src, site_url()) === false) {
                    return $img_tag;
                }
                
                // Create WebP version
                $webp_src = preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $src);
                $alt = '';
                if (preg_match('/alt="([^"]*)"/i', $img_tag, $alt_match)) {
                    $alt = $alt_match[1];
                }
                $class = '';
                if (preg_match('/class="([^"]*)"/i', $img_tag, $class_match)) {
                    $class = $class_match[1];
                }
                
                return sprintf(
                    '<picture>
                        <source srcset="%s" type="image/webp">
                        <img src="%s" alt="%s" class="%s" loading="lazy">
                    </picture>',
                    $webp_src,
                    $src,
                    $alt,
                    $class
                );
            },
            $content
        );
    }
    return $content;
}
add_filter('the_content', 'laundrystore_webp_support');
add_filter('post_thumbnail_html', 'laundrystore_webp_support');

// Enable lazy loading for all images
function laundrystore_lazy_loading($content) {
    if (is_page('dallas-airbnb-laundry-service')) {
        $content = preg_replace('/<img([^>]+)src=([\'"])([^\'">]+)\2([^>]*)>/i', '<img$1data-src=$2$3$2 src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" loading="lazy"$4>', $content);
    }
    return $content;
}
add_filter('the_content', 'laundrystore_lazy_loading');
add_filter('post_thumbnail_html', 'laundrystore_lazy_loading');

// Remove unnecessary Divi modules for landing pages
function laundrystore_remove_divi_modules($modules) {
    if (is_page('dallas-airbnb-laundry-service')) {
        $unnecessary_modules = array(
            'et_pb_portfolio',
            'et_pb_filterable_portfolio',
            'et_pb_gallery',
            'et_pb_slider',
            'et_pb_fullwidth_slider',
            'et_pb_audio',
            'et_pb_video',
            'et_pb_map',
            'et_pb_contact_form',
            'et_pb_signup',
            'et_pb_login',
            'et_pb_comments'
        );
        
        foreach ($unnecessary_modules as $module) {
            unset($modules[$module]);
        }
    }
    return $modules;
}
add_filter('et_builder_get_parent_modules', 'laundrystore_remove_divi_modules');

// Optimize Google Fonts loading
function laundrystore_optimize_fonts() {
    if (is_page('dallas-airbnb-laundry-service')) {
        // Remove default Divi fonts
        add_filter('et_divi_fonts', function($fonts) {
            return array();
        });
        
        // Add optimized Inter font
        add_action('wp_head', function() {
            echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
            echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
            echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">' . "\n";
        }, 5);
    }
}
add_action('init', 'laundrystore_optimize_fonts');

// Cache optimization headers
function laundrystore_cache_headers() {
    if (is_page('dallas-airbnb-laundry-service')) {
        header('Cache-Control: public, max-age=31536000');
        header('Expires: ' . gmdate('D, d M Y H:i:s \G\M\T', time() + 31536000));
    }
}
add_action('send_headers', 'laundrystore_cache_headers');

// Critical CSS inline (improves perceived load time)
function laundrystore_critical_css() {
    if (is_page('dallas-airbnb-laundry-service')) {
        $critical_css = '
            :root{--primary-color:#060141;--accent-color:#ffff01;--secondary-color:#2a2a72;--text-dark:#1a1a1a;--text-light:#666;--success-color:#28a745;--gradient:linear-gradient(135deg,#060141 0%,#2a2a72 100%);--shadow:0 10px 30px rgba(0,0,0,0.1);--border-radius:12px}*{margin:0;padding:0;box-sizing:border-box}body{font-family:Inter,-apple-system,BlinkMacSystemFont,sans-serif;line-height:1.6;color:var(--text-dark);overflow-x:hidden}.container{max-width:1200px;margin:0 auto;padding:0 20px}.header{background:#fff;padding:15px 0;position:fixed;width:100%;top:0;z-index:1000;box-shadow:0 2px 10px rgba(0,0,0,0.1)}.hero{background:var(--gradient);padding:120px 0 80px;margin-top:70px;position:relative;overflow:hidden}.hero-content{display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center;position:relative;z-index:2}.hero-text h1{font-size:48px;font-weight:800;line-height:1.2;color:#fff;margin-bottom:20px}.form-container{background:#fff;padding:40px;border-radius:var(--border-radius);box-shadow:var(--shadow)}.btn{width:100%;padding:16px;background:var(--accent-color);color:var(--primary-color);border:none;border-radius:8px;font-size:18px;font-weight:700;cursor:pointer;transition:all .3s ease;text-transform:uppercase;letter-spacing:.5px}.btn:hover{transform:translateY(-2px);box-shadow:0 10px 25px rgba(255,255,1,.3)}@media (max-width:768px){.hero-content{grid-template-columns:1fr;gap:40px}.hero-text h1{font-size:32px}}';
        
        echo '<style id="laundrystore-critical-css">' . $critical_css . '</style>' . "\n";
    }
}
add_action('wp_head', 'laundrystore_critical_css', 1);

// Defer non-critical CSS
function laundrystore_defer_css($url) {
    if (strpos($url, 'conversion-optimized-styles.css') !== false) {
        return str_replace("rel='stylesheet'", "rel='preload' as='style' onload=\"this.onload=null;this.rel='stylesheet'\"", $url);
    }
    return $url;
}
add_filter('style_loader_tag', 'laundrystore_defer_css', 10, 2);

// Remove query strings from static resources
function laundrystore_remove_query_strings($src) {
    if (is_page('dallas-airbnb-laundry-service')) {
        $parts = explode('?', $src);
        return $parts[0];
    }
    return $src;
}
add_filter('script_loader_src', 'laundrystore_remove_query_strings', 15, 1);
add_filter('style_loader_src', 'laundrystore_remove_query_strings', 15, 1);

// Enable Gzip compression
function laundrystore_enable_gzip() {
    if (!ob_get_level()) {
        ob_start('ob_gzhandler');
    }
}
add_action('init', 'laundrystore_enable_gzip');

// Database optimization
function laundrystore_optimize_database() {
    // Clean up post revisions (limit to 5 revisions per post)
    wp_schedule_single_event(time(), 'laundrystore_cleanup_revisions');
}
add_action('wp', 'laundrystore_optimize_database');

function laundrystore_cleanup_revisions() {
    global $wpdb;
    $wpdb->query(
        "DELETE FROM {$wpdb->posts} 
         WHERE post_type = 'revision' 
         AND post_name NOT LIKE '%-autosave%'
         AND ID NOT IN (
             SELECT * FROM (
                 SELECT ID FROM {$wpdb->posts} 
                 WHERE post_type = 'revision' 
                 AND post_name NOT LIKE '%-autosave%' 
                 ORDER BY post_date DESC 
                 LIMIT 5
             ) as temp
         )"
    );
}

// Heartbeat API optimization (reduce server load)
function laundrystore_heartbeat_settings($settings) {
    if (is_page('dallas-airbnb-laundry-service')) {
        $settings['interval'] = 60; // Increase interval to 60 seconds
    }
    return $settings;
}
add_filter('heartbeat_settings', 'laundrystore_heartbeat_settings');

// Disable WordPress auto-embeds for landing page
function laundrystore_disable_auto_embeds() {
    if (is_page('dallas-airbnb-laundry-service')) {
        remove_filter('the_content', 'autoembed');
        wp_deregister_script('wp-embed');
    }
}
add_action('wp_footer', 'laundrystore_disable_auto_embeds');

// Optimize contact form 7 (if used)
function laundrystore_optimize_cf7() {
    if (is_page('dallas-airbnb-laundry-service')) {
        add_filter('wpcf7_load_js', '__return_false');
        add_filter('wpcf7_load_css', '__return_false');
    }
}
add_action('wp', 'laundrystore_optimize_cf7');

// Performance monitoring
function laundrystore_performance_monitor() {
    if (is_page('dallas-airbnb-laundry-service') && !is_admin()) {
        ?>
        <script>
        // Track Core Web Vitals
        if ('PerformanceObserver' in window) {
            // LCP tracking
            new PerformanceObserver((entryList) => {
                const entries = entryList.getEntries();
                const lastEntry = entries[entries.length - 1];
                gtag('event', 'LCP', {
                    'event_category': 'web_vitals',
                    'value': Math.round(lastEntry.startTime)
                });
            }).observe({entryTypes: ['largest-contentful-paint']});
            
            // FID tracking
            new PerformanceObserver((entryList) => {
                for (const entry of entryList.getEntries()) {
                    gtag('event', 'FID', {
                        'event_category': 'web_vitals',
                        'value': Math.round(entry.processingStart - entry.startTime)
                    });
                }
            }).observe({entryTypes: ['first-input']});
            
            // CLS tracking
            let clsValue = 0;
            new PerformanceObserver((entryList) => {
                for (const entry of entryList.getEntries()) {
                    if (!entry.hadRecentInput) {
                        clsValue += entry.value;
                    }
                }
                gtag('event', 'CLS', {
                    'event_category': 'web_vitals',
                    'value': Math.round(clsValue * 1000) / 1000
                });
            }).observe({entryTypes: ['layout-shift']});
        }
        </script>
        <?php
    }
}
add_action('wp_footer', 'laundrystore_performance_monitor');
?>