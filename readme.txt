=== DP Easy Social Share ===
Contributors: divyangprajapati
Donate link: https://www.paypal.com/paypalme/PrajapatiDivyang
Tags: social, social share, social icons, social media, sharing
Requires at least: 5.0
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 2.1.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A lightweight, customizable social sharing plugin for WordPress that adds social icons to your posts, pages and custom post types.

== Description ==

DP Easy Social Share is a simple and lightweight social sharing plugin for WordPress. With an easy-to-use interface and customizable options, you can add social sharing buttons to your posts, pages and custom post types effortlessly. Enhance your content's reach by enabling your visitors to share your posts on their favorite social networks.

== Features ==

* **Easy-to-Use Interface:** Configure your social sharing settings through an intuitive tabbed admin page.
* **Customizable & Sortable Icons:** Choose and drag-and-drop to reorder Facebook, X, LinkedIn, WhatsApp, Reddit, Pinterest, Telegram, and Email icons, plus Copy Link and Native Web Share utility buttons.
* **Flexible Inline Placement:** Display inline share buttons above, below, or both above and below your content, with alignment, plain-text share label, and spacing controls.
* **Floating Sidebar:** Show a floating share sidebar fixed to the left or right edge of the screen, independent of inline icons, with an option to hide on mobile viewports.
* **Shortcode, Block & Template Tag:** Embed buttons anywhere with `[dpessr_share]`, the **DP Easy Social Share** Gutenberg block, or `dpessr_display_share()`.
* **Button Shapes:** Switch between Circle, Rounded Square, and Square button styles.
* **Multi-Post Type Support:** Specify which post types display social share icons, with separate settings for inline and floating placement.
* **Lightweight & Fast:** Embedded local SVGs, conditional CSS loading, zero jQuery on the frontend, and full option cleanup on uninstall.
* **Responsive & Accessible:** Keyboard-accessible controls, ARIA labels, RTL alignment support, and reduced-motion animations.

== Installation ==

1. Upload the `dp-easy-social-share` folder to your `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Navigate to the "DP Easy Social Share" menu to manage the plugin settings

== Frequently Asked Questions ==

= How do I enable social sharing icons? =
After installing and activating the plugin, go to the plugin settings page in your WordPress admin area. From there, you can choose which icons to display on your site.
= Does this plugin support custom post types? =
Yes. You can specify the post types in the settings page where you want the icons to appear.
= Can I show a floating share sidebar as well as inline icons? =
Yes. The Floating Sidebar tab lets you enable a separate floating share bar, fixed to the left or right edge of the screen, with its own post type targeting independent of the inline icons.
= Can I place share buttons manually with a shortcode, block, or PHP? =
Yes. You can insert the **DP Easy Social Share** block in the Block Editor, use the `[dpessr_share]` shortcode, or call `dpessr_display_share()` in your theme templates.

**Shortcode attributes:**
- `networks`: Comma-separated network keys (e.g., `networks="facebook,x,telegram"`).
- `url`: Custom URL to share (defaults to current post/page URL).
- `title`: Custom share title (defaults to current post/page title).
- `align`: `left`, `center`, or `right` (defaults to your Inline Alignment setting).
- `label`: Custom share label text (or `label=""` to omit the global share label).

**Template tag example:**
<code>
<?php
if ( function_exists( 'dpessr_display_share' ) ) {
    dpessr_display_share( [
        'networks' => [ 'facebook', 'x', 'telegram' ],
        'align'    => 'center',
    ] );
}
?>
</code>

= Can I customize the icons, rendering, or URLs? =
Yes. The plugin supports filters for both frontend output and admin tabs:
- `dpessr_social_share_url_{$network}`: Customize the share URL per social network.
- `dpessr_social_share_icons`: Modify the entire array of icon data (label, icon, url, etc).
- `dpessr_should_render_inline` / `dpessr_should_render_floating`: Conditionally enable or suppress inline/floating output per post or request.
- `dpessr_before_icons` / `dpessr_after_icons`: Inject custom markup inside the share container before or after the icons.
- `dpessr_icon_item_html`: Customize individual icon item HTML.
- `dpessr_admin_tabs`: Register or customize settings page tabs.

**Examples:**

*Change WhatsApp share URL:*
<code>
<?php
add_filter('dpessr_social_share_url_whatsapp', function($url, $post_url, $post_title) {
    return 'https://wa.me/?text=' . urlencode($post_title . ' ' . $post_url);
}, 10, 3);
?>
</code>

*Modify icon data (e.g., add a custom network):*
<code>
<?php
add_filter('dpessr_social_share_icons', function($icons) {
    $icons['custom'] = [
        'name' => 'Custom',
        'icon' => '<svg>...</svg>',
        'url'  => 'https://custom.com/share?u={url}',
    ];
    return $icons;
});
?>
</code>

== Screenshots ==

1. **General Tab:** Drag-and-drop social icon ordering, Telegram support, Copy Link and Native Share utility toggles, and Button Shape presets.
2. **Inline Buttons Tab:** Configure inline placement (Above, Below, or Above & Below), alignment, share label, and button spacing.
3. **Floating Sidebar Tab:** Enable the floating share sidebar, choose post types, set the screen edge (left or right), and optionally hide on mobile.
4. **Inline Icons on the Frontend:** A post displaying inline share buttons with a custom share label, Telegram, Copy Link, and Native Share buttons.
5. **Floating Sidebar on the Frontend:** A post displaying the floating share sidebar fixed to the configured screen edge.
6. **Gutenberg Block:** The DP Easy Social Share block with live editor preview and alignment, network override, and share label controls.

== External Services ==

This plugin uses Font Awesome to provide social media icons for sharing posts and pages. Font Awesome is a third-party icon library that is included to enhance the visual presentation of social icons.

** Font Awesome **

* **What the service is and what it is used for:**  
  The plugin uses Font Awesome to display SVG icons for various social media platforms such as Facebook, X (formerly Twitter), LinkedIn, WhatsApp, Reddit, Pinterest, Email and more.

* **What data is sent and when:**  
  No personal data is sent from the user's website to Font Awesome. The icons are embedded locally in the plugin, and no external calls to Font Awesome servers are made.

* **Terms of Use and Privacy Policy:**  
  - [Font Awesome Terms of Use](https://fontawesome.com/license/free)  
  - [Font Awesome Privacy Policy](https://fontawesome.com/privacy)

== Changelog ==

= 2.1.0 =
* Added: Telegram share network with brand color styling.
* Added: Copy Link button and Native Web Share (`navigator.share`) utility buttons powered by conditional, jQuery-free frontend JavaScript.
* Added: Drag-and-drop and keyboard (`ArrowUp` / `ArrowDown`) network ordering in the General tab using an inline grip SVG.
* Added: `[dpessr_share]` shortcode, `dpessr/social-share` Gutenberg block, and `dpessr_display_share()` / `dpessr_get_share_html()` template functions.
* Added: Inline `Above & Below Post` position, alignment (`left` / `center` / `right`), plain-text share label, button spacing toggle, icon shape presets (`Circle`, `Rounded Square`, `Square`), and Hide on Mobile toggle for the floating sidebar.
* Added: Developer hooks (`dpessr_admin_tabs`, `dpessr_should_render_inline`, `dpessr_should_render_floating`, `dpessr_before_icons`, `dpessr_after_icons`, `dpessr_icon_item_html`).
* Added: Clean `uninstall.php` removing all plugin options on single-site and multisite uninstall.
* Improved: Centralized settings defaults via `DPESSR_Social_Share_Helper::get_share_settings()`, conditional frontend stylesheet loading, `rel="noopener noreferrer nofollow"` on share links, and full i18n coverage (`.pot` regenerated).
* Changed: Raised minimum PHP requirement (`Requires PHP`) from `7.0` to `7.4`.

= 2.0.1 =
* Fixed: Share URL placeholders for WhatsApp, Reddit, and Email so post titles populate properly.
* Fixed: Escaping of admin settings attributes and header logo URL, plus consistent empty-networks sanitization.
* Tested for compatibility with WordPress 7.2.

= 2.0.0 =
* Added: Floating share sidebar, fixed to the left or right edge of the screen, with its own enable/disable, post type targeting, and position setting, independent of inline icons.
* Added: Subtle slide-in and fade-in entrance animation for the floating sidebar (respects the visitor's reduced-motion preference).
* Added: Time-delayed, dismissible "please rate us" admin notice, shown only after a week of active use, with rate now / already rated / maybe later options that persist your choice.
* Added: Brand logo in the admin settings header.
* Tested for compatibility with WordPress 7.0.

= 1.1.3 =
* Updated compatibility to WordPress 7.0

= 1.1.2 =
* Improved share URL encoding with rawurlencode for better standards compliance.
* Escaped raw URL and title values before filtering for enhanced safety.
* Tested compatibility with WordPress 6.9.

= 1.1.1 =
* Improved SVG icon handling and sanitization for security.
* Enhanced accessibility and responsiveness of icons.
* Minor code and style improvements.

= 1.1.0 =
* Added filter hooks for customizing share URLs and icon data.

= 1.0.1 =
* Updated compatibility to WordPress 6.8

= 1.0.0 =
* Initial release of DP Easy Social Share.
* Basic social sharing functionality.

== Upgrade Notice ==

= 2.1.0 =
Adds Telegram, Copy Link & Native Share buttons, drag-and-drop icon sorting, shortcode & Gutenberg block, inline alignment/label/spacing options, button shapes, mobile floating hide toggle, developer hooks, and requires PHP 7.4+.

= 2.0.1 =
Fixes WhatsApp, Reddit, and Email share URL title placeholders, improves admin escaping, and adds WordPress 7.2 compatibility.

= 2.0.0 =
Adds a floating share sidebar, an admin rating prompt. See changelog for details.

= 1.1.3 =
Tested for compatibility with WordPress 7.0.

= 1.1.2 =
Improved share URL handling, extended filter support, and tested with WordPress 6.9.

= 1.1.1 =
Improved SVG icon handling, accessibility enhancements, and minor fixes.

= 1.1.0 =
Adds developer filter hooks.

= 1.0.1 =
Tested for compatibility with WordPress 6.8.

== License ==

DP Easy Social Share is released under the GPLv3 license. This means you are free to use, modify, and distribute the software as long as you comply with the license terms. See [https://www.gnu.org/licenses/gpl-3.0.txt](https://www.gnu.org/licenses/gpl-3.0.txt) for more details.