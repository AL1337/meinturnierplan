<?php

declare(strict_types=1);

namespace MTRN\Tests\Unit;

use MTRN_Blocks;
use MTRN_Embed_Renderer;
use MTRN_Options;

/**
 * A block stores the ID of a saved post, whose settings must reach the embed
 * URL, or a tournament ID with a language, a group and a post to take the look
 * from.
 */
class BlockRenderTest extends TestCase {

  public function test_table_block_without_a_post_shows_a_placeholder(): void {
    $block = new MTRN_Blocks(new MTRN_Embed_Renderer());

    $this->assertStringContainsString('mtrn-block-placeholder', $block->render_block('table', array()));
    $this->assertStringContainsString('mtrn-block-placeholder', $block->render_block('table', array('tableId' => '')));
    $this->assertStringContainsString('Please select a Matches Table.', $block->render_block('matches', array('tableId' => '0')));
  }

  public function test_table_block_renders_the_saved_settings(): void {
    $this->meta[42] = array(
      '_mtrn_tournament_id' => 'saved42',
      '_mtrn_language' => 'es',
      '_mtrn_group' => '3',
      '_mtrn_responsive' => '1',
      '_mtrn_navigation_for_groups' => '1',
      '_mtrn_suppress_logos' => '1',
      '_mtrn_text_color' => '112233',
      '_mtrn_head_bg_color' => 'eeeeff',
      '_mtrn_head_bg_opacity' => '50',
    );
    $block = new MTRN_Blocks(new MTRN_Embed_Renderer());

    $html = $block->render_block('table', array('tableId' => '42'));
    $query = $this->query($html);

    $this->assertSame('torneo.es', $this->host($html));
    $this->assertSame('/displayTable.php', $this->path($html));
    $this->assertSame('saved42', $query['id']);
    $this->assertSame('es', $query['setlang']);
    $this->assertSame('3', $query['gr']);
    $this->assertSame('112233', $query['s']['color']);
    $this->assertSame('eeeeff80', $query['s']['bghead']);
    $this->assertSame(array('nav', 'sl'), $this->flags($html));
    $this->assertHasResponsiveWrapper($html);
  }

  public function test_matches_block_renders_the_saved_settings(): void {
    $this->meta[7] = array(
      '_mtrn_tournament_id' => 'saved7',
      '_mtrn_language' => 'de',
      '_mtrn_participant' => '4',
      '_mtrn_match_number' => '1-5',
      '_mtrn_sf' => '1',
      '_mtrn_st' => '1',
      '_mtrn_ehrsize' => '14',
    );
    $block = new MTRN_Blocks(new MTRN_Embed_Renderer());

    $html = $block->render_block('matches', array('tableId' => '7'));
    $query = $this->query($html);

    $this->assertSame('www.meinturnierplan.de', $this->host($html));
    $this->assertSame('/displayMatches.php', $this->path($html));
    $this->assertSame('saved7', $query['id']);
    $this->assertSame('de', $query['setlang']);
    $this->assertSame('4', $query['tm']);
    $this->assertSame('1-5', $query['mn']);
    $this->assertSame('14', $query['s']['ehrsize']);
    $this->assertSame(array('sf', 'st'), $this->flags($html));
    $this->assertHasNoResponsiveWrapper($html);
  }

  public function test_a_tournament_id_is_rendered_with_the_default_styling(): void {
    $block = new MTRN_Blocks(new MTRN_Embed_Renderer());

    $html = $block->render_block('table', array('tableId' => '', 'tournamentId' => ' direct1 ', 'language' => 'fr', 'group' => '2'));
    $query = $this->query($html);

    $this->assertSame('tournoiplus.fr', $this->host($html));
    $this->assertSame('/displayTable.php', $this->path($html));
    $this->assertSame('direct1', $query['id']);
    $this->assertSame('fr', $query['setlang']);
    $this->assertSame('2', $query['gr']);
    $this->assertSame('173f75', $query['s']['maincolor']);
    $this->assertSame(array(), $this->flags($html));

    $html = $block->render_block('matches', array('tournamentId' => 'direct1', 'language' => '', 'group' => ''));
    $this->assertSame('tournamentbase.co.uk', $this->host($html));
    $this->assertSame('/displayMatches.php', $this->path($html));
    $this->assertArrayNotHasKey('gr', $this->query($html));
  }

  /**
   * @dataProvider types
   */
  public function test_a_tournament_id_takes_over_only_the_look_of_a_saved_post(string $type): void {
    // Every option differs from its default, so one that is forgotten shows up
    $colors = 0;
    foreach (MTRN_Options::for_type($type) as $key => $def) {
      switch ($def['kind']) {
        case 'flag':
        case 'wrap':
          $value = '1';
          break;
        case 'style':
          $value = $def['type'] === 'color' ? sprintf('ab%04d', ++$colors) : (string) ($def['default'] + 1);
          break;
        case 'color_opacity':
          $value = sprintf('cd%04d', ++$colors);
          $this->meta[42]['_mtrn_' . $def['opacity_key']] = '50';
          break;
        case 'size':
          $value = '777';
          break;
        default:
          $value = $key === 'language' ? 'es' : '3';
      }
      $this->meta[42]['_mtrn_' . $key] = $value;
    }
    $block = new MTRN_Blocks(new MTRN_Embed_Renderer());

    $saved = $block->render_block($type, array('tableId' => '42'));
    $default = $block->render_block($type, array('tournamentId' => 'direct1', 'language' => 'de'));
    $styled = $block->render_block($type, array('tournamentId' => 'direct1', 'language' => 'de', 'styleId' => '42'));

    // The look is the saved one, down to the last option
    $this->assertSame($this->query($saved)['s'], $this->query($styled)['s']);
    $this->assertSame($this->flags($saved), $this->flags($styled));
    $this->assertNotSame(array(), $this->flags($styled));
    $this->assertHasResponsiveWrapper($styled);
    foreach ($this->query($default)['s'] as $param => $value) {
      $this->assertNotSame($value, $this->query($styled)['s'][$param], $param);
    }

    // Tournament, language, filters and size are not
    $this->assertSame('www.meinturnierplan.de', $this->host($styled));
    $this->assertSame('direct1', $this->query($styled)['id']);
    $this->assertSame('de', $this->query($styled)['setlang']);
    foreach (array('gr', 'tm', 'mn') as $filter) {
      $this->assertArrayNotHasKey($filter, $this->query($styled));
    }
    $this->assertStringContainsString('width="777"', $saved);
    $this->assertStringContainsString('width="300" height="150"', $styled); // responsive embeds start at 150

    // The block's own group still applies
    $group = $block->render_block($type, array('tournamentId' => 'direct1', 'group' => '2', 'styleId' => '42'));
    $this->assertSame('2', $this->query($group)['gr']);
  }

  public static function types(): array {
    return array('table' => array('table'), 'matches' => array('matches'));
  }

  public function test_a_style_that_no_longer_exists_means_the_default_styling(): void {
    $block = new MTRN_Blocks(new MTRN_Embed_Renderer());
    $default = $block->render_block('table', array('tournamentId' => 'direct1'));

    foreach (array('', '0', '99', 'x', array('42')) as $style_id) {
      $this->assertSame($default, $block->render_block('table', array('tournamentId' => 'direct1', 'styleId' => $style_id)));
    }
  }

  public function test_a_saved_post_keeps_its_own_look(): void {
    $this->meta[42] = array('_mtrn_tournament_id' => 'saved42', '_mtrn_text_color' => '112233');
    $this->meta[43] = array('_mtrn_text_color' => '445566');
    $block = new MTRN_Blocks(new MTRN_Embed_Renderer());

    $this->assertSame(
      $block->render_block('table', array('tableId' => '42')),
      $block->render_block('table', array('tableId' => '42', 'styleId' => '43'))
    );
  }

  public function test_a_saved_post_wins_over_a_tournament_id(): void {
    $this->meta[42] = array('_mtrn_tournament_id' => 'saved42');
    $block = new MTRN_Blocks(new MTRN_Embed_Renderer());

    $html = $block->render_block('table', array('tableId' => '42', 'tournamentId' => 'direct1', 'group' => '2'));

    $this->assertSame('saved42', $this->query($html)['id']);
    $this->assertArrayNotHasKey('gr', $this->query($html));
  }
}
