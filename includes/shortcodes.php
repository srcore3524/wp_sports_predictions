<?php

/**
 * Shortcode functions for Sports Predictions
 */

if (!defined('ABSPATH')) exit;

/**
 * Register shortcodes
 */
function sp_register_shortcodes()
{
    add_shortcode('sports_predictions', 'sp_predictions_shortcode');
}
add_action('init', 'sp_register_shortcodes');

/**
 * Shortcode function for sports predictions
 * 
 * @param array $atts Shortcode attributes
 * @return string Shortcode output HTML
 */
function sp_predictions_shortcode($atts)
{
    $atts = shortcode_atts(array(
        'sport' => 'NBA',
        'date' => date('Y-m-d'),
        'show_date_picker' => 'yes',
        'show_ml' => 'yes',
        'show_spread' => 'yes',
        'show_ou' => 'yes',
        'show_props' => 'yes',
        'auto_refresh' => 'yes',
        'refresh_interval' => '300'
    ), $atts, 'sports_predictions');

    $sport = sanitize_text_field($atts['sport']);
    $date = sanitize_text_field($atts['date']);
    $show_date_picker = $atts['show_date_picker'] === 'yes';
    $auto_refresh = $atts['auto_refresh'] === 'yes';
    $refresh_interval = intval($atts['refresh_interval']);

    // Check user access
    if (!sp_user_has_access($sport)) {
        return sp_get_restricted_access_message($sport);
    }

    // Get predictions data
    $predictions = sp_get_predictions($date, $sport);

    if ($predictions === false) {
        $message = '<div class="sp-coming-date">';
        $message .= '<h3>' . esc_html($sport) . ' predictions coming soon!</h3>';
        $message .= '<p>We\'re currently preparing the latest ' . esc_html($sport) . ' predictions for you.</p>';
        $message .= '<p>Please check back in a few moments or try refreshing the page.</p>';
        $message .= '<p>Our analysts are working hard to provide you with the most accurate game insights!</p>';
        $message .= '</div>';

        return $message;
    }

    ob_start();

    // Generate a unique container ID
    $container_id = 'sp-container-' . uniqid();

    echo '<div id="' . esc_attr($container_id) . '" class="sports-predictions-container" 
        data-sport="' . esc_attr($sport) . '" 
        data-auto-refresh="' . ($auto_refresh ? 'true' : 'false') . '" 
        data-refresh-interval="' . esc_attr($refresh_interval) . '">';

    // Date picker
    if ($show_date_picker) {
        echo '<div class="sp-date-picker">';
        echo '<form class="sp-date-form">';
        echo '<label for="sp-date-input-' . esc_attr($container_id) . '">' . esc_html($sport) . ' Predictions Date:</label>';
        echo '<input type="date" id="sp-date-input-' . esc_attr($container_id) . '" name="sp-date" value="' . esc_attr($date) . '">';
        echo '<button type="submit" class="sp-date-submit" >Update</button>';

        if ($auto_refresh) {
            echo '<div class="sp-auto-refresh-indicator">Auto-updating every ' . esc_html($refresh_interval) . ' seconds</div>';
        }

        echo '</form>';
        echo '</div>';
    }

    // Predictions content
    echo '<div class="sp-predictions-content">';
    sp_render_predictions($predictions, $sport);
    echo '</div>';

    echo '</div>';

    return ob_get_clean();
}

/**
 * Get restricted access message
 * 
 * @param string $sport Sport code
 * @return string HTML message
 */
function sp_get_restricted_access_message($sport)
{
    if (!is_user_logged_in()) {
        $login_url = wp_login_url(get_permalink());
        return '<div class="sp-restricted-access">
            <p>Please <a href="' . esc_url($login_url) . '">log in</a> to view ' . esc_html($sport) . ' predictions.</p>
        </div>';
    }

    return '<div class="sp-restricted-access">
        <p>Your current membership does not include access to ' . esc_html($sport) . ' predictions.</p>
        <p>Please <a href="' . esc_url(site_url('/pricing')) . '">upgrade your membership</a> to access this content.</p>
    </div>';
}
