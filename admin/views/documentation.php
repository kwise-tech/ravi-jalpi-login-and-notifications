<?php
/**
 * Admin View: Documentation (comprehensive usage guide)
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="jalpi-ln-documentation">
	<!-- Header Section -->
	<div class="jalpi-ln-card jalpi-ln-header-card">
		<h2><?php esc_html_e( 'Jalpi Login and Notifications - Complete User Guide', 'jalpi-login-and-notifications' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Learn how to set up and use all features of the Jalpi Login and Notifications plugin.', 'jalpi-login-and-notifications' ); ?></p>
	</div>

	<!-- Table of Contents -->
	<div class="jalpi-ln-card jalpi-ln-toc-card">
		<h3><?php esc_html_e( '📋 Table of Contents', 'jalpi-login-and-notifications' ); ?></h3>
		<div class="jalpi-ln-toc">
			<ol>
				<li><a href="#getting-started"><?php esc_html_e( 'Getting Started', 'jalpi-login-and-notifications' ); ?></a></li>
				<li><a href="#api-setup"><?php esc_html_e( 'API Setup', 'jalpi-login-and-notifications' ); ?></a></li>
				<li><a href="#woocommerce-integration"><?php esc_html_e( 'WooCommerce Integration', 'jalpi-login-and-notifications' ); ?></a></li>
				<li><a href="#otp-login"><?php esc_html_e( 'WhatsApp OTP Login/Register', 'jalpi-login-and-notifications' ); ?></a></li>
				<li><a href="#flows-management"><?php esc_html_e( 'Flows Management', 'jalpi-login-and-notifications' ); ?></a></li>
				<li><a href="#templates"><?php esc_html_e( 'Templates', 'jalpi-login-and-notifications' ); ?></a></li>
				<li><a href="#shortcodes"><?php esc_html_e( 'Shortcodes', 'jalpi-login-and-notifications' ); ?></a></li>
				<li><a href="#troubleshooting"><?php esc_html_e( 'Troubleshooting', 'jalpi-login-and-notifications' ); ?></a></li>
			</ol>
		</div>
	</div>

	<!-- 2-Column Grid Layout -->
	<div class="jalpi-ln-docs-grid">

		<!-- Getting Started -->
		<div class="jalpi-ln-card" id="getting-started">
			<h3><?php esc_html_e( '🚀 Getting Started', 'jalpi-login-and-notifications' ); ?></h3>
			<p><?php esc_html_e( 'Jalpi Login and Notifications is a powerful WordPress plugin that integrates with Jalpi API to send automated WhatsApp messages for WooCommerce events and provides WhatsApp OTP authentication.', 'jalpi-login-and-notifications' ); ?></p>
			
			<h4><?php esc_html_e( 'What This Plugin Does:', 'jalpi-login-and-notifications' ); ?></h4>
			<ul>
				<li><?php esc_html_e( 'Sends automated WhatsApp messages when WooCommerce order status changes', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Provides WhatsApp OTP login and registration for users', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Manages message templates and flows', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Tracks and logs all WhatsApp activities', 'jalpi-login-and-notifications' ); ?></li>
			</ul>

			<h4><?php esc_html_e( 'Requirements:', 'jalpi-login-and-notifications' ); ?></h4>
			<ul>
				<li><?php esc_html_e( 'WordPress 5.8 or higher', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'PHP 7.4 or higher', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'WooCommerce plugin (for e-commerce features)', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Valid Jalpi API account and API key', 'jalpi-login-and-notifications' ); ?></li>
			</ul>
		</div>

		<!-- API Setup -->
		<div class="jalpi-ln-card" id="api-setup">
			<h3><?php esc_html_e( '🔑 API Setup', 'jalpi-login-and-notifications' ); ?></h3>
			<p><?php esc_html_e( 'Before using the plugin, you need to set up your Jalpi API connection.', 'jalpi-login-and-notifications' ); ?></p>

			<h4><?php esc_html_e( 'Step 1: Get Your API Key', 'jalpi-login-and-notifications' ); ?></h4>
			<ol>
				<li><?php esc_html_e( 'Visit', 'jalpi-login-and-notifications' ); ?> <a href="https://jalpi.com/" target="_blank">jalpi.com</a></li>
				<li><?php esc_html_e( 'Create an account or log in to your existing account', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Navigate to your API settings and generate an API key', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Copy the API key (keep it secure)', 'jalpi-login-and-notifications' ); ?></li>
			</ol>

			<h4><?php esc_html_e( 'Step 2: Configure the Plugin', 'jalpi-login-and-notifications' ); ?></h4>
			<ol>
				<li><?php esc_html_e( 'Go to', 'jalpi-login-and-notifications' ); ?> <strong><?php esc_html_e( 'Jalpi Login → Settings', 'jalpi-login-and-notifications' ); ?></strong></li>
				<li><?php esc_html_e( 'Paste your Jalpi API key in the "Jalpi API Key" field', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Click "Test API Connection" to verify your setup', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Enable the features you want to use:', 'jalpi-login-and-notifications' ); ?>
					<ul>
						<li><?php esc_html_e( 'Enable OTP: For WhatsApp login/register functionality', 'jalpi-login-and-notifications' ); ?></li>
						<li><?php esc_html_e( 'Enable Logs: For debugging and monitoring', 'jalpi-login-and-notifications' ); ?></li>
					</ul>
				</li>
				<li><?php esc_html_e( 'Click "Save Changes"', 'jalpi-login-and-notifications' ); ?></li>
			</ol>

			<div class="jalpi-ln-notice jalpi-ln-notice-info">
				<p><strong><?php esc_html_e( '💡 Tip:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'Always test your API connection after entering the key to ensure everything is working properly.', 'jalpi-login-and-notifications' ); ?></p>
			</div>
		</div>

		<!-- WooCommerce Integration -->
		<div class="jalpi-ln-card" id="woocommerce-integration">
			<h3><?php esc_html_e( '🛒 WooCommerce Integration', 'jalpi-login-and-notifications' ); ?></h3>
			<p><?php esc_html_e( 'The plugin automatically sends WhatsApp messages when WooCommerce order statuses change.', 'jalpi-login-and-notifications' ); ?></p>

			<h4><?php esc_html_e( 'Supported Order Events:', 'jalpi-login-and-notifications' ); ?></h4>
			<ul>
				<li><strong><?php esc_html_e( 'Pending:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'When an order is placed but payment is pending', 'jalpi-login-and-notifications' ); ?></li>
				<li><strong><?php esc_html_e( 'Processing:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'When payment is confirmed and order is being prepared', 'jalpi-login-and-notifications' ); ?></li>
				<li><strong><?php esc_html_e( 'On Hold:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'When an order is temporarily paused', 'jalpi-login-and-notifications' ); ?></li>
				<li><strong><?php esc_html_e( 'Completed:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'When an order is fully completed', 'jalpi-login-and-notifications' ); ?></li>
				<li><strong><?php esc_html_e( 'Cancelled:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'When an order is cancelled', 'jalpi-login-and-notifications' ); ?></li>
				<li><strong><?php esc_html_e( 'Refunded:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'When an order is refunded', 'jalpi-login-and-notifications' ); ?></li>
				<li><strong><?php esc_html_e( 'Failed:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'When payment fails', 'jalpi-login-and-notifications' ); ?></li>
			</ul>

			<h4><?php esc_html_e( 'How It Works:', 'jalpi-login-and-notifications' ); ?></h4>
			<ol>
				<li><?php esc_html_e( 'Customer places an order in WooCommerce', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Order status changes (e.g., from Pending to Processing)', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Plugin detects the status change', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Plugin finds matching flows for that event', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Plugin sends WhatsApp message to customer using their billing phone number', 'jalpi-login-and-notifications' ); ?></li>
			</ol>

			<h4><?php esc_html_e( 'Requirements for WooCommerce Integration:', 'jalpi-login-and-notifications' ); ?></h4>
			<ul>
				<li><?php esc_html_e( 'WooCommerce plugin must be installed and activated', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Customers must provide a valid phone number during checkout', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'You must create flows for the events you want to trigger', 'jalpi-login-and-notifications' ); ?></li>
			</ul>
		</div>

		<!-- OTP Login -->
		<div class="jalpi-ln-card" id="otp-login">
			<h3><?php esc_html_e( '📱 WhatsApp OTP Login/Register', 'jalpi-login-and-notifications' ); ?></h3>
			<p><?php esc_html_e( 'Allow users to log in and register using their WhatsApp number with OTP verification.', 'jalpi-login-and-notifications' ); ?></p>

			<h4><?php esc_html_e( 'Setup OTP Authentication:', 'jalpi-login-and-notifications' ); ?></h4>
			<ol>
				<li><?php esc_html_e( 'Go to', 'jalpi-login-and-notifications' ); ?> <strong><?php esc_html_e( 'Jalpi Login → Settings', 'jalpi-login-and-notifications' ); ?></strong></li>
				<li><?php esc_html_e( 'Check "Enable WhatsApp OTP login/register"', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Go to', 'jalpi-login-and-notifications' ); ?> <strong><?php esc_html_e( 'Jalpi Login → OTP', 'jalpi-login-and-notifications' ); ?></strong></li>
				<li><?php esc_html_e( 'Configure OTP settings:', 'jalpi-login-and-notifications' ); ?>
					<ul>
						<li><strong><?php esc_html_e( 'Maximum OTP Attempts:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'How many times a user can try OTP (1-10)', 'jalpi-login-and-notifications' ); ?></li>
						<li><strong><?php esc_html_e( 'Lockout Duration:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'How long to lock out after max attempts (5-720 minutes)', 'jalpi-login-and-notifications' ); ?></li>
						<li><strong><?php esc_html_e( 'Resend Cooldown:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'Wait time between resend requests (5-600 seconds)', 'jalpi-login-and-notifications' ); ?></li>
						<li><strong><?php esc_html_e( 'Redirect After Success:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'Where to redirect users after successful login', 'jalpi-login-and-notifications' ); ?></li>
					</ul>
				</li>
				<li><?php esc_html_e( 'Save your settings', 'jalpi-login-and-notifications' ); ?></li>
			</ol>

			<h4><?php esc_html_e( 'Using OTP Shortcodes:', 'jalpi-login-and-notifications' ); ?></h4>
			<p><?php esc_html_e( 'Add these shortcodes to any page, post, or widget:', 'jalpi-login-and-notifications' ); ?></p>
			<ul>
				<li><code>[jalpi_ln_login]</code> - <?php esc_html_e( 'Displays WhatsApp login form', 'jalpi-login-and-notifications' ); ?></li>
				<li><code>[jalpi_ln_register]</code> - <?php esc_html_e( 'Displays WhatsApp registration form', 'jalpi-login-and-notifications' ); ?></li>
			</ul>

			<h4><?php esc_html_e( 'How OTP Authentication Works:', 'jalpi-login-and-notifications' ); ?></h4>
			<ol>
				<li><?php esc_html_e( 'User enters their WhatsApp number', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'System sends OTP code via WhatsApp', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'User enters the OTP code', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'System verifies the code and logs in the user', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'User is redirected to the specified page', 'jalpi-login-and-notifications' ); ?></li>
			</ol>
		</div>

		<!-- Flows Management -->
		<div class="jalpi-ln-card" id="flows-management">
			<h3><?php esc_html_e( '🔄 Flows Management', 'jalpi-login-and-notifications' ); ?></h3>
			<p><?php esc_html_e( 'Flows define when and how WhatsApp messages are sent. Each flow connects a WooCommerce event to a WhatsApp template.', 'jalpi-login-and-notifications' ); ?></p>

			<h4><?php esc_html_e( 'Creating a New Flow:', 'jalpi-login-and-notifications' ); ?></h4>
			<ol>
				<li><?php esc_html_e( 'Go to', 'jalpi-login-and-notifications' ); ?> <strong><?php esc_html_e( 'Jalpi Login → Flows', 'jalpi-login-and-notifications' ); ?></strong></li>
				<li><?php esc_html_e( 'Click "Add New Flow"', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Fill in the flow details:', 'jalpi-login-and-notifications' ); ?>
					<ul>
						<li><strong><?php esc_html_e( 'Template Name:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'Select from your approved WhatsApp templates', 'jalpi-login-and-notifications' ); ?></li>
						<li><strong><?php esc_html_e( 'Language Code:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'e.g., en_US, es_ES, fr_FR', 'jalpi-login-and-notifications' ); ?></li>
						<li><strong><?php esc_html_e( 'Trigger Event:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'Choose which WooCommerce event triggers this flow', 'jalpi-login-and-notifications' ); ?></li>
						<li><strong><?php esc_html_e( 'Header Type:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'Type of header for the message (none, text, image, video, document)', 'jalpi-login-and-notifications' ); ?></li>
						<li><strong><?php esc_html_e( 'Link:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'Optional URL to include in the message', 'jalpi-login-and-notifications' ); ?></li>
						<li><strong><?php esc_html_e( 'Parameter Mapping:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'Map order data to template placeholders', 'jalpi-login-and-notifications' ); ?></li>
					</ul>
				</li>
				<li><?php esc_html_e( 'Click "Save Flow"', 'jalpi-login-and-notifications' ); ?></li>
			</ol>

			<h4><?php esc_html_e( 'Available Parameter Mappings:', 'jalpi-login-and-notifications' ); ?></h4>
			<ul>
				<li><code>order_id</code> - <?php esc_html_e( 'Order number', 'jalpi-login-and-notifications' ); ?></li>
				<li><code>order_total</code> - <?php esc_html_e( 'Order total amount', 'jalpi-login-and-notifications' ); ?></li>
				<li><code>order_date</code> - <?php esc_html_e( 'Order date', 'jalpi-login-and-notifications' ); ?></li>
				<li><code>customer_name</code> - <?php esc_html_e( 'Customer full name', 'jalpi-login-and-notifications' ); ?></li>
				<li><code>billing_email</code> - <?php esc_html_e( 'Customer email address', 'jalpi-login-and-notifications' ); ?></li>
			</ul>

			<h4><?php esc_html_e( 'Managing Flows:', 'jalpi-login-and-notifications' ); ?></h4>
			<ul>
				<li><?php esc_html_e( 'Enable/Disable: Toggle flows on or off without deleting them', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Edit: Modify existing flow settings', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Delete: Permanently remove flows', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Duplicate Check: Only one flow per event is allowed', 'jalpi-login-and-notifications' ); ?></li>
			</ul>
		</div>

		<!-- Templates -->
		<div class="jalpi-ln-card" id="templates">
			<h3><?php esc_html_e( '📄 Templates', 'jalpi-login-and-notifications' ); ?></h3>
			<p><?php esc_html_e( 'WhatsApp templates are pre-approved message formats that you can use for sending messages.', 'jalpi-login-and-notifications' ); ?></p>

			<h4><?php esc_html_e( 'Viewing Available Templates:', 'jalpi-login-and-notifications' ); ?></h4>
			<ol>
				<li><?php esc_html_e( 'Go to', 'jalpi-login-and-notifications' ); ?> <strong><?php esc_html_e( 'Jalpi Login → Templates', 'jalpi-login-and-notifications' ); ?></strong></li>
				<li><?php esc_html_e( 'Browse all available templates from your Jalpi account', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'See template details including name, language, and content', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Check placeholder requirements for each template', 'jalpi-login-and-notifications' ); ?></li>
			</ol>

			<h4><?php esc_html_e( 'Template Requirements:', 'jalpi-login-and-notifications' ); ?></h4>
			<ul>
				<li><?php esc_html_e( 'Templates must be approved by WhatsApp before use', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Each template has a specific language code', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Templates may have placeholders ({{1}}, {{2}}, etc.) for dynamic content', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'The number of placeholders must match your parameter mapping', 'jalpi-login-and-notifications' ); ?></li>
			</ul>

			<h4><?php esc_html_e( 'Creating Templates:', 'jalpi-login-and-notifications' ); ?></h4>
			<p><?php esc_html_e( 'Templates are created and managed through your Jalpi account dashboard, not through this plugin. Once approved by WhatsApp, they will appear in the Templates tab.', 'jalpi-login-and-notifications' ); ?></p>
		</div>

		<!-- Shortcodes -->
		<div class="jalpi-ln-card" id="shortcodes">
			<h3><?php esc_html_e( '🔗 Shortcodes', 'jalpi-login-and-notifications' ); ?></h3>
			<p><?php esc_html_e( 'Use these shortcodes to add WhatsApp functionality to your pages, posts, or widgets.', 'jalpi-login-and-notifications' ); ?></p>

			<h4><?php esc_html_e( 'Available Shortcodes:', 'jalpi-login-and-notifications' ); ?></h4>
			<div class="jalpi-ln-shortcode-examples">
				<div class="jalpi-ln-shortcode-item">
					<h5><code>[jalpi_ln_login]</code></h5>
					<p><?php esc_html_e( 'Displays a WhatsApp OTP login form where users can enter their phone number to receive a login code.', 'jalpi-login-and-notifications' ); ?></p>
					<p><strong><?php esc_html_e( 'Usage:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'Add to any page, post, or widget where you want users to log in.', 'jalpi-login-and-notifications' ); ?></p>
				</div>

				<div class="jalpi-ln-shortcode-item">
					<h5><code>[jalpi_ln_register]</code></h5>
					<p><?php esc_html_e( 'Displays a WhatsApp OTP registration form where new users can create an account using their phone number.', 'jalpi-login-and-notifications' ); ?></p>
					<p><strong><?php esc_html_e( 'Usage:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'Add to registration pages or anywhere you want new user signups.', 'jalpi-login-and-notifications' ); ?></p>
				</div>
			</div>

			<h4><?php esc_html_e( 'How to Use Shortcodes:', 'jalpi-login-and-notifications' ); ?></h4>
			<ol>
				<li><?php esc_html_e( 'Edit any page, post, or widget', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Type the shortcode where you want the form to appear', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Save and view the page to see the form', 'jalpi-login-and-notifications' ); ?></li>
			</ol>

			<h4><?php esc_html_e( 'Shortcode Examples:', 'jalpi-login-and-notifications' ); ?></h4>
			<div class="jalpi-ln-code-example">
				<pre><code><?php esc_html_e( '<!-- Login form on a page -->', 'jalpi-login-and-notifications' ); ?>
[jalpi_ln_login]

<?php esc_html_e( '<!-- Registration form in a widget -->', 'jalpi-login-and-notifications' ); ?>
[jalpi_ln_register]

<?php esc_html_e( '<!-- Both forms on the same page -->', 'jalpi-login-and-notifications' ); ?>
<h3><?php esc_html_e( 'Login', 'jalpi-login-and-notifications' ); ?></h3>
[jalpi_ln_login]

<h3><?php esc_html_e( 'Register', 'jalpi-login-and-notifications' ); ?></h3>
[jalpi_ln_register]</code></pre>
			</div>
		</div>

		<!-- Troubleshooting -->
		<div class="jalpi-ln-card" id="troubleshooting">
			<h3><?php esc_html_e( '🔧 Troubleshooting', 'jalpi-login-and-notifications' ); ?></h3>
			<p><?php esc_html_e( 'Common issues and their solutions.', 'jalpi-login-and-notifications' ); ?></p>

			<h4><?php esc_html_e( 'API Connection Issues:', 'jalpi-login-and-notifications' ); ?></h4>
			<ul>
				<li><strong><?php esc_html_e( 'Problem:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'API connection test fails', 'jalpi-login-and-notifications' ); ?>
					<ul>
						<li><?php esc_html_e( 'Check that your API key is correct and active', 'jalpi-login-and-notifications' ); ?></li>
						<li><?php esc_html_e( 'Verify your Jalpi account is in good standing', 'jalpi-login-and-notifications' ); ?></li>
						<li><?php esc_html_e( 'Check your internet connection', 'jalpi-login-and-notifications' ); ?></li>
					</ul>
				</li>
			</ul>

			<h4><?php esc_html_e( 'WooCommerce Integration Issues:', 'jalpi-login-and-notifications' ); ?></h4>
			<ul>
				<li><strong><?php esc_html_e( 'Problem:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'Messages not being sent', 'jalpi-login-and-notifications' ); ?>
					<ul>
						<li><?php esc_html_e( 'Ensure WooCommerce is installed and activated', 'jalpi-login-and-notifications' ); ?></li>
						<li><?php esc_html_e( 'Check that flows are created and enabled for the events', 'jalpi-login-and-notifications' ); ?></li>
						<li><?php esc_html_e( 'Verify customers have valid phone numbers in their orders', 'jalpi-login-and-notifications' ); ?></li>
						<li><?php esc_html_e( 'Check the Logs tab for error messages', 'jalpi-login-and-notifications' ); ?></li>
					</ul>
				</li>
			</ul>

			<h4><?php esc_html_e( 'OTP Issues:', 'jalpi-login-and-notifications' ); ?></h4>
			<ul>
				<li><strong><?php esc_html_e( 'Problem:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'OTP not being sent', 'jalpi-login-and-notifications' ); ?>
					<ul>
						<li><?php esc_html_e( 'Check that OTP is enabled in Settings', 'jalpi-login-and-notifications' ); ?></li>
						<li><?php esc_html_e( 'Verify API key is working', 'jalpi-login-and-notifications' ); ?></li>
						<li><?php esc_html_e( 'Check phone number format (should include country code)', 'jalpi-login-and-notifications' ); ?></li>
					</ul>
				</li>
				<li><strong><?php esc_html_e( 'Problem:', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'OTP verification fails', 'jalpi-login-and-notifications' ); ?>
					<ul>
						<li><?php esc_html_e( 'Check that the OTP code is entered correctly', 'jalpi-login-and-notifications' ); ?></li>
						<li><?php esc_html_e( 'Verify the code has not expired', 'jalpi-login-and-notifications' ); ?></li>
						<li><?php esc_html_e( 'Check if user has exceeded maximum attempts', 'jalpi-login-and-notifications' ); ?></li>
					</ul>
				</li>
			</ul>

			<h4><?php esc_html_e( 'Debugging Tips:', 'jalpi-login-and-notifications' ); ?></h4>
			<ul>
				<li><?php esc_html_e( 'Enable logs in Settings to track all activities', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Check the Logs tab for detailed error information', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Test API connection regularly', 'jalpi-login-and-notifications' ); ?></li>
				<li><?php esc_html_e( 'Verify all required fields are filled in flows', 'jalpi-login-and-notifications' ); ?></li>
			</ul>
		</div>

		<!-- Support -->
		<div class="jalpi-ln-card">
			<h3><?php esc_html_e( '🆘 Support & Resources', 'jalpi-login-and-notifications' ); ?></h3>
			<p><?php esc_html_e( 'Need more help? Here are additional resources:', 'jalpi-login-and-notifications' ); ?></p>
			
			<ul>
				<li><strong><?php esc_html_e( 'Plugin Support:', 'jalpi-login-and-notifications' ); ?></strong> <a href="https://jalpi.com/contact/" target="_blank">https://jalpi.com/contact</a></li>
				<li><strong><?php esc_html_e( 'API Documentation:', 'jalpi-login-and-notifications' ); ?></strong> <a href="https://app.jalpi.com/WhatsApp/WABADevAPI.aspx" target="_blank">https://app.jalpi.com/WhatsApp/WABADevAPI.aspx</a></li>
				<li><strong><?php esc_html_e( 'WhatsApp Business API:', 'jalpi-login-and-notifications' ); ?></strong> <a href="https://developers.facebook.com/docs/whatsapp" target="_blank">Facebook Developers</a></li>
			</ul>

			<div class="jalpi-ln-notice jalpi-ln-notice-success">
				<p><strong><?php esc_html_e( '🎉 Congratulations!', 'jalpi-login-and-notifications' ); ?></strong> <?php esc_html_e( 'You now have everything you need to use Jalpi Login and Notifications effectively. Start by setting up your API key and creating your first flow!', 'jalpi-login-and-notifications' ); ?></p>
			</div>
		</div>

	</div> <!-- End of jalpi-ln-docs-grid -->
</div>

<style>
.jalpi-ln-documentation {
	max-width: 100%;
}

.jalpi-ln-documentation .jalpi-ln-card {
	margin-bottom: 20px;
}

/* Header cards stay full width */
.jalpi-ln-header-card,
.jalpi-ln-toc-card {
	grid-column: 1 / -1;
}

/* 2-column grid layout */
.jalpi-ln-docs-grid {
	display: grid;
	grid-template-columns: 1fr 1fr;
	gap: 20px;
}

/* Responsive design */
@media (max-width: 1200px) {
	.jalpi-ln-docs-grid {
		grid-template-columns: 1fr;
	}
}

.jalpi-ln-documentation h3 {
	color: #23282d;
	border-bottom: 2px solid #0073aa;
	padding-bottom: 10px;
	margin-top: 30px;
}

.jalpi-ln-documentation h4 {
	color: #0073aa;
	margin-top: 20px;
}

.jalpi-ln-toc {
	background: #f9f9f9;
	padding: 15px;
	border-radius: 5px;
}

.jalpi-ln-toc ol {
	margin: 0;
	padding-left: 20px;
}

.jalpi-ln-toc a {
	text-decoration: none;
	color: #0073aa;
}

.jalpi-ln-toc a:hover {
	text-decoration: underline;
}

.jalpi-ln-shortcode-examples .jalpi-ln-shortcode-item {
	background: #f9f9f9;
	padding: 15px;
	margin: 10px 0;
	border-radius: 5px;
	border-left: 4px solid #0073aa;
}

.jalpi-ln-shortcode-examples h5 {
	margin: 0 0 10px 0;
	color: #0073aa;
}

.jalpi-ln-code-example {
	background: #2c3e50;
	color: black;
	padding: 15px;
	border-radius: 5px;
	margin: 10px 0;
	overflow-x: auto;
}

.jalpi-ln-code-example pre {
	margin: 0;
	white-space: pre-wrap;
}

.jalpi-ln-code-example code {
	background: none;
	color: inherit;
	padding: 0;
}

.jalpi-ln-notice {
	padding: 15px;
	border-radius: 5px;
	margin: 15px 0;
}

.jalpi-ln-notice-info {
	background: #e7f3ff;
	border-left: 4px solid #0073aa;
}

.jalpi-ln-notice-success {
	background: #e7f5e7;
	border-left: 4px solid #46b450;
}

.jalpi-ln-documentation ul, .jalpi-ln-documentation ol {
	margin: 10px 0;
	padding-left: 25px;
}

.jalpi-ln-documentation li {
	margin: 5px 0;
}

.jalpi-ln-documentation strong {
	color: #23282d;
}

.jalpi-ln-documentation code {
	background: #f1f1f1;
	padding: 2px 6px;
	border-radius: 3px;
	font-family: Consolas, Monaco, monospace;
}
</style>
