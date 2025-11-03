<?php
/**
 * Admin View: Templates (inner content only)
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings   = new JALPI_LN_Settings();
$api        = new JALPI_LN_Api();
$saved_key  = $settings->get_api_key();

$templates_response = null;
$templates          = [];

// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- Validated with isset() check
if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['jalpi_ln_fetch_templates'] ) ) {
	check_admin_referer( 'jalpi_ln_fetch_templates_action', 'jalpi_ln_fetch_templates_nonce' );

	$key           = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : $saved_key;
	$template_name = isset( $_POST['templatename'] ) ? sanitize_text_field( wp_unslash( $_POST['templatename'] ) ) : '';

	if ( empty( $key ) ) {
		add_settings_error( 'jalpi_ln_templates', 'jalpi_ln_no_key', __( 'API key is required to fetch templates.', 'jalpi-login-and-notifications' ), 'error' );
	} else {
		// First test the API connection
		$connection_test = $api->get_connection_status( $key );
		JALPI_LN_Logger::write( 'JALPI_LN_Templates: Connection test: ' . wp_json_encode( $connection_test, JSON_PRETTY_PRINT ) );
		
		if ( ! $connection_test['success'] ) {
			add_settings_error( 'jalpi_ln_templates', 'jalpi_ln_connection_err', 'API connection failed: ' . ( $connection_test['error'] ?? 'Unknown error' ), 'error' );
		} else {
			// Build params conditionally
			$params = [];
			if ( ! empty( $template_name ) ) {
				$params['templatename'] = $template_name;
			}
		
			$templates_response = $api->get_templates( $params, $key );
		
			// Debug logging
			JALPI_LN_Logger::write( 'JALPI_LN_Templates: API Response: ' . wp_json_encode( $templates_response, JSON_PRETTY_PRINT ) );
		
			if ( $templates_response['success'] && ! empty( $templates_response['data']['Data'] ) && is_array( $templates_response['data']['Data'] ) ) {
				$templates = $templates_response['data']['Data'];
			} else {
				$error_msg = ! empty( $templates_response['error'] ) ? $templates_response['error'] : __( 'Failed to fetch templates.', 'jalpi-login-and-notifications' );
		
				if ( ! $templates_response['success'] ) {
					$error_msg .= ' (API returned success: false)';
				}
				if ( empty( $templates_response['data']['Data'] ) ) {
					$error_msg .= ' (No Data in response)';
				}
				if ( ! is_array( $templates_response['data']['Data'] ) ) {
					$error_msg .= ' (Data is not array)';
				}
		
				add_settings_error( 'jalpi_ln_templates', 'jalpi_ln_fetch_err', $error_msg, 'error' );
			}
		}
		
	}
	settings_errors( 'jalpi_ln_templates' );
}
?>

<div class="jalpi-ln-card">
	<h2><?php esc_html_e( 'Find Templates', 'jalpi-login-and-notifications' ); ?></h2>
	<p><?php esc_html_e( 'Fetch approved WhatsApp templates from Jalpi. You can filter by template name.', 'jalpi-login-and-notifications' ); ?></p>

	<form method="post" class="jalpi-ln-templates-form">
		<?php wp_nonce_field( 'jalpi_ln_fetch_templates_action', 'jalpi_ln_fetch_templates_nonce' ); ?>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="jalpi_ln_tpl_api_key"><?php esc_html_e( 'API Key', 'jalpi-login-and-notifications' ); ?></label>
				</th>
				<td>
					<input type="text" id="jalpi_ln_tpl_api_key" name="api_key" class="regular-text" value="<?php echo esc_attr( $saved_key ); ?>" placeholder="<?php esc_attr_e( 'Leave as saved or override temporarily', 'jalpi-login-and-notifications' ); ?>" />
					<p class="description"><?php esc_html_e( 'Uses the saved API key by default. You can enter a different key for testing.', 'jalpi-login-and-notifications' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="jalpi_ln_tpl_name"><?php esc_html_e( 'Template Name (optional)', 'jalpi-login-and-notifications' ); ?></label>
				</th>
				<td>
					<input type="text" id="jalpi_ln_tpl_name" name="templatename" class="regular-text" value="<?php echo isset( $_POST['templatename'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['templatename'] ) ) ) : ''; ?>" placeholder="e.g., task_1 or welcome_offer" />
					<p class="description"><?php esc_html_e( 'Leave blank to fetch all templates.', 'jalpi-login-and-notifications' ); ?></p>
				</td>
			</tr>
		</table>

		<p>
			<button type="submit" name="jalpi_ln_fetch_templates" class="button button-primary">
				<?php esc_html_e( 'Fetch Templates', 'jalpi-login-and-notifications' ); ?>
			</button>
		</p>
	</form>
</div>

<?php if ( ! empty( $templates ) ) : ?>
	<div class="jalpi-ln-card">
		<h2><?php esc_html_e( 'Templates (Results)', 'jalpi-login-and-notifications' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Click a row to expand components and examples.', 'jalpi-login-and-notifications' ); ?></p>

		<table class="widefat fixed striped jalpi-ln-templates-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Name', 'jalpi-login-and-notifications' ); ?></th>
					<th><?php esc_html_e( 'Language', 'jalpi-login-and-notifications' ); ?></th>
					<th><?php esc_html_e( 'Status', 'jalpi-login-and-notifications' ); ?></th>
					<th><?php esc_html_e( 'Category', 'jalpi-login-and-notifications' ); ?></th>
					<th><?php esc_html_e( 'ID', 'jalpi-login-and-notifications' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $templates as $tpl ) : ?>
				<?php
				$name      = isset( $tpl['name'] ) ? $tpl['name'] : '';
				$lang      = isset( $tpl['language'] ) ? $tpl['language'] : '';
				$status    = isset( $tpl['status'] ) ? $tpl['status'] : '';
				$category  = isset( $tpl['category'] ) ? $tpl['category'] : '';
				$id        = isset( $tpl['id'] ) ? $tpl['id'] : '';
				$components= isset( $tpl['components'] ) && is_array( $tpl['components'] ) ? $tpl['components'] : [];
				?>
				<tr class="jalpi-ln-tpl-row" data-toggle="jalpi-ln-tpl-<?php echo esc_attr( $id ); ?>">
					<td><strong><?php echo esc_html( $name ); ?></strong></td>
					<td><?php echo esc_html( $lang ); ?></td>
					<td><?php echo esc_html( $status ); ?></td>
					<td><?php echo esc_html( $category ); ?></td>
					<td><?php echo esc_html( $id ); ?></td>
				</tr>
				<tr id="jalpi-ln-tpl-<?php echo esc_attr( $id ); ?>" class="jalpi-ln-tpl-details" style="display:none;">
					<td colspan="5">
						<div class="jalpi-ln-tpl-components">
							<h4><?php esc_html_e( 'Components', 'jalpi-login-and-notifications' ); ?></h4>
							<?php if ( empty( $components ) ) : ?>
								<p><?php esc_html_e( 'No components found.', 'jalpi-login-and-notifications' ); ?></p>
							<?php else : ?>
								<ul class="jalpi-ln-tpl-comp-list">
									<?php foreach ( $components as $comp ) : ?>
										<li>
											<strong><?php echo esc_html( isset( $comp['type'] ) ? $comp['type'] : 'COMPONENT' ); ?></strong>
											<?php if ( isset( $comp['format'] ) ) : ?>
												<span>— <?php echo esc_html( $comp['format'] ); ?></span>
											<?php endif; ?>
											<?php if ( isset( $comp['text'] ) ) : ?>
												<pre class="jalpi-ln-pre"><?php echo esc_html( $comp['text'] ); ?></pre>
											<?php endif; ?>
											<?php if ( isset( $comp['buttons'] ) && is_array( $comp['buttons'] ) ) : ?>
												<div class="jalpi-ln-buttons">
													<?php foreach ( $comp['buttons'] as $btn ) : ?>
														<span class="jalpi-ln-badge"><?php echo esc_html( ( isset( $btn['type'] ) ? $btn['type'] : '' ) . ' — ' . ( isset( $btn['text'] ) ? $btn['text'] : '' ) ); ?></span>
													<?php endforeach; ?>
												</div>
											<?php endif; ?>
											<?php if ( isset( $comp['example'] ) ) : ?>
												<details>
													<summary><?php esc_html_e( 'Example', 'jalpi-login-and-notifications' ); ?></summary>
													<pre class="jalpi-ln-pre"><?php echo esc_html( wp_json_encode( $comp['example'], JSON_PRETTY_PRINT ) ); ?></pre>
												</details>
											<?php endif; ?>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</div>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<p class="description" style="margin-top:8px;">
			<?php esc_html_e( 'Only APPROVED templates can be used in flows. Draft or rejected templates will fail at send time.', 'jalpi-login-and-notifications' ); ?>
		</p>
	</div>
<?php elseif ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['jalpi_ln_fetch_templates'] ) ) : // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- Validated with isset() check ?>
	<div class="jalpi-ln-card">
		<p><?php esc_html_e( 'No templates returned for your query.', 'jalpi-login-and-notifications' ); ?></p>
	</div>
<?php endif; ?>

<script>
jQuery(function($){
	// Expand/collapse component details.
	$(document).on('click', '.jalpi-ln-tpl-row', function(){
		const target = $(this).data('toggle');
		$('#' + target).toggle();
	});
});
</script>


<style>
	.jalpi-ln-card{background:#fff;border:1px solid #e2e2e2;border-radius:6px;padding:16px;margin:0 0 16px}
	.jalpi-ln-pre{background:#f6f7f7;border:1px solid #e2e2e2;padding:8px;border-radius:4px;white-space:pre-wrap}
	.jalpi-ln-buttons{margin-top:6px}
	.jalpi-ln-badge{display:inline-block;border:1px solid #ccd0d4;border-radius:3px;padding:2px 6px;margin:0 6px 6px 0;background:#fff}
	.jalpi-ln-templates-table tbody tr:hover{background:#f9f9f9;cursor:pointer}
	.jalpi-ln-tpl-details td{background:#fbfbfb}
</style>
