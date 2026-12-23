<?php

declare(strict_types=1);

namespace MTRN\Tests\Unit;

use Brain\Monkey\Functions;
use MTRN_Tournament_Data;
use WP_Error;

/**
 * Tests for the tournament lookup with a stubbed HTTP layer and an in-memory
 * transient store.
 */
class TournamentDataTest extends TestCase {

  /** @var array<string, mixed> */
  private $transients = array();

  /** @var array<string, int> */
  private $expiry = array();

  /** @var array<int, string> URLs requested through wp_remote_get */
  private $requests = array();

  protected function setUp(): void {
    parent::setUp();
    $this->transients = array();
    $this->expiry = array();
    $this->requests = array();

    Functions\when('get_transient')->alias(function ($key) {
      return array_key_exists($key, $this->transients) ? $this->transients[$key] : false;
    });
    Functions\when('set_transient')->alias(function ($key, $value, $expiry = 0) {
      $this->transients[$key] = $value;
      $this->expiry[$key] = $expiry;
      return true;
    });
    Functions\when('delete_transient')->alias(function ($key) {
      unset($this->transients[$key]);
      return true;
    });
    Functions\when('is_wp_error')->alias(static function ($thing) {
      return $thing instanceof WP_Error;
    });
    Functions\when('wp_remote_retrieve_response_code')->alias(static function ($response) {
      return $response['response']['code'];
    });
    Functions\when('wp_remote_retrieve_body')->alias(static function ($response) {
      return $response['body'];
    });
  }

  private function respondWith(int $code, $payload): void {
    Functions\when('wp_remote_get')->alias(function ($url) use ($code, $payload) {
      $this->requests[] = $url;
      return array('response' => array('code' => $code), 'body' => is_string($payload) ? $payload : json_encode($payload));
    });
  }

  private function failWithTransportError(): void {
    Functions\when('wp_remote_get')->alias(function ($url) {
      $this->requests[] = $url;
      return new WP_Error('http_request_failed', 'cURL error 28: Operation timed out');
    });
  }

  private function assertError(string $code, int $status, $result): void {
    $this->assertInstanceOf(WP_Error::class, $result);
    $this->assertSame($code, $result->get_error_code());
    $this->assertSame(array('status' => $status), $result->get_error_data());
    $this->assertNotSame('', $result->get_error_message());
  }

  public function test_a_multi_group_tournament_is_summarized(): void {
    $this->respondWith(200, array(
      'name' => 'City Cup',
      'groups' => array(array('displayId' => 'A', 'name' => null), array('displayId' => 'B', 'name' => null)),
      'participants' => array(
        '6208922' => array('id' => 6208922, 'name' => '7a', 'displayId' => '1', 'logo' => array('lx32' => 'https://example.test/x.jpg')),
        '6208923' => array('id' => 6208923, 'name' => '7b', 'displayId' => '2'),
        '6208924' => array('id' => 6208924, 'name' => '', 'displayId' => '3'),
      ),
      'showCourts' => true, 'showGroups' => true, 'showReferees' => false,
      'finalMatches' => array(array('gameId' => '13')),
    ));

    $this->assertSame(array(
      'name' => 'City Cup',
      'groups' => array('A', 'B'),
      'hasFinalRound' => true,
      'participants' => array(array('displayId' => '1', 'name' => '7a'), array('displayId' => '2', 'name' => '7b')),
      'features' => array('showCourts' => true, 'showGroups' => true, 'showReferees' => false, 'finalMatches' => true),
    ), MTRN_Tournament_Data::get('t1', 'de'));
  }

  public function test_a_plain_tournament_has_no_groups_final_round_or_features(): void {
    $this->respondWith(200, array('name' => 'Plain', 'participants' => array(), 'finalMatches' => array()));

    $result = MTRN_Tournament_Data::get('t2');

    $this->assertSame(array(), $result['groups']);
    $this->assertFalse($result['hasFinalRound']);
    $this->assertSame(array(false), array_values(array_unique($result['features'])));
  }

  public function test_final_round_detection_falls_back_to_rank_tables(): void {
    $this->respondWith(200, array('finalRankTables' => array(array(array('rank' => 1)))));
    $this->assertTrue(MTRN_Tournament_Data::get('t3')['hasFinalRound']);

    $this->respondWith(200, array('finalRankTable' => array(array('rank' => 1, 'participant' => 5))));
    $this->assertTrue(MTRN_Tournament_Data::get('t4')['hasFinalRound']);

    $this->respondWith(200, array('finalRankTable' => array(array('rank' => 1))));
    $this->assertFalse(MTRN_Tournament_Data::get('t5')['hasFinalRound'], 'Entries without a participant are not a final round');
  }

  public function test_one_cache_entry_serves_every_language(): void {
    $this->respondWith(200, array('name' => 'Cup'));

    $first = MTRN_Tournament_Data::get('t1', 'fr');
    $second = MTRN_Tournament_Data::get('t1', 'de');

    $this->assertSame($first, $second);
    $this->assertSame(array('https://tournoiplus.fr/json/json.php?id=t1'), $this->requests, 'Only the first lookup asks the service, on the domain of its language');
    $this->assertSame(array(MTRN_Tournament_Data::cache_key('t1') => 900), $this->expiry, 'Cached once, for 15 minutes');
  }

  public function test_cache_names_fit_any_id_and_are_case_sensitive(): void {
    // Transient names are limited to 172 characters, option names ignore case
    $this->assertLessThanOrEqual(172, strlen(MTRN_Tournament_Data::cache_key(str_repeat('x', 500))));
    $this->assertNotSame(MTRN_Tournament_Data::cache_key('abc'), MTRN_Tournament_Data::cache_key('ABC'));
  }

  public function test_an_unknown_id_is_reported_and_not_cached(): void {
    // The service answers an unknown ID with HTTP 500, not 404
    $this->respondWith(500, array('error' => 'Tournament not found for slug nope'));

    $this->assertError(MTRN_Tournament_Data::ERROR_NOT_FOUND, 404, MTRN_Tournament_Data::get('nope'));
    $this->assertSame(array(), $this->transients);
  }

  public function test_a_broken_service_is_not_mistaken_for_an_unknown_id(): void {
    $this->failWithTransportError();
    $this->assertError(MTRN_Tournament_Data::ERROR_UNREACHABLE, 502, MTRN_Tournament_Data::get('t6'));

    foreach (array(array(500, array('error' => 'Database unavailable')), array(503, '<h1>Maintenance</h1>'), array(404, '<h1>Not Found</h1>'), array(200, '<html></html>'), array(200, '')) as $case) {
      $this->respondWith($case[0], $case[1]);
      $this->assertError(MTRN_Tournament_Data::ERROR_UNREACHABLE, 502, MTRN_Tournament_Data::get('t6'));
    }
    $this->assertSame(array(), $this->transients);
  }

  public function test_refresh_skips_and_replaces_the_cache(): void {
    $this->respondWith(200, array('name' => 'Old'));
    MTRN_Tournament_Data::get('t8');
    $this->respondWith(200, array('name' => 'New'));

    $this->assertSame('Old', MTRN_Tournament_Data::get('t8')['name']);
    $this->assertSame('New', MTRN_Tournament_Data::get('t8', 'en', true)['name']);
    $this->assertSame('New', MTRN_Tournament_Data::get('t8')['name']);
    $this->assertCount(2, $this->requests);
  }

  public function test_a_failed_refresh_keeps_the_cache_unless_the_tournament_is_gone(): void {
    $this->respondWith(200, array('name' => 'Cup'));
    MTRN_Tournament_Data::get('t9');

    $this->failWithTransportError();
    $this->assertError(MTRN_Tournament_Data::ERROR_UNREACHABLE, 502, MTRN_Tournament_Data::get('t9', 'en', true));
    $this->assertSame('Cup', MTRN_Tournament_Data::get('t9')['name']);

    $this->respondWith(500, array('error' => 'Tournament not found for slug t9'));
    $this->assertError(MTRN_Tournament_Data::ERROR_NOT_FOUND, 404, MTRN_Tournament_Data::get('t9', 'en', true));
    $this->assertSame(array(), $this->transients);
  }

  public function test_an_empty_id_never_reaches_the_service(): void {
    Functions\expect('wp_remote_get')->never();

    $this->assertError(MTRN_Tournament_Data::ERROR_MISSING_ID, 400, MTRN_Tournament_Data::get(''));
    $this->assertError(MTRN_Tournament_Data::ERROR_MISSING_ID, 400, MTRN_Tournament_Data::get('   '));
  }
}
