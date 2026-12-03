=== HI Theme Toolkit ===
Contributors: hawaiido
Tags: toolkit, theme, custom post type, acf, developer
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 3.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A developer toolkit for WordPress themes — ACF blocks, custom post types, taxonomies, REST API, and utility services.

== Description ==

HI Theme Toolkit gives developers a structured foundation for building robust, maintainable WordPress themes. Rather than reinventing common patterns on every project, WP Theme Toolkit provides a consistent architecture out of the box.

**Features:**

* Abstract base models for posts, pages, media, galleries, and custom post types
* ACF-powered block and option page registration
* Custom post type and taxonomy scaffolding
* REST API routing with token-based authentication
* Block patterns from HTML partials: theme pattern category, layout lock for non-administrators, resync of existing patterns
* Media categories: hierarchical checklist in the media modal and bulk edit in the Media Library list view
* Utility services: asset loading (Vite), menus, navigation, image resizing (WebP), cookie consent
* Google Calendar integration with admin dashboard, configurable sync settings (API key, Calendar ID, interval, date range, max events), and live connection testing
* WordPress CPT-to-calendar mapping: link any public custom post type with an ACF date field (including dates inside repeaters) to calendar events
* WooCommerce optional support
* Maintenance mode view
* Gravity Forms integration helpers
* WPML compatibility helpers

This plugin is designed to work alongside a custom theme, not replace it. It is intended for developers building bespoke WordPress themes.

To start a new project, use the official boilerplate: [wordpress-toolkit-boilerplate](https://github.com/Hawaii-Interactive-CH/wordpress-toolkit-boilerplate)

== Installation ==

1. Upload the `wordpress-toolkit-plugin` folder to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugin screen directly.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. The toolkit registers its services automatically on `init`. Configure your theme to extend the base models and register your blocks, CPTs, and taxonomies.

== Frequently Asked Questions ==

= Does this plugin work without ACF? =

Some features (block registration, option pages) require Advanced Custom Fields (ACF) or ACF Pro. The plugin will not throw fatal errors if ACF is absent, but those features will be unavailable.

= Does this plugin work without a custom theme? =

HI Theme Toolkit is designed to complement a custom theme. It will activate on any theme but most features are only useful when your theme extends the provided base models.

= Is WooCommerce support enabled by default? =

No. WooCommerce support is disabled by default and can be enabled via the plugin configuration file.

= The plugin was deactivated after an update. What happened? =

If the plugin was installed from a GitHub zip, its folder is `wordpress-toolkit-plugin-main`. The WordPress.org update installs it in the `hi-theme-toolkit` folder and WordPress deactivates the old path. Reactivate **HI Theme Toolkit** in the **Plugins** screen (or `wp plugin activate hi-theme-toolkit`). Settings are stored in the database and are kept.

To avoid it, rename the folder before updating: deactivate the plugin, rename `wp-content/plugins/wordpress-toolkit-plugin-main` to `wp-content/plugins/hi-theme-toolkit`, then activate it again.

== External Services ==

This plugin may connect to the following external services depending on your configuration:

* **Google Calendar API** — used by `GoogleCalendarSource` to fetch calendar events. This connection is only made when the Google Calendar integration is configured and active. See [Google's Privacy Policy](https://policies.google.com/privacy).

No data is sent to any external service by default. External connections are opt-in and initiated by your theme code.

== Third-Party Libraries ==

This plugin includes the following third-party libraries:

* **Highlight.js** v11.12.0 — Syntax highlighter by Josh Goebel and contributors, used in the admin Docs page to highlight code blocks. Licensed under the BSD 3-Clause License. [Source](https://github.com/highlightjs/highlight.js). Bundled locally in `admin/assets/`, no external request is made.

== Screenshots ==

1. Documentation viewer — browse Markdown docs from the plugin's `/docs` folder, organized by section with collapsible categories.
2. Toolkit dashboard — theme details, maintenance mode toggle, cookie consent, Google Calendar, and file upload size settings.
3. Hide menu items — clean up the WordPress admin sidebar for clients by toggling off unused menu entries.
4. Model manager — enable/disable registered custom post types and scaffold new CPT model files directly from the admin.
5. API Authentication — generate an encryption key, create a master token, manage transient token expiry, and configure IP whitelisting.
6. WebP optimization — test results showing files created and space saved, with a bulk rebuild tool that queues all images for background cron processing.
7. Link WordPress Events — map any public custom post type and its ACF date field (including repeater sub-fields) to calendar events, with a count of all available fields.
8. Calendar dashboard — at-a-glance status of Google Calendar and WordPress Events sync, published event count, last sync time, and quick-action buttons.
9. Calendar Settings — Google Calendar configuration: API key, Calendar ID, sync interval, maximum events, and past/future date-range offsets.

== Changelog ==

= 3.1.0 =
* Feat: Block patterns — Pattern model, theme pattern category, option to show only the toolkit patterns in the editor
* Feat: Block patterns — HTML partials converted to blocks (data-name, data-placeholder, data-acf, data-field, data-locked)
* Feat: Block patterns — layout lock for non-administrators, with editor styles
* Feat: Block patterns — resync existing patterns from their partial (admin button, pattern selection, preview, content kept, revisions)
* Feat: Media categories — bulk add to, replace or remove from categories in the Media Library list view
* Fix: Media categories — the Attachment details free text field is replaced by a checklist like the Edit Media box (All Categories / Most Used tabs, add new category, multiple categories)
* Fix: Animated GIF and WebP images are served as the original instead of a static WebP resized image
* Compatibility: Tested up to WordPress 7.2 and PHP 8.6
* Compatibility: Block styles loaded in the Customizer widgets editor
* Compatibility: Cookie consent banner no longer depends on jQuery
* Compatibility: Removed unused media category filter script

= 3.0.0 =
* Security: Encryption key is now stored in wp_options — no longer writes to wp-config.php
* Security: Fixed bug where get_encryption_key() returned a boolean instead of the actual key value
* Security: All inline &lt;script&gt; and &lt;style&gt; tags replaced with wp_add_inline_script() and wp_add_inline_style()
* Security: Nonce protection added across admin form submissions
* Security: Improved data sanitization and output escaping throughout
* Security: Removed third-party update checker
* Feat: Block model — new ACF helpers: acf_media(), acf_file(), acf_post(), acf_page(), acf_publication()
* Compatibility: Full WordPress coding standards compliance across all models, controllers, and services
* Compatibility: Removed unused vendor/jb-fly library
* Compatibility: Added if(!defined()) guards for all plugin constants
* Compatibility: Plugin name and text domain unified to wordpress-toolkit-plugin
* Compatibility: Disclosed Highlight.js external CDN usage in readme.txt
* Docs: English translation of internal documentation and file names
* Docs: GPL license file added
* Docs: Code conventions documented

= 2.1.6 =
- Add calendar CPT handling
- Add WPML support for calendar events and upcoming period sorting
- Add ACF helper functions for blocks

= 2.1.5 =
* Security: Added nonce protection
* Security: Improved data sanitization

= 2.1.4 =
* Feat: Add `add_columns()` helper to CustomPostType for admin list columns with sorting support
* Feat: Add `remove_columns()` helper to CustomPostType to hide admin list columns
* Feat: Add `MainService::customize_login()` to customize wp-login.php logo, background and button color

= 2.1.3 =
* Fix: Better WebP conversion

= 2.0.0 =
* Feat: Add Google Calendar integration
* Feat: Convert PNG to WebP using WP cron

= 1.9.2 =
* Fix: Remove duplicate cookie register by default

= 1.9.1 =
* Fix: Correct asset paths for fonts

= 1.9.0 =
* Feat: Rewrite assets loading to use Vite

= 1.8.4 =
* Fix: Block CSS

= 1.8.3 =
* Fix: Typo in import

= 1.8.2 =
* Fix: Correctly load block themes in editor

= 1.8.1 =
* Fix: Exclude SVG, AVIF, HEIC, HEIF from image resize

= 1.8.0 =
* Feat: Add support for wp-i18n in JS scripts

= 1.7.3 =
* Fix: CPT creation

= 1.7.2 =
* Fix: Asset URL path for block.css

= 1.7.1 =
* Fix: Add blocks.css to display custom block styles in admin

= 1.7.0 =
* Feat: Add category support for media files

= 1.6.6 =
* Fix: Remove default custom CPT, keep only those defined in the theme

= 1.6.5 =
* Fix: Typo

= 1.6.3 =
* Fix: SVG size processing

= 1.6.0 =
* Feat: Add WebP support for image upload
* Feat: Add menu service to manage menus programmatically

= 1.5.1 =
* Fix: Get template

= 1.5.0 =
* Feat: Add REST API authentication

= 1.4.1 =
* Fix: Gravity Forms notifications builder

= 1.4.0 =
* Feat: Allow max upload size update from admin

= 1.3.5 =
* Update: Gravity Forms fields — added select, radio, checkbox format

= 1.3.0 =
* Update: Cookie consent banner message

= 1.2.10 =
* Fix: Missing class import check and return value of jsonSerialize

= 1.2.0 =
* Feat: Add cookie consent banner

= 1.1.0 =
* Feat: Event model update with default ACF fields

= 1.0.6 =
* Feat: Add local documentation generated from local markdown files
* Fix: Better local Vite detection, avoid using Vite in production and staging environments

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 3.1.0 =
Installed from GitHub (folder wordpress-toolkit-plugin-main)? The update moves the plugin to the hi-theme-toolkit folder and deactivates it: reactivate HI Theme Toolkit right after updating. Settings are kept.

= 3.0.0 =
Major release. Full WordPress coding standards compliance, security overhaul (encryption key no longer modifies wp-config.php), and new ACF helpers for the Block model. Review your theme's Block subclasses after upgrading.

= 2.1.5 =
Security improvements: nonce protection and data sanitization added. Update recommended for all users.
