<?php
/**
 * Plugin Name: Sports Predictions
 * Description: Displays real-time sports predictions from API with auto-refresh
 * Version: 1.0
 * Author: Valued Stats
 */

if (!defined('ABSPATH')) exit;

define('SP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SP_API_URL', 'http://16.16.207.125:5005');

// Include required files
require_once SP_PLUGIN_DIR . 'includes/api.php';
require_once SP_PLUGIN_DIR . 'includes/helpers.php';
require_once SP_PLUGIN_DIR . 'includes/shortcodes.php';

// Enqueue styles and scripts
function sp_enqueue_assets() {
    wp_enqueue_style('sports-predictions', SP_PLUGIN_URL . 'assets/css/sports-predictions.css', array(), time());
    wp_enqueue_script('sports-predictions', SP_PLUGIN_URL . 'assets/js/sports-predictions.js', array('jquery'), time(), true);
    
    wp_localize_script('sports-predictions', 'sp_data', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('sports_predictions_nonce')
    ));
}
add_action('wp_enqueue_scripts', 'sp_enqueue_assets');

// Register AJAX handlers
function sp_register_ajax_handlers() {
    add_action('wp_ajax_sp_update_date', 'sp_handle_date_update');
    add_action('wp_ajax_nopriv_sp_update_date', 'sp_handle_date_update');
}
add_action('init', 'sp_register_ajax_handlers');

// AJAX handler for date updates
function sp_handle_date_update() {
    check_ajax_referer('sports_predictions_nonce', 'nonce');
    
    $date = isset($_POST['date']) ? sanitize_text_field($_POST['date']) : date('Y-m-d');
    $sport = isset($_POST['sport']) ? sanitize_text_field($_POST['sport']) : 'NBA';
    
    $predictions = sp_get_predictions($date, $sport);
    
    if ($predictions === false) {
        wp_send_json_error(array('message' => 'Failed to retrieve predictions'));
    } else {
        ob_start();
        sp_render_predictions($predictions, $sport);
        $html = ob_get_clean();
        
        wp_send_json_success(array('html' => $html));
    }
}