<?php
/**
 * One reusable case study narrative section (Challenge, Strategy, Creative Direction).
 *
 * Accepts `heading` (string) and `body` (plain text or safe HTML) through args.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_cs_heading = isset( $args['heading'] ) ? trim( (string) $args['heading'] ) : '';
$fahar_cs_body    = isset( $args['body'] ) ? trim( (string) $args['body'] ) : '';

if ( '' === $fahar_cs_heading || '' === $fahar_cs_body ) {
	return;
}
?>
<section class="fahar-case-study-section">
	<h2 class="fahar-case-study-section__heading"><?php echo esc_html( $fahar_cs_heading ); ?></h2>
	<div class="fahar-case-study-section__body">
		<?php echo wp_kses_post( wpautop( esc_html( $fahar_cs_body ) ) ); ?>
	</div>
</section>
<?php
unset( $fahar_cs_heading, $fahar_cs_body );
