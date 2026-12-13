=== Acme Demo Setup ===

Contributors: acmethemes, codersantosh
Tags: advanced import, demo import, dummydata, acmethemes, oneclick demo import
Requires at least: 6.5
Tested up to: 7.2
Stable tag: 2.1.4
Requires PHP: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Easily set up your site with dummy data. Import settings, widgets, and content in one click using Advanced Import.

== Description ==

Setup your site theme from [Acme Themes](https://www.acmethemes.com/) site with template library dummy data easily. Import settings, widgets and content with one click. Acme Demo Setup requires [Advanced Import](https://wordpress.org/plugins/advanced-import/) Plugin to work normally.

While you use Acme Demo Setup to import demo starter site, Images and demo files are fetches from respected theme Demo Sites form Acme Themes. This helps you to import starter dmeo site with a single click. You must accept [terms](https://www.acmethemes.com/terms-and-conditions/) and [privacy](https://www.acmethemes.com/privacy-policy/) to use Acme Demo Setup Plugin.

== Installation ==

= From your WordPress dashboard =

1. Visit 'Plugins > Add New'
2. Search for 'acme-demo-setup'
3. Activate Acme Demo Setup from Appearance > Plugins
4. Go to the Appearance -> Demo Import
5. Use available demo import

= From WordPress.org =

1. Download acme-demo-setup.zip
2. Upload the 'acme-demo-setup' directory to your '/wp-content/plugins/' directory, using your favorite method (ftp, sftp, scp, etc...)
3. Activate acme-demo-setup from your Appearance > Plugins page.
4. Go to the Appearance -> Demo Import
5. Use available demo import

== Frequently Asked Questions ==

= I have activated the plugin. Where to find the plugin page to import data? =

You will find the import page in *wp-admin -> Appearance -> Demo Import*.

= Got the issues on the plugin? =

If you have the issues on the plugin [Visit Support Page](https://wordpress.org/support/plugin/acme-demo-setup), so that we can solve the issues. 


== Screenshots ==

1. Acme Demo Setup

== Changelog ==

= 2.1.4 – 2026-12-12 =
* Fixed: Escaped admin notice and welcome text output; redirect handling separated from exit.

= 2.1.3 – 2026-12-09 =
* Fixed: Theme detection now matches AcmeThemes authors case- and format-insensitively ("Acme Themes" display-name themes now activate the integration instead of silently doing nothing).
* Security: Demo-catalog REST endpoint validates the theme slug (invalid values return a 400 JSON error instead of an empty success response) and case-normalizes known slugs.
* Fixed: Demo list registration uses the filter (not the action alias) Advanced Import actually applies, with a guard against non-array values from other plugins in the chain.
* Fixed: Getting Started button no longer redirects to an undefined URL when the installer response has no redirect target.
* Fixed: Screenshot alt attribute on the demo import screen is now actually output; missing text domain corrected.
* Changed: Demo preview links now use the canonical https://demo.acmethemes.com host.
* Changed: Minimum requirements declared honestly — WordPress 6.5+ and PHP 7.2+ for this plugin (previously WordPress 4.8 / PHP 5.6.20). Note the Advanced Import-powered import flow additionally requires Advanced Import 2.0.0+, which itself requires PHP 7.4+. Tested up to WordPress 7.2.
* Added: uninstall.php removes the activation redirect option; GPLv2 license file included; translation template shipped.

= 2.1.2 =
* Added: Tested with the latest WordPress.
* Fixed: Resolved issue with translation function preload

= 2.1.1 =
* Updated : Latest version test

= 2.1.0 =
* Added:    Plugin link to Import.
* Added:    Requires Plugins.
* Updated : Latest version test

= 2.0.9 =
* Updated : Latest version test

= 2.0.8 =
* Updated : Latest version test
* Fixed : Some Plugin installation

= 2.0.7 =
* Updated : Latest version test

= 2.0.6 =
* Updated : Added: WordPress 5.8 compatibility
* Fixed : Some Plugins Slugs for Advanced Demo Import

= 2.0.5 =
* Updated : Latest version test
* Updated : Minor Changes

= 2.0.4 =
* Updated : Latest version test

= 2.0.3 =
* Fixed : Weblog demo url
* Fixed : Restapi notice

= 2.0.2 =
* Added : Online Shop Demos
* Added : Online Shop Pro Demos

= 2.0.1 =
* all screenshot image jpeg
* optimized image size
* api added for acmethemes demo
* Minor changes

= 2.0.0 =
* Rewriting plugin using Advanced Import

= 1.0.7 =
* Fixed : Alternative File extension checker

= 1.0.6 =
* Fixed : Memory Limit on parser

= 1.0.5 =
* Fixed : Text Domain
* Added : Error

= 1.0.4 =
* Fixed : undefined function ZipArchive on some hosting

= 1.0.3 =
* Update : Read Me

= 1.0.2 =
* Fixed issue with Menu import in PHP 7

= 1.0.1 =
* Implement ajax to import

= 1.0.0 =
* Initial Release