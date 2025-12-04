<?php
/**
 * Plugin Name: Doctor Shorts Feed
 * Plugin URI: https://example.com/doctor-shorts-feed
 * Description: Fetches YouTube Shorts from a specified channel using RapidAPI and updates a feed JSON field every 24 hours via wp-cron.
 * Version: 1.0.0
 * Author: Richard Medina
 * License: GPL v2 or later
 * Text Domain: doctor-shorts-feed
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('DSF_VERSION', '1.0.0');
define('DSF_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DSF_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Load plugin files
 */
require_once DSF_PLUGIN_DIR . 'includes/class-dsf-activator.php';
require_once DSF_PLUGIN_DIR . 'includes/class-dsf-api.php';
require_once DSF_PLUGIN_DIR . 'includes/class-dsf-admin.php';
require_once DSF_PLUGIN_DIR . 'includes/class-dsf-frontend.php';
require_once DSF_PLUGIN_DIR . 'includes/class-dsf-blocks.php';

/**
 * Main plugin class
 */
class Doctor_Shorts_Feed {
    
    /**
     * Instance of this class
     *
     * @var Doctor_Shorts_Feed
     */
    private static $instance = null;
    
    /**
     * API handler instance
     *
     * @var DSF_API
     */
    private $api_handler;
    
    /**
     * Admin instance
     *
     * @var DSF_Admin
     */
    private $admin;
    
    /**
     * Frontend instance
     *
     * @var DSF_Frontend
     */
    private $frontend;
    
    /**
     * Blocks instance
     *
     * @var DSF_Blocks
     */
    private $blocks;
    
    /**
     * Get instance of this class
     *
     * @return Doctor_Shorts_Feed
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
        $this->init();
    }
    
    /**
     * Initialize plugin
     */
    private function init() {
        // Initialize API handler
        $this->api_handler = new DSF_API();
        $this->api_handler->init_hooks();
        
        // Initialize admin
        $this->admin = new DSF_Admin($this->api_handler);
        
        // Initialize frontend
        $this->frontend = new DSF_Frontend();
        $this->frontend->init_hooks();
        
        // Initialize blocks (only if ACF is active)
        if (class_exists('ACF')) {
            $this->blocks = new DSF_Blocks();
            $this->blocks->init_hooks();
        }
        
        // Register activation/deactivation hooks
        register_activation_hook(__FILE__, array('DSF_Activator', 'activate'));
        register_deactivation_hook(__FILE__, array('DSF_Activator', 'deactivate'));
    }
}

// Initialize the plugin
Doctor_Shorts_Feed::get_instance();
