<?php
/**
 * Plugin Activation and Deactivation Handler
 *
 * @package Doctor_Shorts_Feed
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class DSF_Activator
 */
class DSF_Activator {
    
    /**
     * Plugin activation
     */
    public static function activate() {
        // Schedule the cron event
        if (!wp_next_scheduled('dsf_update_feed')) {
            wp_schedule_event(time(), 'daily', 'dsf_update_feed');
        }
    }
    
    /**
     * Plugin deactivation
     */
    public static function deactivate() {
        // Clear scheduled cron event
        $timestamp = wp_next_scheduled('dsf_update_feed');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'dsf_update_feed');
        }
    }
}

