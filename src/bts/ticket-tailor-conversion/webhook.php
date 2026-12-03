<?php

function afb_tt_conversion_install_table() {
	global $wpdb;

	$table_name = $wpdb->prefix . 'afb_tt_conversion_events';
	$installed_version = get_option( 'afb_tt_conversion_db_version' );

	if ( '1' === $installed_version ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset_collate = $wpdb->get_charset_collate();
	$sql = "CREATE TABLE {$table_name} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		order_hash char(64) NOT NULL,
		source_tag varchar(100) NOT NULL,
		order_total decimal(12,2) NOT NULL,
		currency char(3) NOT NULL,
		order_created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY order_hash (order_hash),
		KEY source_currency (source_tag,currency)
	) {$charset_collate};";

	dbDelta( $sql );

	$created_table = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) );
	if ( $created_table === $table_name ) {
		update_option( 'afb_tt_conversion_db_version', '1' );
		return;
	}

	error_log( 'AFB Parade: unable to create the Ticket Tailor conversion table. ' . $wpdb->last_error );
}
add_action( 'init', 'afb_tt_conversion_install_table', 1 );

function afb_tt_conversion_verify_webhook( $request ) {
	if ( ! defined( 'AFB_TICKET_TAILOR_WEBHOOK_SECRET' ) || '' === AFB_TICKET_TAILOR_WEBHOOK_SECRET ) {
		return new WP_Error( 'afb_tt_webhook_not_configured', 'Ticket Tailor webhook secret is not configured.', array( 'status' => 503 ) );
	}

	$body = $request->get_body();
	$signature_header = $request->get_header( 'tickettailor-webhook-signature' );
	if ( empty( $signature_header ) || strlen( $body ) > 1048576 ) {
		return new WP_Error( 'afb_tt_invalid_webhook', 'Missing signature or oversized webhook body.', array( 'status' => 400 ) );
	}

	$signature_parts = array();
	foreach ( explode( ',', $signature_header ) as $part ) {
		$pair = explode( '=', trim( $part ), 2 );
		if ( 2 === count( $pair ) ) {
			$signature_parts[ trim( $pair[0] ) ] = trim( $pair[1] );
		}
	}

	$timestamp = isset( $signature_parts['t'] ) ? $signature_parts['t'] : ( isset( $signature_parts['timestamp'] ) ? $signature_parts['timestamp'] : '' );
	$signature = isset( $signature_parts['v1'] ) ? $signature_parts['v1'] : ( isset( $signature_parts['signature'] ) ? $signature_parts['signature'] : '' );
	if ( '' === $signature ) {
		foreach ( $signature_parts as $key => $value ) {
			if ( 't' !== $key && 'timestamp' !== $key ) {
				$signature = $value;
				break;
			}
		}
	}
	if ( ! ctype_digit( $timestamp ) || '' === $signature || abs( time() - (int) $timestamp ) > 300 ) {
		return new WP_Error( 'afb_tt_invalid_signature', 'Invalid or expired Ticket Tailor webhook signature.', array( 'status' => 401 ) );
	}

	$expected_signature = hash_hmac( 'sha256', $timestamp . $body, AFB_TICKET_TAILOR_WEBHOOK_SECRET );
	if ( ! hash_equals( $expected_signature, $signature ) ) {
		return new WP_Error( 'afb_tt_invalid_signature', 'Invalid or expired Ticket Tailor webhook signature.', array( 'status' => 401 ) );
	}

	return true;
}

function afb_register_ticket_tailor_conversion_webhook() {
	register_rest_route(
		'afb-parade/v1',
		'/ticket-tailor/order-created',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'afb_tt_conversion_receive_webhook',
			'permission_callback' => 'afb_tt_conversion_verify_webhook',
		)
	);
}
add_action( 'rest_api_init', 'afb_register_ticket_tailor_conversion_webhook' );

function afb_tt_conversion_receive_webhook( $request ) {
	global $wpdb;

	$webhook = json_decode( $request->get_body(), true );
	if ( ! is_array( $webhook ) || JSON_ERROR_NONE !== json_last_error() ) {
		return new WP_Error( 'afb_tt_invalid_payload', 'Ticket Tailor sent invalid JSON.', array( 'status' => 400 ) );
	}

	if ( 'ORDER_V2.CREATED' !== ( isset( $webhook['event'] ) ? $webhook['event'] : '' ) ) {
		return rest_ensure_response( array( 'status' => 'ignored', 'reason' => 'unsupported_event' ) );
	}

	$order = isset( $webhook['payload'] ) && is_array( $webhook['payload'] ) ? $webhook['payload'] : array();
	$order_id = isset( $order['id'] ) ? sanitize_text_field( $order['id'] ) : '';
	if ( '' === $order_id ) {
		return new WP_Error( 'afb_tt_missing_order_id', 'Ticket Tailor order payload is missing its ID.', array( 'status' => 400 ) );
	}

	$order_status = isset( $order['status'] ) ? strtolower( sanitize_text_field( $order['status'] ) ) : '';
	if ( 'completed' !== $order_status ) {
		return rest_ensure_response( array( 'status' => 'ignored', 'reason' => 'order_not_completed' ) );
	}

	$total_minor_units = isset( $order['total'] ) ? $order['total'] : null;
	$currency = isset( $order['currency']['code'] ) ? strtoupper( sanitize_text_field( $order['currency']['code'] ) ) : '';
	$base_multiplier = isset( $order['currency']['base_multiplier'] ) ? $order['currency']['base_multiplier'] : null;
	if ( ! is_numeric( $total_minor_units ) || (float) $total_minor_units < 0 || ! is_numeric( $base_multiplier ) || (float) $base_multiplier <= 0 || ! preg_match( '/^[A-Z]{3}$/', $currency ) ) {
		return new WP_Error( 'afb_tt_invalid_order_total', 'Ticket Tailor order is missing a valid total or currency.', array( 'status' => 400 ) );
	}

	$order_created_at = isset( $order['created_at'] ) ? strtotime( $order['created_at'] ) : false;
	if ( false === $order_created_at && isset( $webhook['created_at'] ) ) {
		$order_created_at = strtotime( $webhook['created_at'] );
	}
	if ( false === $order_created_at ) {
		return new WP_Error( 'afb_tt_invalid_order_date', 'Ticket Tailor order is missing a valid creation date.', array( 'status' => 400 ) );
	}

	$source_tag = isset( $order['referral_tag'] ) ? sanitize_key( $order['referral_tag'] ) : '';
	if ( '' === $source_tag ) {
		$source_tag = 'unattributed';
	}

	$order_hash = hash_hmac( 'sha256', $order_id, wp_salt( 'auth' ) );
	$order_total = number_format( (float) $total_minor_units / (float) $base_multiplier, 2, '.', '' );
	$table_name = $wpdb->prefix . 'afb_tt_conversion_events';
	$inserted = $wpdb->query(
		$wpdb->prepare(
			"INSERT IGNORE INTO {$table_name} (order_hash, source_tag, order_total, currency, order_created_at) VALUES (%s, %s, %s, %s, %s)",
			$order_hash,
			$source_tag,
			$order_total,
			$currency,
			gmdate( 'Y-m-d H:i:s', $order_created_at )
		)
	);

	if ( false === $inserted ) {
		return new WP_Error( 'afb_tt_storage_failed', 'Unable to record the Ticket Tailor conversion.', array( 'status' => 500 ) );
	}

	return rest_ensure_response(
		array(
			'status' => 0 === $inserted ? 'duplicate' : 'recorded',
			'source' => $source_tag,
		)
	);
}

function afb_tt_conversion_add_admin_page() {
	add_submenu_page(
		'afbp',
		'Ticket Tailor Conversion Reports',
		'Ticket Tailor Conversions',
		'manage_options',
		'afbp-ticket-tailor-conversions',
		'afb_tt_conversion_render_admin_page'
	);
}
add_action( 'admin_menu', 'afb_tt_conversion_add_admin_page' );

function afb_tt_conversion_render_admin_page() {
	global $wpdb;

	$table_name = $wpdb->prefix . 'afb_tt_conversion_events';
	$rows = $wpdb->get_results(
		"SELECT source_tag, currency, COUNT(*) AS order_count, SUM(order_total) AS total_value
		FROM {$table_name}
		GROUP BY source_tag, currency
		ORDER BY source_tag, currency",
		ARRAY_A
	);
	?>
	<div class="wrap">
		<h1>Ticket Tailor Conversion Reports</h1>
		<p>First-party totals grouped by Ticket Tailor referral tag. Customer contact details and raw order IDs are not stored; a site-keyed HMAC of each order ID is retained to deduplicate webhook retries.</p>
		<p>Configure Ticket Tailor to send <code>order.created</code> events to this endpoint:</p>
		<p><code><?php echo esc_html( rest_url( 'afb-parade/v1/ticket-tailor/order-created' ) ); ?></code></p>
		<p>Add the webhook's shared secret to <code>wp-config.php</code> on this server:</p>
		<p><code>define( 'AFB_TICKET_TAILOR_WEBHOOK_SECRET', 'your-shared-secret' );</code></p>
		<p>Use <code>facebook</code> and <code>spotify</code> as referral tags in the embedded Ticket Tailor form. Purchases use the full order total, including orders with payment plans.</p>
		<?php if ( ! defined( 'AFB_TICKET_TAILOR_WEBHOOK_SECRET' ) || '' === AFB_TICKET_TAILOR_WEBHOOK_SECRET ) : ?>
			<div class="notice notice-error"><p>The Ticket Tailor webhook secret is not configured yet.</p></div>
		<?php endif; ?>
		<?php if ( ! empty( $wpdb->last_error ) ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( 'Could not load conversion totals: ' . $wpdb->last_error ); ?></p></div>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th>Referral tag</th>
						<th>Currency</th>
						<th>Orders</th>
						<th>Order total</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $rows ) ) : ?>
						<tr><td colspan="4">No Ticket Tailor conversions recorded yet.</td></tr>
					<?php else : ?>
						<?php foreach ( $rows as $row ) : ?>
							<tr>
								<td><?php echo esc_html( $row['source_tag'] ); ?></td>
								<td><?php echo esc_html( $row['currency'] ); ?></td>
								<td><?php echo esc_html( number_format_i18n( (int) $row['order_count'] ) ); ?></td>
								<td><?php echo esc_html( number_format_i18n( (float) $row['total_value'], 2 ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
