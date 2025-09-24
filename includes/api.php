<?php

/**
 * API handling functions for Sports Predictions
 */

if (!defined('ABSPATH')) exit;

/**
 * Get predictions from API
 * 
 * @param string $date Date in Y-m-d format
 * @param string $sport Sport code (NBA, NFL, etc.)
 * @return array|false Predictions data or false on error
 */
function sp_get_predictions($date, $sport = 'NBA')
{
    // Create transient key based on date and sport
    $transient_key = 'sp_predictions_' . strtolower($sport) . '_' . $date;

    // Check if we have cached data
    $predictions = get_transient($transient_key);
    if ($predictions !== false) {
        return $predictions;
    }
    $API_URL = SP_API_URL . '/' . strtolower($sport).'_predictions';
    $response = wp_remote_post(API_URL, array(
        'body' => json_encode(array('date' => $date, 'prompt' => '1')),
        'headers' => array('Content-Type' => 'application/json'),
        'timeout' => 15
    ));

    // Check for errors
    if (is_wp_error($response)) {
        error_log('Sports Predictions API Error: ' . $response->get_error_message());
        // For auto-refresh, return cached data even if expired rather than showing an error
        $expired_data = get_transient('sp_expired_' . $transient_key);
        if ($expired_data !== false) {
            return $expired_data;
        }
        return false;
    }

    $response_code = wp_remote_retrieve_response_code($response);
    if ($response_code !== 200) {
        error_log('Sports Predictions API Error: Status code ' . $response_code);
        // For auto-refresh, return cached data even if expired rather than showing an error
        $expired_data = get_transient('sp_expired_' . $transient_key);
        if ($expired_data !== false) {
            return $expired_data;
        }
        return false;
    }

    // Decode JSON
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log('Sports Predictions API Error: Invalid JSON response');
        $expired_data = get_transient('sp_expired_' . $transient_key);
        if ($expired_data !== false) {
            return $expired_data;
        }
        return false;
    }

    // Cache the data for 5 minutes (to support auto-refresh)
    set_transient($transient_key, $data, 300);

    // Also store in an "expired" cache that lasts much longer as a fallback
    set_transient('sp_expired_' . $transient_key, $data, DAY_IN_SECONDS);

    return $data;
}

/**
 * Check if user has access to the predictions
 * 
 * @param string $sport Sport code to check access for
 * @return bool True if user has access, false otherwise
 */
function sp_user_has_access($sport = 'NBA')
{
    // If not logged in, no access
    if (!is_user_logged_in()) {
        return false;
    }

    $user_id = get_current_user_id();
    $membership_level = function_exists('pmpro_getMembershipLevelForUser') ?
        pmpro_getMembershipLevelForUser($user_id) : false;

    // If no membership, no access
    if (!$membership_level) {
        return false;
    }

    // VIP and IMPERIAL members have access to all sports
    if (defined('VIP_LEVEL') && defined('IMPERIAL_LEVEL')) {
        if (in_array($membership_level->id, array_merge(VIP_LEVEL, IMPERIAL_LEVEL))) {
            return true;
        }
    }

    // Check if BASE level members have access to this specific sport
    if (defined('BASE_LEVEL')) {
        if (in_array($membership_level->id, BASE_LEVEL)) {
            $user_sport = get_user_meta($user_id, 'my_modal_picks', true);
            return strtoupper($user_sport) === strtoupper($sport);
        }
    }

    // Default to admin check
    return current_user_can('administrator');
}
