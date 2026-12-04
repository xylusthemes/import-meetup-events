<?php
/**
 * The template for displaying all single Event meta
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $ime_events;

if( $event_id == '' ){
	$event_id = get_the_ID();
}

$get_gmap_key        = get_option( 'ime_google_maps_api_key', false );
$start_date_str = get_post_meta( $event_id, 'start_ts', true );
$end_date_str = get_post_meta( $event_id, 'end_ts', true );
$start_date_formated = date_i18n( 'F j', $start_date_str );
$end_date_formated = date_i18n( 'F j', $end_date_str );
$website = get_post_meta( $event_id, 'ime_event_link', true );
// $map_api_key         = 'AIzaSyCjIo8L01fL0CgtaGrk3gpoRQkmWN2kKSw';

$ime_options = get_option( IME_OPTIONS );
$time_format = isset( $ime_options['time_format'] ) ? $ime_options['time_format'] : '12hours';
if($time_format == '12hours' ){
	$start_time          = date_i18n( 'h:i a', $start_date_str );
	$end_time            = date_i18n( 'h:i a', $end_date_str );
}elseif($time_format == '24hours' ){
	$start_time          = date_i18n( 'G:i', $start_date_str );
	$end_time            = date_i18n( 'G:i', $end_date_str );
}else{
	$start_time          = date_i18n( get_option( 'time_format' ), $start_date_str );
	$end_time            = date_i18n( get_option( 'time_format' ), $end_date_str );
}

?>
<div class="ime_event_meta">
<div class="ime_organizermain">
	<div class="ime_details">
		<div class="ime_titlemain" > <?php esc_html_e( 'Details','import-meetup-events' ); ?> </div>

		<?php 
		if( gmdate( 'Y-m-d', strtotime( $start_date_str ) ) == gmdate( 'Y-m-d', strtotime( $end_date_str ) ) ){
			?>
			<strong><?php esc_html_e( 'Date','import-meetup-events' ); ?>:</strong>
			<p><?php echo esc_html( $start_date_formated ); ?></p>

			<strong><?php esc_html_e( 'Time','import-meetup-events' ); ?>:</strong>
			<p><?php if( $start_time != $end_time ){ 
					echo esc_html( $start_time . ' - ' . $end_time );
				}else{
					echo esc_html( $start_time );
				}?>
			</p>
			<?php
		}else{
			?>
			<strong><?php esc_html_e( 'Start','import-meetup-events' ); ?>:</strong>
			<p><?php echo esc_html( $start_date_formated  . ' - ' . $start_time ); ?></p>

			<strong><?php esc_html_e( 'End','import-meetup-events' ); ?>:</strong>
			<p><?php echo esc_html( $end_date_formated . ' - ' . $end_time ); ?></p>
			<?php
		}

		$eve_tags = $eve_cats = array();
		$event_categories = wp_get_post_terms( $event_id, $ime_events->cpt->get_event_categroy_taxonomy() );
		if( !empty( $event_categories ) ){
			foreach ($event_categories as $event_category ) {
				$eve_cats[] = '<a href="'. esc_url( get_term_link( $event_category->term_id ) ).'">' . $event_category->name. '</a>';
			}
		}

		$event_tags = wp_get_post_terms( $event_id, $ime_events->cpt->get_event_tag_taxonomy() );
		if( !empty( $event_tags ) ){
			foreach ($event_tags as $event_tag ) {
				$eve_tags[] = '<a href="'. esc_url( get_term_link( $event_tag->term_id ) ).'">' . $event_tag->name. '</a>';
			}
		}

		if( !empty( $eve_cats ) ){
			?>
			<strong><?php esc_html_e( 'Event Category','import-meetup-events' ); ?>:</strong>
			<p><?php echo wp_kses_post( implode(', ', $eve_cats ) ); ?></p>
			<?php
		}

		if( !empty( $eve_tags ) ){
			?>
			<strong><?php esc_html_e( 'Event Tags','import-meetup-events' ); ?>:</strong>
			<p><?php echo wp_kses_post( implode(', ', $eve_tags ) ); ?></p>
			<?php
		}
		?>

		<?php if( $website != '' ){ ?>
			<strong><?php esc_html_e( 'Click to Register','import-meetup-events' ); ?>:</strong>
			<a href="<?php echo esc_url( $website ); ?>"><?php echo esc_html( $website ); ?></a>
		<?php } ?>

	</div>

	<?php
		// Organizer
		$org_name             = get_post_meta( $event_id, 'organizer_name', true );
		$org_email            = get_post_meta( $event_id, 'organizer_email', true );
		$org_phone            = get_post_meta( $event_id, 'organizer_phone', true );
		$org_url              = get_post_meta( $event_id, 'organizer_url', true );
		$show_organizer_email = isset( $ime_options['show_organizer_email'] ) ? $ime_options['show_organizer_email'] : 'no';

		if( $org_name != '' ){
			?>
			<div class="ime_organizer">
				<div class="ime_titlemain"><?php esc_html_e( 'Organizer','import-meetup-events' ); ?></div>
				<p><?php echo esc_html( $org_name ); ?></p>
			</div>
			<?php if ( 'yes' === $show_organizer_email && $org_email != '' ) { ?>
				<strong><?php esc_html_e( 'Email','import-meetup-events' ); ?>:</strong>
				<a href="<?php echo esc_url( 'mailto:' . antispambot( $org_email ) ); ?>"><?php echo esc_html( antispambot( $org_email ) ); ?></a>
			<?php } ?>
			<?php if( $org_phone != '' ){ ?>
				<strong><?php esc_html_e( 'Phone','import-meetup-events' ); ?>:</strong>
				<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+\-(). ]/', '', $org_phone ) ); ?>"><?php echo esc_html( $org_phone ); ?></a>
			<?php } ?>
			<?php if( $website != '' ){ ?>
				<strong style="display: block;">
					<?php esc_html_e( 'Website','import-meetup-events' ); ?>:
				</strong>
				<a href="<?php echo esc_url( $org_url ); ?>"><?php echo esc_html( $org_url ); ?></a>
			<?php }
		}
	?>
	<div style="clear: both"></div>
</div>
</div>

<?php
$venue_name    = get_post_meta( $event_id, 'venue_name', true );
$venue_address = get_post_meta( $event_id, 'venue_address', true );
$venue['city'] = get_post_meta( $event_id, 'venue_city', true );
$venue['state'] = get_post_meta( $event_id, 'venue_state', true );
$venue['country'] = get_post_meta( $event_id, 'venue_country', true );
$venue['zipcode'] = get_post_meta( $event_id, 'venue_zipcode', true );
$venue['lat'] = get_post_meta( $event_id, 'venue_lat', true );
$venue['lon'] = get_post_meta( $event_id, 'venue_lon', true );
$venue_url = esc_url( get_post_meta( $event_id, 'venue_url', true ) );

if ( ime_is_pro() && empty( $get_gmap_key ) ) {
	$map_api_key  = IMEPRO_GM_APIKEY;
}elseif( !empty( $get_gmap_key ) ){
	$map_api_key  = $get_gmap_key;
}else{
	$map_api_key  = '';
}

if ( ! empty( $venue_address ) || ( ! empty( $venue['lat'] ) && ! empty( $venue['lon'] ) ) ) {
	?>
	<div class="ime_organizermain ime_library">
		<div class="ime_venue">
			<div class="ime_titlemain"> <?php esc_html_e( 'Venue','import-meetup-events' ); ?> </div>
			<p><?php echo esc_html( $venue_name ); ?></p>
			<?php
			if( $venue_address != '' ){
				echo '<p><i>' . esc_html( $venue_address ) . '</i></p>';
			}
			$venue_array = array();
			foreach ($venue as $key => $value) {
				if( in_array( $key, array( 'city', 'state', 'country', 'zipcode' ) ) ){
					if( $value != ''){
						$venue_array[] = esc_html( $value );
					}
				}
			}
			echo '<p><i>' . wp_kses_post( implode( ", ", $venue_array ) ) . '</i></p>';
			?>
		</div>
		<?php
		$q = '';
		$lat_lng = '';
		if ( ! empty( $venue['lat'] ) && ! empty( $venue['lon'] ) ) {
			$lat_lng = $venue['lat'] . ',' . $venue['lon'];
		}
		if ( ! empty( $venue_address ) ) {
			$q = $venue_address;
		}
		if ( ! empty( $venue_name ) && ! empty( $venue_address ) ) {
			$q = $venue_name . ',' . $venue_address;
		}
		if(empty($q)){
			$q = $lat_lng;
		}
		if ( ! empty( $q ) ) {
			$params = array(
				'q' => $q
			);
			if ( ! empty( $lat_lng ) ) {
				$params['center'] = $lat_lng;
			}
			$query = http_build_query($params);
			if( empty( $map_api_key ) ){
				$full_address_raw = trim( $venue_address . ',' . $venue['city'] . ',' . $venue['state'] . ',' . $venue['country'] . ' (' . $venue_name . ')' );
				$embed_url        = 'https://maps.google.com/maps?q=' . rawurlencode( $full_address_raw ) . '&hl=es&z=14&output=embed';
				?>
				<div class="ime_map">
					<iframe src="<?php echo esc_url( $embed_url ); ?>" width="100%" height="350" frameborder="0" style="border:0; margin:0;" allowfullscreen></iframe>
				</div>
				<?php
			}else{ 
				$embed_url = 'https://www.google.com/maps/embed/v1/place?key=' . rawurlencode( $map_api_key ) . '&' . $query;
				?>
				<div class="ime_map">
					<iframe src="<?php echo esc_url( $embed_url ); ?>" width="100%" height="350" frameborder="0" style="border:0; margin:0;" allowfullscreen></iframe>
				</div>
				<?php
			}
		}
		?>
		<div style="clear: both;"></div>
	</div>
	<?php
}
?>
<div style="clear: both;"></div>