=== Jalpi Login and Notifications ===
Contributors: konceptwise
Tags: whatsapp, woocommerce, notifications, otp, messaging
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send automated WhatsApp notifications and enable OTP login/register using Jalpi API. Integrate WhatsApp Business messaging with WooCommerce.

== Company Information ==

**Konceptwise Digital Media Pvt. Ltd.** is the parent company that officially develops and maintains this plugin.

**Products under Konceptwise Digital Media Pvt. Ltd.:**
* **Jalpi** - WhatsApp Business API solution for enterprises

== Description ==

Jalpi Login and Notifications is a comprehensive WordPress plugin that integrates WhatsApp Business messaging into your WooCommerce store. It enables automated customer notifications and secure phone-based authentication through WhatsApp OTP verification.

This plugin serves two primary functions:

**1. Automated WhatsApp Notifications for WooCommerce:**
When customers place orders in your WooCommerce store, this plugin automatically sends WhatsApp messages at key points in the order lifecycle. Messages are sent using approved WhatsApp Business templates and can be customized with dynamic order information such as order ID, total amount, shipping details, and tracking information.

**2. WhatsApp OTP Authentication:**
Provides a secure, phone-based login and registration system for your WordPress site. Users can authenticate using their phone numbers via WhatsApp OTP codes, eliminating the need for traditional passwords and improving user experience while maintaining security through rate limiting and lockout mechanisms.

**Key Capabilities:**
* **Send Automated WhatsApp Notifications** - Automatically send WhatsApp messages to customers when order statuses change (pending, processing, completed, cancelled, refunded, etc.)
* **WhatsApp OTP Login/Register** - Let customers login or register using WhatsApp OTP verification with support for 200+ countries
* **Flow-Based Message System** - Create custom message flows for different WooCommerce events with template selection and parameter mapping
* **Template Management** - Fetch and view WhatsApp templates directly from your Jalpi account with template details and language codes
* **Detailed Logging** - Track all message sending activity with masked sensitive data for debugging and monitoring
* **Cache Management** - Efficient caching system for country lists and API responses to improve performance
* **Security Features** - Rate limiting, attempt tracking, IP-based lockouts, and nonce verification for all AJAX requests

= Key Features =

**WooCommerce Integration:**
* **Order Status Notifications** - Automatically trigger WhatsApp messages for all WooCommerce order statuses (pending, processing, on-hold, completed, cancelled, refunded, failed)
* **Template-Based Messaging** - Uses approved WhatsApp Business API templates with dynamic parameter substitution
* **Multiple Flows per Event** - Create multiple message flows for the same order event (e.g., different templates or languages)
* **Custom Field Mapping** - Map order data (customer name, order ID, total, items, tracking link, etc.) to template parameters
* **Header Support** - Configure template headers (text, image, video, document) and links
* **Language Selection** - Support for multiple language templates for international stores
* **Idempotency Protection** - Prevents duplicate message sending for the same order+event combination

**WhatsApp OTP Authentication:**
* **Login via WhatsApp OTP** - Users can login using their phone number and a one-time password sent via WhatsApp
* **Registration via WhatsApp OTP** - New user registration with phone verification and optional email collection
* **Country Code Selection** - Comprehensive dropdown with 200+ countries fetched from Jalpi API with caching
* **Phone Number Normalization** - Automatic handling of international and local phone number formats
* **User Matching Logic** - Intelligent user lookup using WooCommerce billing/shipping phone fields
* **Rate Limiting** - Configurable cooldown periods between OTP requests per phone number
* **Attempt Tracking** - IP-based attempt tracking with configurable limits and lockout periods
* **Security Features** - Nonce verification, input sanitization, and secure session handling

**Admin Features:**
* **Easy-to-Use Dashboard** - Overview page with quick stats and API connection status
* **Template Browser** - View all available WhatsApp templates from your Jalpi account with details
* **Template Tester** - Test templates directly from the admin panel
* **Flow Management Interface** - Visual interface to create, edit, enable/disable, and delete message flows
* **API Connection Testing** - Built-in tool to verify API credentials and connectivity
* **Debug Logs Viewer** - View detailed logs with masked sensitive data for troubleshooting
* **OTP Settings Panel** - Configure OTP template, language, attempt limits, lockout duration, and resend cooldown
* **Cache Management** - View cache status and clear cache for country lists and API responses

= Requirements =

* WordPress 5.8 or higher
* WooCommerce 6.0 or higher (required)
* PHP 7.4 or higher
* A Jalpi API account ([Get one here](https://jalpi.com/))

= Privacy & Data =

**Data Collection and Usage:**
This plugin collects and uses the following data:
* **Phone Numbers** - Stored in WordPress user meta (billing_phone, shipping_phone) for OTP authentication and message delivery
* **Email Addresses** - Collected during registration (optional) and stored in standard WordPress user accounts
* **Order Information** - Order data (ID, total, status, items, dates) is used to populate WhatsApp message templates
* **IP Addresses** - Used for rate limiting and security purposes (stored in transients, not permanently)

**Data Sharing:**
* Customer phone numbers and order information are sent to Jalpi API for WhatsApp message delivery
* No data is shared with any third parties except Jalpi
* All data transmission uses HTTPS encryption
* Jalpi API is a business messaging service provider compliant with WhatsApp Business API requirements

**Data Security:**
* Phone numbers are stored securely in WordPress database using standard WordPress user meta fields
* Sensitive data (phone numbers, OTP codes, API keys) are automatically masked in debug logs
* All AJAX requests use WordPress nonce verification for security
* Rate limiting and lockout mechanisms protect against abuse
* API keys are stored in WordPress options with proper sanitization

**Logging:**
* Debug logs are stored in uploads/business-whats-alert/jalpi-ln-debug.log
* Logs can be enabled/disabled from the Settings tab
* All sensitive information in logs is masked (phone numbers show only last 4 digits, OTP codes are hidden)
* Logs can be cleared manually from the Logs tab

Please review Jalpi's privacy policy before using this plugin: [Jalpi Privacy Policy](https://jalpi.com/privacy-policy/)

== Installation ==

**Step-by-Step Installation:**

1. **Upload the Plugin:**
   * Upload the plugin files to `/wp-content/plugins/jalpi-login-and-notifications/`, or
   * Install through WordPress admin → Plugins → Add New → Upload Plugin

2. **Activate the Plugin:**
   * Navigate to WordPress admin → Plugins
   * Find "Jalpi Login and Notifications" and click "Activate"

3. **Configure API Connection:**
   * Go to "Jalpi Login" in your WordPress admin menu
   * Navigate to the Settings tab
   * Enter your Jalpi API key (obtain from https://jalpi.com/)
   * Click "Test API Connection" to verify your credentials
   * Enable "WooCommerce Integration" if you want order notifications
   * Enable "Logs" if you want to track message sending activity

4. **Configure WooCommerce Notifications (Optional):**
   * Go to the Flows tab
   * Click "Add Flow" to create a new message flow
   * Select a trigger event (e.g., "Order Status: Processing")
   * Choose a WhatsApp template and language
   * Configure parameter mapping (map order data to template variables)
   * Enable the flow and save

5. **Configure OTP Authentication (Optional):**
   * Go to the OTP tab
   * Enable "Enable OTP Login" and/or "Enable OTP Register"
   * Select your OTP template and language (or create a flow for OTP)
   * Configure attempt limits, lockout duration, and resend cooldown
   * Use shortcodes `[jalpi_ln_login]` and `[jalpi_ln_register]` on your pages

**Shortcode Usage:**
* `[jalpi_ln_login]` - Displays the WhatsApp OTP login form
* `[jalpi_ln_register]` - Displays the WhatsApp OTP registration form
* Both shortcodes work with alias formats: `[bwj_login]` and `[bwj_register]` for backward compatibility

== Frequently Asked Questions ==

= Do I need a Jalpi account? =

Yes, you need a Jalpi API account to use this plugin. You can sign up at [jalpi.com](https://jalpi.com/).

= How do I get WhatsApp templates? =

WhatsApp templates must be created and approved through your Jalpi account. Once approved, they'll appear in the Templates tab of this plugin.

= Can I use this without WooCommerce? =

You can use the WhatsApp OTP login/register feature without WooCommerce. However, order notifications require WooCommerce to be active.

= How do I add OTP login to my site? =

1. Enable OTP in the Settings tab
2. Use the shortcode `[jalpi_ln_login]` for login or `[jalpi_ln_register]` for registration
3. Add these shortcodes to any page or widget

= Is customer data secure? =

Yes. Phone numbers are stored securely in WordPress. The plugin masks sensitive data in logs and only sends necessary information to Jalpi's API for message delivery.

= How many OTP attempts are allowed? =

By default, 3 attempts per IP address with a 30-minute lockout. You can configure this in the OTP settings tab.

== Third-Party Services ==

This plugin relies on the Jalpi API service (developed by Konceptwise Digital Media Pvt. Ltd.) to send WhatsApp messages through the WhatsApp Business API.

**Jalpi API:**
* **Service URL:** https://app.jalpi.com/api/v1/
* **Privacy Policy:** https://jalpi.com/privacy-policy/
* **Terms of Use:** https://jalpi.com/terms-conditions/

**API Endpoints Used:**
* `POST /SendTemplateMessage` - Sends WhatsApp template messages
* `GET /GetConnectionStatus` - Verifies API key and connection status
* `GET /GetTemplateList` - Retrieves available WhatsApp templates
* `GET /GetCountryListWithCode` - Fetches country codes for phone number selection

**Data Transmission:**
Data sent to Jalpi API includes:
* Customer phone numbers (in international format: +[country code][number])
* Order information (ID, total, date, items summary, tracking link, etc.)
* WhatsApp template parameters (dynamically mapped from order/user data)
* Template name and language code
* Header and button parameters (when applicable)

**Security:**
* All API requests use HTTPS encryption
* API key authentication is required for all requests
* API keys are stored securely in WordPress options
* Failed API requests are logged with error details (sensitive data masked)

**Country List API:**
* **Service URL:** https://app.jalpi.com/api/GetCountryListWithCode
* **Used for:** Loading country codes and names for phone number selection dropdown
* **Privacy:** No personal data is sent to this endpoint
* **Caching:** Country list is cached for 30 days to improve performance
* **Fallback:** Plugin falls back to WordPress transients if file cache fails

**WhatsApp Business API Compliance:**
This plugin sends messages only through approved WhatsApp Business templates that must be created and approved through your Jalpi account. The plugin adheres to WhatsApp Business API policies and best practices.


**Plugin Development:**
This plugin (Jalpi Login and Notifications) is an official WordPress plugin developed by Konceptwise Digital Media Pvt. Ltd. to integrate Jalpi's WhatsApp Business API services with WordPress and WooCommerce. The plugin follows WordPress coding standards and best practices, ensuring compatibility, security, and maintainability.

**Technical Implementation:**
* Built following WordPress Plugin API standards
* Uses WordPress hooks and filters for extensibility
* Implements proper nonce verification for security
* Follows WordPress sanitization and escaping guidelines
* Uses WordPress transients and object cache for performance
* Implements proper error handling and logging
* Includes comprehensive uninstall cleanup procedures
* Supports multisite WordPress installations

**API Integration:**
This plugin integrates with Jalpi API (https://app.jalpi.com/api/v1/) for:
* Sending WhatsApp template messages
* Verifying API connection status
* Fetching available WhatsApp templates
* Retrieving country codes for phone number selection

All API communications are performed server-side using WordPress HTTP API (wp_remote_get, wp_remote_post) with proper SSL verification and error handling.

== Support ==

For support, please visit [https://jalpi.com/contact/].