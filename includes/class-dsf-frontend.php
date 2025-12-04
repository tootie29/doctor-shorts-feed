<?php
/**
 * Frontend Rendering
 *
 * @package Doctor_Shorts_Feed
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class DSF_Frontend
 */
class DSF_Frontend {
    
    /**
     * Initialize hooks
     */
    public function init_hooks() {
        add_shortcode('doctor_shorts_feed', array($this, 'render_shorts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_styles'));
    }
    
    /**
     * Render YouTube Shorts
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function render_shorts($atts) {
        $feed_json = get_option('dsf_feed_json');
        
        if (empty($feed_json)) {
            return '<p class="dsf-no-shorts">' . __('No YouTube Shorts available.', 'doctor-shorts-feed') . '</p>';
        }
        
        $data = json_decode($feed_json, true);
        
        // Support both old format (items) and new format (videos)
        $videos = array();
        if (isset($data['videos']) && is_array($data['videos'])) {
            $videos = $data['videos'];
        } elseif (isset($data['items']) && is_array($data['items'])) {
            $videos = $data['items'];
        }
        
        if (empty($videos) || count($videos) < 1) {
            return '<p class="dsf-no-shorts">' . __('No YouTube Shorts available.', 'doctor-shorts-feed') . '</p>';
        }
        
        $output = '<div class="dsf-shorts-container">';
        
        foreach ($videos as $video) {
            // Handle new API format (videos array with video_id)
            if (isset($video['video_id'])) {
                $video_id = esc_attr($video['video_id']);
                $title = isset($video['title']) ? esc_html($video['title']) : '';
                $published_at = isset($video['published_time']) ? esc_html($video['published_time']) : '';
                
                // Get thumbnail from thumbnails array (use the largest available)
                $thumbnail = '';
                if (isset($video['thumbnails']) && is_array($video['thumbnails']) && count($video['thumbnails']) > 0) {
                    // Get the last thumbnail (usually the largest)
                    $last_thumb = end($video['thumbnails']);
                    $thumbnail = isset($last_thumb['url']) ? esc_url($last_thumb['url']) : '';
                }
            }
            // Handle old API format (items array with id.videoId)
            elseif (isset($video['id']['videoId'])) {
                $video_id = esc_attr($video['id']['videoId']);
                $title = isset($video['snippet']['title']) ? esc_html($video['snippet']['title']) : '';
                $thumbnail = isset($video['snippet']['thumbnails']['high']['url']) ? esc_url($video['snippet']['thumbnails']['high']['url']) : '';
                $published_at = isset($video['snippet']['publishedAt']) ? esc_html($video['snippet']['publishedAt']) : '';
            } else {
                continue;
            }
            
            $output .= '<div class="dsf-short-item">';
            
            // Embed YouTube video directly
            $embed_url = 'https://www.youtube.com/embed/' . $video_id . '?rel=0&modestbranding=1';
            $output .= '<div class="dsf-short-video-wrapper">';
            $output .= '<iframe src="' . esc_url($embed_url) . '" ';
            $output .= 'frameborder="0" ';
            $output .= 'allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" ';
            $output .= 'allowfullscreen ';
            $output .= 'loading="lazy" ';
            $output .= 'class="dsf-short-embed"></iframe>';
            $output .= '</div>';
            
            if ($title) {
                $output .= '<h3 class="dsf-short-title">' . $title . '</h3>';
            }
            
            if ($published_at) {
                // Handle different date formats
                // New format: "2 years ago", "1 month ago", etc.
                // Old format: ISO 8601 date string
                $date_display = $published_at;
                if (strpos($published_at, 'ago') === false && strtotime($published_at) !== false) {
                    $date_display = date_i18n(get_option('date_format'), strtotime($published_at));
                }
                $output .= '<span class="dsf-short-date">' . esc_html($date_display) . '</span>';
            }
            
            $output .= '</div>';
        }
        
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Enqueue styles and scripts
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            'dsf-styles',
            DSF_PLUGIN_URL . 'assets/css/style.css',
            array(),
            DSF_VERSION
        );

        // Enqueue Slick slider for mobile-only carousel behavior
        // (JS will initialize/destroy based on viewport width).
        wp_enqueue_style(
            'dsf-slick',
            'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css',
            array(),
            '1.8.1'
        );

        wp_enqueue_style(
            'dsf-slick-theme',
            'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css',
            array('dsf-slick'),
            '1.8.1'
        );

        wp_enqueue_script(
            'dsf-slick',
            'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js',
            array('jquery'),
            '1.8.1',
            true
        );

        // Enqueue JavaScript for video interactions and mobile slider init
        $script_path = DSF_PLUGIN_DIR . 'assets/js/script.js';
        if (file_exists($script_path)) {
            wp_enqueue_script(
                'dsf-scripts',
                DSF_PLUGIN_URL . 'assets/js/script.js',
                array('jquery', 'dsf-slick'),
                DSF_VERSION,
                true
            );
        }
    }
}

