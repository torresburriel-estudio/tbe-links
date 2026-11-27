=== TBE Links ===
Contributors: torresburriel
Tags: link in bio, links, social, accessibility, static page
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A self-hosted link-in-bio page managed from the WordPress dashboard. Fast, accessible and free of tracking.

== Description ==

TBE Links gives you a link-in-bio page on your own domain, such as example.com/links/, so you do not depend on a third-party service.

You edit the links from the dashboard. On every save the plugin publishes a static HTML page in a folder of your site, so visitors never load WordPress and the page opens instantly on a phone.

* Header with name, subtitle, description and logo.
* Links grouped in blocks, each with title, description, address, visibility and a featured option.
* Social network buttons and footer links.
* Three colours, with text colours worked out automatically to reach WCAG AA contrast.
* Optional UTM parameters for links to your own domains.
* History of the last 20 versions, one-click restore, and JSON backups.
* Built for WCAG 2.2 AA: keyboard navigation, visible focus, skip link and screen reader announcements.
* No cookies and no third-party requests. Fonts are bundled.
* Interface in English and Spanish.

Developed by Torresburriel Estudio. Source code: https://github.com/torresburriel-estudio/tbe-links

== Installation ==

1. Upload the zip in Plugins, Add New, Upload Plugin, and activate it.
2. Open Links in the dashboard menu.
3. In Settings, choose the folder name, logo and colours.
4. In Content, add your links and press Save and publish.
5. Use the address of the page in your social profiles.

== Frequently Asked Questions ==

= Where is the page published? =

In a folder at the root of your site. The default is /links/ and you can change it in Settings. The plugin will never write in a folder it did not create.

= Does it slow down my site? =

No. The public page is plain HTML and CSS written to disk. WordPress only runs when you save.

= Does it track visitors? =

No. If you want to measure visits in your analytics tool, turn on UTM parameters for links to your own domains.

= What happens if I delete the plugin? =

Its settings and history are removed from the database. The published folder stays, so shared links keep working until you delete it.

= Can I change who edits the page? =

Yes, with the tbe_links_capability filter. By default, anyone who can edit pages.

== Screenshots ==

1. The public page on a laptop, a tablet and a phone.
2. The link editor in the dashboard.
3. Settings with the colour preview and contrast check.

== Changelog ==

= 1.0.0 =
* First public release.
