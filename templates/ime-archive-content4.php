<?php 
/**
 * Template part for displaying posts
 *
 * @package WordPress
 * @subpackage Import_Meetup_Events
 * @since 1.0
 * @version 1.0
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$start_date_str = get_post_meta( get_the_ID(), 'start_ts', true );
$event_address  = get_post_meta( get_the_ID(), 'venue_name', true );
$venue_address  = get_post_meta( get_the_ID(), 'venue_address', true );
if ( '' != $event_address && '' != $venue_address ) {
	$event_address .= ' - ' . $venue_address;
} elseif ( '' != $venue_address ) {
	$event_address = $venue_address;
}

$ime_options      = get_option( IME_OPTIONS );
$raw_accent_color = isset( $ime_options['accent_color'] ) ? sanitize_hex_color( $ime_options['accent_color'] ) : '';
$accent_color     = $raw_accent_color ? $raw_accent_color : '#039ED7';
$time_format      = isset( $ime_options['time_format'] ) ? $ime_options['time_format'] : '12hours';
if ( '12hours' === $time_format ) {
	$time_format_string = 'h:i A';
} elseif ( '24hours' === $time_format ) {
	$time_format_string = 'H:i';
} else {
	$time_format_string = get_option('time_format');
}
$start_date        = gmdate('l, j F, ' . $time_format_string, $start_date_str);
$event_source_url  = get_permalink();
$event_url         = get_permalink();
$target            = '';
if ( 'yes' === $direct_link ){
	$event_url = get_post_meta( get_the_ID(), 'ime_event_link', true );
	$target    = 'target="_blank" rel="noopener noreferrer"';
}

?>
<div <?php post_class( array( $css_class, 'ime-archive-event' ) ); ?> >
    <div class="ime_widget_style1 ime_widget ime_event" >
        <div class="ime_event_details" style="height: auto;">
            <div class="ime_event_date ime_event_date_style4" >
                <div>
                    <span class="ime_month"><?php echo esc_html( date_i18n( 'M', $start_date_str ) ); ?></span>
                    <span class="ime_date"> <?php echo esc_html( date_i18n( 'd', $start_date_str ) ); ?> </span>
                </div>
            </div>				
            
            <div class="ime_event_desc">
                <a class="ime-text-deco" style="color:<?php echo esc_attr( $accent_color ); ?>;" href="<?php echo esc_url( $event_url ); ?>" <?php echo $target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> >
                    <?php the_title( '<div class="ime_event_title">', '</div>' ); ?>
                </a>

                <?php 
                if( $start_date != '' ){
                    ?>
                    <div><p class="ime-mb-0 ime_widget_event_sdate"><i class="fa fa-calendar"></i> <?php echo esc_html( $start_date ); ?></p></div>
                    <?php
                }

                if( $event_address != '' ){ ?>
                    <div class="ime-w-90" >
                        <p class="ime-mb-0 ime-text-limit" ><i class="fa fa-map-marker"></i><?php echo esc_html( ucfirst( $event_address ) ); ?></p>
                    </div>

                <?php }	?>
            </div>
            <div style="clear: both"></div>
        </div>
    </div>
</div>