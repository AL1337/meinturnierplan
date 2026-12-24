<?php
/**
 * Gutenberg blocks: tournament table and match list.
 *
 * A block shows either a saved table / match list post, with all settings of
 * that post, or a tournament entered directly by its ID, with the default
 * styling or the look of a saved post.
 *
 * @package MeinTurnierplan
 * @since   1.4.0
 * @version 1.5.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

/**
 * Block registration and rendering
 */
class MTRN_Blocks {

  const EDITOR_SCRIPT = 'mtrn-blocks';

  /** @var MTRN_Embed_Renderer */
  private $renderer;

  public function __construct(MTRN_Embed_Renderer $renderer) {
    $this->renderer = $renderer;

    add_action('init', array($this, 'register_blocks'));
    add_action('enqueue_block_editor_assets', array($this, 'localize_editor_script'));
  }

  /**
   * Register both blocks with their editor script
   */
  public function register_blocks() {
    // Both block.json files name this handle as their editorScript
    wp_register_script(
      self::EDITOR_SCRIPT,
      MTRN_PLUGIN_URL . 'assets/js/blocks.js',
      array('wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-api-fetch', 'wp-url', 'wp-server-side-render'),
      MTRN_PLUGIN_VERSION,
      true
    );

    foreach (MTRN_Options::types() as $type => $config) {
      register_block_type(MTRN_PLUGIN_PATH . $config['block_json'], array(
        'render_callback' => function ($attributes) use ($type) {
          return $this->render_block($type, $attributes);
        }
      ));
    }
  }

  /**
   * Hand the editor script its texts, REST paths and language list
   */
  public function localize_editor_script() {
    $namespace = '/' . MTRN_Rest_Controller::REST_NAMESPACE;

    $types = array();
    foreach (MTRN_Options::types() as $type => $config) {
      $types[$type] = array(
        'name'        => $config['block'],
        'title'       => $config['block_title'],
        'description' => $config['block_description'],
        'selectLabel' => $config['block_select_label'],
        'selectEmpty' => $config['select_label'],
        'groupEmpty'  => $type === 'matches' ? __('All Matches', 'meinturnierplan') : __('Default', 'meinturnierplan'),
        'styleHelp'   => $config['block_style_help'],
        'postsPath'   => $namespace . '/posts/' . $type
      );
    }

    $languages = array();
    foreach (MTRN_Admin_Utilities::get_language_options() as $code => $label) {
      $languages[] = array('value' => $code, 'label' => $label);
    }

    wp_localize_script(self::EDITOR_SCRIPT, 'mtrnBlocks', array(
      'types'           => $types,
      'tournamentPath'  => $namespace . '/tournament',
      'languages'       => $languages,
      'defaultLanguage' => MTRN_Admin_Utilities::get_default_language(),
      'i18n'            => array(
        'source'       => __('Source', 'meinturnierplan'),
        'enterId'      => __('Or enter a Tournament ID:', 'meinturnierplan'),
        'show'         => __('Show tournament', 'meinturnierplan'),
        'language'     => __('Language', 'meinturnierplan'),
        'group'        => __('Group', 'meinturnierplan'),
        /* translators: %s is the group display name */
        'groupName'    => __('Group %s', 'meinturnierplan'),
        'finalRound'   => __('Final Round', 'meinturnierplan'),
        'style'        => __('Style', 'meinturnierplan'),
        'styleDefault' => __('Default', 'meinturnierplan'),
        'loading'      => __('Loading tournament data...', 'meinturnierplan'),
        'unreachable'  => __('The tournament service could not be reached. Please try again later.', 'meinturnierplan'),
        'listFailed'   => __('The list could not be loaded. Please reload the page.', 'meinturnierplan'),
      )
    ));
  }

  /**
   * Render a block on the frontend and in the editor preview
   *
   * @param string $type       'table' or 'matches'.
   * @param array  $attributes Block attributes. 'tableId' is a saved post and
   *                           wins; otherwise 'tournamentId' with 'language'
   *                           and 'group' is shown directly, in the look of
   *                           the saved post 'styleId' if there is one.
   * @return string HTML
   */
  public function render_block($type, $attributes) {
    $post_id = isset($attributes['tableId']) ? (int) $attributes['tableId'] : 0;
    if ($post_id > 0) {
      return $this->renderer->render($type, $post_id, array());
    }

    $tournament_id = self::text_attribute($attributes, 'tournamentId');
    if ($tournament_id !== '') {
      $style_id = (int) self::text_attribute($attributes, 'styleId');
      return $this->renderer->render($type, 0, array_merge(MTRN_Options::style_attributes($type, $style_id), array(
        'id'    => $tournament_id,
        'lang'  => self::text_attribute($attributes, 'language'),
        'group' => self::text_attribute($attributes, 'group')
      )));
    }

    return '<div class="mtrn-block-placeholder">' . MTRN_Options::type($type)['select_placeholder'] . '</div>';
  }

  private static function text_attribute($attributes, $name) {
    return isset($attributes[$name]) && is_scalar($attributes[$name]) ? sanitize_text_field((string) $attributes[$name]) : '';
  }
}
