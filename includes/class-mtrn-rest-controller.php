<?php
/**
 * REST routes used by the edit screens and the block editor.
 *
 *   GET  /meinturnierplan/v1/tournament?id=&language=&refresh=
 *   POST /meinturnierplan/v1/preview/{table|matches}
 *   GET  /meinturnierplan/v1/posts/{table|matches}
 *
 * All of them are internal to the plugin and open to users who can edit
 * posts; nothing on the public site calls them.
 *
 * @package MeinTurnierplan
 * @since   1.5.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

class MTRN_Rest_Controller {

  const REST_NAMESPACE = 'meinturnierplan/v1';

  /** @var MTRN_Embed_Renderer */
  private $renderer;

  public function __construct(MTRN_Embed_Renderer $renderer) {
    $this->renderer = $renderer;

    add_action('rest_api_init', array($this, 'register_routes'));
  }

  public function register_routes() {
    $type_pattern = '(?P<type>' . implode('|', array_keys(MTRN_Options::types())) . ')';

    register_rest_route(self::REST_NAMESPACE, '/tournament', array(
      'methods'             => 'GET',
      'callback'            => array($this, 'get_tournament'),
      'permission_callback' => array($this, 'can_edit'),
      'args'                => array(
        'id'       => array('type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field'),
        'language' => array('type' => 'string', 'default' => 'en', 'sanitize_callback' => 'sanitize_text_field'),
        'refresh'  => array('type' => 'boolean', 'default' => false),
      ),
    ));

    register_rest_route(self::REST_NAMESPACE, '/preview/' . $type_pattern, array(
      'methods'             => 'POST',
      'callback'            => array($this, 'get_preview'),
      'permission_callback' => array($this, 'can_edit'),
      'args'                => array(
        // The admin form's values, keyed like the saved settings (MTRN_Options::meta_defaults())
        'values' => array('type' => 'object', 'required' => true, 'additionalProperties' => array('type' => 'string')),
      ),
    ));

    register_rest_route(self::REST_NAMESPACE, '/posts/' . $type_pattern, array(
      'methods'             => 'GET',
      'callback'            => array($this, 'get_posts'),
      'permission_callback' => array($this, 'can_edit'),
    ));
  }

  /**
   * Everyone who can write posts can place an embed, so they can look one up
   */
  public function can_edit() {
    return current_user_can('edit_posts');
  }

  /**
   * Name, groups, participants and features of a tournament
   *
   * @return WP_REST_Response|WP_Error
   */
  public function get_tournament(WP_REST_Request $request) {
    return rest_ensure_response(MTRN_Tournament_Data::get(
      $request->get_param('id'),
      $request->get_param('language'),
      (bool) $request->get_param('refresh')
    ));
  }

  /**
   * Live preview: the embed for the form's current values.
   *
   * No post is passed to the renderer, so a field the user has just emptied
   * never falls back to the value saved earlier.
   *
   * @return WP_REST_Response
   */
  public function get_preview(WP_REST_Request $request) {
    $type = $request->get_param('type');
    $values = array_map('sanitize_text_field', (array) $request->get_param('values'));

    return rest_ensure_response(array(
      'html' => $this->renderer->render($type, 0, MTRN_Options::form_attributes($type, $values))
    ));
  }

  /**
   * The published tables or match lists, for the block's select control
   *
   * @return WP_REST_Response
   */
  public function get_posts(WP_REST_Request $request) {
    $posts = get_posts(array(
      'post_type' => MTRN_Options::type($request->get_param('type'))['post_type'],
      'post_status' => 'publish',
      'posts_per_page' => -1,
      'orderby' => 'title',
      'order' => 'ASC'
    ));

    return rest_ensure_response(array_map(static function ($post) {
      return array('id' => (string) $post->ID, 'title' => $post->post_title);
    }, $posts));
  }
}
