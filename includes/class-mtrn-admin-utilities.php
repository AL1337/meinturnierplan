<?php
/**
 * Admin Utilities Class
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
 * Admin Utilities Class
 *
 * Provides reusable utility functions for admin interfaces
 */
class MTRN_Admin_Utilities {

  /**
   * Render a group header for admin forms
   *
   * @param string $title The title text for the group header
   * @param string $css_class Optional. Additional CSS class for the header. Default 'mtrn-group-header'.
   */
  public static function render_group_header($title, $css_class = 'mtrn-group-header') {
    echo '<tr>';
    echo '<td class="mtrn-group-header-wrapper" colspan="2">';
    echo '<h4 class="' . esc_attr($css_class) . '">' . esc_html($title) . '</h4>';
    echo '</td>';
    echo '</tr>';
  }

  /**
   * Render a text field for admin forms
   *
   * @param string $field_name The field name/ID
   * @param string $label The field label
   * @param string $value The field value
   * @param string $description Optional. Field description text
   * @param array $attributes Optional. Additional HTML attributes
   */
  public static function render_text_field($field_name, $label, $value, $description = '', $attributes = array()) {
    $default_attributes = array(
      'type' => 'text',
      'id' => $field_name,
      'name' => $field_name,
      'value' => $value,
      'class' => 'regular-text'
    );

    $attributes = array_merge($default_attributes, $attributes);

    echo '<tr>';
    echo '<th scope="row"><label for="' . esc_attr($field_name) . '">' . esc_html($label) . '</label></th>';
    echo '<td>';
    echo '<input';
    foreach ($attributes as $attr_name => $attr_value) {
      echo ' ' . esc_attr($attr_name) . '="' . esc_attr($attr_value) . '"';
    }
    echo ' />';
    if ($description) {
      echo '<p class="description">' . esc_html($description) . '</p>';
    }
    echo '</td>';
    echo '</tr>';
  }

  /**
   * Render a number field for admin forms
   *
   * @param string $field_name The field name/ID
   * @param string $label The field label
   * @param mixed $value The field value
   * @param string $description Optional. Field description text
   * @param int|null $min Optional. Minimum value
   * @param int|null $max Optional. Maximum value
   * @param int $step Optional. Step value. Default 1.
   */
  public static function render_number_field($field_name, $label, $value, $description = '', $min = null, $max = null, $step = 1) {
    $attributes = array(
      'type' => 'number',
      'step' => $step
    );

    if ($min !== null) {
      $attributes['min'] = $min;
    }
    if ($max !== null) {
      $attributes['max'] = $max;
    }

    self::render_text_field($field_name, $label, $value, $description, $attributes);
  }

  /**
   * Render a checkbox field for admin forms
   *
   * @param string $field_name The field name/ID
   * @param string $label The field label
   * @param mixed $value The field value (1 for checked, 0 for unchecked)
   * @param string $description Optional. Field description text
   */
  public static function render_checkbox_field($field_name, $label, $value, $description = '') {
    echo '<tr>';
    echo '<th scope="row"><label for="' . esc_attr($field_name) . '">' . esc_html($label) . '</label></th>';
    echo '<td>';
    echo '<input type="checkbox" id="' . esc_attr($field_name) . '" name="' . esc_attr($field_name) . '" value="1"' . checked(1, $value, false) . ' />';
    if ($description) {
      echo '<p class="description">' . esc_html($description) . '</p>';
    }
    echo '</td>';
    echo '</tr>';
  }

  /**
   * Render the Tournament ID field, with a status line under it where the
   * admin script reports the tournament's name or a problem with the ID
   *
   * @param string $field_name The field name/ID
   * @param string $label The field label
   * @param string $value The field value
   * @param string $description Optional. Field description text
   */
  public static function render_tournament_id_field($field_name, $label, $value, $description = '') {
    echo '<tr>';
    echo '<th scope="row"><label for="' . esc_attr($field_name) . '">' . esc_html($label) . '</label></th>';
    echo '<td>';
    echo '<input type="text" id="' . esc_attr($field_name) . '" name="' . esc_attr($field_name) . '" value="' . esc_attr($value) . '" class="regular-text" aria-describedby="' . esc_attr($field_name) . '_status" />';
    echo '<p id="' . esc_attr($field_name) . '_status" class="mtrn-tournament-status" role="status"></p>';
    if ($description) {
      echo '<p class="description">' . esc_html($description) . '</p>';
    }
    echo '</td>';
    echo '</tr>';
  }

  /**
   * Render a checkbox field that only applies to some tournaments
   *
   * The admin script shows or hides the row once the tournament is known.
   * Until then only a ticked option is visible, so it can always be unticked.
   *
   * @param string $field_name The field name/ID
   * @param string $label The field label
   * @param mixed $value The field value (1 for checked, 0 for unchecked)
   * @param string $description Optional. Field description text
   */
  public static function render_conditional_checkbox_field($field_name, $label, $value, $description = '') {
    $row_classes = 'mtrn-conditional-field';
    if ((string) $value !== '1') {
      $row_classes .= ' mtrn-field-hidden';
    }

    echo '<tr id="' . esc_attr($field_name . '_row') . '" class="' . esc_attr($row_classes) . '">';
    echo '<th scope="row"><label for="' . esc_attr($field_name) . '">' . esc_html($label) . '</label></th>';
    echo '<td>';
    echo '<input type="checkbox" id="' . esc_attr($field_name) . '" name="' . esc_attr($field_name) . '" value="1"' . checked(1, $value, false) . ' />';
    if ($description) {
      echo '<p class="description">' . esc_html($description) . '</p>';
    }
    echo '</td>';
    echo '</tr>';
  }

  /**
   * Render a select field for admin forms
   *
   * @param string $field_name The field name/ID
   * @param string $label The field label
   * @param mixed $value The selected value
   * @param array $options Array of option value => label pairs
   * @param string $description Optional. Field description text
   */
  public static function render_select_field($field_name, $label, $value, $options, $description = '') {
    echo '<tr>';
    echo '<th scope="row"><label for="' . esc_attr($field_name) . '">' . esc_html($label) . '</label></th>';
    echo '<td>';
    echo '<select id="' . esc_attr($field_name) . '" name="' . esc_attr($field_name) . '" class="regular-text">';
    foreach ($options as $option_value => $option_label) {
      echo '<option value="' . esc_attr($option_value) . '"' . selected($value, $option_value, false) . '>' . esc_html($option_label) . '</option>';
    }
    echo '</select>';
    if ($description) {
      echo '<p class="description">' . esc_html($description) . '</p>';
    }
    echo '</td>';
    echo '</tr>';
  }

  /**
   * Render a color field for admin forms
   *
   * @param string $field_name The field name/ID
   * @param string $label The field label
   * @param string $value The color value (without #)
   * @param string $description Optional. Field description text
   */
  public static function render_color_field($field_name, $label, $value, $description = '') {
    echo '<tr>';
    echo '<th scope="row"><label for="' . esc_attr($field_name) . '">' . esc_html($label) . '</label></th>';
    echo '<td>';
    echo '<input type="text" id="' . esc_attr($field_name) . '" name="' . esc_attr($field_name) . '" value="#' . esc_attr($value) . '" class="mtrn-color-picker" />';
    if ($description) {
      echo '<p class="description">' . esc_html($description) . '</p>';
    }
    echo '</td>';
    echo '</tr>';
  }

  /**
   * Render a color field with opacity slider for admin forms
   *
   * @param string $color_field The color field name/ID
   * @param string $opacity_field The opacity field name/ID
   * @param string $label The field label
   * @param string $color_value The color value (without #)
   * @param int $opacity_value The opacity value (0-100)
   * @param string $description Optional. Field description text
   */
  public static function render_color_opacity_field($color_field, $opacity_field, $label, $color_value, $opacity_value, $description = '') {
    echo '<tr>';
    echo '<th scope="row"><label for="' . esc_attr($color_field) . '">' . esc_html($label) . '</label></th>';
    echo '<td>';
    echo '<div class="mtrn-color-opacity-field">';
    echo '<input type="text" id="' . esc_attr($color_field) . '" name="' . esc_attr($color_field) . '" value="#' . esc_attr($color_value) . '" class="mtrn-color-picker mtrn-color-opacity-field__color" />';
    echo '<div class="mtrn-color-opacity-field__controls">';
    echo '<label for="' . esc_attr($opacity_field) . '" class="mtrn-color-opacity-field__label">' . esc_html__('Opacity:', 'meinturnierplan') . '</label>';
    echo '<input type="range" id="' . esc_attr($opacity_field) . '" name="' . esc_attr($opacity_field) . '" value="' . esc_attr($opacity_value) . '" min="0" max="100" step="1" class="mtrn-color-opacity-field__range" />';
    echo '<span id="' . esc_attr($opacity_field) . '_value" class="mtrn-color-opacity-field__value">' . esc_attr($opacity_value) . '%</span>';
    echo '</div>';
    echo '</div>';
    if ($description) {
      echo '<p class="description">' . esc_html($description) . '</p>';
    }
    echo '</td>';
    echo '</tr>';
  }

  /**
   * Available language options
   *
   * @return array Array of language code => language name pairs
   */
  public static function get_language_options() {
    return array(
      'en' => __('English', 'meinturnierplan'),
      'de' => __('Deutsch / German', 'meinturnierplan'),
      'es' => __('Español / Spanish', 'meinturnierplan'),
      'fr' => __('Français / French', 'meinturnierplan'),
      'hr' => __('Hrvatski / Croatian', 'meinturnierplan'),
      'it' => __('Italiano / Italian', 'meinturnierplan'),
      'pl' => __('Polski / Polish', 'meinturnierplan'),
      'sl' => __('Slovenščina / Slovenian', 'meinturnierplan'),
      'tr' => __('Türkçe / Turkish', 'meinturnierplan'),
    );
  }

  /**
   * Get default language based on WordPress locale
   *
   * @return string The default language code
   */
  public static function get_default_language() {
    // First, try to get the current user's language preference
    $user_locale = '';
    if (is_user_logged_in()) {
      $user_id = get_current_user_id();
      $user_locale = get_user_meta($user_id, 'locale', true);
    }

    // Use user locale if available, otherwise fall back to site locale
    $wp_locale = !empty($user_locale) ? $user_locale : get_locale();

    // Define supported languages with their WordPress locale mappings
    $supported_languages = array(
      'en' => array('en_US', 'en_GB', 'en_CA', 'en_AU', 'en_NZ', 'en_ZA'),
      'de' => array('de_DE', 'de_AT', 'de_CH', 'de_DE_formal'),
      'es' => array('es_ES', 'es_MX', 'es_AR', 'es_CL', 'es_CO', 'es_PE', 'es_VE'),
      'fr' => array('fr_FR', 'fr_BE', 'fr_CA', 'fr_CH'),
      'hr' => array('hr', 'hr_HR'),
      'it' => array('it_IT'),
      'pl' => array('pl_PL'),
      'sl' => array('sl_SI'),
      'tr' => array('tr_TR'),
    );

    // Check if current locale matches any supported language
    foreach ($supported_languages as $lang_code => $locales) {
      if (in_array($wp_locale, $locales, true)) {
        return $lang_code;
      }
    }

    // Check for partial matches (e.g., 'de' from 'de_DE_formal')
    $wp_lang_code = substr($wp_locale, 0, 2);
    if (array_key_exists($wp_lang_code, $supported_languages)) {
      return $wp_lang_code;
    }

    // Default to English if no match found
    return 'en';
  }

  /**
   * Get API base URL for a given language.
   *
   * @param string $language The language code.
   * @return string The API domain base URL.
   */
  public static function get_api_base_url($language = 'en') {
    $language = sanitize_text_field((string) $language);

    $domain_map = array(
      'de' => 'https://www.meinturnierplan.de',
      'en' => 'https://tournamentbase.co.uk',
      'fr' => 'https://tournoiplus.fr',
      'pl' => 'https://turniej.pl',
      'es' => 'https://torneo.es',
      'it' => 'https://torneo.it',
      // Slovenian and Turkish should fall back to the German domain.
      'sl' => 'https://www.meinturnierplan.de',
      'tr' => 'https://www.meinturnierplan.de',
    );

    if (isset($domain_map[$language])) {
      return $domain_map[$language];
    }

    return 'https://www.meinturnierplan.de';
  }

  /**
   * Build JSON endpoint URL for a tournament and language.
   *
   * @param string $tournament_id The tournament ID.
   * @param string $language The language code.
   * @return string The full JSON endpoint URL.
   */
  public static function build_tournament_json_url($tournament_id, $language = 'en') {
    return self::get_api_base_url($language) . '/json/json.php?id=' . rawurlencode($tournament_id);
  }

  /**
   * Render shortcode generator interface
   *
   * This creates a reusable shortcode generator UI with copy functionality,
   * success messaging, and optional warning messages.
   *
   * @param string $shortcode The generated shortcode string
   * @param string $tournament_id Optional. Tournament ID for validation messaging
   * @param array $config Optional configuration array with keys:
   *   - 'field_id': ID for the textarea field (default: 'mtrn_shortcode_field')
   *   - 'copy_button_id': ID for the copy button (default: 'mtrn_copy_shortcode')
   *   - 'success_message_id': ID for success message (default: 'mtrn_copy_success')
   *   - 'field_prefix': Prefix for field selectors (default: 'mtrn_')
   *   - 'shortcode_updater_callback': Name of JavaScript function to call for live updates
   */
  public static function render_shortcode_generator($shortcode, $tournament_id = '', $config = array()) {
    $defaults = array(
      'field_id' => 'mtrn_shortcode_field',
      'copy_button_id' => 'mtrn_copy_shortcode',
      'success_message_id' => 'mtrn_copy_success',
      'field_prefix' => 'mtrn_',
      'shortcode_updater_callback' => 'updateShortcode'
    );
    $config = array_merge($defaults, $config);

    echo '<div class="mtrn-generated-shortcode-wrapper">';
    echo '<label class="mtrn-generated-shortcode__label" for="' . esc_attr($config['field_id']) . '">' . esc_html__('Generated Shortcode:', 'meinturnierplan') . '</label>';
    echo '<textarea class="mtrn-generated-shortcode__field" id="' . esc_attr($config['field_id']) . '" readonly>' . esc_textarea($shortcode) . '</textarea>';
    echo '</div>';

    echo '<button type="button" id="' . esc_attr($config['copy_button_id']) . '" class="mtrn-generated-shortcode__btn button button-secondary">';
    echo '<span class="mtrn-generated-shortcode__btn-icon dashicons dashicons-admin-page"></span>';
    echo esc_html__('Copy Shortcode', 'meinturnierplan');
    echo '</button>';

    echo '<div id="' . esc_attr($config['success_message_id']) . '" class="mtrn-generated-shortcode__copy-success">';
    echo '<span class="mtrn-generated-shortcode__copy-success-icon dashicons dashicons-yes-alt"></span> ';
    echo esc_html__('Shortcode copied to clipboard!', 'meinturnierplan');
    echo '</div>';

    if (empty($tournament_id)) {
      echo '<div class="mtrn-generated-shortcode__message mtrn-generated-shortcode__message--warning">';
      echo '<strong>' . esc_html__('Note:', 'meinturnierplan') . '</strong> ';
      echo esc_html__('Enter a Tournament ID above to display live tournament data.', 'meinturnierplan');
      echo '</div>';
    }

    // Add reusable JavaScript for copy functionality and field listeners
    self::render_shortcode_javascript($config);
  }

  /**
   * Render JavaScript for shortcode generator functionality
   *
   * This enqueues the shortcode generator JavaScript file and localizes configuration.
   *
   * @param array $config Configuration array from render_shortcode_generator
   */
  public static function render_shortcode_javascript($config) {
    // Enqueue the shortcode generator script
    wp_enqueue_script(
      'mtrn-shortcode-generator',
      plugins_url('assets/js/shortcode-generator.js', dirname(__FILE__)),
      array('jquery'),
      MTRN_PLUGIN_VERSION,
      true
    );

    // Localize script with configuration
    wp_localize_script('mtrn-shortcode-generator', 'mtrnShortcodeConfig', array(
      'fieldId' => $config['field_id'],
      'copyButtonId' => $config['copy_button_id'],
      'successMessageId' => $config['success_message_id'],
      'fieldPrefix' => $config['field_prefix'],
      'updateCallback' => $config['shortcode_updater_callback']
    ));
  }

  /**
   * Render the group field
   *
   * Prints only the saved choice; the admin script fills in the tournament's
   * groups, so the page never waits for the service.
   *
   * @param array $meta_values Array containing tournament_id and group values
   * @param string $field_prefix Optional. Prefix for field names. Default 'mtrn_'.
   * @param string $context Optional. Context: 'matches' or 'tables'. Default 'tables'. Only 'matches' shows "All Matches" option.
   */
  public static function render_conditional_group_field($meta_values, $field_prefix = 'mtrn_', $context = 'tables') {
    $saved_group = (string) $meta_values['group'];
    $options = array();

    if ($context === 'matches') {
      $options[''] = __('All Matches', 'meinturnierplan');
    } elseif ($saved_group === '') {
      $options[''] = __('Default', 'meinturnierplan');
    }

    if ($saved_group === '90') {
      $options['90'] = __('Final Round (saved)', 'meinturnierplan');
    } elseif ($saved_group !== '') {
      /* translators: %s is the saved group name */
      $options[$saved_group] = sprintf(__('Group %s (saved)', 'meinturnierplan'), $saved_group);
    }

    self::render_tournament_select(array(
      'field_id'     => $field_prefix . 'group',
      'row_id'       => $field_prefix . 'group_field_row',
      'refresh_id'   => $field_prefix . 'refresh_groups',
      'hidden'       => (string) $meta_values['tournament_id'] === '',
      'label'        => __('Group', 'meinturnierplan'),
      'options'      => $options,
      'value'        => $saved_group,
      'refresh_text' => __('Refresh Groups', 'meinturnierplan'),
      'description'  => __('Select a group to display from this tournament. Click refresh to update groups from server. Please note that some tournaments do not have groups.', 'meinturnierplan'),
    ));
  }

  /**
   * Render the participant field. Like the group field it prints only the
   * saved choice.
   *
   * @param array $meta_values Array containing tournament_id and participant values
   * @param string $field_prefix Optional. Prefix for field names. Default 'mtrn_'.
   */
  public static function render_conditional_participant_field($meta_values, $field_prefix = 'mtrn_') {
    $saved_participant = isset($meta_values['participant']) && (string) $meta_values['participant'] !== '' ? (string) $meta_values['participant'] : '-1';
    $options = array('-1' => __('All', 'meinturnierplan'));

    if ($saved_participant !== '-1') {
      /* translators: %s is the saved team name */
      $options[$saved_participant] = sprintf(__('Team %s (saved)', 'meinturnierplan'), $saved_participant);
    }

    self::render_tournament_select(array(
      'field_id'     => $field_prefix . 'participant',
      'row_id'       => $field_prefix . 'participant_field_row',
      'refresh_id'   => $field_prefix . 'refresh_participants',
      'hidden'       => false,
      'label'        => __('Participant', 'meinturnierplan'),
      'options'      => $options,
      'value'        => $saved_participant,
      'refresh_text' => __('Refresh Participants', 'meinturnierplan'),
      'description'  => __('Select a participant (team) to filter matches. Select "All" to display matches for all participants. Click refresh to update participants from server.', 'meinturnierplan'),
    ));
  }

  /**
   * A select the admin script fills with tournament data, plus its refresh button
   */
  private static function render_tournament_select($args) {
    echo '<tr id="' . esc_attr($args['row_id']) . '"' . ($args['hidden'] ? ' class="mtrn-field-hidden"' : '') . '>';
    echo '<th scope="row"><label for="' . esc_attr($args['field_id']) . '">' . esc_html($args['label']) . '</label></th>';
    echo '<td>';
    echo '<div class="mtrn-group-field-wrapper">';
    echo '<select id="' . esc_attr($args['field_id']) . '" name="' . esc_attr($args['field_id']) . '" class="regular-text">';
    foreach ($args['options'] as $value => $label) {
      echo '<option value="' . esc_attr($value) . '"' . selected((string) $value, $args['value'], false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
    echo '<button type="button" id="' . esc_attr($args['refresh_id']) . '" class="button button-secondary mtrn-refresh-button" aria-label="' . esc_attr($args['refresh_text']) . '" title="' . esc_attr($args['refresh_text']) . '">';
    echo '<span class="dashicons dashicons-update-alt" aria-hidden="true"></span>';
    echo '<span class="screen-reader-text">' . esc_html($args['refresh_text']) . '</span>';
    echo '</button>';
    echo '</div>';
    echo '<p class="description">' . esc_html($args['description']) . '</p>';
    echo '</td>';
    echo '</tr>';
  }
}
