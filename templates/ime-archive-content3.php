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
global $ime_events;

$start_date_str      = get_post_meta( get_the_ID(), 'start_ts', true );
$event_address       = get_post_meta( get_the_ID(), 'venue_name', true );
$venue_address       = get_post_meta( get_the_ID(), 'venue_address', true );
if ( $event_address != '' && $venue_address != '' ) {
	$event_address .= ' - ' . $venue_address;
} elseif ( $venue_address != '' ) {
	$event_address = $venue_address;
}

$ime_options      = get_option( IME_OPTIONS );
$raw_accent_color = isset( $ime_options['accent_color'] ) ? sanitize_hex_color( $ime_options['accent_color'] ) : '';
$accent_color     = $raw_accent_color ? $raw_accent_color : '#039ED7';
$time_format      = isset( $ime_options['time_format'] ) ? $ime_options['time_format'] : '12hours';
// Define the time format string based on the selected option
if ($time_format === '12hours') {
	$time_format_string = 'h:i A';
} elseif ($time_format === '24hours') {
	$time_format_string = 'H:i';
} else {
	$time_format_string = get_option('time_format');
}

// Format the start and end dates
$start_date        = gmdate('l, j F, ' . $time_format_string, $start_date_str);
$event_url         = get_permalink();
$target            = '';
if ( 'yes' === $direct_link ){
	$event_url = get_post_meta( get_the_ID(), 'ime_event_link', true );
	$target = 'target="_blank" rel="noopener noreferrer"';
}

?>
<div <?php post_class( array( $css_class, 'ime-archive-event' ) ); ?> >
    <div class="ime-card" >
        <div class="ime-card-body" >
            <div class="ime-d-flex ime-border-bottom ime-pb-3 ime-align-items" >
                <div class="ime-badge ime-bg-label ime-d-flex ime-flex-column ime-justify-content-center ime-px-3 ime-rounded-3 ime-me-3 ime-align-items" >
                    <span class="ime-fw-bold ime-mt-5" ><?php echo esc_html( date_i18n( 'M', $start_date_str ) ); ?></span>
                    <span class="ime-fw-bold ime-mt-0 ime-mb-5 " ><?php echo esc_html( date_i18n( 'd', $start_date_str ) ); ?></span>
                </div>
                <div class="ime-w-75 ime-text-limit ime-fw-bold" >
                    <a class="ime-text-deco" style="color:<?php echo esc_attr( $accent_color ); ?>;" href="<?php echo esc_url( $event_url ); ?>" <?php echo $target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> ><span class="ime-card-title ime-mb-1" ><?php the_title(); ?></span></a>
                </div>
            </div>
            <div class="ime-h-60">
                <div class="ime-d-flex ime-mt-3 ime-gap-2 ime-align-items" >
                    <span class="ime-d-flex" >
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24">
                            <path fill="<?php echo esc_attr( $accent_color ); ?>" d="M12 20a8 8 0 0 0 8-8a8 8 0 0 0-8-8a8 8 0 0 0-8 8a8 8 0 0 0 8 8m0-18a10 10 0 0 1 10 10a10 10 0 0 1-10 10C6.47 22 2 17.5 2 12A10 10 0 0 1 12 2m.5 5v5.25l4.5 2.67l-.75 1.23L11 13V7z"/>
                        </svg>
                    </span>
                    <div >
                        <p class="ime-mb-0"><?php echo esc_html( $start_date ); ?></p>
                    </div>
                </div>
                <div class="ime-d-flex ime-gap-2 ime-align-items" >
                    <?php if( !empty( $event_address ) ){ ?>
                        <span class="ime-d-flex" >
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24">
                                <path fill="<?php echo esc_attr( $accent_color ); ?>" d="M12 6.5A2.5 2.5 0 0 1 14.5 9a2.5 2.5 0 0 1-2.5 2.5A2.5 2.5 0 0 1 9.5 9A2.5 2.5 0 0 1 12 6.5M12 2a7 7 0 0 1 7 7c0 5.25-7 13-7 13S5 14.25 5 9a7 7 0 0 1 7-7m0 2a5 5 0 0 0-5 5c0 1 0 3 5 9.71C17 12 17 10 17 9a5 5 0 0 0-5-5"/>
                            </svg>
                        </span>
                        <div class="ime-w-90" >
                            <p class="ime-mb-0 ime-text-limit" ><?php echo esc_html( ucfirst( $event_address ) ); ?></p>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>  
</div>
<style>
.ime-bg-label {
	background-color: <?php echo esc_attr( $accent_color ); ?>;
	color: #fff;
}
.ime-badge {
	background: <?php echo esc_attr( $accent_color ); ?>;
	border-color: <?php echo esc_attr( $accent_color ); ?>;
	color: #fff;
}
</style>