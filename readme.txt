=== MeinTurnierplan ===
Contributors: meinturnierplan, ramzesimus
Tags: tournament, sports, table, matches, standings
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display tournament tables and match lists using custom post types, supporting Gutenberg blocks, widgets, and shortcodes.

== Description ==

MeinTurnierplan allows you to display tournament tables and match schedules from the MeinTurnierplan language-specific service domains on your WordPress site. Perfect for sports clubs, leagues, and tournament organizers who want to showcase standings, rankings, and match schedules on their WordPress website.

== External Services ==

**MeinTurnierplan Service (Language Mirrors)**

This plugin uses language-specific service domains for both displaying tournament content and retrieving tournament configuration data.

**Domain selection by language:**

* German (`de`) -> `https://www.meinturnierplan.de`
* English (`en`) -> `https://tournamentbase.co.uk`
* French (`fr`) -> `https://tournoiplus.fr`
* Polish (`pl`) -> `https://turniej.pl`
* Spanish (`es`) -> `https://torneo.es`
* Italian (`it`) -> `https://torneo.it`
* Slovenian (`sl`) -> fallback `https://www.meinturnierplan.de`
* Croatian (`hr`) -> fallback `https://www.meinturnierplan.de`
* Turkish (`tr`) -> fallback `https://www.meinturnierplan.de`

**What it does:**

1. **Frontend Display (Public-Facing):**
   - Displays tournament tables and match schedules to site visitors via iframe embeds
   - **Endpoints Used:**
    * `https://{language-domain}/displayTable.php` (for tournament standings)
    * `https://{language-domain}/displayMatches.php` (for match schedules)
   - **When:** When a visitor loads a page with tournament content (shortcode, block, or widget)

2. **Admin Configuration (Admin Area Only):**
   - Provides tournament structure data via JSON API to help administrators configure displays
   - **Endpoint Used:**
    * `https://{language-domain}/json/json.php` (tournament structure data)
   - **When:** Only in the WordPress admin area, for users who can edit posts, when:
     * The settings of a saved table or match list are opened, or a Tournament ID is entered there
     * A "Refresh Groups" or "Refresh Participants" button is clicked
     * A Tournament ID is entered in, or selected with, one of the blocks in the block editor
   - **What it retrieves:**
     * Tournament name
     * Tournament groups/divisions structure
     * Team lists and names
     * Tournament options (showCourts, showGroups, showReferees, finalMatches)
   - **Purpose:**
     * Auto-populate group selection dropdowns in admin interface
     * Determine which features are available for the tournament
     * Report a Tournament ID that does not exist
   - **Data cached:** Retrieved data is cached for 15 minutes to minimize API calls
   - **NOT used on frontend:** JSON API is only contacted from WordPress admin area, never from public-facing pages

* **Data Sent:** Tournament ID only (no personal data, no user information)
* Legal notice and privacy policy of the service: German service at `https://hilfe.meinturnierplan.de/impressum/` and `https://hilfe.meinturnierplan.de/datenschutzbestimmungen/`, English service at `https://help.tournamentbase.com/legal-notice/` and `https://help.tournamentbase.com/privacy-policy/` (every service domain links there from `/imprint.php`)

**What the Embedded Widgets Collect:**

The embedded widgets:

* **NO tracking scripts** - The embedded widgets do not use Google Analytics or any other analytics services
* **NO cookies** - The widgets do not set any cookies in users' browsers
* **NO third-party resources** - The widgets only load CSS styling from the selected service domain (no Google Fonts, AdSense, or other external services)
* **Communication:** The widgets only use JavaScript to send iframe dimensions to your page for proper display sizing (via postMessage API)

**What Data May Be Collected:**

When users view embedded tournament content, the selected service domain's web server may automatically log:

* IP addresses (standard web server logs)
* Browser type and version (from User-Agent header)
* Referrer URL (your website where the widget is embedded)
* Access timestamp

This is standard web server logging and does not involve cookies, tracking scripts, or persistent user identification.

== Privacy Notice ==

**This plugin itself does not:**

* Track users
* Collect personal data
* Use cookies or localStorage
* Send personal or sensitive data to any server

**Data Transmission:**
The only data sent by this plugin is the Tournament ID to the selected service domain when you explicitly add tournament content (via shortcode, block, or widget) to display on your pages.

**Embedded Widget Behavior:**
The embedded widgets from the selected service domain:

* Do NOT use tracking scripts (no Google Analytics in widgets)
* Do NOT set cookies
* Do NOT load third-party services (no Google Fonts, AdSense, etc.)
* Only communicate iframe dimensions back to your page for proper display

**Standard Web Server Logging:**
Like any web resource, the selected service domain's servers may log standard HTTP request data (IP address, browser type, referrer, timestamp) when serving the embedded content. This is standard practice for all web servers and does not involve user tracking or cookies.

**No Consent Required:**
Because the embedded widgets do not use cookies, tracking scripts, or persistent user identification, no additional cookie consent is required beyond standard web server logging disclosure in your privacy policy.

= Available Languages =

The plugin is available in the following languages:

* English
* German (Deutsch)
* Spanish (Español)
* French (Français)
* Italian (Italiano)
* Polish (Polski)
* Croatian (Hrvatski)
* Slovenian (Slovenščina)
* Turkish (Türkçe)

= Key Features =

**Two Custom Post Types:**

* **Tournament Tables** - Display standings, rankings, and statistics
* **Match Lists** - Display scheduled matches and results

**Multiple Display Methods:**

* **Gutenberg Blocks** - Both tables and matches, with a live preview in the editor. Select a saved table or match list, or just enter a Tournament ID and optionally reuse the style of a saved one
* **Shortcodes** - `[mtrn-table]` and `[mtrn-matches]` with extensive customization options
* **Widgets** - Legacy widget support for both content types

**Extensive Customization:**

* Control colors, fonts, borders, and spacing
* Toggle visibility of specific columns (wins, losses, logos, etc.)
* Customize styling options (colors, fonts, spacing)
* Real-time preview while editing in the admin area

**Additional Features:**

* External integration with tournament management systems via IDs
* Responsive design - Mobile-friendly styling with automatic adjustments
* Live preview in the admin area
* Automatic display on single custom post type pages

= Usage =

After activation, navigate to **Tournament Tables** or **Tournament Match Lists** in the admin menu to create your first content. You can then display your content using:

1. **Gutenberg Blocks** - Add the Tournament Table or Tournament Match List block to any post or page
2. **Shortcodes** - Use `[mtrn-table id="123"]` or `[mtrn-matches id="456"]`
3. **Widgets** - Add the Tournament Table or Tournament Match List widget to any widget area
4. **Automatic Display** - Visit single tournament table or match list pages directly

= Shortcode Examples =

**Tournament Table:**

* `[mtrn-table id="external-id"]`
* `[mtrn-table post_id="123"]`
* `[mtrn-table id="external-id" lang="de" group="1"]`

**Matches:**

* `[mtrn-matches id="external-id"]`
* `[mtrn-matches post_id="456"]`
* `[mtrn-matches id="external-id" lang="de" group="1"]`

= Links =

* [GitHub Repository](https://github.com/AL1337/meinturnierplan)
* [Plugin Website](https://www.meinturnierplan.de)

== Installation ==

= Automatic Installation =

1. Log in to your WordPress admin panel
2. Navigate to **Plugins > Add New**
3. Search for "MeinTurnierplan"
4. Click "Install Now" and then "Activate"

= Manual Installation =

1. Download the plugin zip file
2. Log in to your WordPress admin panel
3. Navigate to **Plugins > Add New > Upload Plugin**
4. Choose the downloaded zip file and click "Install Now"
5. Activate the plugin through the **Plugins** menu in WordPress

= After Activation =

1. Navigate to **Tournament Tables** or **Tournament Match Lists** in the admin menu
2. Click **Add New Tournament Table** or **Add New Tournament Match List** to create your first tournament table or match list
3. Configure settings and styling options
4. Use the preview section to see changes in real-time
5. Publish and display using blocks, shortcodes, or widgets

== Frequently Asked Questions ==

= Where do I find my Tournament ID? =

The tournament pages on the MeinTurnierplan service no longer show the Tournament ID in the page address (a tournament URL now looks like `https://www.meinturnierplan.de/c/{code}/{tournament-name}/`, which does not contain the ID). To get the ID:

1. Open your tournament page on the service website (e.g. meinturnierplan.de)
2. Click the **Share on...** button
3. In the dialog that opens, find the **Tournament ID – Copy ID** entry at the bottom — it shows the ID
4. Click the copy icon to copy the ID, then paste it into the Tournament ID field in the plugin settings or use it as the `id` shortcode attribute

= How do I display a tournament table? =

You have several options:
1. Use the Gutenberg block: Add the "Tournament Table" block to any post or page, then select a saved table or enter a Tournament ID
2. Use the shortcode: `[mtrn-table post_id="123"]` (replace 123 with your table's post ID)
3. Use the widget: Go to Appearance > Widgets and add the "Tournament Table" widget
4. Visit the single post page directly - content displays automatically

= How do I customize the appearance? =

Each tournament table and match list has extensive customization options in the admin area:
* Configure colors (text, background, borders, hover states)
* Adjust font sizes for headers and content
* Control spacing (padding, margins)
* Toggle visibility of specific columns or information
* Use the live preview to see changes instantly

To use the same look for several tournaments, set it up once in a table or match list. Then enter the other Tournament IDs in the blocks and choose that table or match list under **Style** in the block sidebar.

= What are the shortcode attributes? =

**Tournament Table Shortcode Attributes:**

Common:
* `id` - External tournament ID
* `post_id` - WordPress post ID
* `lang` - Language code (en, de, etc.); defaults to the language saved on `post_id`, otherwise en
* `group` - Group to display: 1 for the first group, 2 for the second and so on, or 90 for the final round
* `width` - Override table width
* `height` - Override table height

Styling:
* `s-size` - Font size (default: 9)
* `s-sizeheader` - Header font size (default: 10)
* `s-color` - Text color (hex without #)
* `s-maincolor` - Main/accent color (default: 173f75)
* `s-padding` - Table padding (default: 2)
* `s-innerpadding` - Inner cell padding (default: 5)
* `s-bgcolor` - Background color with opacity (8-char hex)
* `s-logosize` - Logo size (default: 20)
* `s-bcolor` - Border color (default: bbbbbb)
* `s-bsizeh` - Horizontal border size (default: 1)
* `s-bsizev` - Vertical border size (default: 1)

Display Options:
* `sw` - Suppress wins/losses/draws (1 to hide)
* `sl` - Suppress logos (1 to hide)
* `sn` - Suppress number of matches (1 to hide)
* `bm` - Projector/presentation mode (1 to enable)
* `nav` - Enable group navigation (1 to enable)
* `s-wrap` - Responsive layout: wrap long names and allow horizontal scrolling on narrow screens (true to enable)

**Matches Shortcode Attributes:**

Common:
* `id` - External tournament ID
* `post_id` - WordPress post ID
* `lang` - Language code (en, de, etc.); defaults to the language saved on `post_id`, otherwise en
* `group` - Group to display: 1 for the first group, 2 for the second and so on, or 90 for the final round (omit for all matches)
* `participant` - Number of a participant (team) as shown in the tournament, to list only that team's matches (omit or -1 for all)
* `gamenumbers` - Single match number (e.g. 8) or a range (e.g. 2-7)

Display Options:
* `si` - Suppress match numbers (1 to hide)
* `sf` - Suppress court information (1 to hide)
* `st` - Suppress match times (1 to hide)
* `sg` - Suppress group information (1 to hide)
* `sr` - Suppress referee information (1 to hide)
* `se` - Suppress extra-time results in final matches (1 to hide)
* `sp` - Suppress penalty-shootout results in final matches (1 to hide)
* `sh` - Suppress headlines in final matches (1 to hide)
* `bm` - Projector/presentation mode (1 to enable)
* `s-wrap` - Responsive layout: wrap long names and allow horizontal scrolling on narrow screens (true to enable)

== Screenshots ==

1. Add a new Tournament Table.
2. Add a New Tournament Match List.
3. Preview of the Tournament Table in the backend.
4. Preview of the Tournament Match List in the backend.

== Changelog ==

= 1.5.0 =
* New - The blocks accept a Tournament ID directly, with language and group. A saved table or match list is only needed for custom styling
* New - A tournament shown by its ID can reuse the look of a saved table or match list, chosen under "Style" in the block sidebar
* New - The blocks show the real table or match list in the editor instead of a select box
* New - A wrong Tournament ID is reported next to the field. For a valid one the tournament's name is shown
* Tweak - The edit screens open without waiting for the tournament service; groups, participants and options are loaded afterwards
* Tweak - The live preview sends one request per change instead of several
* Tweak - Tournament data is cached once per tournament instead of three times per language, still for 15 minutes
* Tweak - Loading tournament data and previews in the admin area requires the permission to edit posts
* Tweak - A preview that is taller than the window scrolls inside its box on the edit screens, and keeps its position when an option changes
* Fix - Switching a saved group, participant or match number back to "all" is reflected in the live preview
* Fix - The placeholder icon of an embed without a Tournament ID no longer fills the page
* Fix - The preview on the edit screens no longer covers the settings on medium-sized windows, and its heading stays visible below the admin bar
* Fix - Tables and match lists with "Responsive Layout" no longer leave empty space below them in wide columns
* Fix - Deleting the plugin also removes the settings of its widgets
* Dev - The admin-ajax actions were replaced by REST routes under `meinturnierplan/v1`; `MTRN_Tournament_Data` is the only class that calls the tournament service. Shortcodes, attributes, meta keys, block names and widget ids are unchanged

= 1.4.0 =
* Fix - The single-post view of a table or match list converts colour opacity exactly like the shortcode, blocks and widgets. On PHP 8.4 it produced slightly different alpha values for some opacities (for example 50 %).
* Fix - Tables and match lists whose post had no saved colours rendered black row backgrounds in blocks, widgets and `post_id` shortcodes; they now use the documented defaults
* Tweak - Blocks, widgets and `post_id` shortcodes start at the size saved by the admin preview, so the embed jumps less before it reports its real size
* Tweak - The generated shortcode lists its attributes in one consistent order, in the editor and in the saved post alike
* Tweak - Headline font size and paddings, width and height are stored as numbers
* Tweak - The block editor labels of the two blocks are translatable
* Dev - Internal restructuring: every option is defined once in `MTRN_Options`. The per-type renderer, shortcode, block, widget, meta box, AJAX and post type classes were replaced by `MTRN_Embed_Renderer`, `MTRN_Shortcodes`, `MTRN_Blocks`, `MTRN_Embed_Widget`, `MTRN_Admin_Meta_Boxes`, `MTRN_Ajax_Handler` and `MTRN_Post_Types`. Shortcodes, attributes, meta keys, block names, widget ids and AJAX actions are unchanged; behaviour is covered by golden tests

= 1.3.0 =
* Fix - Shortcodes that only pass `post_id` now also apply the styling and display options saved on that post (1.2.2 fixed this for the language and the Responsive setting only)
* Dev - Added automated checks: PHP syntax matrix, WordPress coding-standard sniffs, PHPUnit unit tests, Playwright tests for the embed resize script, Plugin Check and a tag-triggered WordPress.org deploy

= 1.2.2 =
* Fix - The "Responsive Layout" setting is now included in generated shortcodes and applied by the Tournament Table and Matches widgets
* Fix - `participant` is now an accepted `[mtrn-matches]` attribute, so copied shortcodes keep their participant filter
* Fix - Shortcodes that only pass `post_id` now use the language (and service domain) and the Responsive setting saved on that post
* Fix - Embeds no longer jump to the fallback height when another iframe (cookie banner, chat widget, ad) is added to the page later
* Fix - Corrected the iframe fallback text shown by clients that cannot render iframes
* Fix - Live preview no longer triggers PHP warnings for missing width/height fields
* Fix - Tournament data responses with an error status are no longer cached as empty results
* Fix - Dismissing the service notice via its close button is now remembered
* Fix - Conditional editor fields stay hidden after the service notice has been dismissed
* Tweak - Removed debug console output from the frontend and admin scripts
* Tweak - Uninstall now also removes cached tournament data, the service notice flag and trashed tables / match lists
* Docs - Corrected the matches display option descriptions (they suppress columns), the `group` attribute format and the service's legal / privacy links

= 1.2.1 =
* Tweak - WordPress 7.1 compatibility confirmed, bump "Tested up to" to 7.1
* Tweak - Update the English service domain from tournamentbase.com to tournamentbase.co.uk

= 1.2.0 =
* Feature - Add responsive layout option for tournament tables and match lists. When enabled, long names wrap and the embed scrolls horizontally instead of being clipped on narrow screens (e.g. mobile)
* Feature - Add new `s-wrap` shortcode attribute and a "Responsive" settings group with live preview for both post types
* Tweak - Load frontend embed styles on the public site (previously only enqueued in the admin)

= 1.1.1 =
* Tweak - Add compatibility with MeinTurnierplan tournament JSON schema v5 (keyed participants object, updated final ranking fields)
* Tweak - Improve detection of the final round in the admin widget settings across all tournament modes

= 1.1.0 =
* Tweak - WordPress 7.0 compatibility updates
* Tweak - Use language-specific domains for embeds and API requests
* Tweak - Update plugin description and readme with new features and external service information
* Tweak - Update translations

= 1.0.5 =
* Fix - Fixes German plugin description placement

= 1.0.4 =
* Tweak - Add German plugin description

= 1.0.3 =
* Fix - Update plugin version

= 1.0.2 =
* Localization - Update Spanish, French, Polish and Italian translations

= 1.0.1 =
* Localization - Add German, Spanish, French, Polish and Italian translations

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.5.0 =
* Blocks accept a Tournament ID directly and show a live preview in the editor. Faster edit screens and a clear message for a wrong Tournament ID. Existing content is displayed as before.

= 1.4.0 =
* Internal restructuring with behaviour-preserving tests, plus fixes for background colours, saved sizes and PHP 8.4 opacity rounding. Only code that referenced the plugin's PHP classes directly needs attention; see the changelog.

= 1.3.0 =
* Shortcodes that only pass `post_id` now apply every setting saved on that post. Includes the new automated test and release tooling for the project.

= 1.2.2 =
* Bug fixes: responsive setting in shortcodes and widgets, `participant` shortcode attribute, embed height jumps when other iframes load, and several admin fixes.

= 1.2.1 =
* WordPress 7.1 compatibility and the new tournamentbase.co.uk domain for English-language embeds and API requests.

= 1.2.0 =
* Adds an optional responsive layout for tables and match lists so embeds adapt to mobile screens via the new `s-wrap` attribute / "Responsive" setting.

= 1.1.1 =
* Adds support for the updated tournament data format (schema v5) and improves final-round detection in the widget settings.

= 1.1.0 =
* WordPress 7.0 compatibility improvements, language-specific service domains, and updated documentation/translations.


= 1.0.3 =
* Fixes incorrect plugin version

= 1.0.2 =
* Updated Spanish, French, Polish and Italian translations

= 1.0.1 =
* Added translations for multiple languages

= 1.0.0 =
Initial release of MeinTurnierplan. Display tournament tables and match schedules on your WordPress site.

== Development ==

The plugin follows WordPress coding standards and best practices:

* **Security** - Proper sanitization, validation, and nonce verification
* **Internationalization** - Full i18n support with text domain `meinturnierplan`
* **Modern WordPress** - Support for Gutenberg blocks and REST API
* **Clean Architecture** - Separation of concerns with dedicated classes for each feature
* **Object-Oriented** - Class-based structure with singleton pattern
* **AJAX Integration** - Real-time preview functionality

== Support ==

For issues, feature requests, and contributions, please visit:
[GitHub Repository](https://github.com/AL1337/meinturnierplan)
