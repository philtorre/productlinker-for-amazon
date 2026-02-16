# ProductLinker for Amazon

A WordPress plugin that lets you create and manage product lists with your Amazon Associates ID - no API required.

https://wordpress.org/plugins/productlinker-for-amazon

This plugin is not affiliated with or endorsed by Amazon. Amazon is a trademark of Amazon.com, Inc.

## Description

ProductLinker for Amazon is a simple, lightweight WordPress plugin that allows you to create product lists and display them on your site with affiliate links. Unlike other Amazon plugins, this doesn't require the Amazon Product Advertising API, making it perfect for sites that don't meet Amazon's API requirements or prefer a simpler solution.

### Features

- Easy-to-use admin interface for managing product lists
- No Amazon API credentials required
- Multiple display styles (text, cards, list, simple)
- Optional headers for each product list
- Responsive design that works on all devices
- Amazon Associates ID integration for earning commissions
- Clean, modern product cards with customizable colors
- Shortcode support for easy embedding
- Security-focused with proper sanitization and validation

## Installation

1. Download the plugin files
2. Upload the `productlinker-for-amazon` folder to your `/wp-content/plugins/` directory
3. Activate the plugin through the 'Plugins' menu in WordPress
4. Go to Settings > ProductLinker for Amazon to configure the plugin

## Configuration

### 1. Set Your Amazon Associates ID

1. Navigate to **Settings > ProductLinker for Amazon** in your WordPress admin
2. Enter your Amazon Associates Tracking ID (e.g., `yourtag-20`)
3. Click **Save Settings**

### 2. Create Product Lists

1. On the same settings page, click **+ New Product List**
2. Enter a **Collection Display Name** (e.g., "Kitchen Essentials")
3. Optionally add a **Header** (e.g., "Equipment I Use") - displayed above products
4. Note the auto-generated shortcode shown below the name
5. Add products to the list:
   - **ASIN**: The Amazon product code (e.g., `B08N5WRWNW`)
   - **Product Title**: A descriptive title for the product
6. Add as many products as you need
7. Click **Save Settings**

### Finding Amazon ASINs

The ASIN (Amazon Standard Identification Number) can be found on any Amazon product page:
- In the product URL: `amazon.com/dp/B08N5WRWNW`
- In the product details section
- It's typically a 10-character alphanumeric code

## Usage

### Basic Shortcode

To display a product list on any post or page, use:

```
[productlinker]collection-slug[/productlinker]
```

The collection slug is shown in the admin interface when you create a product list (e.g., `kitchen-essentials`).

### Shortcode Attributes

The shortcode supports several optional attributes:

#### Style

Choose how products are displayed:

```
[productlinker]collection-name[/productlinker]                    (text style - default)
[productlinker style="text"]collection-name[/productlinker]       (clean text links)
[productlinker style="cards"]collection-name[/productlinker]      (styled cards with buttons)
[productlinker style="list"]collection-name[/productlinker]       (bulleted list with icons)
[productlinker style="simple"]collection-name[/productlinker]     (inline links separated by |)
```

#### Header

Add or override the header displayed above products:

```
[productlinker header="Equipment"]collection-name[/productlinker]      (override header)
[productlinker header="false"]collection-name[/productlinker]          (hide header)
```

#### Columns

For the cards style, specify the number of columns (1-4):

```
[productlinker style="cards" columns="3"]collection-name[/productlinker]   (3 columns - default)
[productlinker style="cards" columns="2"]collection-name[/productlinker]   (2 columns)
[productlinker style="cards" columns="4"]collection-name[/productlinker]   (4 columns)
```

#### Link Target

Control whether links open in a new tab:

```
[productlinker target="_blank"]collection-name[/productlinker]  (new tab - default)
[productlinker target="_self"]collection-name[/productlinker]   (same tab)
```

#### Disclosure

Control affiliate disclosure display:

```
[productlinker disclosure="true"]collection-name[/productlinker]   (show disclosure - default)
[productlinker disclosure="false"]collection-name[/productlinker]  (hide disclosure)
```

#### Combined Attributes

You can combine multiple attributes:

```
[productlinker style="cards" columns="2" header="My Tools"]kitchen-tools[/productlinker]
```

## Display Styles

### Text (Default)
Clean text links that inherit your theme's colors. Best for natural-looking content that blends with your posts. Each product is displayed on its own line with a subtle underline.

### Cards
Beautiful product cards with titles and "View on Amazon" buttons. Responsive grid layout. Customize colors in the Design tab.

### List
Vertical list with hover effects and external link icons. Clean bulleted format.

### Simple
Inline text links separated by pipes (|). Perfect for embedding within paragraphs.

## Examples

### Example 1: Recipe Equipment List

**Admin Setup:**
- Product List Name: "Kitchen Tools"
- Header: "Equipment I Use"
- Products:
  - ASIN: `B08N5WRWNW`, Title: "12-inch Cast Iron Skillet"
  - ASIN: `B000123456`, Title: "Chef's Knife"
  - ASIN: `B000789012`, Title: "Wooden Cutting Board"

**Shortcode:**
```
[productlinker]kitchen-tools[/productlinker]
```

**Output:**
```
Equipment I Use
12-inch Cast Iron Skillet
Chef's Knife
Wooden Cutting Board
```
(Each item is a clickable affiliate link)

### Example 2: Product Cards

**Shortcode:**
```
[productlinker style="cards" columns="3"]kitchen-tools[/productlinker]
```

### Example 3: Override Header Per Page

**Shortcode:**
```
[productlinker header="Tools for This Recipe"]kitchen-tools[/productlinker]
```

## Styling & Customization

### Design Tab (Cards Style Only)

The Design tab in settings lets you customize the cards style:
- Button background color
- Button hover color
- Button text color
- Card border color
- Card hover border color
- Product title color

**Note:** The text, list, and simple styles inherit your theme's colors for a natural look.

### Custom CSS

You can add custom CSS in your theme:

```css
/* Customize card background */
.prodlinker-product-card {
    background: #f5f5f5;
}

/* Customize button color */
.prodlinker-product-link {
    background: #007bff;
}

/* Customize header */
.prodlinker-header {
    font-size: 1.2em;
    color: #333;
}

/* Customize text links */
.prodlinker-text-link {
    color: #0066c0;
}
```

## Technical Details

### File Structure

```
productlinker-for-amazon/
├── admin/
│   └── class-prodlinker-admin.php         # Admin settings page
├── assets/
│   └── css/
│       └── prodlinker-styles.css          # Frontend styles
├── includes/
│   └── class-prodlinker-shortcode.php     # Shortcode handler
├── languages/                             # Translation files
├── productlinker-for-amazon.php           # Main plugin file
├── readme.txt                             # WordPress.org readme
└── README.md                              # Documentation
```

### Data Storage

Product lists are stored in the WordPress options table as JSON:

```json
{
  "associates_id": "yourtag-20",
  "collections": {
    "kitchen-tools": {
      "name": "Kitchen Tools",
      "header": "Equipment I Use",
      "products": [
        {
          "asin": "B08N5WRWNW",
          "title": "Cast Iron Skillet"
        }
      ]
    }
  }
}
```

### Amazon Link Format

All product links follow this format:
```
https://www.amazon.com/dp/{ASIN}?tag={your-associates-id}
```

### Security Features

- Input sanitization with `sanitize_text_field()` and `sanitize_key()`
- Output escaping with `esc_html()`, `esc_url()`, and `esc_attr()`
- Nonce verification for form submissions
- Capability checks for admin access
- ASIN validation (alphanumeric, uppercase)

## Frequently Asked Questions

### Do I need an Amazon API key?

No! This plugin works without the Amazon Product Advertising API. You only need an Amazon Associates account and your tracking ID.

### How do I get an Amazon Associates ID?

Sign up for the [Amazon Associates Program](https://affiliate-program.amazon.com/). Once approved, you'll receive a tracking ID (e.g., `yourtag-20`).

### Can I create multiple product lists?

Yes! Create as many product lists as you need. Each one gets its own unique shortcode.

### What's the difference between the styles?

- **Text** (default): Clean text links, inherits theme colors, best for natural content
- **Cards**: Styled boxes with buttons, customizable colors, good for featured products
- **List**: Bulleted list with icons, good for equipment/supply lists
- **Simple**: Inline links with `|` separator, good for within paragraphs

### Does this work with Amazon international sites?

Currently, the plugin uses amazon.com (US). You can modify the URL in `class-prodlinker-shortcode.php` to use other Amazon domains (e.g., amazon.co.uk, amazon.de).

### Is this plugin GDPR compliant?

The plugin doesn't collect or store any user data. It only stores your Associates ID and product information in your WordPress database.

### Can I use this in Gutenberg blocks?

Yes! Add a Shortcode block and paste your `[productlinker]` shortcode into it.

## Support

For issues, questions, or feature requests, please visit the plugin repository or contact the developer.

## Changelog

### 1.0.0
- Initial release
- Product list management with unlimited lists
- Four display styles: text (default), cards, list, simple
- Optional headers for product lists
- Design customization for cards style
- Built-in affiliate disclosure with positioning options
- Export/Import product lists as JSON
- Shortcode documentation in admin settings
- Responsive design for all devices
- GDPR compliant - no user tracking
- WordPress coding standards compliant

## License

This plugin is licensed under the GPL v2 or later.

## Credits

Developed by Phil Torre

## Disclaimer

This plugin is not affiliated with or endorsed by Amazon. Amazon and the Amazon logo are trademarks of Amazon.com, Inc. or its affiliates. Please ensure you comply with the [Amazon Associates Operating Agreement](https://affiliate-program.amazon.com/help/operating/agreement) when using this plugin.
