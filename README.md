# ZimAdsense Integration WordPress Plugin

A professional WordPress plugin that seamlessly integrates ZimAdsense ad network with your WordPress site. Manage ad scripts, positions, and track performance directly from your WordPress dashboard.

## Features

- **Easy Integration**: Connect your ZimAdsense publisher account with just a few clicks
- **Onboarding Wizard**: Step-by-step setup guide with animations and visual highlights
- **Ad Management**: Create and manage multiple ad units with different sizes and positions
- **Flexible Positioning**: Choose from multiple automatic placement options or use shortcodes for manual placement
- **Post Type Targeting**: Control which post types display your ads
- **Page Exclusion**: Exclude specific pages from showing ads
- **Secure**: All API communications are secured with nonces and proper sanitization
- **Modern UI**: Clean, intuitive dashboard interface
- **Production Ready**: Follows WordPress coding standards and security best practices

## Installation

### Quick Start

1. **Upload the Plugin**
   - Download or clone the plugin files
   - Upload the `zimadsense-integration` folder to `/wp-content/plugins/` directory
   - Or use WordPress admin: Plugins > Add New > Upload Plugin

2. **Activate the Plugin**
   - Go to Plugins in WordPress admin
   - Find "ZimAdsense Integration"
   - Click "Activate"
   - The onboarding wizard will automatically start to guide you through setup

3. **Follow the Onboarding Wizard**
   - The wizard will automatically appear after activation
   - Follow the step-by-step instructions
   - Each step will highlight the relevant fields and provide guidance

## Configuration

### Step 1: Connect to ZimAdsense

1. Go to **ZimAdsense > Settings**
2. Enter your ZimAdsense URL (default: https://zimadsense.com)
3. Enter your publisher username/email and password
4. Click "Authenticate" to verify your credentials
5. Enter your Publisher ID and Encrypted Publisher ID

### Getting Your Publisher Credentials

#### Encrypted Publisher ID (Required)

This is the most important credential. Here's how to find it:

1. Log in to your ZimAdsense account
2. Go to **Publisher → Advertisements**
3. Click "Copy Script" on any ad unit
4. In the copied script, find: `data-publisher="..."`
5. Copy the value between the quotes - this is your Encrypted Publisher ID

**Example:**
```html
<div class='MainAdverTiseMentDiv' data-publisher="eyJpdiI6Inl..." data-adsize="300x250"></div>
```
The value `eyJpdiI6Inl...` is your encrypted publisher ID.

#### Publisher ID (Optional)

- Your Publisher ID is your user ID (usually a numeric value)
- Not directly displayed in the dashboard
- Optional for plugin operation (encrypted ID is sufficient)
- You can find it by checking your account details or contacting ZimAdsense support

### Step 2: Add Ad Units

1. Go to **ZimAdsense > Ad Management**
2. Click "Add New Ad"
3. Select an ad size (e.g., 300x250, 728x90)
4. Choose a position:
   - **Manual (Shortcode)**: Use `[zimadsense size="300x250"]` to place manually
   - **Before Content**: Automatically placed before post content
   - **After Content**: Automatically placed after post content
   - **Before Post**: Placed before the post
   - **After Post**: Placed after the post
   - **Header**: Placed in the header
   - **Footer**: Placed in the footer
   - **Sidebar**: Placed in the sidebar
5. Set priority (lower numbers execute first)
6. Select post types where the ad should appear
7. Enable/disable the ad unit
8. Click "Save Ad"

### Step 3: Configure General Settings

1. Go to **ZimAdsense > Settings**
2. Enable/disable "Auto Inject Ads"
   - If enabled, ads will be automatically placed based on position settings
   - If disabled, ads will only appear when using shortcodes

## Usage

### Shortcodes

Place ads manually anywhere in your content using shortcodes:

**By ad size:**
```
[zimadsense size="300x250"]
```

**By ad ID:**
```
[zimadsense id="123"]
```

### Automatic Placement

When "Auto Inject Ads" is enabled, ads will be automatically placed based on their position settings. You can control:

- Which post types show ads
- Which specific pages to exclude
- Priority order for multiple ads

## Integration Compatibility

### ✅ Verified Compatibility

The plugin is fully compatible with ZimAdsense platform:

- **Ad Script Format**: Uses the exact same format as ZimAdsense
- **Ad Loading**: Leverages the same endpoint structure (`/ads/{publisher}/{adsize}/{hostname}`)
- **Publisher ID**: Works with encrypted publisher ID from dashboard
- **Ad Types**: Supports all standard ad sizes (300x250, 728x90, 320x50, 300x600, 970x250, 160x600)
- **Domain Handling**: Automatically detects domain via browser API
- **No Platform Changes Required**: Works with existing ZimAdsense infrastructure

### How It Works

1. Plugin generates ad scripts using the same format as ZimAdsense
2. Frontend loads ZimAdsense's ad.js script
3. Ad.js automatically fetches ads from ZimAdsense API
4. Ads display seamlessly on your WordPress site

## Troubleshooting

### Connection Issues

- Verify your ZimAdsense URL is correct (default: https://zimadsense.com)
- Check that your site can reach the ZimAdsense server
- Ensure SSL certificates are valid
- Use the "Test Connection" button in Settings

### Ads Not Showing

- Verify your Publisher ID and Encrypted Publisher ID are correct
- Check that ads are enabled in Ad Management
- Ensure "Auto Inject Ads" is enabled in Settings (or use shortcodes)
- Verify your domain is verified in ZimAdsense dashboard
- Check browser console for JavaScript errors
- Ensure your ZimAdsense account is active and verified

### Authentication Fails

- Double-check your username/email and password
- Ensure your ZimAdsense account is active
- Try logging in directly to ZimAdsense to verify credentials
- Make sure your account has publisher permissions

### Onboarding Wizard Issues

- If the wizard doesn't appear, you can restart it by going to any ZimAdsense admin page
- You can skip the wizard at any time and configure manually
- The wizard will automatically detect completed steps

## Security

This plugin follows WordPress security best practices:

- All form submissions are protected with nonces
- All user input is sanitized and validated
- API credentials are stored securely
- No sensitive data is exposed in frontend code
- Follows WordPress coding standards
- Capability checks for all admin functions

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- Active ZimAdsense publisher account
- Domain verified in ZimAdsense dashboard

## Support

For support, please visit:
- Plugin support: [ZimAdsense Support](https://zimadsense.com)
- Documentation: [ZimAdsense Documentation](https://zimadsense.com/docs)

## Changelog

### 1.0.0
- Initial release
- Onboarding wizard with step-by-step guidance
- Basic ad management
- Multiple positioning options
- Shortcode support
- Post type targeting
- Page exclusion
- Secure API integration
- Modern admin interface

## License

GPL v2 or later

Copyright (c) 2024 ZimAdsense

This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
