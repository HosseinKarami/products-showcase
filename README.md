# Products Showcase – Shopify Integration

A powerful WordPress plugin that displays Shopify products and collections in beautiful, responsive carousels and grids, with a **native Gutenberg block**, an **Elementor widget** or a shortcode.

![Version](https://img.shields.io/badge/version-1.7.0-blue.svg)
![WordPress](https://img.shields.io/badge/wordpress-6.3%2B-blue.svg)
![PHP](https://img.shields.io/badge/php-7.4%2B-purple.svg)
![License](https://img.shields.io/badge/license-GPLv2-green.svg)

🌐 **Website:** [prodshowcase.com](https://prodshowcase.com/)

🎬 **Video:** [Show Shopify Products in WordPress](https://youtu.be/UN-ECTGTet0)

## ✨ Features

- **🔌 Quick Connect** - Connect a public store with only its address, no Shopify app needed
- **🎨 Native Gutenberg Block** - Built with React, zero external dependencies
- **🧩 Elementor Widget** - Live product search, and Elementor's own color and typography settings
- **🎠 Beautiful Carousels** - Touch and trackpad friendly product carousels powered by Embla
- **🔲 Grid Layout** - Responsive product grid with a 2-6 column control
- **🎯 Smart Product Display** - Show individual products or entire collections
- **🌈 Color Swatches** - Visual product color options with hover effects  
- **📱 Fully Responsive** - Optimized for all screen sizes
- **⚡ Performance Optimized** - Smart caching, lazy loading and images sized for the card
- **💱 Prices in Any Currency** - Formatted for the site's language, with the right decimals
- **🔍 Live Search** - Real-time product/collection search in the block editor and in Elementor
- **🏷️ Sale and Sold-Out Badges** - Automatic badges and struck-through compare-at prices, with an option to hide sold-out products
- **↕️ Sorting** - Newest, best-selling, cheapest or most expensive products of a collection first
- **🔧 Customizable** - Control product limits and display options
- **🛠️ Modern Development** - Built with @wordpress/scripts and webpack

## 📋 Requirements

- WordPress 6.3 or higher
- PHP 7.4 or higher
- Node.js 18+ and npm 8+ (for development)
- A Shopify store (password-protected stores also need a Shopify app)

## 🌐 External Services

This plugin relies on **Shopify's APIs** (a third-party external service) to function. Quick Connect uses the public **Storefront API**, and a connection with a Shopify app uses the **Admin API**. The plugin connects to your Shopify store's GraphQL API to retrieve product and collection information for display on your WordPress website.

### What is the service and what is it used for?

**Service Name**: Shopify Storefront API or Shopify Admin API (GraphQL endpoints)  
**Service Provider**: Shopify Inc.  
**Purpose**: To fetch product and collection data from your Shopify store for display on your WordPress site

The Shopify API is the core service that provides all product information including:
* Product titles, descriptions, and pricing
* Product images and media
* Product variants and options (sizes, colors, etc.)
* Product availability and stock status
* Collection information and organization

### What data is sent and when?

**Data Transmitted to Shopify**:
1. **Shopify Store URL** - Your store's domain (e.g., `your-store.myshopify.com`) configured in plugin settings. If you enter your own domain, the plugin asks that website (`/meta.json`) for its myshopify.com address
2. **OAuth Credentials** (Shopify app only) - Client ID and Client Secret are used when you connect your store and when the plugin renews its access token
3. **Admin API Access Token** (Shopify app only) - Obtained automatically via OAuth, renewed automatically when it expires, and used for all subsequent API requests
4. **GraphQL Queries** - Specific queries requesting product and collection data

**When Data is Transmitted**:
* **In WordPress Admin**: When you search for products or collections while editing content in the block editor or Elementor
* **On Frontend**: When your website displays products to visitors (first view only, then cached)
* **During Testing**: When you test your API connection in the plugin settings page
* **Weekly in the Background** (Shopify app only): To keep the connection active on sites that rarely request product data
* **Manual Cache Clear**: When you manually clear cached product data from the settings page

**Important**: The plugin includes smart caching (default: 1 hour) to minimize API requests. After the initial data fetch, subsequent page loads use cached data and do NOT make additional API calls until the cache expires.

### Privacy and Data Protection

**No Visitor Data Transmitted**: This plugin does NOT send any personal information about your WordPress site visitors to Shopify. The only data transmitted is:
* Your store address, and your app credentials if you use a Shopify app (configured by you)
* Product search queries (initiated by site administrators)

**Server-Side Only**: All API requests are made server-side from your WordPress installation. Visitors' browsers load the product images directly from Shopify's CDN.

**Data Storage**: Product information retrieved from Shopify is cached locally in your WordPress database. No data is sent back to Shopify.

### Service Links and Legal Information

By using this plugin, you are subject to Shopify's terms of service and privacy policies:

* [Shopify Terms of Service](https://www.shopify.com/legal/terms)
* [Shopify Privacy Policy](https://www.shopify.com/legal/privacy)
* [Shopify API Terms](https://www.shopify.com/legal/api-terms)
* API documentation: [Storefront API](https://shopify.dev/docs/api/storefront), [Admin API](https://shopify.dev/docs/api/admin-graphql)

**API Endpoint Format**:
- Quick Connect: `https://{your-store}.myshopify.com/api/2026-07/graphql.json`
- Shopify app: `https://{your-store}.myshopify.com/admin/api/2026-07/graphql.json`

With a Shopify app the plugin detects the latest API version itself. The version for Quick Connect is updated in plugin releases.

> [!NOTE]
> The domain `shop.example.com` may appear in the plugin as a placeholder fallback when no store is configured. This is a non-functional example domain—you must connect your actual Shopify store on the **Shopify Products** admin page for the plugin to work.

## 🚀 Installation

### Standard Installation

1. **Download** the plugin or clone this repository:
   ```bash
   git clone https://github.com/HosseinKarami/products-showcase.git
   cd products-showcase
   ```

2. **Install Dependencies**:
   ```bash
   # Install npm dependencies
   npm install
   
   # Build the block assets
   npm run build
   
   # (Optional) Install PHP dependencies if using Composer autoloader
   composer install --no-dev
   ```

3. **Upload** to `/wp-content/plugins/products-showcase/`

4. **Activate** the plugin through WordPress admin

5. **Connect** your store at **Shopify Products** in the WordPress admin menu

### Development Installation

For active development with hot reloading:

```bash
# Clone repository
git clone https://github.com/HosseinKarami/products-showcase.git
cd products-showcase

# Install dependencies
npm install

# Start development server (watches for changes)
npm start

# In another terminal, run linting
npm run lint:js
npm run lint:css
```

## ⚙️ Configuration

### Quick Connect

1. Go to **Shopify Products** in WordPress admin
2. Enter your **Store address** (e.g., `your-store.myshopify.com` or `www.your-store.com`)
3. Click **"Connect"** - done! ✅

This works for every store that is open to the public, and shows the products that are published in its online store.

### Connect with a Shopify App

Use this when your store is password protected, or to show products that are not published in your online store. [INSTALLATION.md](INSTALLATION.md#connect-with-a-shopify-app) describes the same steps in more detail.

#### 1. Create a Shopify Custom App

1. Log in to your **Shopify Admin**
2. Navigate to **Settings → Apps and sales channels**
3. Click **"Develop apps"**
4. Click **"Create an app"** and give it a name (e.g., "WordPress Integration")

#### 2. Configure API Access

1. In your app, go to the **"Configuration"** tab
2. Under **"Admin API integration"**, click **"Configure"**
3. Enable the following scope:
   - ✅ `read_products` (required)
4. Click **"Save"**
5. **Important**: Under **"Allowed redirection URL(s)"**, add the Redirect URL shown in your WordPress plugin settings

#### 3. Get Your Credentials

1. Go to the **"API credentials"** tab in your Shopify app
2. Copy the **Client ID**
3. Copy the **Client secret**

#### 4. Connect via OAuth

1. Go to **Shopify Products** in WordPress admin and enter your **Store address**
2. Open **"Connect with a Shopify app instead"**
3. Paste your **Client ID**
4. Paste your **Client Secret**
5. Click **"Connect with app"**
6. You'll be redirected to Shopify to authorize the connection
7. After authorizing, you'll be redirected back to WordPress - done! ✅

The plugin automatically:
- Obtains the access token via secure OAuth
- Detects the latest supported Shopify API version
- Tests the connection and displays your store name

## 📖 Usage

### Adding the Block

1. **Edit** any page or post
2. Click **"+"** to add a block
3. Search for **"Products Showcase"**
4. Add the block to your content

### Block Settings

All settings are in the **block sidebar** (Inspector Controls):

#### Basic Settings
- **Title**: Optional heading for the block
- **Description**: Optional description text

#### Content Type
- **Individual Products**: Select specific products manually
- **Collection**: Display all products from a collection

#### Products Mode
- **Search Products**: Type to search and select products
- Products display with image preview
- **Reorder**: Use up/down arrows to change order
- **Remove**: Delete products from selection

#### Collection Mode
- **Search Collection**: Type to find collections
- Shows collection name and product count
- **Sort by**: Shopify's order, newest, best selling, or price
- **Product Limit**: Control how many products to show (1-50)

In both modes, **Display Options → Hide sold-out products** leaves out products that cannot be bought. Otherwise they show a "Sold out" badge.

### Display Modes

**Multiple Products** - Displays as a carousel:
- Touch/swipe enabled on mobile
- Arrow navigation on desktop
- Automatically hides nav if only 1 product

**Single Product** - Special two-column layout:
- Product image + info on left
- Product details on right
- Perfect for featured products

### Using the Elementor Widget

1. Edit a page with Elementor (the free version is enough)
2. Search for **"Shopify Products"** in the panel and drag the widget to the page
3. Search for products or a collection

The widget has the same options as the block. Colors and typography are in the **Style** tab, background and spacing in the **Advanced** tab. If Elementor is switched off later, the page shows the same products through the shortcode.

### Using the Shortcode (Classic Editor & Page Builders)

If you're not using the block editor or Elementor, you can display the carousel anywhere
with the `[products_showcase]` shortcode. It works in the Classic editor,
text widgets, and most page builders.

**Show a collection:**

```text
[products_showcase collection="123456789"]
```

**Show specific products:**

```text
[products_showcase products="111111111,222222222,333333333"]
```

**With a title and a call-to-action button:**

```text
[products_showcase collection="123456789" title="Featured" button_text="Shop all" button_url="https://example.com/shop"]
```

You can find a product or collection ID in its Shopify admin URL. IDs may be
the plain number or the full `gid://shopify/...` value; both work.

**Available attributes**

| Attribute | Description | Default |
|-----------|-------------|---------|
| `collection` | Shopify collection ID. Use this **or** `products`. | — |
| `products` | Comma-separated Shopify product IDs. | — |
| `limit` | Max products in collection mode (1–50). | `12` |
| `sort` | Order of a collection: `newest`, `best-selling`, `price-low` or `price-high`. | Shopify's order |
| `hide_sold_out` | Leave out products that are sold out (`yes`/`no`). | `no` |
| `layout` | Display layout: `carousel` or `grid`. | `carousel` |
| `columns` | Desktop column count in grid layout (2–6). | `3` |
| `title` | Optional heading above the carousel. | — |
| `description` | Optional description below the title. | — |
| `button_text` | Call-to-action button label. | — |
| `button_url` | Call-to-action button link. | — |
| `button_new_tab` | Open the button link in a new tab (`yes`/`no`). | `no` |
| `new_tab` | Open product card links in a new tab (`yes`/`no`). | `yes` |
| `hover_image` | Show the product's second image on hover (`yes`/`no`). | `yes` |
| `card_width` | Fixed card/image width in pixels (120–600). | responsive |
| `disable_padding` | Span the full width (block themes) or remove the block's vertical padding (classic themes) (`yes`/`no`). | `no` |
| `background` | Block background color. | — |
| `text_color` | Block text color. | — |
| `button_bg` | CTA button background color. | — |
| `button_text_color` | CTA button text color. | — |
| `button_bg_hover` | CTA button background color on hover. | — |
| `button_text_hover` | CTA button text color on hover. | — |

If neither `collection` nor `products` is provided, nothing is displayed on the
front end.

**Same-tab navigation with a fixed card size:**

```text
[products_showcase collection="123456789" new_tab="no" hover_image="no" card_width="240"]
```

**Four-column grid instead of a carousel:**

```text
[products_showcase collection="123456789" layout="grid" columns="4"]
```

## 🎨 Customization

### Custom CSS

Target these classes for styling:

```css
/* Container */
.wp-block-products-showcase-products { }
.prodshow-shopify-block { }
.prodshow-container { }

/* Header */
.prodshow-title { }
.prodshow-description { }
.prodshow-cta-button { }

/* Carousel */
.prodshow-carousel { }
.prodshow-carousel-viewport { }
.prodshow-carousel-container { }
.prodshow-carousel-btn { }

/* Product Cards */
.prodshow-product-card { }
.prodshow-product-image { }
.prodshow-product-title { }
.prodshow-product-price { }
.prodshow-product-swatches { }
.prodshow-swatch { }
.prodshow-sale-badge { }
.prodshow-sold-out-badge { }

/* Single Product Layout */
.prodshow-single-product { }
.prodshow-single-info { }
```

### Template Overrides

Copy templates to your theme for customization. Copies made before 1.7.0 keep working, but do not show the new price format, smaller images and "Sold out" badge until you copy `product-card.php` again:

```
your-theme/
  products-showcase/
    block-template.php
    product-card.php
```

The plugin will use your theme templates if they exist.

## 🔧 Developer Documentation

### Source Code

This plugin uses build tools (npm and webpack via @wordpress/scripts) to compile and minify JavaScript and CSS assets. The **human-readable source code** is available in the following locations:

- **JavaScript Source**: `/src/` directory (React components and block registration)
- **CSS/SCSS Source**: `/src/editor.scss` and `/src/style.scss`
- **PHP Source**: `/includes/` directory (all PHP classes)
- **Templates**: `/templates/` directory (PHP templates)

The compiled/minified production files are located in `/build/` directory. To review or modify the source code:

1. Clone the repository from [GitHub](https://github.com/HosseinKarami/products-showcase)
2. Install dependencies: `npm install`
3. Make changes to files in `/src/` directory
4. Rebuild assets: `npm run build`

For more information about the build process, see the [Build Scripts](#build-scripts) section below.

### Project Structure

```
products-showcase/
├── .editorconfig          # Editor configuration
├── .gitignore            # Git ignore rules
├── package.json          # npm dependencies & scripts
├── phpcs.xml.dist        # PHP CodeSniffer config
├── composer.json         # PHP dependencies (minimal)
├── uninstall.php         # Proper cleanup on uninstall
│
├── src/                  # Source files (React/SCSS)
│   ├── block.json       # Block metadata
│   ├── index.js         # Block registration
│   ├── edit.js          # Block editor component
│   ├── editor.scss      # Editor styles
│   ├── style.scss       # Frontend styles
│   └── components/      # React components
│       ├── ProductSearch.js
│       ├── CollectionSearch.js
│       └── ProductList.js
│
├── build/               # Compiled assets (gitignored)
│   ├── index.js
│   ├── index.asset.php
│   └── *.css
│
├── includes/            # PHP classes
│   ├── class-shopify-api.php
│   ├── class-shopify-storefront.php  # Quick Connect
│   ├── class-shopify-oauth.php
│   ├── class-shopify-token.php
│   ├── class-product-display.php     # Prices and image sizes
│   ├── class-shopify-block.php
│   ├── class-elementor.php
│   ├── elementor/                    # Elementor widget and search control
│   ├── class-rest-api.php
│   ├── class-admin-settings.php
│   ├── class-enqueue-assets.php
│   └── class-shopify-graphql-types.php
│
├── assets/              # Static assets
│   ├── admin/          # Admin CSS/JS
│   ├── elementor/      # Search control in the Elementor editor
│   └── css/            # Frontend styles
│
└── templates/           # PHP templates
    ├── block-template.php
    └── product-card.php
```

### Build Scripts

```bash
# Development - watch for changes
npm start

# Production build
npm run build

# Linting
npm run lint:js        # Lint JavaScript
npm run lint:css       # Lint styles
npm run lint:pkg-json  # Lint package.json

# Formatting
npm run format         # Auto-fix code style

# Create plugin zip
npm run plugin-zip
```

### REST API Endpoints

The plugin registers these REST API endpoints:

```
GET  /wp-json/prodshow-shopify/v1/connection-status
GET  /wp-json/prodshow-shopify/v1/search-products?query=shirt
GET  /wp-json/prodshow-shopify/v1/search-collections?query=summer
POST /wp-json/prodshow-shopify/v1/clear-cache
GET  /wp-json/prodshow-shopify/v1/cache-status
```

### Hooks & Filters

```php
// Modify cache duration
add_filter('prodshow_cache_duration', function($duration) {
    return 2 * HOUR_IN_SECONDS;
});

// Customize product data before display
add_filter('prodshow_product_data', function($product) {
    // Modify product data
    return $product;
}, 10, 1);

// Add custom product filtering (runs last, right before display;
// $attributes are the block/shortcode attributes of the instance)
add_filter('prodshow_filter_products', function($products, $attributes) {
    // Filter products array
    return $products;
}, 10, 2);

// Change how a price is written. The template escapes the result
add_filter('prodshow_formatted_price', function($formatted, $amount, $currency) {
    return $formatted . ' ' . $currency;
}, 10, 3);
```

### Programmatic Usage

```php
// Get Shopify API instance
$shopify_api = new PRODSHOW_Shopify_API();

// Search products
$products = $shopify_api->search_products('shirt');

// Search collections
$collections = $shopify_api->search_collections('summer');

// Fetch product data
$product = $shopify_api->fetch_product_data('gid://shopify/Product/123456');

// Fetch collection products  
$products = $shopify_api->fetch_collection_products('gid://shopify/Collection/789', 12);
```

## 🐛 Troubleshooting

### Products Not Showing

1. **Check the connection** on the Shopify Products admin page
2. **Verify connection** - Green checkmark should appear
3. **Clear cache** using button in settings
4. **Check product status** - Draft products are hidden (Active and Archived show). With Quick Connect, products also have to be published in the online store

### "This store is password protected"

Quick Connect can only read stores that visitors can open. Remove the password in Shopify under **Online Store → Preferences**, or connect with a Shopify app.

### "Shopify no longer accepts this connection"

Open the Shopify Products admin page and connect again. If the store is open to the public, its address is enough. Common causes with a Shopify app:

1. **The app was uninstalled** in Shopify, or its Client Secret changed
2. **Another site uses the same Shopify app** - Shopify keeps one active connection per app and store, so give each site (including staging copies) its own app
3. **The store was connected with 1.6.1 or older** using an app created on or after December 1, 2026

### Block Not Appearing

1. **Rebuild assets**: Run `npm run build`
2. **Check console** for JavaScript errors
3. **Clear browser cache** and WordPress cache
4. **Verify file permissions** on build directory

### Search Not Working

1. **Check REST API** - Visit `/wp-json/prodshow-shopify/v1/connection-status`
2. **Verify the connection** on the Shopify Products admin page
3. **Check browser console** for errors
4. **Test with WordPress REST API Handbook**

### Build Errors

1. **Node version**: Ensure Node.js 18+ is installed
2. **Clean install**:
   ```bash
   rm -rf node_modules package-lock.json
   npm install
   npm run build
   ```
3. **Check @wordpress/scripts** version compatibility


## 🌍 Translation

The plugin is translation-ready:

1. Use [Loco Translate](https://wordpress.org/plugins/loco-translate/) or [Poedit](https://poedit.net/)
2. Text domain: `products-showcase`
3. Translation files go in `/languages/` directory


## 🤝 Contributing

Contributions are welcome! Please follow these steps:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Run linting: `npm run lint:js && npm run lint:css`
4. Commit your changes (`git commit -m 'Add amazing feature'`)
5. Push to the branch (`git push origin feature/amazing-feature`)
6. Open a Pull Request

### Development Guidelines

- Follow WordPress Coding Standards
- Write JSDoc comments for JavaScript
- Test on WordPress 6.0+
- Ensure mobile responsiveness
- Update README if adding features

## 📄 License

This project is licensed under the GPL v2 or later - see the [LICENSE](LICENSE) file for details.

## 💖 Credits

- Built with [Embla Carousel](https://www.embla-carousel.com/)
- Trackpad swipes by [Embla Carousel Wheel Gestures](https://github.com/xiel/embla-carousel-wheel-gestures)
- Powered by [@wordpress/scripts](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-scripts/)
- Inspired by modern e-commerce UX patterns

## 🙏 Support

- **Website**: [prodshowcase.com](https://prodshowcase.com/)
- **Issues**: [GitHub Issues](https://github.com/HosseinKarami/products-showcase/issues)


**Made with ❤️ by [Hossein Karami](https://hosseinkarami.com)**

