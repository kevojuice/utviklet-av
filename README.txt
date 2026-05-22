=== Utviklet Av ===
Contributors: utavboksen
Tags: footer, credit, tooltip, branding
Requires at least: 5.5
Tested up to: 6.6
Stable tag: 1.0.0
License: GPLv2 or later

Adds the "Utviklet av:" footer credit widget with a hoverable tooltip logo,
matching the design used on utavboksen.no.

== Description ==

Drop a "Utviklet av:" credit into any WordPress site. The widget shows the
configured pre-text and logo inline. On hover or keyboard focus, a tooltip
appears with a call-to-action that links to the configured URL (default:
https://utavboksen.no/nettside).

Designed to behave and look identical to the version embedded on
utavboksen.no, so a single brand pattern can be reused across both Webflow
and WordPress sites.

== Features ==

* Configurable logo URL (defaults to the bundled Ut av Boksen wordmark SVG)
* Configurable pre-text (default: "Utviklet av:")
* Configurable tooltip text (default: "Skal vi jobbe sammen?")
* Configurable link URL (default: https://utavboksen.no/nettside)
* Configurable tooltip background and text colors
* Optional auto-inject into wp_footer
* [utviklet_av] shortcode with attribute overrides
* Accessible (focusable, with role="tooltip")

== Installation ==

1. Upload the `utviklet-av` folder to `/wp-content/plugins/`
2. Activate via Plugins screen in WordPress
3. Go to Settings -> Utviklet Av to configure
4. Either:
   * Enable "Auto-inject into site footer" in settings, OR
   * Paste `[utviklet_av]` wherever you want the widget

== Shortcode attributes ==

All attributes are optional and fall back to the Settings page values.

  logo    Full URL to the logo image
  width   Logo width in px (height auto-scales)
  pre     Pre-text shown before the logo
  text    Tooltip text shown on hover/focus
  url     Where the link points
  target  _blank (default) or _self

Example:

  [utviklet_av text="Skal vi snakkes?" url="https://utavboksen.no/kontakt"]

== Webflow ==

This plugin ships with a matching `webflow-embed.html` file. Paste its
contents into a Webflow "Embed" element to get the identical widget on a
Webflow site — same markup pattern, same CSS variables, same tooltip
behavior.

== Changelog ==

= 1.0.0 =
* Initial release. Replaces and extends the older "Dato og Logo" plugin
  with configurable settings and a matching Webflow embed.
