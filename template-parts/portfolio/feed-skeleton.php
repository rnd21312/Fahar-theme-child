<?php
/**
 * Placeholder cards shown while the next feed page loads.
 *
 * Mirrors the grid's columns so the loading state has the feed's shape; the
 * uneven heights echo the masonry. Hidden until the loader marks the feed
 * `is-loading`.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="fahar-feed-skeleton" aria-hidden="true">
	<?php foreach ( array( 'tall', 'square', 'wide', 'square', 'tall', 'wide' ) as $fahar_skeleton_shape ) : ?>
		<span class="fahar-skeleton-card fahar-skeleton-card--<?php echo esc_attr( $fahar_skeleton_shape ); ?>">
			<span class="fahar-skeleton fahar-skeleton-card__media"></span>
			<span class="fahar-skeleton fahar-skeleton-card__line"></span>
			<span class="fahar-skeleton fahar-skeleton-card__line fahar-skeleton-card__line--short"></span>
		</span>
	<?php endforeach; ?>
</div>
<?php
unset( $fahar_skeleton_shape );
