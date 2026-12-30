<?php
/**
 * Blog category, tag, author and date archives.
 *
 * Presented as the same masonry feed as Explore.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

get_template_part(
	'template-parts/blog/feed',
	null,
	array( 'heading' => wp_strip_all_tags( get_the_archive_title() ) )
);

get_footer();
