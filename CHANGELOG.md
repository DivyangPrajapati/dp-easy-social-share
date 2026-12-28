# Changelog

All notable changes to DP Easy Social Share will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), 
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]
### Added
-

## [2.1.0] - 2026-12-28
### Added
- Telegram network with brand styling (`--dpessr-telegram-color`).
- Copy Link (clipboard + hidden textarea fallback) and Native Web Share (`navigator.share`) utility buttons with conditional, jQuery-free `assets/js/front.js`.
- Drag-and-drop and keyboard (`ArrowUp` / `ArrowDown`) network ordering in `General -> Social Icons` with an attribution-free inline grip SVG.
- `[dpessr_share]` shortcode, server-rendered `dpessr/social-share` Gutenberg block (WP `5.0+` compatible), and `dpessr_get_share_html()` / `dpessr_display_share()` template tags.
- Inline `Above & Below Post` position, alignment (`left` / `center` / `right`), plain-text share label, button spacing toggle, button shape presets (`circle`, `rounded`, `square`), and floating `Hide on Mobile` (`< 768px`) toggle.
- Extensibility hooks: `dpessr_admin_tabs`, `dpessr_should_render_inline`, `dpessr_should_render_floating`, `dpessr_before_icons`, `dpessr_after_icons`, and `dpessr_icon_item_html`.
- Multisite-safe `uninstall.php` deleting `dpessr_share_settings`, `dpessr_version`, `dpessr_activated_time`, `dpessr_review_notice_status`, and legacy `dpessr_settings`.

### Changed
- Centralized option reads via `DPESSR_Social_Share_Helper::get_share_settings()` and simplified `get_reset_share_settings()`.
- Changed `DPESSR_Social_Share_Front::render_icons_html()` and `register_style()` to `public static` with on-demand `style.css` loading only when buttons render.
- Updated minimum required PHP version in `readme.txt` (`Requires PHP`) from `7.0` to `7.4`.
- Regenerated `languages/dp-easy-social-share.pot` for `v2.1.0` and updated `.wordpress-org/` screenshots (`1`–`6`).

### Fixed
- Added `rel="noopener noreferrer nofollow"` on frontend share links and made remaining hardcoded admin/frontend strings translatable.
- Raised hover/focus `z-index` on `.dpessr-link` so flush (`0px` gap) buttons scale cleanly above adjacent icons.

## [2.0.1] - 2026-11-26
### Fixed
- Share URL `{title}` placeholders for WhatsApp, Reddit, and Email.
- Escaping of admin settings checkbox attributes and header logo URL, plus consistent empty-networks sanitization.

### Changed
- Added WordPress.org SVN deployment GitHub Action workflow, `.distignore`, and `.gitignore`.
- Updated compatibility to WordPress 7.2.

## [2.0.0] - 2026-09-18
### Added
- Floating share sidebar, fixed to the left or right edge of the screen, with its own enable/disable toggle, post type targeting, and position setting, independent of inline icons.
- Subtle slide-in and fade-in entrance animation for the floating sidebar, with `prefers-reduced-motion` support.
- Time-delayed, dismissible admin notice inviting a plugin review, shown only after 7 days of active use, with rate now / already rated / maybe later actions that persist the choice via `wp_options`.
- Brand logo in the admin settings header, replacing the plain text heading, with a visually-hidden accessible label retained for screen readers.

### Changed
- Updated compatibility to WordPress 7.1

## [1.1.3] - 2026-05-26
### Changed
- Updated compatibility to WordPress 7.0
- Bumped plugin version from `1.1.2` to `1.1.3`

## [1.1.2] - 2025-12-03  
### Changed
- Improved share URL encoding with `rawurlencode()` for RFC-compliant formatting.
- Escaped original URL and title prior to encoding for increased safety.
- Tested and updated compatibility to WordPress 6.9.

### Security
- Ensured returned share URLs remain safely escaped.

## [1.1.1] - 2025-09-03  
### Changed  
- Improved SVG icon handling and sanitization for security.
- Enhanced accessibility and responsiveness of icons.
- Minor code and style improvements.

## [1.1.0] - 2025-05-15  
### Added  
- dpessr_social_share_url_{$network} filter hook
- dpessr_social_share_icons filter hook

## [1.0.1] - 2025-04-08
### Changed
- Updated compatibility to WordPress 6.8
- Bumped plugin version from `1.0.0` to `1.0.1`

## [1.0.0] - 2025-03-26
### Added
- Initial plugin release
- Core social sharing functionality
- Support for Facebook, X, LinkedIn, WhatsApp, Reddit, Pinterest, Email
- Admin settings panel
- Frontend display customization options

*For more details, visit the [Git repository](https://github.com/DivyangPrajapati/dp-easy-social-share.git).*