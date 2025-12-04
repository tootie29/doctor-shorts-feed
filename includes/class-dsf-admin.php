<?php
/**
 * Admin Settings Page
 *
 * @package Doctor_Shorts_Feed
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class DSF_Admin
 */
class DSF_Admin {
    
    /**
     * Instance of API handler
     *
     * @var DSF_API
     */
    private $api_handler;
    
    /**
     * Constructor
     *
     * @param DSF_API $api_handler API handler instance
     */
    public function __construct($api_handler) {
        $this->api_handler = $api_handler;
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
    }
    
    /**
     * Register plugin settings
     */
    public function register_settings() {
        register_setting('dsf_options_group', 'dsf_channel_id', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));
        
        register_setting('dsf_options_group', 'dsf_rapidapi_key', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));
        
        register_setting('dsf_options_group', 'dsf_feed_json', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_json'),
            'default' => ''
        ));
        
        register_setting('dsf_options_group', 'dsf_continuation_token', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));
    }
    
    /**
     * Sanitize JSON field
     *
     * @param string $value JSON string
     * @return string Sanitized JSON string
     */
    public function sanitize_json($value) {
        // Decode and re-encode to validate JSON
        $decoded = json_decode($value);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $value;
        }
        return '';
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            __('Doctor Shorts Feed Settings', 'doctor-shorts-feed'),
            __('Doctor Shorts Feed', 'doctor-shorts-feed'),
            'manage_options',
            'doctor-shorts-feed',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Handle manual update trigger
        if (isset($_POST['dsf_manual_update']) && check_admin_referer('dsf_manual_update')) {
            $this->api_handler->update_feed();
            echo '<div class="notice notice-success"><p>' . __('Feed updated successfully!', 'doctor-shorts-feed') . '</p></div>';
        }
        
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('dsf_options_group');
                do_settings_sections('dsf_options_group');
                ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="dsf_channel_id"><?php _e('Channel ID', 'doctor-shorts-feed'); ?></label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="dsf_channel_id" 
                                   name="dsf_channel_id" 
                                   value="<?php echo esc_attr(get_option('dsf_channel_id', '')); ?>" 
                                   class="regular-text" />
                            <p class="description"><?php _e('Enter the YouTube Channel ID (e.g., UC_aiEl2DpPTMFspj6m8EoLA)', 'doctor-shorts-feed'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="dsf_rapidapi_key"><?php _e('RapidAPI Key', 'doctor-shorts-feed'); ?></label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="dsf_rapidapi_key" 
                                   name="dsf_rapidapi_key" 
                                   value="<?php echo esc_attr(get_option('dsf_rapidapi_key', '')); ?>" 
                                   class="regular-text" />
                            <p class="description"><?php _e('Enter your RapidAPI key', 'doctor-shorts-feed'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="dsf_feed_json"><?php _e('Feed JSON', 'doctor-shorts-feed'); ?></label>
                        </th>
                        <td>
                            <textarea id="dsf_feed_json" 
                                      name="dsf_feed_json" 
                                      rows="15" 
                                      cols="80" 
                                      class="large-text code"><?php echo esc_textarea(get_option('dsf_feed_json', '')); ?></textarea>
                            <p class="description"><?php _e('This field is automatically updated by the cron job. You can also paste JSON here manually.', 'doctor-shorts-feed'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="dsf_continuation_token"><?php _e('Continuation Token', 'doctor-shorts-feed'); ?></label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="dsf_continuation_token" 
                                   name="dsf_continuation_token" 
                                   value="<?php echo esc_attr(get_option('dsf_continuation_token', '')); ?>" 
                                   class="large-text code" />
                            <p class="description"><?php _e('Optional: Enter a continuation token to start fetching from a specific page. Leave empty to start from the beginning. The token is automatically updated after each fetch.', 'doctor-shorts-feed'); ?></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
            
            <hr>
            
            <h2><?php _e('Manual Update', 'doctor-shorts-feed'); ?></h2>
            <p><?php _e('Click the button below to manually trigger a feed update.', 'doctor-shorts-feed'); ?></p>
            <form method="post">
                <?php wp_nonce_field('dsf_manual_update'); ?>
                <input type="hidden" name="dsf_manual_update" value="1" />
                <?php submit_button(__('Update Feed Now', 'doctor-shorts-feed'), 'secondary'); ?>
            </form>
            
            <hr>
            
            <h2><?php _e('Cron Status', 'doctor-shorts-feed'); ?></h2>
            <?php
            $next_run = wp_next_scheduled('dsf_update_feed');
            if ($next_run) {
                $next_run_date = date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $next_run);
                echo '<p>' . sprintf(__('Next scheduled update: %s', 'doctor-shorts-feed'), '<strong>' . esc_html($next_run_date) . '</strong>') . '</p>';
            } else {
                echo '<p>' . __('No scheduled update found.', 'doctor-shorts-feed') . '</p>';
            }
            ?>
        </div>
        <?php
    }
}

