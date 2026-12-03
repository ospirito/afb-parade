<?php

class AFBP_SpotifyAdsConversions {
	private $spotify_ads_conversions_options;

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'spotify_ads_conversions_add_plugin_page' ) );
		add_action( 'admin_init', array( $this, 'spotify_ads_conversions_page_init' ) );
	}

	public function spotify_ads_conversions_add_plugin_page() {
		add_submenu_page(
			'afbp',
			'Spotify Ads Conversions',
			'Spotify Ads Conversions',
			'manage_options',
			'afbp-spotify-ads-conversions',
			array( $this, 'spotify_ads_conversions_create_admin_page' )
		);
	}

	public function spotify_ads_conversions_create_admin_page() {
		$this->spotify_ads_conversions_options = get_option( 'afbp_spotify_ads_conversions_option_name' );
		?>
		<div class="wrap">
			<h2>Spotify Ads Conversions</h2>
			<p>Record purchase conversion events for Spotify Ads.</p>
			<?php settings_errors(); ?>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'spotify_ads_conversions_option_group' );
				do_settings_sections( 'spotify-ads-conversions-admin' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	public function spotify_ads_conversions_page_init() {
		register_setting(
			'spotify_ads_conversions_option_group',
			'afbp_spotify_ads_conversions_option_name',
			array(
				'sanitize_callback' => array( $this, 'spotify_ads_conversions_sanitize' ),
				'default' => array(
					'record_spotify_ads_conversions' => false,
					'param_to_watch' => 'tt_order_id',
					'body_json' => '{"#value":"~tt_order_value","currency":"USD"}',
				),
			)
		);

		add_settings_section(
			'afbp_spotify_ads_conversion_basic_config',
			'Activation',
			array( $this, 'spotify_ads_conversions_section_info' ),
			'spotify-ads-conversions-admin'
		);

		add_settings_section(
			'spotify_ads_conversion_param_config',
			'Query Parameters',
			array( $this, 'spotify_ads_conversions_section_info' ),
			'spotify-ads-conversions-admin'
		);

		add_settings_field(
			'record_spotify_ads_conversions',
			'Record Spotify Ads Conversions?',
			array( $this, 'record_spotify_ads_conversions_callback' ),
			'spotify-ads-conversions-admin',
			'afbp_spotify_ads_conversion_basic_config'
		);

		add_settings_field(
			'param_to_watch',
			'Conversion Trigger',
			array( $this, 'param_to_watch_callback' ),
			'spotify-ads-conversions-admin',
			'afbp_spotify_ads_conversion_basic_config'
		);

		add_settings_field(
			'body_json',
			'Conversion body',
			array( $this, 'param_conversion_body' ),
			'spotify-ads-conversions-admin',
			'spotify_ads_conversion_param_config'
		);
	}

	public function spotify_ads_conversions_sanitize( $input ) {
		$sanitary_values = array();

		if ( isset( $input['record_spotify_ads_conversions'] ) ) {
			$sanitary_values['record_spotify_ads_conversions'] = $input['record_spotify_ads_conversions'];
		}

		if ( isset( $input['param_to_watch'] ) ) {
			$sanitary_values['param_to_watch'] = sanitize_text_field( $input['param_to_watch'] );
		}

		if ( isset( $input['body_json'] ) ) {
			$sanitary_values['body_json'] = sanitize_text_field( $input['body_json'] );
		}

		return $sanitary_values;
	}

	public function spotify_ads_conversions_section_info() {
	}

	public function record_spotify_ads_conversions_callback() {
		$value = isset( $this->spotify_ads_conversions_options['record_spotify_ads_conversions'] ) &&
			'record_spotify_ads_conversions' === $this->spotify_ads_conversions_options['record_spotify_ads_conversions']
			? 'checked'
			: '';
		?>
		<input type="checkbox" name="afbp_spotify_ads_conversions_option_name[record_spotify_ads_conversions]" id="record_spotify_ads_conversions" value="record_spotify_ads_conversions" <?php echo $value; ?>>
		<label for="record_spotify_ads_conversions">Check to activate conversion reporting.</label>
		<?php
	}

	public function text_field_option( $option_id ) {
		$value = isset( $this->spotify_ads_conversions_options[ $option_id ] )
			? esc_attr( $this->spotify_ads_conversions_options[ $option_id ] )
			: '';
		?>
		<input class="regular-text" type="text" name="afbp_spotify_ads_conversions_option_name[<?php echo esc_attr( $option_id ); ?>]" id="<?php echo esc_attr( $option_id ); ?>" value="<?php echo $value; ?>">
		<?php
	}

	public function param_to_watch_callback() {
		?>
		<div>
			<p>Enter the query parameter that should trigger the conversion.</p>
			<p>For example, for <code><?php echo esc_url( site_url() ); ?>/convert?transaction_id=12345</code>, enter <code>transaction_id</code>.</p>
		</div>
		<?php
		$this->text_field_option( 'param_to_watch' );
	}

	public function param_conversion_body() {
		$value = isset( $this->spotify_ads_conversions_options['body_json'] )
			? esc_textarea( $this->spotify_ads_conversions_options['body_json'] )
			: '';
		$value = str_replace( ',', ",\n", $value );
		$placeholder = '{"#value":"~tt_order_value","currency":"USD"}';
		?>
		<div>
			<p>Configure the Spotify <code>purchase</code> event fields as JSON.</p>
			<p>For a query parameter value, prefix the parameter name with <code>~</code>. Prefix a key with <code>#</code> to parse its value as a number.</p>
			<p>For example: <code>{"#value":"~tt_order_value","currency":"USD"}</code></p>
			<textarea class="large-text" style="height:15em; resize:both;" name="afbp_spotify_ads_conversions_option_name[body_json]" id="body_json" placeholder="<?php echo esc_attr( $placeholder ); ?>"><?php echo $value; ?></textarea>
		</div>
		<?php
	}
}
