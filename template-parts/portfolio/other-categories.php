<?php
/**
 * "Other categories" of a category view, as pills.
 *
 * Two variants of the same list: `panel`, the sticky side panel on wide
 * screens, and `bar`, the row that replaces the category carousel on phones,
 * led by a back button to the unfiltered Explore. Only that phone bar carries
 * the back button: on wide screens the category carousel stays above the feed,
 * so every category is already one click away.
 *
 * Accepts `terms` (WP_Term[]), `title`, `base_url` (the category view without
 * an other-category filter), `active_slug`, `back_url` and `variant`.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahar_other_terms   = isset( $args['terms'] ) && is_array( $args['terms'] ) ? $args['terms'] : array();
$fahar_other_title   = isset( $args['title'] ) ? (string) $args['title'] : '';
$fahar_other_base    = isset( $args['base_url'] ) ? (string) $args['base_url'] : '';
$fahar_other_active  = isset( $args['active_slug'] ) ? sanitize_title( (string) $args['active_slug'] ) : '';
$fahar_other_back    = isset( $args['back_url'] ) ? (string) $args['back_url'] : '';
$fahar_other_variant = isset( $args['variant'] ) && 'panel' === $args['variant'] ? 'panel' : 'bar';

if ( 'panel' === $fahar_other_variant && ! $fahar_other_terms ) {
	return;
}

$fahar_other_label = sprintf(
	/* translators: %s: portfolio category name. */
	__( 'زیردسته‌های %s', 'fahar-theme-child' ),
	$fahar_other_title
);
?>
<?php if ( 'panel' === $fahar_other_variant ) : ?>
<aside class="fahar-other-panel fahar-lg" data-fahar-side-panel aria-label="<?php echo esc_attr( $fahar_other_label ); ?>">
	<h2 class="fahar-other-panel__title fahar-screen-reader-text"><?php echo esc_html( $fahar_other_title ); ?></h2>
	<ul class="fahar-other-panel__list">
<?php else : ?>
<nav class="fahar-other-bar" aria-label="<?php echo esc_attr( $fahar_other_label ); ?>">
	<a class="fahar-other-back fahar-lg" href="<?php echo esc_url( $fahar_other_back ); ?>">
		<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="m10 6 6 6-6 6" /></svg>
		<span class="fahar-screen-reader-text"><?php esc_html_e( 'بازگشت به همه نمونه‌کارها', 'fahar-theme-child' ); ?></span>
	</a>
	<ul class="fahar-other-bar__track">
<?php endif; ?>
		<?php if ( $fahar_other_terms ) : ?>
			<li>
				<a
					class="fahar-chip<?php echo '' === $fahar_other_active ? ' is-active' : ''; ?>"
					href="<?php echo esc_url( $fahar_other_base ); ?>"
					<?php if ( '' === $fahar_other_active ) : ?>aria-current="true"<?php endif; ?>
				>
					<span class="fahar-chip__label"><?php esc_html_e( 'همه', 'fahar-theme-child' ); ?></span>
				</a>
			</li>
			<?php foreach ( $fahar_other_terms as $fahar_other_term ) : ?>
				<?php
				if ( ! $fahar_other_term instanceof WP_Term ) {
					continue;
				}

				$fahar_other_current = $fahar_other_active === $fahar_other_term->slug;
				?>
				<li>
					<a
						class="fahar-chip fahar-chip--tag<?php echo $fahar_other_current ? ' is-active' : ''; ?>"
						href="<?php echo esc_url( add_query_arg( 'portfolio_other', $fahar_other_term->slug, $fahar_other_base ) ); ?>"
						<?php if ( $fahar_other_current ) : ?>aria-current="true"<?php endif; ?>
					>
						<span class="fahar-chip__label"><?php echo esc_html( $fahar_other_term->name ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		<?php else : ?>
			<li class="fahar-other-bar__title"><?php echo esc_html( $fahar_other_title ); ?></li>
		<?php endif; ?>
	</ul>
<?php echo 'panel' === $fahar_other_variant ? '</aside>' : '</nav>'; ?>
<?php
unset(
	$fahar_other_terms,
	$fahar_other_title,
	$fahar_other_base,
	$fahar_other_active,
	$fahar_other_back,
	$fahar_other_variant,
	$fahar_other_label,
	$fahar_other_term,
	$fahar_other_current
);
