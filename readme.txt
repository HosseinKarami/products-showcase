=== Products Showcase – Shopify Integration ===
Contributors: hosseinkarami
Donate link: https://buymeacoffee.com/hosseinkarami
Tags: shopify, ecommerce, products, gutenberg, elementor
Requires at least: 6.3
Tested up to: 7.2
Stable tag: 1.7.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display Shopify products and collections in carousels or grids with a native block, an Elementor widget or a shortcode.

== Description ==

Display your Shopify products on WordPress with beautiful, responsive carousels and grids. Enter your store address, add the block and your products are on the page. A public store needs no Shopify app, no credentials and no access token.

https://youtu.be/UN-ECTGTet0

= Features =

* **Quick Connect** - Enter your store address to connect. No Shopify app needed when your store is open to the public
* **Native Gutenberg Block** - Built with React, no jQuery or third-party services on the frontend
* **Elementor Widget** - Search products in the Elementor panel, with a live preview and Elementor's own color and typography settings
* **Beautiful Carousels** - Touch and trackpad friendly product carousels powered by Embla Carousel
* **Smart Product Display** - Show individual products or entire collections
* **Color Swatches** - Visual product color options with hover effects
* **Carousel or Grid Layout** - Horizontal carousel or a responsive grid with 2-6 columns
* **Fully Responsive** - Optimized for all screen sizes and devices
* **Performance Optimized** - Smart caching, lazy loading and images sized for the card
* **Live Search** - Real-time product/collection search in the block editor and in Elementor
* **Sale and Sold-Out Badges** - Automatic badges and struck-through compare-at prices, with an option to hide sold-out products
* **Sorting** - Show the newest, best-selling, cheapest or most expensive products of a collection first
* **Prices in Any Currency** - Formatted for your site's language, with the right number of decimals
* **Shopify App Connection** - Secure OAuth connection for password-protected stores and products that are not in your online store

= Use Cases =

* Showcase featured products on your blog
* Display seasonal collections on landing pages
* Add product carousels to content-heavy sites
* Bridge content and commerce seamlessly

= Requirements =

* WordPress 6.3+, PHP 7.4+
* A Shopify store. If it is password protected, you also need a Shopify app (see Installation)

= Links =

* [Plugin Website](https://prodshowcase.com/) - Overview, demos & updates
* [GitHub Repository](https://github.com/HosseinKarami/products-showcase) - Source code & developer docs
* [Documentation](https://github.com/HosseinKarami/products-showcase/blob/main/INSTALLATION.md) - Full installation guide

== External Services ==

This plugin connects to Shopify to fetch your product data. Quick Connect uses the public **Shopify Storefront API**. A connection with a Shopify app uses the **Shopify Admin API**.

**Service Provider**: Shopify Inc.
**Data Transmitted**: Store address and product queries. With a Shopify app also the OAuth credentials (when you connect and when the plugin renews its access). If you enter your own domain, the plugin asks that website for its myshopify.com address
**When**: During setup, when searching products in editor, when displaying products (cached for 1 hour), and, with a Shopify app, once a week in the background to keep the connection active

**Privacy**: All API calls are made server-side and the plugin itself sends no visitor data to Shopify. Product data is cached locally. Note that visitors' browsers load product images directly from Shopify's CDN (cdn.shopify.com), and product links open on your Shopify store, so Shopify may receive standard request data (such as IP address) from visitors in the same way as any embedded image or outbound link.

**Shopify Legal**:
* [Terms of Service](https://www.shopify.com/legal/terms)
* [Privacy Policy](https://www.shopify.com/legal/privacy)
* [API Terms](https://www.shopify.com/legal/api-terms)

== Installation ==

= Video Tutorial =

Watch how to connect with a Shopify app on YouTube: [How to Connect Shopify to WordPress](https://youtu.be/Ucg95zZiZwk). Stores that are open to the public can skip this and use Quick Connect.

= Standard Installation =

1. Upload the plugin files to `/wp-content/plugins/products-showcase/`, or install through the WordPress plugins screen
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Go to **Shopify Products** in the WordPress admin menu
4. Enter your store address, for example `your-store.myshopify.com` or your own domain, and click **Connect**
5. Create or edit a page/post and add the "Products Showcase" block
6. Search and select products or a collection to display

Is your store password protected, or do you want to show products that are not published in your online store? Then connect with a Shopify app, see "Creating Your Shopify App" below.

= Development Installation =

For active development with hot reloading:

1. Clone the repository: `git clone https://github.com/HosseinKarami/products-showcase.git`
2. Navigate to plugin directory: `cd products-showcase`
3. Install dependencies: `npm install`
4. Start development server: `npm start` (watches for changes)
5. Activate the plugin in WordPress

= Creating Your Shopify App =

You only need this when Quick Connect does not fit your store.

**Step 1: Create the App**

1. Go to Shopify Admin → Settings → Apps and sales channels → Develop apps → Build apps in Dev Dashboard
2. Click the "Create app" button (top right corner)
3. In the "Start from Dev Dashboard" section (right side), enter an app name and click "Create"

**Step 2: Configure App Version**

1. In the Versions section, click "New version"
2. In the Access section, add `read_products` to the Scopes field
3. In the Redirect URLs field, paste the Redirect URL from your WordPress plugin settings
4. Click "Release", then confirm by clicking "Release" again in the popup

**Step 3: Set Up Distribution**

> **Note:** If you created your app from a merchant store (via Shopify Admin → Settings → Apps → Develop apps), your app automatically uses "Custom distribution" and you won't see other distribution options. This is expected — custom distribution is the correct method for connecting your own store to WordPress. Only apps created from a Shopify Partner account would have multiple distribution options.

1. Click "Distribution" in the Right sidebar
2. If prompted, select "Custom distribution" and click "Select"
3. Enter your store domain (e.g., your-store.myshopify.com)
4. Click "Generate link" and confirm

**Step 4: Install the App**

1. Copy the generated install link and open it
2. On the Shopify Admin install page, click "Install"

**Step 5: Get Credentials**

1. Click "Settings" in the left sidebar
2. Copy the **Client ID** and **Secret** from the Credentials section

== Configuration ==

= Quick Connect =

1. Navigate to **Shopify Products** in WordPress admin
2. Enter your **Store address** (e.g., `your-store.myshopify.com` or `www.your-store.com`)
3. Click **"Connect"** - done!

Quick Connect shows the products that are published in your online store. It has no access to anything else in your Shopify account.

= Connect with a Shopify App =

1. Navigate to **Shopify Products** in WordPress admin and enter your **Store address**
2. Open **"Connect with a Shopify app instead"**
3. Paste your **Client ID** from Shopify
4. Paste your **Client Secret** from Shopify
5. Click **"Connect with app"**
6. You'll be redirected to Shopify to authorize the connection
7. After authorizing, you're automatically redirected back - done!

The plugin automatically obtains the access token via secure OAuth and detects the latest Shopify API version.

== Usage ==

1. Edit any page or post in WordPress
2. Click "+" to add a block and search for "Products Showcase"
3. Choose **Products Mode** (select individual products) or **Collection Mode** (display a collection)
4. Use the live search to find and add products
5. Customize title, description, and product limit as needed

The block displays as a touch-friendly carousel on mobile and with arrow navigation on desktop, or as a responsive grid (choose Layout → Grid in the block's Display Options and set the desktop column count). Single products get a special two-column featured layout.

**Using Elementor?** Search for "Shopify Products" in the Elementor panel and drag the widget to your page. It has the same options as the block.

**Using something else?** Use the `[products_showcase]` shortcode in the Classic editor, text widgets, or other page builders:

`[products_showcase collection="123456789"]`
`[products_showcase products="111,222,333" title="Featured"]`
`[products_showcase collection="123456789" layout="grid" columns="4"]`
`[products_showcase collection="123456789" sort="newest" hide_sold_out="yes"]`

Supported attributes: collection, products, limit, sort (newest, best-selling, price-low, price-high), hide_sold_out, layout, columns, title, description, button_text, button_url, button_new_tab, new_tab, hover_image, card_width, disable_padding, and color options. See the [GitHub README](https://github.com/HosseinKarami/products-showcase#using-the-shortcode-classic-editor--page-builders) for the full list.

== Customization ==

For custom CSS classes, template overrides, hooks & filters, and developer documentation, see our [GitHub README](https://github.com/HosseinKarami/products-showcase#-customization).

== Frequently Asked Questions ==

= Do I need a Shopify account? =

Yes, you need an active Shopify store to use this plugin. The plugin fetches product data from your Shopify store.

= Do I need to create a Shopify app? =

Not when your store is open to the public. Enter your store address and click "Connect". You need an app when your store is password protected, or when you want to show products that are not published in your online store.

= I already connected with a Shopify app. Do I have to change anything? =

No. Your connection keeps working. If you want to switch to Quick Connect, click "Disconnect" and connect again with only your store address. Your blocks and shortcodes stay the same.

= Does this plugin process payments? =

No, this plugin only displays products. When users click on products, they're redirected to your Shopify store to complete the purchase.

= How often does product data update? =

Product data is cached for 1 hour by default (configurable in settings). You can manually clear the cache from the settings page at any time to force a refresh.

= Can I customize the appearance? =

Yes! The plugin includes CSS classes that you can target with custom CSS. Advanced users can also override the template files by copying them into a `products-showcase/` folder inside their theme (e.g. `your-theme/products-showcase/product-card.php`).

= Can I use this without the block editor (Gutenberg)? =

Yes. Elementor has its own "Shopify Products" widget. Everywhere else, use the `[products_showcase]` shortcode, for example in the Classic editor, a text widget, or another page builder. For example: `[products_showcase collection="123456789"]` or `[products_showcase products="111,222,333"]`. See the Usage section for the supported attributes.

= Does it work with headless WordPress? =

Yes! If you have WPGraphQL installed, the plugin automatically registers GraphQL types for querying product data in headless/decoupled WordPress setups.

= Will this slow down my site? =

No. The plugin uses intelligent caching to minimize API calls and only loads assets on pages where the block is used. Images are lazy-loaded and requested from Shopify in the size the card needs.

= Can I display products from multiple Shopify stores? =

Currently, the plugin supports one Shopify store per WordPress installation. If you need multi-store support, please open a feature request on GitHub.

= What happens if my Shopify API credentials change? =

Click the "Disconnect" button in Shopify Products settings, then connect with your new credentials. The plugin will automatically obtain a new access token. Quick Connect uses no credentials.

= Can I use the same Shopify app on more than one site, such as a staging copy? =

With Quick Connect there is no app, so any number of sites can show the same store. With an app, create a separate Shopify app for each site. Shopify keeps only one active connection per app and store, so connecting a second site with the same app can disconnect the first one. After copying your live site to staging, disconnect the staging copy and connect it with its own app.

= Does it work with Elementor? =

Yes, with the free version too. Drag the "Shopify Products" widget to your page, search for products or a collection, and style it with Elementor's color and typography settings. If you switch Elementor off later, the products stay on the page.

= Can I hide products that are sold out? =

Yes. Turn on "Hide sold-out products" in the block or widget, or add `hide_sold_out="yes"` to the shortcode. Otherwise they show a "Sold out" badge.

= Can I filter out certain products? =

Products set to Draft status in Shopify are hidden automatically. Developers can use the `prodshow_filter_products` filter hook to implement custom product filtering logic, and `prodshow_product_data` to adjust an individual product's data before display. See the GitHub README for all available hooks.

== Troubleshooting ==

= Products Not Showing =

1. Check the connection on the Shopify Products page
2. Verify connection shows green checkmark
3. Clear cache using the button in settings
4. Ensure products are set to Active in Shopify (Draft products are hidden). With Quick Connect they also have to be published in your online store

= "This store is password protected" =

Quick Connect can only read stores that visitors can open. Remove the password in Shopify under Online Store → Preferences, or connect with a Shopify app.

= "Shopify no longer accepts this connection" =

Go to Shopify Products in the WordPress admin and connect again. If your store is open to the public, its address is enough. To keep using your Shopify app, open "Connect with a Shopify app instead" and click "Connect with app". Your Client ID and Secret are still filled in. This can happen when the app was uninstalled in Shopify, its Client Secret changed, another site connected with the same app, or the store was connected with version 1.6.1 or older using a Shopify app created on or after December 1, 2026.

= Can't Configure Shopify App =

1. In Dev Dashboard, click "New version" to edit settings
2. Add scopes in the "Access" section
3. Click "Release" to activate your configuration

For detailed troubleshooting, see our [GitHub documentation](https://github.com/HosseinKarami/products-showcase#-troubleshooting).

== Screenshots ==

1. Product carousel on the frontend with sale badges, color swatches and a call-to-action button
2. Grid layout with a four-column desktop grid (2-6 columns)
3. Block editor: Display Options with the Layout and Columns controls
4. Block editor: live product search and the hand-picked product list
5. Single product featured two-column layout
6. Color swatch hover switches the product image to that variant
7. Settings page: connect your store with only its address
8. Carousel and grid on mobile, touch-friendly and responsive
9. Settings page with a connected store, cache and UTM options
10. Elementor widget with live product search

== Changelog ==

= 1.7.0 =
* New: Quick Connect. Enter your store address and your products are ready to use, with no Shopify app, credentials or access token. Works for every store that is open to the public
* New: your own domain works as the store address, not only the myshopify.com one
* New: Elementor widget "Shopify Products" with live product search, the same options as the block, and Elementor's color and typography settings
* New: "Sold out" badge on products that cannot be bought, and an option to hide them (`hide_sold_out="yes"` in the shortcode)
* New: sort a collection by newest, best selling or price (`sort="newest"` in the shortcode)
* New: products with several prices show "From $20.00" instead of only the lowest price
* New: `prodshow_formatted_price` filter to change how prices are written
* Improved: prices follow your site's language and the currency's own rules, for example ¥12,800 instead of ¥12,800.00, and 1.234,50 € on a German site
* Improved: product images are loaded in the size the card needs instead of the original file, which makes pages with products much lighter
* Improved: the settings page and the block explain what to do when a store cannot be reached
* Improved: saving other settings can no longer affect the connection
* Fixed: the photo of a color could stay on the card after moving the mouse away from its swatch
* Fixed: fields on the settings page were wider than the screen on phones
* Note: if your theme has its own copy of `product-card.php`, it does not show the new price format, smaller images and "Sold out" badge until you copy the new template

= 1.6.2 =
* Fixed: stores could not connect with a Shopify app created on or after December 1, 2026. Shopify now requires access tokens that expire for these apps, and the plugin requests and renews them automatically
* New: a notice on the Dashboard and Plugins screens when the store has to be reconnected
* New: swipe left or right on a trackpad to move the product carousel
* Improved: the settings page explains why a connection was rejected instead of showing "Unknown error"

= 1.6.1 =
* New: the plugin now has a home at [prodshowcase.com](https://prodshowcase.com/) - the plugin homepage, help sidebar and admin footer link to it
* Changed: the help sidebar lists the plugin website, the WordPress.org listing and the community forum as separate links

= 1.6.0 =
* New: grid layout — display products in a responsive grid instead of a carousel, with a 2-6 desktop column control (Layout setting in the block's Display Options, or `layout="grid" columns="4"` in the shortcode)
* Fixed: saving the settings page while the connection check was failing could clear the stored Shopify access token and disconnect the store
* Fixed: block and shortcode color options are now validated as CSS colors before being printed into styles
* Fixed: the review request notice is dismissed permanently with the X button; "Maybe later" snoozes it for 30 days; it never appears on a site that is no longer connected
* Fixed: an unused legacy autocomplete script and jQuery UI stylesheet were loaded on every block editor screen
* Fixed: variant prices and compare-at prices exposed to developers now carry the store's real currency instead of a hard-coded USD
* Improved: the cache duration setting is clamped to the 15 minute - 24 hour range, so a bad value can no longer create a never-expiring cache
* Improved: the fallback Shopify Admin API version is now 2026-07 (used only until the plugin detects the store's latest supported version)
* Changed: the minimum WordPress version is now 6.3, which the block's API version already required

= 1.5.0 =
* New: sale badges — products with a compare-at price now show a "Sale" badge and the original price crossed out next to the sale price
* New: theme template overrides — copy `templates/block-template.php` or `templates/product-card.php` into a `products-showcase/` folder in your theme to customize the markup
* New: `prodshow_filter_products` and `prodshow_product_data` filters for customizing which products display and their data
* Improved: hand-picked products are now fetched in batched API calls instead of one request per product — faster first render on uncached pages
* Improved: "Clear Cache Now" now also works on hosts with a persistent object cache (Redis/Memcached)
* Improved: the settings page no longer runs a live connection test on every load; the result is cached briefly and a "Re-check connection" button forces a fresh test
* Improved: all Shopify GraphQL queries now pass dynamic values as GraphQL variables
* Improved: lowered the PHP requirement from 8.1 to 7.4, verified against PHP 7.4
* Improved: refreshed the translation template (languages/products-showcase.pot) with all current strings
* Improved: uninstalling now removes all plugin options and cached data, including on multisite
* New: a review request notice may appear on the Dashboard/Plugins screens after the plugin has been connected and rendering products for a few weeks — dismiss it permanently with one click, or snooze it with "Maybe later"
* Fixed: removed an unused legacy carousel script from the plugin package

= 1.4.0 =
* New: product links now use the custom domain connected to your Shopify store (when one exists) instead of the myshopify.com URL, automatically
* New: product card links can now open in the same tab via the "Open product links in new tab" block toggle or the `new_tab="no"` shortcode attribute (default remains new tab)
* New: the second-image hover effect can be turned off via the "Show second image on hover" block toggle or the `hover_image="no"` shortcode attribute
* New: set a fixed card/image width via the "Card width" block setting or the `card_width` shortcode attribute (120-600px)
* Fixed: "Disable Global Padding" / `disable_padding="yes"` now works on classic (non-block) themes, where it removes the block's built-in vertical padding; block themes keep the existing full-width behavior unchanged

= 1.3.0 =
* Redesigned the settings screen to follow the native WordPress admin design system: WordPress-styled buttons, inputs and notices, the admin theme color (so it matches your chosen color scheme), flat cards, and a full-width layout
* New: branded header (logo, title, Support and Donate actions) and a matching admin footer with attribution, support, donate, and the plugin version
* New: native WordPress Help tabs (Overview / FAQ / Support) relocated directly below the header
* Changed: folded the in-page Help & Support cards into the contextual Help tabs
* Removed: the light topbar and tab navigation in favor of the header

= 1.2.1 =
* Fixed: the carousel could skip past products (every third card) when the block was placed in a narrow container such as a sidebar column. Navigation arrows now advance one product at a time, so no product is ever scrolled past — at any block width.

= 1.2.0 =
* New: [products_showcase] shortcode for displaying the carousel without the block editor (Classic editor, text widgets, page builders)
* Shortcode supports collection or specific products, plus title, description, CTA button, padding, and color options
* Fixed: block stylesheet and carousel script now load correctly when rendered via shortcode

= 1.1.3 =
* Added donate link to plugin action links on the Plugins page

= 1.1.2 =
* Clarified app distribution documentation for merchant store vs Partner account apps
* Apps created from a merchant store use "Custom distribution" by default — this is now documented
* Updated Distribution location to right sidebar in setup instructions
* Improved Quick Start guide in WordPress admin with clearer distribution notes

= 1.1.1 =
* Updated setup instructions for Shopify Dev Dashboard (new app creation flow)
* Improved documentation with step-by-step guidance for Versions, Distribution, and Credentials
* Updated admin Quick Start guide to reflect current Shopify interface

= 1.1.0 =
* **NEW: OAuth 2.0 Authentication** - Easy one-click connection to Shopify using secure OAuth flow
* **NEW: Auto API Version Detection** - Automatically detects and uses the latest Shopify API version
* **NEW: Simplified Setup** - No more manual access token copying - just enter Client ID & Secret and click Connect
* **NEW: Disconnect/Reconnect** - Easy way to change Shopify credentials
* **NEW: Refresh API Version** - Button to manually refresh the detected API version
* Improved admin UI with better connection status display
* Enhanced security with OAuth state validation

= 1.0.0 =
* Initial release
* Native Gutenberg block integration
* Product carousel display with Embla Carousel
* Collection support with product limits
* Color swatches with visual options
* Live search autocomplete in editor
* Intelligent caching system (1 hour default)
* Responsive design for all devices
* Stock filtering (hides out-of-stock items)
* REST API endpoints for product/collection search
* WPGraphQL integration for headless WordPress
* Template override support
* Hooks and filters for developers

== Upgrade Notice ==

= 1.7.0 =
Connect a public store with only its address, no Shopify app needed. New Elementor widget, sold-out badges, collection sorting, better prices and lighter images. Existing connections keep working without any action.

= 1.6.2 =
Fixes connecting with Shopify apps created on or after December 1, 2026. If your connection was failing, update and click "Connect to Shopify" again. Stores that already work need no action.

= 1.6.1 =
Adds links to the new plugin website. No functional changes. Safe upgrade.

= 1.6.0 =
Grid layout with a 2-6 column control, sale badges, theme template overrides, developer filters, faster batched product loading, and a lower PHP 7.4 requirement. Also fixes a settings-save bug that could disconnect the store. Minimum WordPress is now 6.3. Safe upgrade, no breaking changes.

= 1.5.0 =
Sale badges and compare-at pricing, theme template overrides, new filter hooks, batched product fetching, reliable cache clearing on Redis/Memcached hosts, full uninstall cleanup, and PHP 7.4 support. Safe upgrade, no breaking changes.

= 1.4.0 =
Product links now use your store's custom domain automatically. New block and shortcode options: open links in the same tab, disable the hover image, and set a fixed card width. Fixes "Disable Global Padding" on classic themes. Safe upgrade.

= 1.3.0 =
Redesigned settings screen using the native WordPress admin design, with a branded header, footer, and Help tabs. No changes to the block, shortcode, or your connection. Safe upgrade.

= 1.2.1 =
Bug fix: the carousel no longer skips products when the block is constrained by a sidebar or narrow column. Navigation now advances one product at a time. Safe upgrade with no breaking changes.

= 1.2.0 =
New feature: Use the [products_showcase] shortcode to display the carousel without the block editor. Safe upgrade with no breaking changes.

= 1.1.3 =
Minor update: Added donate link to the plugin action links. No functional changes.

= 1.1.2 =
Documentation update: Clarified that apps created from a merchant store automatically use Custom distribution. No code changes.

= 1.1.1 =
Updated documentation for the new Shopify Dev Dashboard app creation flow. If you're setting up a new connection, follow the updated instructions in the Quick Start guide.

= 1.1.0 =
Major update! Now featuring OAuth 2.0 authentication - no more manual token copying. Just enter your Client ID & Secret and click Connect. Existing connections will continue to work.

= 1.0.0 =
Initial release of Products Showcase – Shopify Integration. Display your Shopify products beautifully on WordPress!

== Credits ==

* Built with [Embla Carousel](https://www.embla-carousel.com/) for smooth, touch-friendly carousels
* Trackpad swipes by [Embla Carousel Wheel Gestures](https://github.com/xiel/embla-carousel-wheel-gestures)
* Powered by [@wordpress/scripts](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-scripts/)

== Support ==

* [Plugin Website](https://prodshowcase.com/)
* [Plugin Support Forum](https://wordpress.org/support/plugin/products-showcase/)
* [GitHub Issues](https://github.com/HosseinKarami/products-showcase/issues)

== Privacy Policy ==

This plugin connects to Shopify's APIs to fetch product data. Product information is cached locally. The plugin does NOT collect or transmit any visitor data. See [Shopify's privacy policy](https://www.shopify.com/legal/privacy) for their data handling practices.
