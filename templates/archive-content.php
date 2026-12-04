<?php
/**
 * Template part for displaying posts
 *
 * @link https://codex.wordpress.org/Template_Hierarchy
 *
 * @package WordPress
 * @subpackage Twenty_Seventeen
 * @since 1.0
 * @version 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$event_date = get_post_meta( get_the_ID(), 'event_start_date', true );
if( $event_date != '' ){
	$event_date = strtotime( $event_date );	
}
$event_address = get_post_meta( get_the_ID(), 'venue_name', true );
$venue_address = get_post_meta( get_the_ID(), 'venue_address', true );
if( $event_address != '' && $venue_address != '' ){
	$event_address .= ' - '.$venue_address;
}elseif( $venue_address != '' ){
	$event_address = $venue_address;
}

$image_url =  array();
if ( '' !== get_the_post_thumbnail() ){
	$image_url =  wp_get_attachment_image_src( get_post_thumbnail_id(  get_the_ID() ), 'full' );
}else{
	$image_date = date_i18n('F+d', $event_date );
	$image_url[] =  "https://dummyimage.com/420x210/ccc/969696.png&?text=".$image_date;
}
$event_url = esc_url(get_permalink());
$target = '';
if ('yes' === $direct_link) {
    $event_url = get_post_meta(get_the_ID(), 'ime_event_link', true);
    $target = 'target="_blank" rel="noopener noreferrer"';
}
?>
<a href="<?php echo esc_url( $event_url ); ?>" <?php echo $target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>	
	<div <?php post_class( array( $css_class, 'ime-archive-event' ) ); ?>>
		<div class="ime_event" >
			<div class="ime_img_placeholder" style=" background: url('<?php echo esc_url( $image_url[0] ); ?>') no-repeat left top;"></div>
			<div class="ime_event_details">
				<div class="ime_event_date">
					<span class="ime_month"><?php echo esc_html( date_i18n('M', $event_date) ); ?></span>
					<span class="ime_date"> <?php echo esc_html( date_i18n('d', $event_date) ); ?> </span>
				</div>
				<div class="ime_event_desc">
					<a href="<?php echo esc_url( $event_url ); ?>" <?php echo $target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> rel="bookmark">
					<?php the_title( '<div class="ime_event_title">','</div>' ); ?>
					</a>
					<?php if( $event_address != '' ){ ?>
						<div class="ime_event_address"><i class="fa fa-map-marker"></i> <?php echo esc_html( $event_address ); ?></div>
					<?php }	?>
				</div>
				<div style="clear: both"></div>
			</div>
		</div>
	</div>
</a>