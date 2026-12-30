<?php
/**
 * Block-built landing pages: service families, the landing template, the
 * theme's dynamic blocks and the block editor for pages.
 *
 * A page is a block landing once it is no longer an Elementor page and its
 * content holds blocks. Such a page renders through templates/page-landing.php
 * and takes its accent colour from its service family («خانواده خدمت»).
 * Elementor pages are not touched by anything here.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The four service families: slug => name.
 *
 * @return array<string, string>
 */
function fahar_theme_get_service_families() {
	return array(
		'graphic' => __( 'گرافیک و برندینگ', 'fahar-theme-child' ),
		'photo'   => __( 'عکاسی', 'fahar-theme-child' ),
		'video'   => __( 'ویدیو و تیزر', 'fahar-theme-child' ),
		'digital' => __( 'طراحی سایت و دیجیتال', 'fahar-theme-child' ),
	);
}

/**
 * Register the service family taxonomy on pages and posts.
 *
 * It only groups and styles content: no archive, no URL of its own.
 *
 * @return void
 */
function fahar_theme_register_service_family() {
	register_taxonomy(
		'service_family',
		array( 'page', 'post' ),
		array(
			'labels'             => array(
				'name'          => __( 'خانواده‌های خدمت', 'fahar-theme-child' ),
				'singular_name' => __( 'خانواده خدمت', 'fahar-theme-child' ),
				'menu_name'     => __( 'خانواده خدمت', 'fahar-theme-child' ),
			),
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_rest'       => true,
			'show_admin_column'  => true,
			'show_in_nav_menus'  => false,
			'show_tagcloud'      => false,
			'hierarchical'       => true,
			'rewrite'            => false,
			'query_var'          => false,
		)
	);
}
add_action( 'init', 'fahar_theme_register_service_family', 5 );

/**
 * Create the four family terms once.
 *
 * @return void
 */
function fahar_theme_seed_service_families() {
	if ( get_option( 'fahar_theme_service_families_seeded' ) ) {
		return;
	}

	foreach ( fahar_theme_get_service_families() as $slug => $name ) {
		if ( ! term_exists( $slug, 'service_family' ) ) {
			wp_insert_term( $name, 'service_family', array( 'slug' => $slug ) );
		}
	}

	update_option( 'fahar_theme_service_families_seeded', 1, false );
}
add_action( 'init', 'fahar_theme_seed_service_families', 20 );

/**
 * Return a post's service family slug, or an empty string.
 *
 * @param int|WP_Post|null $post Post.
 * @return string
 */
function fahar_theme_get_post_family( $post = null ) {
	$post = get_post( $post );

	if ( ! $post instanceof WP_Post ) {
		return '';
	}

	$terms = get_the_terms( $post, 'service_family' );

	if ( ! is_array( $terms ) || ! $terms ) {
		return '';
	}

	$slug = $terms[0]->slug;

	return array_key_exists( $slug, fahar_theme_get_service_families() ) ? $slug : '';
}

/**
 * Whether a post is built with Elementor.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function fahar_theme_is_elementor_post( $post_id ) {
	return 'builder' === get_post_meta( (int) $post_id, '_elementor_edit_mode', true );
}

/**
 * Whether the current request is a block-built landing page.
 *
 * @return bool
 */
function fahar_theme_is_block_landing() {
	if ( ! is_page() ) {
		return false;
	}

	$post = get_queried_object();

	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	return (bool) apply_filters(
		'fahar_theme_is_block_landing',
		! is_front_page() && ! fahar_theme_is_elementor_post( $post->ID ) && has_blocks( $post->post_content ) && 'templates/page-portfolios.php' !== get_page_template_slug( $post ),
		$post
	);
}

/**
 * Render block landings through the theme's landing template.
 *
 * @param string $template Resolved template.
 * @return string
 */
function fahar_theme_landing_template( $template ) {
	if ( fahar_theme_is_block_landing() ) {
		$landing = locate_template( 'templates/page-landing.php' );

		return $landing ? $landing : $template;
	}

	return $template;
}
add_filter( 'template_include', 'fahar_theme_landing_template', 100 );

/**
 * Tag landing pages and posts with their family, so the family's colours apply.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function fahar_theme_family_body_class( $classes ) {
	if ( is_singular( array( 'page', 'post' ) ) ) {
		$family = fahar_theme_get_post_family( get_queried_object_id() );

		if ( $family ) {
			$classes[] = 'fahar-family-' . $family;
		}
	}

	if ( fahar_theme_is_block_landing() ) {
		$classes[] = 'fahar-is-landing';
	}

	return $classes;
}
add_filter( 'body_class', 'fahar_theme_family_body_class' );

/**
 * Landing assets: the core block styles (the site does not load them
 * everywhere) and the landing stylesheet.
 *
 * @return void
 */
function fahar_theme_enqueue_landing_assets() {
	if ( ! fahar_theme_is_block_landing() ) {
		return;
	}

	wp_enqueue_style( 'wp-block-library' );
	fahar_theme_enqueue_style_asset( 'landing' );
	fahar_theme_enqueue_script_asset( 'landing' );
}
add_action( 'wp_enqueue_scripts', 'fahar_theme_enqueue_landing_assets', 22 );

/**
 * Work out what a landing section is from its rendered content.
 *
 * The first rule that matches wins.
 *
 * @param string $html Rendered section HTML.
 * @return string Section kind slug.
 */
function fahar_theme_landing_section_kind( $html ) {
	$text       = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $html ) ) );
	$length     = mb_strlen( $text );
	$has_img    = false !== stripos( $html, '<img' );
	$has_cols   = false !== strpos( $html, 'wp-block-columns' );
	$has_h2     = false !== stripos( $html, '<h2' );
	$features   = substr_count( $html, 'fahar-feature' );
	$has_grid   = false !== strpos( $html, 'fahar-grid' ) || false !== strpos( $html, 'fahar-folders' );

	if ( false !== stripos( $html, '<h1' ) ) {
		// A headline beside a picture is the hero; a headline over cards or long text is an intro.
		return $has_cols && $has_img && ! $has_grid && $length < 1800 ? 'hero' : 'intro';
	}

	if ( false !== strpos( $html, 'fahar-lead' ) ) {
		return 'form';
	}

	if ( substr_count( $html, '<details' ) >= 2 ) {
		return 'faq';
	}

	if ( false !== strpos( $html, 'fahar-portfolio-block' ) ) {
		return 'showcase';
	}
	// Media and home-style folders must never become boxed tiles because they have posters.
	if ( strpos($html,'fahar-folders')!==false || strpos($html,'data-fahar-video-carousel')!==false ) {
		return 'media';
	}

	if ( false !== strpos( $html, 'drawer' ) ) {
		return 'rows';
	}

	if ( $has_grid && 0 === substr_count( $html, 'fahar-icon' ) && substr_count( $html, '<img' ) >= 3 && $length < 500 ) {
		return 'bento';
	}

	if ( $has_grid || $features >= 3 ) {
		if ( preg_match( '#<h[23][^>]*>(.*?)</h[23]>#su', $html, $heading ) && preg_match( '/مراحل|مرحله|فرآیند|فرایند|گام/u', wp_strip_all_tags( $heading[1] ) ) ) {
			return 'steps';
		}

		return 'cards';
	}

	if ( $length > 3000 || substr_count( $html, '<li' ) >= 12 ) {
		return 'article';
	}

	if ( $has_cols && $has_img && $length < 450 && ! $has_h2 ) {
		return 'tile';
	}

	if ( $has_cols && $has_img ) {
		return 'split';
	}

	if ( false !== strpos( $html, 'wp-block-gallery' ) || false !== stripos( $html, '<video' ) || false !== strpos( $html, 'wp-block-embed' ) ) {
		return 'media';
	}

	if ( false !== strpos( $html, 'wp-block-button' ) && $length < 900 ) {
		return 'cta';
	}

	if ( $length < 420 && ! $has_h2 && ! $has_img ) {
		return 'note';
	}

	return 'prose';
}

/**
 * Give each landing section its kind class, and mark the lead card of card sections.
 *
 * A hand-set fahar-section--{kind} class on the group is respected.
 *
 * @param string               $content Rendered block.
 * @param array<string, mixed> $block   Parsed block.
 * @return string
 */
function fahar_theme_landing_section_class( $content, $block ) {
	if ( 'core/group' !== $block['blockName'] || empty( $block['attrs']['className'] ) ) {
		return $content;
	}

	$classes = ' ' . $block['attrs']['className'] . ' ';

	if ( false === strpos( $classes, ' fahar-section ' ) || ! fahar_theme_is_block_landing() ) {
		return $content;
	}

	if ( preg_match( '/\bfahar-section--([a-z]+)\b/', $classes, $manual ) ) {
		$kind = $manual[1];
	} else {
		$kind = fahar_theme_landing_section_kind( $content );
	}

	$processor = new WP_HTML_Tag_Processor( $content );

	if ( ! $processor->next_tag() ) {
		return $content;
	}

	$processor->add_class( 'fahar-section--' . $kind );
	$content = $processor->get_updated_html();

	if ( 'cards' === $kind ) {
		$processor = new WP_HTML_Tag_Processor( $content );
		$processor->next_tag();

		while ( $processor->next_tag() ) {
			if ( $processor->has_class( 'is-style-fahar-card' ) || $processor->has_class( 'fahar-feature' ) ) {
				$processor->add_class( 'is-featured' );
				break;
			}
		}

		$content = $processor->get_updated_html();
	}

	if ( 'hero' === $kind ) {
		$content = fahar_theme_landing_split_hero( $content );
	}

	if ( 'cta' === $kind ) {
		$content = fahar_theme_landing_cta_media( $content );
	}

	if ( 'showcase' === $kind ) {
		$content = fahar_theme_landing_showcase_head( $content );
	}

	if ( 'intro' === $kind ) {
		$content = fahar_theme_landing_intro_media( $content );
	}

	return $content;
}
add_filter( 'render_block', 'fahar_theme_landing_section_class', 10, 2 );

/**
 * Parse one rendered section into a DOM document.
 *
 * @param string $html Section HTML (one root element).
 * @return DOMDocument|null
 */
function fahar_theme_landing_load_dom( $html ) {
	if ( ! class_exists( 'DOMDocument' ) ) {
		return null;
	}

	$doc  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$ok   = $doc->loadHTML( '<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );

	libxml_clear_errors();
	libxml_use_internal_errors( $prev );

	return $ok && $doc->documentElement ? $doc : null;
}

/**
 * The hero keeps its headline, lead, buttons and picture. Any paragraph that
 * follows the columns becomes a section of its own right after the hero.
 *
 * @param string $html Hero section HTML.
 * @return string
 */
function fahar_theme_landing_split_hero( $html ) {
	$doc = fahar_theme_landing_load_dom( $html );

	if ( ! $doc ) {
		return $html;
	}

	$root  = $doc->documentElement;
	$notes = array();
	// Keep a readable first screen; the complete authored lead follows immediately below.
	if (function_exists('fahar_theme_components_enabled') && fahar_theme_components_enabled()) {
		$lead=$doc->getElementsByTagName('p')->item(0);
		if($lead && mb_strlen(trim($lead->textContent))>300){
			$text=trim(preg_replace('/\s+/u',' ',$lead->textContent));
			$sentences=preg_split('/(?<=[.!؟])\s+/u',$text);
			$summary=$sentences[0];
			if(mb_strlen($summary)>260){$summary=mb_substr($summary,0,260);$space=mb_strrpos($summary,' ');if($space!==false){$summary=mb_substr($summary,0,$space);}$summary.='…';}
			$replacement=$doc->createElement('p');$replacement->setAttribute('class','fl-hero-lead');$replacement->appendChild($doc->createTextNode($summary));
			$notes[]=$doc->saveHTML($lead);$lead->parentNode->replaceChild($replacement,$lead);
		}
	}

	foreach ( iterator_to_array( $root->childNodes ) as $node ) {
		if ( $node instanceof DOMElement && 'p' === $node->tagName ) {
			$notes[] = $doc->saveHTML( $node );
			$root->removeChild( $node );
		}
	}

	/* The hero picture is the page's main image: load it at once, first. */
	$xp = new DOMXPath( $doc );

	foreach ( $xp->query( './/img', $root ) as $hero_img ) {
		$hero_img->setAttribute( 'loading', 'eager' );
		$hero_img->setAttribute( 'fetchpriority', 'high' );
		break;
	}

	if ( ! $notes ) {
		return $doc->saveHTML( $root );
	}

	return $doc->saveHTML( $root ) . '<div class="wp-block-group fahar-section fahar-section--prose fahar-section--hero-note is-layout-flow wp-block-group-is-layout-flow">' . implode( '', $notes ) . '</div>';
}

/**
 * An intro has no picture of its own. It takes the page's featured image, or
 * else the first large photograph in the page, as a faded background.
 *
 * @param string $html Intro section HTML.
 * @return string
 */
function fahar_theme_landing_intro_media( $html ) {
	$post = get_queried_object();
	$id   = $post instanceof WP_Post ? (int) get_post_thumbnail_id( $post ) : 0;

	if ( ! $id && $post instanceof WP_Post && preg_match_all( '/wp-image-(\d+)/', $post->post_content, $found ) ) {
		foreach ( array_unique( $found[1] ) as $candidate ) {
			$meta = wp_get_attachment_metadata( (int) $candidate );

			if ( 'image/svg+xml' !== get_post_mime_type( (int) $candidate ) && ! empty( $meta['width'] ) && (int) $meta['width'] >= 800 ) {
				$id = (int) $candidate;
				break;
			}
		}
	}

	$src = $id ? wp_get_attachment_image_url( $id, 'large' ) : '';
	$doc = $src ? fahar_theme_landing_load_dom( $html ) : null;

	if ( ! $doc ) {
		return $html;
	}

	$root = $doc->documentElement;
	$img  = $doc->createElement( 'img' );

	$img->setAttribute( 'class', 'fl-intro-bg' );
	$img->setAttribute( 'src', esc_url( $src ) );
	$img->setAttribute( 'alt', '' );
	$img->setAttribute( 'loading', 'eager' );
	$img->setAttribute( 'fetchpriority', 'high' );
	$img->setAttribute( 'decoding', 'async' );
	$root->insertBefore( $img, $root->firstChild );

	return $doc->saveHTML( $root );
}

/**
 * Showcase sections get the home page's head: the title on one side, the
 * rail arrows and a plain link on the other, a rule underneath.
 *
 * @param string $html Showcase section HTML.
 * @return string
 */
function fahar_theme_landing_showcase_head( $html ) {
	$doc = fahar_theme_landing_load_dom( $html );

	if ( ! $doc ) {
		return $html;
	}

	$root  = $doc->documentElement;
	$xp    = new DOMXPath( $doc );
	$h2    = $xp->query( './h2', $root )->item( 0 );
	$block = $xp->query( './/*[contains(concat(" ", normalize-space(@class), " "), " fahar-portfolio-block ")]', $root )->item( 0 );

	if ( ! $h2 || ! $block ) {
		return $html;
	}

	$tools   = $xp->query( './/*[contains(concat(" ", normalize-space(@class), " "), " fahar-portfolio-block__tools ")]', $block )->item( 0 );
	$buttons = $xp->query( './*[contains(concat(" ", normalize-space(@class), " "), " wp-block-buttons ")]', $root )->item( 0 );
	$head    = $doc->createElement( 'div' );
	$title   = $doc->createElement( 'div' );
	$actions = $doc->createElement( 'div' );

	$head->setAttribute( 'class', 'fl-head' );
	$title->setAttribute( 'class', 'fl-head-t' );
	$actions->setAttribute( 'class', 'fl-head-a' );
	$title->appendChild( $h2 );

	if ( $tools ) {
		$actions->appendChild( $tools );
	}

	if ( $buttons ) {
		$link = $xp->query( './/a', $buttons )->item( 0 );

		if ( $link ) {
			if ( ! trim($link->getAttribute('href')) ) {
				$more = $xp->query('.//*[contains(concat(" ",normalize-space(@class)," ")," fahar-portfolio-block__more ")]/a',$block)->item(0);
				if($more){$link->setAttribute('href',$more->getAttribute('href'));}
			}
			$link->setAttribute( 'class', 'fl-link' );
			$actions->appendChild( $link );
		}

		if ( $buttons->parentNode ) {
			$buttons->parentNode->removeChild( $buttons );
		}
	}

	$head->appendChild( $title );
	$head->appendChild( $actions );
	$root->insertBefore( $head, $root->firstChild );

	return $doc->saveHTML( $root );
}

/**
 * Call-to-action sections get a photograph behind the text. The decorative
 * call icon is dropped.
 *
 * @param string $html CTA section HTML.
 * @return string
 */
function fahar_theme_landing_cta_media( $html ) {
	$doc = fahar_theme_landing_load_dom( $html );

	if ( ! $doc ) {
		return $html;
	}

	$root = $doc->documentElement;
	$xp   = new DOMXPath( $doc );

	foreach ( $xp->query( './/*[contains(concat(" ", normalize-space(@class), " "), " fahar-hide-tablet ")][.//img[contains(@src, "call.svg")]]', $root ) as $icon ) {
		$icon->parentNode->removeChild( $icon );
	}

	$upload = wp_get_upload_dir();
	$src    = apply_filters( 'fahar_theme_landing_cta_image', $upload['baseurl'] . '/2026/10/gourmet-house-packaging-design-1.webp' );

	$img = $doc->createElement( 'img' );
	$img->setAttribute( 'class', 'fl-cta-bg' );
	$img->setAttribute( 'src', esc_url( $src ) );
	$img->setAttribute( 'alt', '' );
	$img->setAttribute( 'width', '1200' );
	$img->setAttribute( 'height', '1200' );
	$img->setAttribute( 'loading', 'lazy' );
	$img->setAttribute( 'decoding', 'async' );
	$root->insertBefore( $img, $root->firstChild );

	return $doc->saveHTML( $root );
}

/**
 * Use the block editor for pages that are not Elementor pages.
 *
 * The Classic Editor plugin keeps posts, and Elementor pages keep the screen
 * they are edited from today.
 *
 * @param bool    $use  Whether to use the block editor.
 * @param WP_Post $post Post.
 * @return bool
 */
function fahar_theme_block_editor_for_pages( $use, $post ) {
	if ( $post instanceof WP_Post && 'page' === $post->post_type && ! fahar_theme_is_elementor_post( $post->ID ) ) {
		return true;
	}

	return $use;
}
add_filter( 'use_block_editor_for_post', 'fahar_theme_block_editor_for_pages', 200, 2 );

/**
 * Let pages reach the block editor at all (the Classic Editor plugin turns it off per type).
 *
 * @param bool   $use       Whether the type may use the block editor.
 * @param string $post_type Post type.
 * @return bool
 */
function fahar_theme_block_editor_for_page_type( $use, $post_type ) {
	return 'page' === $post_type ? true : $use;
}
add_filter( 'use_block_editor_for_post_type', 'fahar_theme_block_editor_for_page_type', 200, 2 );

/**
 * Show the landing look inside the block editor.
 *
 * @return void
 */
function fahar_theme_landing_editor_styles() {
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/css/base.css', 'assets/css/landing.css' ) );
}
add_action( 'after_setup_theme', 'fahar_theme_landing_editor_styles', 30 );

/**
 * Register the theme's block styles for core blocks.
 *
 * @return void
 */
function fahar_theme_register_block_styles() {
	register_block_style( 'core/group', array( 'name' => 'fahar-card', 'label' => __( 'کارت', 'fahar-theme-child' ) ) );
	register_block_style( 'core/group', array( 'name' => 'fahar-panel', 'label' => __( 'پنل برجسته', 'fahar-theme-child' ) ) );
	register_block_style( 'core/gallery', array( 'name' => 'fahar-slider', 'label' => __( 'اسلایدر', 'fahar-theme-child' ) ) );
	register_block_style( 'core/list', array( 'name' => 'fahar-check', 'label' => __( 'فهرست تیک‌دار', 'fahar-theme-child' ) ) );
}
add_action( 'init', 'fahar_theme_register_block_styles' );

/**
 * Register the theme's dynamic blocks and their editor script.
 *
 * @return void
 */
function fahar_theme_register_dynamic_blocks() {
	wp_register_script(
		'fahar-theme-blocks-editor',
		fahar_theme_asset_uri( 'assets/js/blocks-editor.js' ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
		fahar_theme_asset_version( 'assets/js/blocks-editor.js' ),
		true
	);

	register_block_type(
		'fahar/portfolio',
		array(
			'api_version'     => 3,
			'editor_script'   => 'fahar-theme-blocks-editor',
			'render_callback' => 'fahar_theme_render_portfolio_block',
			'attributes'      => array(
				'termIds' => array(
					'type'    => 'array',
					'default' => array(),
					'items'   => array( 'type' => 'integer' ),
				),
				'count'   => array(
					'type'    => 'integer',
					'default' => 12,
				),
				'layout'  => array(
					'type'    => 'string',
					'default' => 'carousel',
				),
				'title'   => array(
					'type'    => 'string',
					'default' => '',
				),
			),
		)
	);

	register_block_type(
		'fahar/lead-form',
		array(
			'api_version'     => 3,
			'editor_script'   => 'fahar-theme-blocks-editor',
			'render_callback' => 'fahar_theme_render_lead_form_block',
			'attributes'      => array(
				'title' => array(
					'type'    => 'string',
					'default' => '',
				),
				'text'  => array(
					'type'    => 'string',
					'default' => '',
				),
			),
		)
	);
}
add_action( 'init', 'fahar_theme_register_dynamic_blocks' );

/**
 * Render the consultation form block.
 *
 * @param array<string, mixed> $attributes Block attributes.
 * @return string
 */
function fahar_theme_render_lead_form_block( $attributes ) {
	if ( ! function_exists( 'fahar_theme_lead_form_shortcode' ) ) {
		return '';
	}

	return fahar_theme_lead_form_shortcode(
		array(
			'title' => isset( $attributes['title'] ) ? (string) $attributes['title'] : '',
			'text'  => isset( $attributes['text'] ) ? (string) $attributes['text'] : '',
		)
	);
}

/**
 * Render the portfolio block: the newest projects of the chosen portfolio terms.
 *
 * A horizontal rail (scroll-snap, no script) or a grid, then a link to the
 * term's Explore view. Titles are plain text, not headings, so the page
 * outline stays the page's own.
 *
 * @param array<string, mixed> $attributes Block attributes.
 * @return string
 */
function fahar_theme_render_portfolio_block( $attributes ) {
	$post_type = fahar_theme_get_portfolio_post_type();
	$term_ids  = isset( $attributes['termIds'] ) ? array_filter( array_map( 'absint', (array) $attributes['termIds'] ) ) : array();
	$count     = isset( $attributes['count'] ) ? min( 24, max( 2, absint( $attributes['count'] ) ) ) : 12;
	$layout    = isset( $attributes['layout'] ) && 'grid' === $attributes['layout'] ? 'grid' : 'carousel';
	$title     = isset( $attributes['title'] ) ? trim( (string) $attributes['title'] ) : '';

	if ( ! $post_type || ! post_type_exists( $post_type ) ) {
		return '';
	}

	$tax_query = array();
	$first     = null;

	foreach ( $term_ids as $term_id ) {
		$term = get_term( $term_id );

		if ( ! $term instanceof WP_Term || ! is_object_in_taxonomy( $post_type, $term->taxonomy ) ) {
			continue;
		}

		$first = $first ? $first : $term;

		if ( ! isset( $tax_query[ $term->taxonomy ] ) ) {
			$tax_query[ $term->taxonomy ] = array(
				'taxonomy' => $term->taxonomy,
				'field'    => 'term_id',
				'terms'    => array(),
			);
		}

		$tax_query[ $term->taxonomy ]['terms'][] = $term->term_id;
	}

	$args = array(
		'post_type'              => $post_type,
		'post_status'            => 'publish',
		'posts_per_page'         => $count,
		'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		'update_post_term_cache' => false,
	);

	if ( $tax_query ) {
		$args['tax_query'] = array_values( $tax_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded by posts_per_page.

		if ( count( $args['tax_query'] ) > 1 ) {
			$args['tax_query']['relation'] = 'OR';
		}
	}

	$query = fahar_theme_query_portfolios( $args );

	if ( ! $query->have_posts() ) {
		return '';
	}

	$more_url = $first ? get_term_link( $first ) : fahar_theme_get_portfolio_url();
	$more_url = is_wp_error( $more_url ) ? fahar_theme_get_portfolio_url() : $more_url;

	ob_start();
	?>
	<div class="fahar-portfolio-block is-<?php echo esc_attr( $layout ); ?>">
		<?php if ( '' !== $title ) : ?>
			<p class="fahar-portfolio-block__title"><?php echo esc_html( $title ); ?></p>
		<?php endif; ?>
		<?php if ( 'carousel' === $layout ) : ?>
			<div class="fahar-portfolio-block__tools">
				<button type="button" class="fl-ar" data-dir="prev" aria-label="<?php echo esc_attr__( 'نمونه‌کار قبلی', 'fahar-theme-child' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
				<button type="button" class="fl-ar" data-dir="next" aria-label="<?php echo esc_attr__( 'نمونه‌کار بعدی', 'fahar-theme-child' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button>
			</div>
		<?php endif; ?>
		<ul class="fahar-portfolio-block__list">
			<?php foreach ( $query->posts as $fahar_item_index => $fahar_item ) : ?>
				<?php if ( 8 === $fahar_item_index && function_exists('fahar_theme_components_enabled') && fahar_theme_components_enabled() ) : ?><template data-fahar-work-items><?php endif; ?>
				<?php
				$fahar_item_title = trim( get_the_title( $fahar_item ) );
				$fahar_item_cover = fahar_theme_get_portfolio_cover_id( $fahar_item );
				?>
				<li class="fahar-portfolio-block__item">
					<a class="fahar-portfolio-block__link" href="<?php echo esc_url( get_permalink( $fahar_item ) ); ?>">
						<span class="fahar-portfolio-block__media">
							<?php
							if ( $fahar_item_cover ) {
								echo wp_get_attachment_image(
									$fahar_item_cover,
									'medium_large',
									false,
									array(
										'alt'      => $fahar_item_title,
										'loading'  => 'lazy',
										'decoding' => 'async',
										'sizes'    => '(min-width: 64rem) 16rem, 45vw',
									)
								);
							}
							?>
						</span>
						<span class="fahar-portfolio-block__name"><?php echo esc_html( $fahar_item_title ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
			<?php if ( count($query->posts)>8 && function_exists('fahar_theme_components_enabled') && fahar_theme_components_enabled() ) : ?></template><?php endif; ?>
		</ul>
		<?php if ( count($query->posts)>8 && function_exists('fahar_theme_components_enabled') && fahar_theme_components_enabled() ) : ?><button type="button" class="fahar-work-more"><?php esc_html_e('نمایش نمونه‌کارهای بیشتر','fahar-theme-child'); ?></button><?php endif; ?>
		<p class="fahar-portfolio-block__more"><a href="<?php echo esc_url( $more_url ); ?>"><?php echo esc_html( $first ? sprintf( /* translators: %s: portfolio category name. */ __( 'همه نمونه‌کارهای %s', 'fahar-theme-child' ), $first->name ) : __( 'همه نمونه‌کارها', 'fahar-theme-child' ) ); ?></a></p>
	</div>
	<?php

	return (string) ob_get_clean();
}

/**
 * Collect the question-and-answer pairs of a landing's FAQ (details blocks).
 *
 * @param array<int, array<string, mixed>>  $blocks Parsed blocks.
 * @param array<int, array<string, string>> $faq    Collected pairs.
 * @return array<int, array<string, string>>
 */
function fahar_theme_collect_faq( $blocks, $faq = array() ) {
	foreach ( $blocks as $block ) {
		if ( 'core/details' === $block['blockName'] ) {
			$html = render_block( $block );

			if ( preg_match( '#<summary[^>]*>(.*?)</summary>(.*)</details>#su', $html, $match ) ) {
				$question = trim( wp_strip_all_tags( $match[1] ) );
				$answer   = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $match[2] ) ) );

				if ( '' !== $question && '' !== $answer ) {
					$faq[] = array(
						'q' => $question,
						'a' => $answer,
					);
				}
			}
		} elseif ( ! empty( $block['innerBlocks'] ) ) {
			$faq = fahar_theme_collect_faq( $block['innerBlocks'], $faq );
		}
	}

	return $faq;
}

/**
 * Print FAQPage structured data for a landing with two or more questions.
 *
 * @return void
 */
function fahar_theme_print_landing_faq_schema() {
	if ( ! fahar_theme_is_block_landing() ) {
		return;
	}

	$post = get_queried_object();
	$faq  = fahar_theme_collect_faq( parse_blocks( $post->post_content ) );

	if ( count( $faq ) < 2 ) {
		return;
	}

	$entities = array();

	foreach ( $faq as $pair ) {
		$entities[] = array(
			'@type'          => 'Question',
			'name'           => $pair['q'],
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => $pair['a'],
			),
		);
	}

	echo '<script type="application/ld+json">' . wp_json_encode(
		array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $entities,
		),
		JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
	) . '</script>' . "\n";
}
add_action( 'wp_head', 'fahar_theme_print_landing_faq_schema', 30 );
