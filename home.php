<?php
/**
 * Blog posts index.
 *
 * The blog archive is presented as the same masonry feed as Explore.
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
	array( 'heading' => single_post_title( '', false ) )
);

get_footer();
