<?php
/**
 * Helper functions for Sports Predictions
 */

if (!defined('ABSPATH')) exit;

/**
 * Get team info by abbreviation
 * 
 * @param string $abbreviation Team abbreviation
 * @param string $sport Sport code
 * @return array Team info with logo URL
 */
function sp_get_team_info($abbreviation, $sport = 'NBA') {
    // Default team info
    $team_info = array(
        'abbr' => $abbreviation,
        'name' => $abbreviation,
        'logo_url' => ''
    );
    
    // Get teams from taxonomy
    $teams = get_terms(array(
        'taxonomy' => 'teams',
        'hide_empty' => false,
    ));
    
    if (is_wp_error($teams) || empty($teams)) {
        return $team_info;
    }
    
    // Search for matching team
    foreach ($teams as $team) {
        // Check if team name contains abbreviation
        if (strpos(strtolower($team->name), strtolower($abbreviation)) !== false) {
            $logo_id = get_term_meta($team->term_id, 'team_logo', true);
            if ($logo_id) {
                $team_info['name'] = $team->name;
                $team_info['logo_url'] = wp_get_attachment_url($logo_id);
                return $team_info;
            }
        }
        
        // Check full name meta
        $full_name = get_term_meta($team->term_id, 'team_full_name', true);
        if (!empty($full_name) && strpos(strtolower($full_name), strtolower($abbreviation)) !== false) {
            $logo_id = get_term_meta($team->term_id, 'team_logo', true);
            if ($logo_id) {
                $team_info['name'] = $team->name;
                $team_info['logo_url'] = wp_get_attachment_url($logo_id);
                return $team_info;
            }
        }
    }
    
    return $team_info;
}

/**
 * Format confidence level as percentage
 * 
 * @param int $confidence Confidence level (typically 1-5)
 * @return string Formatted percentage
 */
function sp_format_confidence($confidence) {
    // Map confidence levels to percentages
    $confidence_map = array(
        1 => '60%',
        2 => '65%',
        3 => '75%',
        4 => '80%',
        5 => '85%'
    );
    
    return isset($confidence_map[$confidence]) ? $confidence_map[$confidence] : $confidence . '%';
}

/**
 * Render predictions based on data and sport
 * 
 * @param array $predictions Predictions data from API
 * @param string $sport Sport code
 */
function sp_render_predictions($predictions, $sport = 'NBA') {
    if (empty($predictions) || empty($predictions['games'])) {
        echo '<p class="sp-no-data">No predictions available for this date.</p>';
        return;
    }
    
    // Render each prediction type
    sp_render_ml_predictions($predictions, $sport);
    sp_render_spread_predictions($predictions, $sport);
    sp_render_ou_predictions($predictions, $sport);
    sp_render_player_props($predictions, $sport);
}

/**
 * Render ML (moneyline) predictions
 */
function sp_render_ml_predictions($predictions, $sport) {
    if (empty($predictions['games'])) return;
    
    echo '<div class="sp-prediction-section">';
    echo '<h3 class="sp-section-title">' . esc_html($sport) . ' ' . esc_html($predictions['date']) . '</h3>';
    
    echo '<table class="sp-prediction-table">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Matchup</th>';
    echo '<th>ML Prediction</th>';
    echo '<th>Confidence</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    foreach ($predictions['games'] as $game) {
        $team1_abbr = $game['teams']['team1']['name'];
        $team2_abbr = $game['teams']['team2']['name'];
        $team1_info = sp_get_team_info($team1_abbr, $sport);
        $team2_info = sp_get_team_info($team2_abbr, $sport);
        $winner = $game['teams']['winning_team'];
        $confidence = $game['teams']['confidence'];
        
        echo '<tr>';
        // Matchup column
        echo '<td class="sp-matchup-cell">';
        if (!empty($team1_info['logo_url'])) {
            echo '<img src="' . esc_url($team1_info['logo_url']) . '" alt="' . esc_attr($team1_abbr) . '" class="sp-team-logo">';
        }
        echo '<span class="sp-team-abbr">' . esc_html($team1_abbr) . '</span>';
        echo ' @ ';
        echo '<span class="sp-team-abbr">' . esc_html($team2_abbr) . '</span>';
        if (!empty($team2_info['logo_url'])) {
            echo '<img src="' . esc_url($team2_info['logo_url']) . '" alt="' . esc_attr($team2_abbr) . '" class="sp-team-logo">';
        }
        echo '</td>';
        
        // ML Prediction column
        echo '<td>' . esc_html($winner) . '</td>';
        
        // Confidence column
        echo '<td>' . sp_format_confidence($confidence) . '</td>';
        
        echo '</tr>';
    }
    
    echo '</tbody>';
    echo '</table>';
    echo '</div>';
}

/**
 * Render spread predictions
 */
function sp_render_spread_predictions($predictions, $sport) {
    if (empty($predictions['games'])) return;
    
    echo '<div class="sp-prediction-section">';
    echo '<h3 class="sp-section-title">Spread Prediction</h3>';
    
    echo '<table class="sp-prediction-table">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Matchup</th>';
    echo '<th>Spread Prediction</th>';
    echo '<th>Confidence</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    foreach ($predictions['games'] as $game) {
        $team1_abbr = $game['teams']['team1']['name'];
        $team2_abbr = $game['teams']['team2']['name'];
        $team1_info = sp_get_team_info($team1_abbr, $sport);
        $team2_info = sp_get_team_info($team2_abbr, $sport);
        $winner = $game['teams']['winning_team'];
        $confidence = $game['teams']['confidence'];
        
        // Calculate point differential
        $score_diff = abs($game['teams']['team1']['score'] - $game['teams']['team2']['score']);
        $spread_team = $winner;
        $spread_value = '-' . $score_diff;
        
        echo '<tr>';
        // Matchup column
        echo '<td class="sp-matchup-cell">';
        if (!empty($team1_info['logo_url'])) {
            echo '<img src="' . esc_url($team1_info['logo_url']) . '" alt="' . esc_attr($team1_abbr) . '" class="sp-team-logo">';
        }
        echo '<span class="sp-team-abbr">' . esc_html($team1_abbr) . '</span>';
        echo ' @ ';
        echo '<span class="sp-team-abbr">' . esc_html($team2_abbr) . '</span>';
        if (!empty($team2_info['logo_url'])) {
            echo '<img src="' . esc_url($team2_info['logo_url']) . '" alt="' . esc_attr($team2_abbr) . '" class="sp-team-logo">';
        }
        echo '</td>';
        
        // Spread Prediction column
        echo '<td>' . esc_html($spread_team) . ' ' . esc_html($spread_value) . '</td>';
        
        // Confidence column
        echo '<td>' . sp_format_confidence($confidence) . '</td>';
        
        echo '</tr>';
    }
    
    echo '</tbody>';
    echo '</table>';
    echo '</div>';
}

/**
 * Render over/under predictions
 */
function sp_render_ou_predictions($predictions, $sport) {
    if (empty($predictions['games'])) return;
    
    echo '<div class="sp-prediction-section">';
    echo '<h3 class="sp-section-title">O/U Prediction</h3>';
    
    echo '<table class="sp-prediction-table">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Matchup</th>';
    echo '<th>O/U Prediction</th>';
    echo '<th>Confidence</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    foreach ($predictions['games'] as $game) {
        $team1_abbr = $game['teams']['team1']['name'];
        $team2_abbr = $game['teams']['team2']['name'];
        $team1_info = sp_get_team_info($team1_abbr, $sport);
        $team2_info = sp_get_team_info($team2_abbr, $sport);
        $confidence = $game['teams']['confidence'];
        
        // Calculate total
        $total = $game['teams']['team1']['score'] + $game['teams']['team2']['score'];
        
        echo '<tr>';
        // Matchup column
        echo '<td class="sp-matchup-cell">';
        if (!empty($team1_info['logo_url'])) {
            echo '<img src="' . esc_url($team1_info['logo_url']) . '" alt="' . esc_attr($team1_abbr) . '" class="sp-team-logo">';
        }
        echo '<span class="sp-team-abbr">' . esc_html($team1_abbr) . '</span>';
        echo ' @ ';
        echo '<span class="sp-team-abbr">' . esc_html($team2_abbr) . '</span>';
        if (!empty($team2_info['logo_url'])) {
            echo '<img src="' . esc_url($team2_info['logo_url']) . '" alt="' . esc_attr($team2_abbr) . '" class="sp-team-logo">';
        }
        echo '</td>';
        
        // O/U Prediction column
        echo '<td>O ' . esc_html($total) . '</td>';
        
        // Confidence column
        echo '<td>' . sp_format_confidence($confidence) . '</td>';
        
        echo '</tr>';
    }
    
    echo '</tbody>';
    echo '</table>';
    echo '</div>';
}

/**
 * Render player props
 */
function sp_render_player_props($predictions, $sport) {
    if (empty($predictions['games'])) return;
    
    $all_players = array();
    
    // Collect all players across games
    foreach ($predictions['games'] as $game) {
        if (!empty($game['players'])) {
            foreach ($game['players'] as $player) {
                $team_abbr = $player['team'];
                $team_info = sp_get_team_info($team_abbr, $sport);
                
                $all_players[] = array(
                    'name' => $player['player_name'],
                    'team' => $team_abbr,
                    'team_info' => $team_info,
                    'stats' => $player['stats']
                );
            }
        }
    }
    
    if (empty($all_players)) return;
    
    echo '<div class="sp-prediction-section">';
    echo '<h3 class="sp-section-title">Player Props</h3>';
    
    echo '<table class="sp-prediction-table">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Player</th>';
    echo '<th>Prediction</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    foreach ($all_players as $player) {
        echo '<tr>';
        
        // Player column
        echo '<td class="sp-player-cell">';
        if (!empty($player['team_info']['logo_url'])) {
            echo '<img src="' . esc_url($player['team_info']['logo_url']) . '" alt="' . esc_attr($player['team']) . '" class="sp-team-logo">';
        }
        echo '<span class="sp-player-name">' . esc_html($player['name']) . '</span>';
        echo '</td>';
        
        // Prediction column - show main stat
        $points = isset($player['stats']['points']) ? $player['stats']['points'] : 0;
        echo '<td>' . esc_html($points) . ' PTS</td>';
        
        echo '</tr>';
    }
    
    echo '</tbody>';
    echo '</table>';
    echo '</div>';
}