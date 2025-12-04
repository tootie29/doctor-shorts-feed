<?php
/**
 * API Handler and Cron Job
 *
 * @package Doctor_Shorts_Feed
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class DSF_API
 */
class DSF_API {
    
    /**
     * Initialize hooks
     */
    public function init_hooks() {
        add_action('wp', array($this, 'schedule_cron'));
        add_action('dsf_update_feed', array($this, 'update_feed'));
    }
    
    /**
     * Schedule cron event
     */
    public function schedule_cron() {
        if (!wp_next_scheduled('dsf_update_feed')) {
            wp_schedule_event(time(), 'daily', 'dsf_update_feed');
        }
    }
    
    /**
     * Update feed from API
     */
    public function update_feed() {
        $channel_id = get_option('dsf_channel_id');
        $rapidapi_key = get_option('dsf_rapidapi_key');
        
        // Validate required fields
        if (empty($channel_id) || empty($rapidapi_key)) {
            $this->send_error_email(__('Channel ID or RapidAPI Key is missing.', 'doctor-shorts-feed'));
            return;
        }
        
        // Build API URL - use the YouTube v2 RapidAPI endpoint for channel shorts
        // This endpoint already returns only Shorts for the given channel.
        $api_url = 'https://youtube-v2.p.rapidapi.com/channel/shorts';

        $args = array(
            'timeout' => 30,
            'headers' => array(
                'X-RapidAPI-Key' => $rapidapi_key,
                'X-RapidAPI-Host' => 'youtube-v2.p.rapidapi.com'
            )
        );

        // Build query parameters for shorts endpoint
        $query_params = array(
            'channel_id' => $channel_id,
        );

        // Add query parameters to URL
        $api_url = add_query_arg($query_params, $api_url);

        // Make API request (GET)
        $response = wp_remote_get($api_url, $args);

        // Check for errors
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            $this->send_error_email(sprintf(__('Failed to fetch data from RapidAPI: %s', 'doctor-shorts-feed'), $error_message));
            return;
        }

        // Get response code
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            $response_body = wp_remote_retrieve_body($response);
            $error_details = sprintf(
                __('API returned error code: %d. Response: %s', 'doctor-shorts-feed'),
                $response_code,
                substr($response_body, 0, 500)
            );
            $this->send_error_email($error_details);
            return;
        }

        // Get response body
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        // Validate response
        if (null === $data) {
            $this->send_error_email(__('API response is null or invalid JSON.', 'doctor-shorts-feed'));
            return;
        }

        // Ensure we have videos
        $all_videos = array();
        if (isset($data['videos']) && is_array($data['videos'])) {
            $all_videos = $data['videos'];
        }

        if (count($all_videos) < 1) {
            $this->send_error_email(__('API response contains no videos or videos count is less than 1.', 'doctor-shorts-feed'));
            return;
        }
        
        // Filter videos to ensure they match the configured channel ID.
        // Some RapidAPI endpoints may return videos from other channels
        // depending on the query, so we enforce the channel_id here.
        $channel_filtered_videos = array();
        foreach ($all_videos as $video) {
            if (isset($video['channel_id']) && $video['channel_id'] === $channel_id) {
                $channel_filtered_videos[] = $video;
            }
        }

        // Use channel-filtered list if we found any matches; otherwise fallback
        if (count($channel_filtered_videos) > 0) {
            $all_videos = $channel_filtered_videos;
        }
        
        // Filter for shorts only (videos with duration less than 60 seconds)
        // Also include videos without length data (in case API doesn't provide it)
        $shorts = array();
        $videos_without_length = 0;
        $videos_too_long = 0;
        
        foreach ($all_videos as $video) {
            if (isset($video['video_length']) && !empty($video['video_length'])) {
                // Parse video length (format: "M:SS" or "H:MM:SS")
                $length_parts = explode(':', $video['video_length']);
                $total_seconds = 0;
                
                if (count($length_parts) == 2) {
                    // Format: M:SS
                    $total_seconds = (int)$length_parts[0] * 60 + (int)$length_parts[1];
                } elseif (count($length_parts) == 3) {
                    // Format: H:MM:SS
                    $total_seconds = (int)$length_parts[0] * 3600 + (int)$length_parts[1] * 60 + (int)$length_parts[2];
                }
                
                // YouTube Shorts are typically 60 seconds or less
                if ($total_seconds > 0 && $total_seconds <= 60) {
                    $shorts[] = $video;
                } else {
                    $videos_too_long++;
                }
            } else {
                // Include videos without length data (they might be shorts)
                // This handles cases where API doesn't provide video_length
                $shorts[] = $video;
                $videos_without_length++;
            }
        }
        
        // If no videos at all after filtering, use all videos (fallback)
        if (count($shorts) < 1) {
            $shorts = $all_videos;
        }
        
        // Limit to most recent 50 shorts for performance
        $shorts = array_slice($shorts, 0, 50);
        
        // Build final data structure with debug info
        $final_data = array(
            'videos' => $shorts,
            'total_fetched' => count($all_videos),
            'total_shorts' => count($shorts),
            'debug_info' => array(
                'all_videos_count' => count($all_videos),
                'shorts_after_filter' => count($shorts),
                'videos_without_length' => $videos_without_length,
                'videos_too_long' => $videos_too_long,
                'filter_applied' => count($shorts) < count($all_videos) ? 'yes' : 'no'
            )
        );
        
        // Update feed JSON field
        update_option('dsf_feed_json', json_encode($final_data));
    }
    
    /**
     * Send error notification email
     *
     * @param string $message Error message
     */
    private function send_error_email($message) {
        $admin_email = get_option('admin_email');
        $site_name = get_bloginfo('name');
        $subject = sprintf(__('[%s] Doctor Shorts Feed Update Failed', 'doctor-shorts-feed'), $site_name);
        
        $email_body = sprintf(
            __("The scheduled update for Doctor Shorts Feed has failed.\n\nError: %s\n\nTime: %s", 'doctor-shorts-feed'),
            $message,
            current_time('mysql')
        );
        
        wp_mail($admin_email, $subject, $email_body);
    }
}

