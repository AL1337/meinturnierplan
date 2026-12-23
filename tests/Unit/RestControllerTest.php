<?php

declare(strict_types=1);

namespace MTRN\Tests\Unit;

use Brain\Monkey\Functions;
use MTRN_Embed_Renderer;
use MTRN_Rest_Controller;
use WP_REST_Request;

/**
 * Tests for the REST routes behind the edit screens and the block editor.
 */
class RestControllerTest extends TestCase {

  /** @var array<string, array> route => arguments */
  private $routes = array();

  /** @var MTRN_Rest_Controller */
  private $controller;

  protected function setUp(): void {
    parent::setUp();
    $this->routes = array();

    Functions\when('register_rest_route')->alias(function ($namespace, $route, $args) {
      $this->routes['/' . $namespace . $route] = $args;
      return true;
    });
    Functions\when('rest_ensure_response')->returnArg();

    $this->controller = new MTRN_Rest_Controller(new MTRN_Embed_Renderer());
    $this->controller->register_routes();
  }

  public function test_every_route_requires_edit_posts(): void {
    $this->assertSame(array(
      '/meinturnierplan/v1/tournament',
      '/meinturnierplan/v1/preview/(?P<type>table|matches)',
      '/meinturnierplan/v1/posts/(?P<type>table|matches)',
    ), array_keys($this->routes));

    $capabilities = array();
    foreach (array(true, false) as $allowed) {
      Functions\when('current_user_can')->alias(static function ($capability) use ($allowed, &$capabilities) {
        $capabilities[] = $capability;
        return $allowed;
      });
      foreach ($this->routes as $route => $args) {
        $this->assertSame($allowed, call_user_func($args['permission_callback']), $route);
      }
    }
    $this->assertSame(array('edit_posts'), array_values(array_unique($capabilities)));
  }

  private function preview(string $type, array $values): string {
    return $this->controller->get_preview(new WP_REST_Request(array('type' => $type, 'values' => $values)))['html'];
  }

  public function test_preview_uses_the_form_values_and_never_the_saved_ones(): void {
    $this->meta[0] = $this->meta[7] = array('_mtrn_group' => '3', '_mtrn_participant' => '5', '_mtrn_match_number' => '1-4', '_mtrn_sf' => '1');

    $html = $this->preview('matches', array(
      'tournament_id' => 't1', 'language' => 'de', 'group' => '', 'participant' => '-1', 'match_number' => '', 'sf' => '0', 'st' => '1',
    ));
    $query = $this->query($html);

    $this->assertSame('t1', $query['id']);
    $this->assertArrayNotHasKey('gr', $query, 'Choosing "All Matches" is not overruled by the saved group');
    $this->assertArrayNotHasKey('tm', $query);
    $this->assertArrayNotHasKey('mn', $query);
    $this->assertSame(array('st'), $this->flags($html));
  }

  public function test_preview_combines_colour_and_opacity_and_fills_empty_fields_with_defaults(): void {
    $query = $this->query($this->preview('table', array(
      'tournament_id' => 't1', 'language' => 'en',
      'text_color' => '#112233', 'main_color' => '', 'font_size' => '',
      'head_bg_color' => '#eeeeff', 'head_bg_opacity' => '50',
      'even_bg_color' => '', 'even_bg_opacity' => '100',
    )));

    $this->assertSame('112233', $query['s']['color']);
    $this->assertSame('173f75', $query['s']['maincolor']);
    $this->assertSame('9', $query['s']['size']);
    $this->assertSame('eeeeff80', $query['s']['bghead']);
    $this->assertSame('f0f8ffff', $query['s']['bgeven']);
    $this->assertSame('ffffffb0', $query['s']['bgodd'], 'A missing pair uses the default colour and opacity');
  }

  public function test_preview_without_an_id_is_the_placeholder(): void {
    $this->assertStringContainsString('mtrn-empty-preview', $this->preview('table', array('tournament_id' => '  ')));
  }

  public function test_posts_lists_published_posts_of_the_type(): void {
    $query = null;
    Functions\when('get_posts')->alias(static function ($args) use (&$query) {
      $query = $args;
      return array((object) array('ID' => 12, 'post_title' => 'Cup'), (object) array('ID' => 15, 'post_title' => ''));
    });

    $this->assertSame(
      array(array('id' => '12', 'title' => 'Cup'), array('id' => '15', 'title' => '')),
      $this->controller->get_posts(new WP_REST_Request(array('type' => 'matches')))
    );
    $this->assertSame('mtrn_match_list', $query['post_type']);
    $this->assertSame('publish', $query['post_status']);
  }
}
