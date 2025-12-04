<?php
/**
 * Gutenberg Blocks Registration
 *
 * @package Doctor_Shorts_Feed
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class DSF_Blocks
 */
class DSF_Blocks {
    
    /**
     * Initialize hooks
     */
    public function init_hooks() {
        add_action('acf/init', array($this, 'register_blocks'));
        add_action('acf/init', array($this, 'load_fields'));
    }
    
    /**
     * Register ACF blocks
     */
    public function register_blocks() {
        // Check if function exists
        if (function_exists('acf_register_block_type')) {
            acf_register_block_type(array(
                'name'              => 'doctor-shorts-feed',
                'title'             => __('Doctor Shorts Feed', 'doctor-shorts-feed'),
                'description'       => __('Display YouTube Shorts feed with customizable title and background color', 'doctor-shorts-feed'),
                'render_template'   => DSF_PLUGIN_DIR . 'gutenberg-blocks/doctor-shorts-feed/template.php',
                'category'          => 'sge_blocks',
                'icon'              => 'video-alt3',
                'keywords'          => array('youtube', 'shorts', 'video', 'feed', 'doctor'),
                'mode'              => 'edit',
                'supports'          => array(
                    'align' => false,
                    'anchor' => true,
                ),
                'enqueue_style'     => DSF_PLUGIN_URL . 'gutenberg-blocks/doctor-shorts-feed/stylesheet.css',
            ));
        }
    }
    
    /**
     * Load ACF fields
     */
    public function load_fields() {
        $fields_path = DSF_PLUGIN_DIR . 'gutenberg-blocks/doctor-shorts-feed/fields.php';
        
        if (file_exists($fields_path)) {
            require_once $fields_path;
        }
    }
}

