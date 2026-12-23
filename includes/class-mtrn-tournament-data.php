<?php
/**
 * Tournament data: the single place that talks to the service's JSON API.
 *
 * One request per tournament returns everything the admin screens and the
 * block editor need (name, groups, participants, available features). The
 * payload is identical on every language domain, so it is cached once per
 * tournament, not once per language.
 *
 * @package MeinTurnierplan
 * @since   1.5.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

class MTRN_Tournament_Data {

  const CACHE_PREFIX = 'mtrn_tournament_';

  /** WP_Error codes returned by get() */
  const ERROR_MISSING_ID = 'mtrn_missing_tournament_id';
  const ERROR_NOT_FOUND = 'mtrn_tournament_not_found';
  const ERROR_UNREACHABLE = 'mtrn_service_unreachable';

  /**
   * Transient name for a tournament. Hashed because the ID is free text:
   * it may be longer than an option name allows, and option names are
   * compared case-insensitively while tournament IDs are not.
   */
  public static function cache_key($tournament_id) {
    return self::CACHE_PREFIX . md5((string) $tournament_id);
  }

  /**
   * Look up a tournament, from the cache when possible.
   *
   * Errors are never cached. When a forced refresh fails because the service
   * is unreachable, the cached copy is kept for later lookups.
   *
   * @param string $tournament_id Tournament ID (slug).
   * @param string $language      Language code; selects the service domain to ask.
   * @param bool   $force_refresh Skip the cache.
   * @return array|WP_Error {
   *   @type string $name          Tournament name.
   *   @type array  $groups        List of group display ids ('A', 'B', ...), empty for single-group tournaments.
   *   @type bool   $hasFinalRound Whether there is a final round (group "90").
   *   @type array  $participants  List of array('displayId' => string, 'name' => string).
   *   @type array  $features      Feature name (see MTRN_Options 'condition') => bool.
   * }
   */
  public static function get($tournament_id, $language = 'en', $force_refresh = false) {
    $tournament_id = trim((string) $tournament_id);
    if ($tournament_id === '') {
      return new WP_Error(self::ERROR_MISSING_ID, __('Please enter a Tournament ID.', 'meinturnierplan'), array('status' => 400));
    }

    $cache_key = self::cache_key($tournament_id);
    if (!$force_refresh) {
      $cached = get_transient($cache_key);
      if (is_array($cached)) {
        return $cached;
      }
    }

    $response = wp_remote_get(MTRN_Admin_Utilities::build_tournament_json_url($tournament_id, $language), array(
      'timeout' => 10,
      'sslverify' => true
    ));

    if (is_wp_error($response)) {
      return self::unreachable();
    }

    $payload = json_decode(wp_remote_retrieve_body($response), true);

    if ((int) wp_remote_retrieve_response_code($response) !== 200 || !is_array($payload)) {
      // The service answers an unknown ID with HTTP 500 and {"error": "Tournament not found for slug ..."}
      if (is_array($payload) && isset($payload['error']) && is_string($payload['error']) && stripos($payload['error'], 'not found') !== false) {
        delete_transient($cache_key);
        return new WP_Error(self::ERROR_NOT_FOUND, __('No tournament was found with this ID. Please check the Tournament ID.', 'meinturnierplan'), array('status' => 404));
      }
      return self::unreachable();
    }

    $data = self::summarize($payload);
    set_transient($cache_key, $data, 15 * MINUTE_IN_SECONDS);

    return $data;
  }

  private static function unreachable() {
    return new WP_Error(self::ERROR_UNREACHABLE, __('The tournament service could not be reached. Please try again later.', 'meinturnierplan'), array('status' => 502));
  }

  /**
   * Reduce the service's payload to what the plugin uses.
   */
  private static function summarize(array $payload) {
    $groups = array();
    foreach (self::list_of($payload, 'groups') as $group) {
      $groups[] = self::text($group, 'displayId');
    }

    $participants = array();
    foreach (self::list_of($payload, 'participants') as $participant) {
      $display_id = self::text($participant, 'displayId');
      $name = self::text($participant, 'name');
      if ($display_id !== '' && $name !== '') {
        $participants[] = array('displayId' => $display_id, 'name' => $name);
      }
    }

    $features = array();
    foreach (MTRN_Options::conditions() as $condition) {
      // Either a switch (showCourts, ...) or a list that is only there when used (finalMatches)
      $value = isset($payload[$condition]) ? $payload[$condition] : null;
      $features[$condition] = $value === true || (is_array($value) && count($value) > 0);
    }

    return array(
      'name'          => self::text($payload, 'name'),
      'groups'        => $groups,
      'hasFinalRound' => self::has_final_round($payload),
      'participants'  => $participants,
      'features'      => $features,
    );
  }

  /**
   * Whether the tournament has a final round (schema v5).
   *
   * finalMatches is the most reliable signal: it is present in winner/loser
   * mode and in every other final-phase mode, regardless of the hideRanks
   * setting. finalRankTable / finalRankTables are only emitted when
   * hideRanks == "none", so they are checked as a fallback for older data.
   */
  private static function has_final_round(array $payload) {
    if (count(self::list_of($payload, 'finalMatches')) > 0 || count(self::list_of($payload, 'finalRankTables')) > 0) {
      return true;
    }
    // Only a table of real ranking entries counts
    $rank_table = self::list_of($payload, 'finalRankTable');
    return isset($rank_table[0]['rank']) && isset($rank_table[0]['participant']);
  }

  /**
   * A list from the payload. Participants come as an object keyed by id.
   */
  private static function list_of(array $payload, $key) {
    return isset($payload[$key]) && is_array($payload[$key]) ? array_values($payload[$key]) : array();
  }

  private static function text($item, $key) {
    return is_array($item) && isset($item[$key]) && is_scalar($item[$key]) ? (string) $item[$key] : '';
  }
}
