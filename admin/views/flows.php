<?php
/**
 * Admin View: Flows (inner content only) — with dropdowns + Body Mapping automation
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build:
 *  - $tpl_lang_map:  Template => [ languages ]
 *  - $template_names: [ templateName, ... ]
 *  - $tpl_body_map: Template => Language => ['body_text' => '...', 'placeholders' => int]
 *
 * No API key is exposed client-side; only derived data is embedded.
 */
$tpl_lang_map    = [];
$template_names  = [];
$tpl_body_map    = [];

try {
	if ( class_exists( 'JALPI_LN_Settings' ) && class_exists( 'JALPI_LN_Api' ) ) {
		$settings = new JALPI_LN_Settings();
		$api_key  = $settings->get_api_key();
		if ( $api_key ) {
			$api   = new JALPI_LN_Api();
			$resp  = $api->get_templates( /* params */ [], $api_key ); // all templates

			if ( ! empty( $resp['success'] ) && ! empty( $resp['data']['Data'] ) && is_array( $resp['data']['Data'] ) ) {
				foreach ( $resp['data']['Data'] as $row ) {
					$name       = isset( $row['name'] ) ? (string) $row['name'] : '';
					$lang       = isset( $row['language'] ) ? (string) $row['language'] : '';
					$components = isset( $row['components'] ) && is_array( $row['components'] ) ? $row['components'] : [];

					if ( ! $name || ! $lang ) {
						continue;
					}

					// Languages per template
					if ( ! isset( $tpl_lang_map[ $name ] ) ) {
						$tpl_lang_map[ $name ] = [];
						$template_names[]      = $name;
					}
					if ( ! in_array( $lang, $tpl_lang_map[ $name ], true ) ) {
						$tpl_lang_map[ $name ][] = $lang;
					}

					// Extract BODY text to count placeholders
					$body_text = '';
					foreach ( $components as $comp ) {
						if ( isset( $comp['type'] ) && strtoupper( $comp['type'] ) === 'BODY' && ! empty( $comp['text'] ) ) {
							$body_text = (string) $comp['text'];
							break;
						}
					}

					// Count placeholders like {{1}}, {{2}}, ...
					$ph_count = 0;
					if ( $body_text ) {
						if ( preg_match_all( '/\{\{\s*(\d+)\s*\}\}/', $body_text, $m ) ) {
							// Use highest index as the count (common for WhatsApp templates)
							$indexes  = array_map( 'intval', $m[1] );
							$ph_count = $indexes ? max( $indexes ) : 0;
						}
					}

					if ( ! isset( $tpl_body_map[ $name ] ) ) {
						$tpl_body_map[ $name ] = [];
					}
					$tpl_body_map[ $name ][ $lang ] = [
						'body_text'    => $body_text,
						'placeholders' => $ph_count,
					];
				}

				// Sort for nicer UX
				sort( $template_names, SORT_NATURAL | SORT_FLAG_CASE );
				foreach ( $tpl_lang_map as $k => $langs ) {
					sort( $tpl_lang_map[ $k ], SORT_NATURAL | SORT_FLAG_CASE );
				}
			}
		}
	}
} catch ( \Throwable $e ) {
	// Silent fail; UI will still render.
}

?>
<div class="jalpi-ln-card">
	<div class="jalpi-ln-flows-header">
		<h2><?php esc_html_e( 'Manage Flows', 'jalpi-login-and-notifications' ); ?></h2>
		<button type="button" class="button button-primary" id="jalpi_ln_flow_add">
			<?php esc_html_e( 'Add Flow', 'jalpi-login-and-notifications' ); ?>
		</button>
	</div>

	<p class="description">
		<?php esc_html_e( 'A flow maps a WhatsApp template to a WooCommerce event. Create one or many flows; all enabled flows for a given event will send messages.', 'jalpi-login-and-notifications' ); ?>
	</p>

	<table class="widefat fixed striped" id="jalpi_ln_flows_table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Template', 'jalpi-login-and-notifications' ); ?></th>
				<th><?php esc_html_e( 'Language', 'jalpi-login-and-notifications' ); ?></th>
				<th><?php esc_html_e( 'Trigger (Event)', 'jalpi-login-and-notifications' ); ?></th>
				<th><?php esc_html_e( 'Header', 'jalpi-login-and-notifications' ); ?></th>
				<th><?php esc_html_e( 'Status', 'jalpi-login-and-notifications' ); ?></th>
				<th style="width:180px"><?php esc_html_e( 'Actions', 'jalpi-login-and-notifications' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<tr class="jalpi-ln-empty">
				<td colspan="6"><?php esc_html_e( 'Loading flows…', 'jalpi-login-and-notifications' ); ?></td>
			</tr>
		</tbody>
	</table>
</div>

<!-- Modal: Add/Edit Flow -->
<div id="jalpi_ln_flow_modal" class="jalpi-ln-modal" style="display:none;">
	<div class="jalpi-ln-modal__dialog">
		<div class="jalpi-ln-modal__header">
			<h3 class="jalpi-ln-modal__title"><?php esc_html_e( 'Add Flow', 'jalpi-login-and-notifications' ); ?></h3>
			<button type="button" class="jalpi-ln-modal__close" aria-label="<?php esc_attr_e( 'Close', 'jalpi-login-and-notifications' ); ?>">×</button>
		</div>
		<div class="jalpi-ln-modal__body">
			<form id="jalpi_ln_flow_form">
				<input type="hidden" name="id" value="" />

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="jalpi_ln_tpl_filter"><?php esc_html_e( 'Template', 'jalpi-login-and-notifications' ); ?></label>
						</th>
						<td>
							<!-- Quick filter for big lists -->
							<input type="search" id="jalpi_ln_tpl_filter" class="regular-text" placeholder="<?php esc_attr_e( 'Type to filter templates…', 'jalpi-login-and-notifications' ); ?>" style="max-width:320px;margin-bottom:6px;display:block;" />

							<select id="jalpi_ln_tpl_name" name="template_name" class="jalpi-ln-select" required style="min-width:320px;">
								<option value=""><?php esc_html_e( 'Select a template…', 'jalpi-login-and-notifications' ); ?></option>
								<?php foreach ( $template_names as $tname ) : ?>
									<option value="<?php echo esc_attr( $tname ); ?>"><?php echo esc_html( $tname ); ?></option>
								<?php endforeach; ?>
							</select>

							<p class="description">
								<?php esc_html_e( 'Search by typing in the filter box, then choose a template.', 'jalpi-login-and-notifications' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="jalpi_ln_lang_code"><?php esc_html_e( 'Language', 'jalpi-login-and-notifications' ); ?></label>
						</th>
						<td>
							<select id="jalpi_ln_lang_code" name="language_code" class="jalpi-ln-select" required style="min-width:240px;">
								<option value=""><?php esc_html_e( 'Select a language…', 'jalpi-login-and-notifications' ); ?></option>
								<!-- Options populated dynamically based on Template -->
							</select>
							<p class="description"><?php esc_html_e( 'Languages are limited to those available for the chosen template.', 'jalpi-login-and-notifications' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="jalpi_ln_trigger"><?php esc_html_e( 'Trigger Event', 'jalpi-login-and-notifications' ); ?></label>
						</th>
						<td>
							<select id="jalpi_ln_trigger" name="trigger_event" required>
								<option value=""><?php esc_html_e( 'Select…', 'jalpi-login-and-notifications' ); ?></option>
								<option value="jalpi_ln_otp_login_register"><?php esc_html_e( 'OTP Login/Register', 'jalpi-login-and-notifications' ); ?></option>
								<option value="woocommerce_order_status_pending">woocommerce_order_status_pending</option>
								<option value="woocommerce_order_status_processing">woocommerce_order_status_processing</option>
								<option value="woocommerce_order_status_on-hold">woocommerce_order_status_on-hold</option>
								<option value="woocommerce_order_status_completed">woocommerce_order_status_completed</option>
								<option value="woocommerce_order_status_cancelled">woocommerce_order_status_cancelled</option>
								<option value="woocommerce_order_status_refunded">woocommerce_order_status_refunded</option>
								<option value="woocommerce_order_status_failed">woocommerce_order_status_failed</option>
							</select>
							<p class="description"><?php esc_html_e( 'Choose when this template should send.', 'jalpi-login-and-notifications' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="jalpi_ln_header_type"><?php esc_html_e( 'Header Type', 'jalpi-login-and-notifications' ); ?></label>
						</th>
						<td>
							<select id="jalpi_ln_header_type" name="header_type">
								<option value="none"><?php esc_html_e( 'None', 'jalpi-login-and-notifications' ); ?></option>
								<option value="image"><?php esc_html_e( 'Image', 'jalpi-login-and-notifications' ); ?></option>
								<option value="text"><?php esc_html_e( 'Text', 'jalpi-login-and-notifications' ); ?></option>
								<option value="document"><?php esc_html_e( 'Document', 'jalpi-login-and-notifications' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Match your template’s header component (if any).', 'jalpi-login-and-notifications' ); ?></p>
						</td>
					</tr>

					<tr id="jalpi_ln_link_row" style="display:none;">
						<th scope="row">
							<label for="jalpi_ln_link"><?php esc_html_e( 'Header Link (URL)', 'jalpi-login-and-notifications' ); ?></label>
						</th>
						<td>
							<input type="url" id="jalpi_ln_link" name="link" class="regular-text" placeholder="https://example.com/image.jpg" />
							<p class="description"><?php esc_html_e( 'Provide media/document URL if header type requires it.', 'jalpi-login-and-notifications' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row" style="vertical-align:top;">
							<label><?php esc_html_e( 'Body Parameters Mapping', 'jalpi-login-and-notifications' ); ?></label>
						</th>
						<td>
							<div style="margin-bottom:12px;">
								<button type="button" class="button" id="jalpi_ln_auto_map">
									<span class="dashicons dashicons-update"></span>
									<?php esc_html_e( 'Auto-Fill Smart Fields', 'jalpi-login-and-notifications' ); ?>
								</button>
								<span id="jalpi_ln_placeholder_info" class="description" style="margin-left:10px;"></span>
							</div>
							
							<div id="jalpi_ln_param_mapping_container" class="jalpi-ln-field-mapper">
								<p class="description" style="margin-bottom:12px;">
									<?php esc_html_e( 'Select which data to send for each placeholder in your template.', 'jalpi-login-and-notifications' ); ?>
								</p>
								<div id="jalpi_ln_mapping_rows"></div>
							</div>
							
							<!-- Hidden textarea for form submission -->
							<textarea id="jalpi_ln_param_mapping" name="param_mapping" style="display:none;"></textarea>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Enabled', 'jalpi-login-and-notifications' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="enabled" value="1" checked />
								<?php esc_html_e( 'Active (send when event fires)', 'jalpi-login-and-notifications' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<div class="jalpi-ln-modal__footer">
					<button type="button" class="button jalpi-ln-modal__cancel">
						<?php esc_html_e( 'Cancel', 'jalpi-login-and-notifications' ); ?>
					</button>
					<button type="submit" class="button button-primary jalpi-ln-modal__save">
						<?php esc_html_e( 'Save Flow', 'jalpi-login-and-notifications' ); ?>
					</button>
				</div>
			</form>

			<div class="jalpi-ln-inline-status" id="jalpi_ln_flow_form_status" aria-live="polite"></div>
		</div>
	</div>
</div>

<style>
	.jalpi-ln-card{background:#fff;border:1px solid #e2e2e2;border-radius:6px;padding:16px}
	.jalpi-ln-flows-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}
	/* Modal */
	.jalpi-ln-modal{position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:100000;display:flex;align-items:flex-start;justify-content:center;padding:20px;overflow-y:auto}
	.jalpi-ln-modal__dialog{background:#fff;border-radius:8px;border:1px solid #e2e2e2;max-width:900px;width:100%;box-shadow:0 12px 30px rgba(0,0,0,.12);margin:auto;max-height:calc(100vh - 40px);display:flex;flex-direction:column}
	.jalpi-ln-modal__header{display:flex;justify-content:space-between;align-items:center;padding:16px 20px;border-bottom:1px solid #eee;flex-shrink:0}
	.jalpi-ln-modal__body{padding:20px;overflow-y:auto;flex:1;min-height:0}
	.jalpi-ln-modal__footer{display:flex;justify-content:flex-end;gap:8px;padding:16px 20px;border-top:1px solid #eee;flex-shrink:0}
	.jalpi-ln-modal__close{background:none;border:none;font-size:20px;cursor:pointer;padding:4px}
	
	/* Responsive adjustments */
	@media (max-height: 800px) {
		.jalpi-ln-modal{padding:10px}
		.jalpi-ln-modal__dialog{max-height:calc(100vh - 20px)}
		.jalpi-ln-modal__body{padding:16px}
	}
	
	@media (max-width: 768px) {
		.jalpi-ln-modal{padding:10px}
		.jalpi-ln-modal__dialog{max-width:100%;margin:0}
		.jalpi-ln-modal__body{padding:12px}
		.jalpi-ln-modal__header{padding:12px 16px}
		.jalpi-ln-modal__footer{padding:12px 16px}
	}
	/* Badges */
	.jalpi-ln-badge{display:inline-block;padding:2px 6px;border:1px solid #ccd0d4;border-radius:3px;background:#fff}
	.jalpi-ln-badge--on{border-color:#46b450;color:#007017}
	.jalpi-ln-badge--off{border-color:#d63638;color:#8a2426}
	/* Field Mapper */
	.jalpi-ln-field-mapper{background:#f9f9f9;padding:12px;border-radius:5px;border:1px solid #e5e5e5;margin-top:8px}
	.jalpi-ln-mapping-row{display:flex;align-items:center;gap:8px;margin-bottom:8px}
	.jalpi-ln-mapping-row:last-child{margin-bottom:0}
	.jalpi-ln-mapping-row label{min-width:70px;margin:0;font-weight:600;color:#1d2327;font-size:13px}
	.jalpi-ln-mapping-row select{flex:1;padding:6px 10px;border:1px solid #ddd;border-radius:4px;background:#fff;font-size:13px}
	.jalpi-ln-mapping-row select:focus{border-color:#2271b1;outline:none}
	#jalpi_ln_auto_map .dashicons{font-size:16px;width:16px;height:16px;margin-top:2px}
	
	/* Form table improvements */
	.jalpi-ln-modal .form-table th{width:140px;padding:8px 10px 8px 0;vertical-align:top}
	.jalpi-ln-modal .form-table td{padding:8px 0}
	.jalpi-ln-modal .form-table input[type="text"], 
	.jalpi-ln-modal .form-table input[type="url"], 
	.jalpi-ln-modal .form-table select{width:100%;max-width:400px}
	
	/* Compact spacing */
	.jalpi-ln-modal .form-table tr{margin-bottom:8px}
	.jalpi-ln-modal .description{margin-top:4px;font-size:12px;line-height:1.4}
	
	/* Prevent background scrolling when modal is open */
	body.jalpi-ln-modal-open{overflow:hidden}
</style>

<script>
jQuery(function($){

	/* ========= Embedded data from PHP ========= */
	const JALPI_LN_TPL_LANG_MAP = <?php echo wp_json_encode( $tpl_lang_map ); ?>;     // { template: [langs...] }
	const JALPI_LN_TPL_NAMES    = <?php echo wp_json_encode( $template_names ); ?>;    // [template...]
	const JALPI_LN_TPL_BODY_MAP = <?php echo wp_json_encode( $tpl_body_map ); ?>;      // { template: { lang: {body_text, placeholders} } }

	const $tableBody = $('#jalpi_ln_flows_table tbody');
	const nonce = (window.JALPI_LN_ADMIN && JALPI_LN_ADMIN.nonce) ? JALPI_LN_ADMIN.nonce : '';
	const ajaxUrl = (window.JALPI_LN_ADMIN && JALPI_LN_ADMIN.ajax_url) ? JALPI_LN_ADMIN.ajax_url : ajaxurl;

	/* ========= Available WooCommerce Fields ========= */
	const AVAILABLE_FIELDS = [
		{ value: 'otp_code', label: '<?php echo esc_js( __( 'OTP Code', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'OTP', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'customer_name', label: '<?php echo esc_js( __( 'Customer Name', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Customer', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'order_id', label: '<?php echo esc_js( __( 'Order ID', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Order', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'order_number', label: '<?php echo esc_js( __( 'Order Number', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Order', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'order_total', label: '<?php echo esc_js( __( 'Order Total', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Order', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'order_date', label: '<?php echo esc_js( __( 'Order Date', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Order', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'order_status', label: '<?php echo esc_js( __( 'Order Status', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Order', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'billing_email', label: '<?php echo esc_js( __( 'Billing Email', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Customer', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'billing_phone', label: '<?php echo esc_js( __( 'Billing Phone', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Customer', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'billing_address', label: '<?php echo esc_js( __( 'Billing Address', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Customer', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'payment_method', label: '<?php echo esc_js( __( 'Payment Method', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Payment', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'shipping_method', label: '<?php echo esc_js( __( 'Shipping Method', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Shipping', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'store_name', label: '<?php echo esc_js( __( 'Store Name', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Store', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'items_summary', label: '<?php echo esc_js( __( 'Items Summary', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Order', 'jalpi-login-and-notifications' ) ); ?>' },
		{ value: 'tracking_link', label: '<?php echo esc_js( __( 'Tracking Link', 'jalpi-login-and-notifications' ) ); ?>', group: '<?php echo esc_js( __( 'Shipping', 'jalpi-login-and-notifications' ) ); ?>' }
	];

	/* ===================== Helpers ===================== */

	function renderRow(flow){
		const id = flow.id || '';
		const enabled = !!flow.enabled;
		const statusBadge = enabled
			? '<span class="jalpi-ln-badge jalpi-ln-badge--on"><?php echo esc_js( __( 'Enabled', 'jalpi-login-and-notifications' ) ); ?></span>'
			: '<span class="jalpi-ln-badge jalpi-ln-badge--off"><?php echo esc_js( __( 'Disabled', 'jalpi-login-and-notifications' ) ); ?></span>';

		const header = (flow.header_type && flow.header_type !== 'none')
			? (flow.header_type + (flow.link ? ' · ' + flow.link : ''))
			: '<?php echo esc_js( __( 'None', 'jalpi-login-and-notifications' ) ); ?>';

		return `
			<tr data-id="${id}">
				<td><strong>${flow.template_name || ''}</strong></td>
				<td>${flow.language_code || ''}</td>
				<td><code>${flow.trigger_event || ''}</code></td>
				<td>${header}</td>
				<td>${statusBadge}</td>
				<td>
					<a href="#" class="jalpi-ln-flow-edit"><?php echo esc_js( __( 'Edit', 'jalpi-login-and-notifications' ) ); ?></a> |
					<a href="#" class="jalpi-ln-flow-toggle">${enabled ? '<?php echo esc_js( __( 'Disable', 'jalpi-login-and-notifications' ) ); ?>' : '<?php echo esc_js( __( 'Enable', 'jalpi-login-and-notifications' ) ); ?>'}</a> |
					<a href="#" class="jalpi-ln-flow-delete" style="color:#b32d2e"><?php echo esc_js( __( 'Delete', 'jalpi-login-and-notifications' ) ); ?></a>
				</td>
			</tr>
		`;
	}

	function loadFlows(){
		$tableBody.html('<tr><td colspan="6"><?php echo esc_js( __( 'Loading…', 'jalpi-login-and-notifications' ) ); ?></td></tr>');
		$.post(ajaxUrl, { action: 'jalpi_ln_flows_list', nonce })
		.done(function(res){
			if(!res || !res.success || !res.data){ $tableBody.html('<tr><td colspan="6"><?php echo esc_js( __( 'Failed to load.', 'jalpi-login-and-notifications' ) ); ?></td></tr>'); return; }
			const items = res.data.items || [];
			if(!items.length){
				$tableBody.html('<tr><td colspan="6"><?php echo esc_js( __( 'No flows yet. Click “Add Flow”.', 'jalpi-login-and-notifications' ) ); ?></td></tr>');
				return;
			}
			$tableBody.empty();
			items.forEach(flow => $tableBody.append(renderRow(flow)));
		})
		.fail(function(){
			$tableBody.html('<tr><td colspan="6"><?php echo esc_js( __( 'Request error.', 'jalpi-login-and-notifications' ) ); ?></td></tr>');
		});
	}

	function openModal(flow){
		const $m = $('#jalpi_ln_flow_modal');
		const isEdit = !!flow;
		$m.find('.jalpi-ln-modal__title').text(isEdit ? '<?php echo esc_js( __( 'Edit Flow', 'jalpi-login-and-notifications' ) ); ?>' : '<?php echo esc_js( __( 'Add Flow', 'jalpi-login-and-notifications' ) ); ?>');

		const $f = $('#jalpi_ln_flow_form')[0];
		$f.reset();

		$('#jalpi_ln_link_row').hide();
		
		// Ensure modal is properly positioned and scrollable
		$m.show();
		$('body').addClass('jalpi-ln-modal-open');
		
		// Scroll to top of modal content
		$m.find('.jalpi-ln-modal__body').scrollTop(0);

		// Populate Template select (fresh each time in case PHP list changed)
		const $tpl = $('#jalpi_ln_tpl_name');
		const $tplFilter = $('#jalpi_ln_tpl_filter');
		$tpl.empty().append('<option value=""><?php echo esc_js( __( 'Select a template…', 'jalpi-login-and-notifications' ) ); ?></option>');
		(JALPI_LN_TPL_NAMES || []).forEach(function(name){
			$tpl.append($('<option>', { value: name, text: name }));
		});
		$tplFilter.val('');

		// Reset Language select
		const $lang = $('#jalpi_ln_lang_code');
		$lang.empty().append('<option value=""><?php echo esc_js( __( 'Select a language…', 'jalpi-login-and-notifications' ) ); ?></option>');

		// Reset placeholder info
		updatePlaceholderInfo('', '');

		if(flow){
			$('[name="id"]').val(flow.id || '');

			// Preselect template/language
			if (flow.template_name && $tpl.find('option[value="' + flow.template_name + '"]').length) {
				$tpl.val(flow.template_name);
				populateLanguages(flow.template_name, flow.language_code || '');
				const count = updatePlaceholderInfo(flow.template_name, flow.language_code || '');
				
				// Render dropdowns with existing values
				if (count > 0 && Array.isArray(flow.param_mapping) && flow.param_mapping.length) {
					renderMappingRows(count, flow.param_mapping);
				}
			}

			$('#jalpi_ln_trigger').val(flow.trigger_event || '');
			$('#jalpi_ln_header_type').val(flow.header_type || 'none');
			if(flow.header_type && flow.header_type !== 'none'){ $('#jalpi_ln_link_row').show(); }
			$('#jalpi_ln_link').val(flow.link || '');
			$('[name="enabled"]').prop('checked', !!flow.enabled);
		}

		$m.show();
	}

	function closeModal(){ 
		$('#jalpi_ln_flow_modal').hide(); 
		$('body').removeClass('jalpi-ln-modal-open');
	}

	function populateLanguages(templateName, preselect){
		const $lang = $('#jalpi_ln_lang_code');
		$lang.empty().append('<option value=""><?php echo esc_js( __( 'Select a language…', 'jalpi-login-and-notifications' ) ); ?></option>');
		const langs = (JALPI_LN_TPL_LANG_MAP && JALPI_LN_TPL_LANG_MAP[templateName]) ? JALPI_LN_TPL_LANG_MAP[templateName] : [];
		langs.forEach(function(l){
			$lang.append($('<option>', { value: l, text: l }));
		});
		if (preselect && $lang.find('option[value="' + preselect + '"]').length) {
			$lang.val(preselect);
		}
	}

	function getPlaceholderCount(templateName, langCode){
		try{
			const block = JALPI_LN_TPL_BODY_MAP && JALPI_LN_TPL_BODY_MAP[templateName] && JALPI_LN_TPL_BODY_MAP[templateName][langCode];
			return block ? (parseInt(block.placeholders, 10) || 0) : 0;
		}catch(e){ return 0; }
	}

	function updatePlaceholderInfo(templateName, langCode){
		const $info = $('#jalpi_ln_placeholder_info');
		const count = templateName && langCode ? getPlaceholderCount(templateName, langCode) : 0;
		if (count > 0) {
			$info.text('<?php echo esc_js( __( 'Detected placeholders', 'jalpi-login-and-notifications' ) ); ?>: ' + count + ' ({{1}}…{{' + count + '}})');
			renderMappingRows(count);
		} else {
			$info.text('<?php echo esc_js( __( 'No placeholders detected for this template/language.', 'jalpi-login-and-notifications' ) ); ?>');
			$('#jalpi_ln_mapping_rows').empty();
		}
		return count;
	}

	// Render dropdown rows for field mapping
	function renderMappingRows(count, existingValues = []) {
		const $container = $('#jalpi_ln_mapping_rows');
		$container.empty();

		if (count === 0) return;

		// Build options HTML with groups
		let optionsHTML = '<option value=""><?php echo esc_js( __( '-- Select Field --', 'jalpi-login-and-notifications' ) ); ?></option>';
		
		const groups = {};
		AVAILABLE_FIELDS.forEach(field => {
			if (!groups[field.group]) groups[field.group] = [];
			groups[field.group].push(field);
		});

		Object.keys(groups).sort().forEach(groupName => {
			optionsHTML += '<optgroup label="' + groupName + '">';
			groups[groupName].forEach(field => {
				optionsHTML += '<option value="' + field.value + '">' + field.label + '</option>';
			});
			optionsHTML += '</optgroup>';
		});

		// Create row for each placeholder
		for (let i = 1; i <= count; i++) {
			const selectedValue = existingValues[i - 1] || '';
			const rowHTML = `
				<div class="jalpi-ln-mapping-row" style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
					<label style="min-width:100px;margin:0;">
						<strong>{{${i}}}</strong> →
					</label>
					<select class="jalpi-ln-field-select" data-index="${i-1}" style="flex:1;padding:8px;">
						${optionsHTML}
					</select>
				</div>
			`;
			$container.append(rowHTML);
			
			// Set selected value if exists
			if (selectedValue) {
				$container.find(`.jalpi-ln-field-select[data-index="${i-1}"]`).val(selectedValue);
			}
		}

		// Update hidden textarea whenever dropdown changes
		$container.find('.jalpi-ln-field-select').on('change', updateHiddenTextarea);
	}

	// Update hidden textarea from dropdown values
	function updateHiddenTextarea() {
		const values = [];
		$('#jalpi_ln_mapping_rows .jalpi-ln-field-select').each(function() {
			values.push($(this).val() || '');
		});
		$('#jalpi_ln_param_mapping').val(values.filter(v => v).join(', '));
	}

	// Default suggestions per event (trimmed to the placeholder count)
	function suggestMappingForEvent(eventSlug, count){
		// Generic priority list (most templates use these)
		let base = ['customer_name','order_id','order_total','order_date','billing_email','shipping_method','payment_method','store_name','tracking_link','items_summary'];

		// Event-specific tweaks (move likely fields to front)
		switch (eventSlug) {
			case 'jalpi_ln_otp_login_register':
				// For OTP, we typically only need the OTP code as the first parameter
				base = ['otp_code','customer_name','store_name','billing_email'];
				break;
			case 'woocommerce_order_status_processing':
				base = ['customer_name','order_id','items_summary','tracking_link','order_total','order_date','billing_email','shipping_method','payment_method','store_name'];
				break;
			case 'woocommerce_order_status_completed':
				base = ['customer_name','order_id','order_total','order_date','billing_email','store_name','items_summary'];
				break;
			case 'woocommerce_order_status_refunded':
				base = ['customer_name','order_id','refund_amount','order_total','order_date','billing_email','store_name'];
				break;
			case 'woocommerce_order_status_failed':
				base = ['customer_name','order_id','payment_method','order_total','order_date','billing_email','store_name'];
				break;
			case 'woocommerce_order_status_on-hold':
				base = ['customer_name','order_id','payment_method','order_total','order_date','billing_email','store_name'];
				break;
			case 'woocommerce_order_status_cancelled':
				base = ['customer_name','order_id','order_date','order_total','billing_email','store_name'];
				break;
			default:
				// pending or others: keep generic
				break;
		}
		return base.slice(0, Math.max(0, count));
	}

	/* ===================== Init ===================== */
	loadFlows();

	/* ===================== Events ===================== */

	// Add Flow
	$('#jalpi_ln_flow_add').on('click', function(e){ e.preventDefault(); openModal(null); });

	// Close modal
	$(document).on('click', '.jalpi-ln-modal__close, .jalpi-ln-modal__cancel', function(e){ e.preventDefault(); closeModal(); });
	
	// Close modal when clicking outside
	$(document).on('click', '.jalpi-ln-modal', function(e){
		if(e.target === this) {
			closeModal();
		}
	});

	// Toggle link row by header type
	$('#jalpi_ln_flow_form').on('change', '#jalpi_ln_header_type', function(){
		if($(this).val() === 'image' || $(this).val() === 'document'){ $('#jalpi_ln_link_row').show(); } else { $('#jalpi_ln_link_row').hide(); }
	});

	// Template filter (type-to-filter)
	$('#jalpi_ln_flow_form').on('input', '#jalpi_ln_tpl_filter', function(){
		const needle = ($(this).val() || '').toLowerCase();
		const $tpl = $('#jalpi_ln_tpl_name');
		$tpl.find('option').each(function(){
			const val = ($(this).text() || '').toLowerCase();
			if (!needle || val.indexOf(needle) !== -1 || $(this).val() === '') {
				$(this).show();
			} else {
				$(this).hide();
			}
		});
		// If current selection is hidden, reset to default
		if (!$tpl.find('option:selected').is(':visible')) {
			$tpl.val('');
		}
		// Reset language & info
		$('#jalpi_ln_lang_code').empty().append('<option value=""><?php echo esc_js( __( 'Select a language…', 'jalpi-login-and-notifications' ) ); ?></option>');
		updatePlaceholderInfo('', '');
	});

	// When template changes, repopulate language list and update placeholder info
	$('#jalpi_ln_flow_form').on('change', '#jalpi_ln_tpl_name', function(){
		const tpl = $(this).val();
		populateLanguages(tpl, '');
		updatePlaceholderInfo('', ''); // wait until language chosen
	});

	// When language changes, update placeholder info
	$('#jalpi_ln_flow_form').on('change', '#jalpi_ln_lang_code', function(){
		const tpl = $('#jalpi_ln_tpl_name').val();
		const lang = $(this).val();
		updatePlaceholderInfo(tpl, lang);
	});

	// Auto-Map with dropdowns
	$('#jalpi_ln_flow_form').on('click', '#jalpi_ln_auto_map', function(){
		const tpl  = $('#jalpi_ln_tpl_name').val();
		const lang = $('#jalpi_ln_lang_code').val();
		const evt  = $('#jalpi_ln_trigger').val();

		const count = updatePlaceholderInfo(tpl, lang);
		if (!tpl || !lang) { 
			alert('<?php echo esc_js( __( 'Please select a template and language first.', 'jalpi-login-and-notifications' ) ); ?>'); 
			return; 
		}
		if (count <= 0) { 
			alert('<?php echo esc_js( __( 'No placeholders detected in this template body.', 'jalpi-login-and-notifications' ) ); ?>'); 
			return; 
		}

		const suggestion = suggestMappingForEvent(evt, count);
		
		// Set dropdown values
		$('#jalpi_ln_mapping_rows .jalpi-ln-field-select').each(function(index) {
			if (suggestion[index]) {
				$(this).val(suggestion[index]);
			}
		});
		
		// Update hidden textarea
		updateHiddenTextarea();
	});

	// Submit (Add/Edit) — with mapping length validation
	$('#jalpi_ln_flow_form').on('submit', function(e){
		e.preventDefault();
		const $status = $('#jalpi_ln_flow_form_status').text('<?php echo esc_js( __( 'Saving…', 'jalpi-login-and-notifications' ) ); ?>');

		const tpl  = $('#jalpi_ln_tpl_name').val().trim();
		const lang = $('#jalpi_ln_lang_code').val().trim();
		const cnt  = getPlaceholderCount(tpl, lang);

		// CSV -> array
		const mappingCsv = ($('#jalpi_ln_param_mapping').val() || '').split(',').map(s => s.trim()).filter(Boolean);

		// Validate mapping vs placeholders (only if placeholders > 0)
		if (cnt > 0 && mappingCsv.length !== cnt) {
			$status.text('<?php echo esc_js( __( 'The number of mapped fields must match the number of placeholders.', 'jalpi-login-and-notifications' ) ); ?>' + ' (' + mappingCsv.length + ' vs ' + cnt + ')');
			return;
		}

		const id = $('[name="id"]').val();
		const flow = {
			template_name: tpl,
			language_code: lang,
			trigger_event: $('#jalpi_ln_trigger').val(),
			header_type:   $('#jalpi_ln_header_type').val(),
			link:          $('#jalpi_ln_link').val().trim(),
			enabled:       $('[name="enabled"]').is(':checked'),
			param_mapping: mappingCsv
		};

		const action = id ? 'jalpi_ln_flows_update' : 'jalpi_ln_flows_add';
		const data = id ? { action, nonce, id, flow: JSON.stringify(flow) } : { action, nonce, flow: JSON.stringify(flow) };

		$.post(ajaxUrl, data)
		.done(function(res){
			if(!res || !res.success){
			const errorMsg = (res && res.data && res.data.message) 
				? res.data.message 
				: '<?php echo esc_js( __( 'Save failed.', 'jalpi-login-and-notifications' ) ); ?>';
			$status.text(errorMsg).css('color', '#d63638');
			return;
			}
			$status.text('<?php echo esc_js( __( 'Saved.', 'jalpi-login-and-notifications' ) ); ?>').css('color', '#00a32a');
			setTimeout(function(){
				closeModal();
				loadFlows();
			}, 500);
		})
		.fail(function(xhr, status, error){
			let errorMsg = '<?php echo esc_js( __( 'Request error.', 'jalpi-login-and-notifications' ) ); ?>';
			
			if (xhr.status === 0) {
				errorMsg = '<?php echo esc_js( __( 'Network error: Request blocked or server unreachable.', 'jalpi-login-and-notifications' ) ); ?>';
			} else if (xhr.status === 403) {
				errorMsg = '<?php echo esc_js( __( 'Permission denied. Please refresh the page and try again.', 'jalpi-login-and-notifications' ) ); ?>';
			} else if (xhr.status === 500) {
				errorMsg = '<?php echo esc_js( __( 'Server error. Please check your server logs.', 'jalpi-login-and-notifications' ) ); ?>';
			} else if (xhr.responseText) {
				try {
					const jsonResponse = JSON.parse(xhr.responseText);
					if (jsonResponse.data && jsonResponse.data.message) {
						errorMsg = jsonResponse.data.message;
					}
				} catch (e) {
					// Not JSON, use default message
				}
			}
			
			$status.text(errorMsg).css('color', '#d63638');
		});
	});

	// Edit
	$(document).on('click', '.jalpi-ln-flow-edit', function(e){
		e.preventDefault();
		const id = $(this).closest('tr').data('id');
		$.post(ajaxUrl, { action:'jalpi_ln_flows_list', nonce }).done(function(res){
			const items = (res && res.success && res.data && res.data.items) ? res.data.items : [];
			const flow = items.find(f => String(f.id) === String(id));
			if(flow){ openModal(flow); }
		});
	});

	// Toggle
	$(document).on('click', '.jalpi-ln-flow-toggle', function(e){
		e.preventDefault();
		const $row = $(this).closest('tr');
		const id = $row.data('id');
		const enable = $(this).text().trim() === '<?php echo esc_js( __( 'Enable', 'jalpi-login-and-notifications' ) ); ?>';
		$(this).text('<?php echo esc_js( __( 'Please wait…', 'jalpi-login-and-notifications' ) ); ?>');
		$.post(ajaxUrl, { action:'jalpi_ln_flows_toggle', nonce, id, enabled: enable ? 1 : 0 })
		.done(function(){ loadFlows(); });
	});

	// Delete
	$(document).on('click', '.jalpi-ln-flow-delete', function(e){
		e.preventDefault();
		if(!confirm('<?php echo esc_js( __( 'Delete this flow?', 'jalpi-login-and-notifications' ) ); ?>')) return;
		const id = $(this).closest('tr').data('id');
		$.post(ajaxUrl, { action:'jalpi_ln_flows_delete', nonce, id })
		.done(function(){ loadFlows(); });
	});

});
</script>
