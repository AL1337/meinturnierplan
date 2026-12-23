<?php

declare(strict_types=1);

namespace MTRN\Tests\Unit;

use MTRN_Blocks;
use MTRN_Embed_Renderer;

/**
 * A block stores the ID of a saved post, whose settings must reach the embed
 * URL, or a tournament ID with a language and a group.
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

  public function test_a_saved_post_wins_over_a_tournament_id(): void {
    $this->meta[42] = array('_mtrn_tournament_id' => 'saved42');
    $block = new MTRN_Blocks(new MTRN_Embed_Renderer());

    $html = $block->render_block('table', array('tableId' => '42', 'tournamentId' => 'direct1', 'group' => '2'));

    $this->assertSame('saved42', $this->query($html)['id']);
    $this->assertArrayNotHasKey('gr', $this->query($html));
  }
}
