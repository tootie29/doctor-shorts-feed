<?php
/**
 * Block Template: Doctor Shorts Feed
 *
 * @package Doctor_Shorts_Feed
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get block fields
$block_title = get_field('title');
$block_title = !empty($block_title) ? $block_title : __('YouTube', 'doctor-shorts-feed');
$background_color = get_field('background_color');

// Get feed data
$feed_json = get_option('dsf_feed_json');

// Build inline styles for background color
$section_style = '';
if (!empty($background_color)) {
    $section_style = ' style="background-color: ' . esc_attr($background_color) . ';"';
}

// Start output
?>
<section class="dsf-block-shorts-feed"<?php echo $section_style; ?>>
    <div class="section-inner">
        <div class="dsf-block-title">
            <h2><?php echo esc_html($block_title); ?></h2>
        </div>
        
        <div class="dsf-shorts-container">
            <?php
            if (empty($feed_json)) {
                echo '<p class="dsf-no-shorts">' . __('No YouTube Shorts available.', 'doctor-shorts-feed') . '</p>';
            } else {
                $data = json_decode($feed_json, true);
                
                // Support both old format (items) and new format (videos)
                $videos = array();
                if (isset($data['videos']) && is_array($data['videos'])) {
                    $videos = $data['videos'];
                } elseif (isset($data['items']) && is_array($data['items'])) {
                    $videos = $data['items'];
                }
                
                if (empty($videos) || count($videos) < 1) {
                    echo '<p class="dsf-no-shorts">' . __('No YouTube Shorts available.', 'doctor-shorts-feed') . '</p>';
                } else {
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
                        ?>
                        <div class="dsf-short-item">
                            <?php
                            // Embed YouTube video directly
                            $embed_url = 'https://www.youtube.com/embed/' . $video_id . '?rel=0&modestbranding=1';
                            ?>
                            <div class="dsf-short-video-wrapper">
                                <iframe src="<?php echo esc_url($embed_url); ?>" 
                                        frameborder="0" 
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                        allowfullscreen 
                                        loading="lazy" 
                                        class="dsf-short-embed"></iframe>
                            </div>
                            
                            <?php if ($title): ?>
                                <h3 class="dsf-short-title"><?php echo $title; ?></h3>
                            <?php endif; ?>
                            
                            <?php if ($published_at): ?>
                                <?php
                                // Handle different date formats
                                // New format: "2 years ago", "1 month ago", etc.
                                // Old format: ISO 8601 date string
                                $date_display = $published_at;
                                if (strpos($published_at, 'ago') === false && strtotime($published_at) !== false) {
                                    $date_display = date_i18n(get_option('date_format'), strtotime($published_at));
                                }
                                ?>
                                <span class="dsf-short-date"><?php echo esc_html($date_display); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php
                    }
                }
            }
            ?>
        </div>
    </div>
</section>

