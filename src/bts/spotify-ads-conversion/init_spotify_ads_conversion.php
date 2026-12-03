<?php
function conditional_enqueue_spotify_ads() {
	$options = get_option( 'afbp_spotify_ads_conversions_option_name' );

	if ( empty( $options['record_spotify_ads_conversions'] ) ) {
		return;
	}

	$conversion_trigger_param = $options['param_to_watch'];
	$script_name = 'logSpotifyAdsPurchaseConversion';
	if ( isset( $_GET[ $conversion_trigger_param ] ) ) {
		wp_register_script( $script_name, AFB_PARADE_URL . 'build/js/register-spotify-ads-conversion.js' );
		wp_localize_script(
			$script_name,
			'spotifySettingsPayload',
			array(
				'body' => utf8_uri_encode( $options['body_json'] ),
			)
		);
		wp_enqueue_script( $script_name );
	}
}
