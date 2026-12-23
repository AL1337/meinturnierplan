<?php
/**
 * Assets Manager Class
 *
 * @package MeinTurnierplan
 * @since   1.0.0
 * @version 1.5.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

/**
 * Assets Manager Class
 */
class MTRN_Assets {

  /**
   * Constructor
   */
  public function __construct() {
    $this->init();
  }

  /**
   * Initialize assets
   */
  public function init() {
    // The block types name the frontend handles, so register them early
    add_action('init', array($this, 'register_frontend_assets'), 5);

    // Enqueue admin scripts and styles
    add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));

    // Enqueue frontend scripts for iframe auto-resizing
    add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
  }

  /**
   * Register the embed styles and the resize script. They are used on the
   * public site, in the admin preview and, through block.json, in the block
   * editor's canvas.
   */
  public function register_frontend_assets() {
    wp_register_style(
      'mtrn-frontend-styles',
      MTRN_PLUGIN_URL . 'assets/css/frontend.css',
      array(),
      MTRN_PLUGIN_VERSION
    );

    wp_register_script(
      'mtrn-frontend-scripts',
      MTRN_PLUGIN_URL . 'assets/js/frontend.js',
      array(),
      MTRN_PLUGIN_VERSION,
      true
    );
  }

  /**
   * Enqueue admin scripts and styles
   */
  public function enqueue_admin_scripts($hook) {
    // Only load on our post type edit pages
    if ('post.php' === $hook || 'post-new.php' === $hook) {
      global $post;
      if ($post && in_array($post->post_type, array_column(MTRN_Options::types(), 'post_type'), true)) {
        wp_enqueue_script('wp-color-picker');
        wp_enqueue_style('wp-color-picker');

        // Enqueue main plugin styles for admin
        wp_enqueue_style(
          'mtrn-admin-styles',
          MTRN_PLUGIN_URL . 'assets/css/style.css',
          array('wp-color-picker'),
          MTRN_PLUGIN_VERSION
        );

        // Embed styles and auto-resize script, so the preview matches the site
        wp_enqueue_style('mtrn-frontend-styles');
        wp_enqueue_script('mtrn-frontend-scripts');
      }
    }
  }

  /**
   * Enqueue frontend scripts and styles
   */
  public function enqueue_frontend_scripts() {
    // Frontend embed styles (e.g. the responsive embed wrapper). Admin UI
    // styles in style.css are intentionally not loaded on the frontend.
    wp_enqueue_style('mtrn-frontend-styles');

    // The resize script is loaded unconditionally: embeds can come from
    // shortcodes, blocks, widgets, single post views, templates and page
    // builders, so sniffing the post content would miss cases and leave
    // embeds at the fallback height. The script is small and does nothing
    // on pages without an embed.
    wp_enqueue_script('mtrn-frontend-scripts');
  }
}
