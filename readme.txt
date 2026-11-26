=== ForgeHub Header & Footer Scripts ===
Contributors: wpforgehub
Tags: header, footer, scripts, code, analytics
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Inject header, body-open, and footer scripts cleanly with per-page overrides, safe mode, and conditional page, WooCommerce, device, and role rules.

== Description ==

**ForgeHub Header & Footer Scripts** lets you add Google Analytics 4, Google Tag Manager, Meta Pixel, site verification meta tags, chat widgets, and custom CSS/JS to your site without editing theme files or risking lost code on theme updates.

Every newly launched site needs tracking tags, verification headers, and custom scripts—yet bloated snippet plugins slow down your admin panel or break layouts with no escape hatch. ForgeHub Header & Footer Scripts stays lightweight, 100% local, and includes built-in Safe Mode protection.

### Key Features (Free Version)
* **Three Site-Wide Injection Zones**: Cleanly inject code into Header (`wp_head`), Body Open (`wp_body_open`), and Footer (`wp_footer`) with individual enable/disable toggles.
* **Custom Hook Priorities**: Control exact execution order (priority 1 to 999) for each injection zone independently.
* **Exclude Logged-In Administrators**: Keep your Google Analytics and ad pixel data clean by automatically skipping script output for administrators.
* **Per-Page / Per-Post Override Metabox**: Add page-specific header or footer scripts, or disable global scripts entirely on dedicated landing pages.
* **One-Click Quick-Insert Templates**: Insert ready-to-edit GA4, GTM Head, GTM Body, and site verification meta templates locally with zero external API calls.
* **Safe Mode Kill Switch & Emergency URL Bypass**: Pause all injected scripts globally in one click, or append `?wpfh_ci_safe_mode=1` while logged in as an admin to recover from a broken snippet.
* **Strict Capability Guard**: Raw script saving is strictly gated by `manage_options` and `unfiltered_html`.

### Pro Features (Separate Commercial Plugin)
Need granular conditional loading for marketing funnels and WooCommerce stores? The separate commercial Pro edition is available at [WPForgeHub](https://wpforgehub.com/product/code-injector/) and is not bundled in this free plugin:
* **Unlimited Conditional Snippets Manager**: Create, organize, pause, and prioritize named snippets independently.
* **Page, Post & URL Targeting Rules**: Target Homepage, Blog Index, Single Posts, Single Pages, Specific Post/Page IDs, or URL path fragments.
* **WooCommerce Funnel Rules**: Fire conversion and retargeting pixels exclusively on Shop, Product, Cart, Checkout, Order Received (Thank You), or My Account pages.
* **Device & User Role Targeting**: Deliver scripts only to Desktop or Mobile/Tablet visitors, and filter by Guests, Logged-In Users, or specific user roles.
* **JSON Import / Export**: Migrate all global zones and conditional snippets between staging and production sites in one click.

== Installation ==

1. Upload the `forgehub-code-injector` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu.
3. Navigate to **Settings > Header & Footer Scripts**.
4. Paste your scripts into the Header, Body Open, or Footer zones and click **Save Script Settings**.

== Frequently Asked Questions ==

= Will my scripts disappear when I update or switch themes? =
No. All scripts are stored safely in your site's database options and injected via standard hooks (`wp_head`, `wp_body_open`, `wp_footer`), completely independent of your active theme.

= What happens if I paste a broken script that breaks my page layout? =
Append `?wpfh_ci_safe_mode=1` to any URL while logged in as an administrator to bypass script output immediately, or enable the **Safe Mode (Kill Switch)** toggle in Settings.

= Can I stop Google Analytics or Meta Pixel from tracking my own admin visits? =
Yes. Enable **Exclude Administrators** under Delivery & Safety Controls and all injected scripts will be skipped for logged-in administrators.

= Does this plugin send any data to external servers? =
No. ForgeHub Header & Footer Scripts runs 100% locally with zero external dependencies, zero tracking, and zero SaaS lock-in.

= Who is allowed to save raw HTML or JavaScript snippets? =
Only administrators who hold both `manage_options` and `unfiltered_html` capabilities can save raw scripts.

== Screenshots ==

1. Header & Footer Scripts settings panel showing live delivery status, Header/Body/Footer code editors with priority controls, Quick Insert templates, and Delivery & Safety Controls.

== Changelog ==

= 1.0.0 =
* Initial stable release with site-wide wp_head, wp_body_open, and wp_footer script injection, custom hook priorities, admin exclusion, Safe Mode kill switch, per-page override metabox, quick-insert templates, and Pro conditional page/WooCommerce/device/role rules with JSON import/export.
