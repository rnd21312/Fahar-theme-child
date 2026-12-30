<?php
/**
 * Article content: Elementor's words and widgets, the theme's own markup.
 *
 * An article is laid out and styled by the theme (single.php, blog-single.css);
 * Elementor only supplies what was written. Its rendered output is wrapped in
 * containers, columns and widget shells that carry fixed widths, colours and
 * spacing made for the dark site and are not responsive in a reading column,
 * so before it is printed it is reduced to plain semantic HTML: headings,
 * paragraphs, lists, figures, tables, embeds and buttons. Widgets that only
 * decorate or load more content on their own (icons, posts grids, spacers,
 * contents boxes) are dropped, and empty leftovers are removed.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return an XPath expression for elements carrying a class.
 *
 * @param string $class_name Class name.
 * @return string
 */
function fahar_theme_article_xpath_class( $class_name ) {
	return "//*[contains(concat(' ', normalize-space(@class), ' '), ' " . $class_name . " ')]";
}

/**
 * Replace a node by its children.
 *
 * @param DOMNode $node Node to dissolve.
 * @return void
 */
function fahar_theme_article_unwrap( DOMNode $node ) {
	$parent = $node->parentNode;

	if ( ! $parent ) {
		return;
	}

	while ( $node->firstChild ) {
		$parent->insertBefore( $node->firstChild, $node );
	}

	$parent->removeChild( $node );
}

/**
 * Create an element holding plain text.
 *
 * @param DOMDocument $doc        Document.
 * @param string      $tag        Tag name.
 * @param string      $text       Text (escaped by the DOM).
 * @param string      $class_name Optional class.
 * @return DOMElement
 */
function fahar_theme_article_element( DOMDocument $doc, $tag, $text = '', $class_name = '' ) {
	$element = $doc->createElement( $tag );

	if ( '' !== $text ) {
		$element->appendChild( $doc->createTextNode( $text ) );
	}

	if ( '' !== $class_name ) {
		$element->setAttribute( 'class', $class_name );
	}

	return $element;
}

/**
 * Return a node's text with runs of whitespace (and no-break spaces) collapsed.
 *
 * @param DOMNode $node Node.
 * @return string
 */
function fahar_theme_article_text( DOMNode $node ) {
	return trim( (string) preg_replace( '/[\s\x{00A0}\x{200C}\x{200F}]+/u', ' ', $node->textContent ) );
}

/**
 * Whether a node has one of the given classes.
 *
 * @param DOMElement $node    Element.
 * @param string[]   $classes Class names.
 * @return bool
 */
function fahar_theme_article_has_class( DOMElement $node, array $classes ) {
	return (bool) array_intersect( preg_split( '/\s+/', trim( $node->getAttribute( 'class' ) ) ), $classes );
}

/**
 * Return the first descendant carrying a class.
 *
 * @param DOMXPath $xpath      XPath.
 * @param DOMNode  $context    Search root.
 * @param string   $class_name Class name.
 * @return DOMElement|null
 */
function fahar_theme_article_find( DOMXPath $xpath, DOMNode $context, $class_name ) {
	$found = $xpath->query( '.' . fahar_theme_article_xpath_class( $class_name ), $context );

	return $found && $found->length ? $found->item( 0 ) : null;
}

/**
 * Turn the pasted "suggested article" boxes into the theme's own.
 *
 * @param DOMDocument $doc   Document.
 * @param DOMXPath    $xpath XPath.
 * @return void
 */
function fahar_theme_article_convert_inline_related( DOMDocument $doc, DOMXPath $xpath ) {
	foreach ( iterator_to_array( $xpath->query( fahar_theme_article_xpath_class( 'inline-related-posts-box' ) ) ) as $box ) {
		$link = $box->getElementsByTagName( 'a' )->item( 0 );

		if ( ! $link ) {
			continue;
		}

		$image = fahar_theme_article_find( $xpath, $box, 'inline-related-posts-img' );
		$tag   = fahar_theme_article_find( $xpath, $box, 'inline-related-posts-sub' );
		$title = fahar_theme_article_find( $xpath, $box, 'inline-related-posts-title' );
		$aside = $doc->createElement( 'aside' );
		$a     = $doc->createElement( 'a' );
		$src   = '';

		if ( $image && preg_match( '/url\(\s*[\'"]?([^\'")]+)/', $image->getAttribute( 'style' ), $matches ) ) {
			$src = $matches[1];
		}

		$aside->setAttribute( 'class', 'fahar-inline-related' );
		$a->setAttribute( 'href', $link->getAttribute( 'href' ) );

		if ( '' !== $src ) {
			$img = $doc->createElement( 'img' );
			$img->setAttribute( 'src', $src );
			$img->setAttribute( 'alt', '' );
			$a->appendChild( $img );
		}

		$text = $doc->createElement( 'span' );
		$text->setAttribute( 'class', 'fahar-inline-related__text' );

		if ( $tag ) {
			$text->appendChild( fahar_theme_article_element( $doc, 'span', fahar_theme_article_text( $tag ), 'fahar-inline-related__tag' ) );
		}

		if ( $title ) {
			$text->appendChild( fahar_theme_article_element( $doc, 'strong', fahar_theme_article_text( $title ), 'fahar-inline-related__title' ) );
		}

		$a->appendChild( $text );
		$aside->appendChild( $a );
		$box->parentNode->replaceChild( $aside, $box );
	}
}

/**
 * Replace Elementor widgets with plain markup, innermost first.
 *
 * @param DOMDocument $doc   Document.
 * @param DOMXPath    $xpath XPath.
 * @return void
 */
function fahar_theme_article_convert_widgets( DOMDocument $doc, DOMXPath $xpath ) {
	$widgets = array_reverse( iterator_to_array( $xpath->query( '//*[@data-widget_type]' ) ) );

	foreach ( $widgets as $widget ) {
		if ( ! $widget->parentNode ) {
			continue;
		}

		$type = strtok( $widget->getAttribute( 'data-widget_type' ), '.' );

		if ( 'heading' === $type ) {
			$title = fahar_theme_article_find( $xpath, $widget, 'elementor-heading-title' );
			$tag   = $title ? strtolower( $title->nodeName ) : 'h2';
			$tag   = in_array( $tag, array( 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ? $tag : 'h2';
			$new   = $doc->createElement( $tag );

			while ( $title && $title->firstChild ) {
				$new->appendChild( $title->firstChild );
			}

			$widget->parentNode->replaceChild( $new, $widget );
		} elseif ( 'button' === $type ) {
			$wrap = $doc->createElement( 'p' );
			$wrap->setAttribute( 'class', 'fahar-actions' );

			foreach ( $widget->getElementsByTagName( 'a' ) as $link ) {
				$label  = fahar_theme_article_find( $xpath, $link, 'elementor-button-text' );
				$href   = $link->getAttribute( 'href' );
				$button = fahar_theme_article_element( $doc, 'a', fahar_theme_article_text( $label ? $label : $link ), 0 === strpos( $href, 'tel:' ) ? 'fahar-button fahar-button--call' : 'fahar-button' );

				$button->setAttribute( 'href', $href );
				$wrap->appendChild( $button );
			}

			$widget->parentNode->replaceChild( $wrap, $widget );
		} elseif ( 'icon-list' === $type ) {
			$list = $doc->createElement( 'ul' );
			$list->setAttribute( 'class', 'fahar-checklist' );

			foreach ( $widget->getElementsByTagName( 'li' ) as $item ) {
				$li   = $doc->createElement( 'li' );
				$link = $item->getElementsByTagName( 'a' )->item( 0 );
				$text = fahar_theme_article_find( $xpath, $item, 'elementor-icon-list-text' );
				$text = fahar_theme_article_text( $text ? $text : $item );

				if ( '' === $text ) {
					continue;
				}

				if ( $link && '' !== $link->getAttribute( 'href' ) ) {
					$anchor = fahar_theme_article_element( $doc, 'a', $text );
					$anchor->setAttribute( 'href', $link->getAttribute( 'href' ) );
					$li->appendChild( $anchor );
				} else {
					$li->appendChild( $doc->createTextNode( $text ) );
				}

				$list->appendChild( $li );
			}

			$widget->parentNode->replaceChild( $list, $widget );
		} elseif ( 'image' === $type ) {
			$image = $widget->getElementsByTagName( 'img' )->item( 0 );

			if ( ! $image ) {
				$widget->parentNode->removeChild( $widget );
				continue;
			}

			$figure  = $doc->createElement( 'figure' );
			$caption = $widget->getElementsByTagName( 'figcaption' )->item( 0 );
			$link    = $widget->getElementsByTagName( 'a' )->item( 0 );

			if ( $link && '' !== $link->getAttribute( 'href' ) ) {
				$link->setAttribute( 'class', '' );

				while ( $link->firstChild ) {
					$link->removeChild( $link->firstChild );
				}

				$link->appendChild( $image );
				$figure->appendChild( $link );
			} else {
				$figure->appendChild( $image );
			}

			if ( $caption && '' !== fahar_theme_article_text( $caption ) ) {
				$figure->appendChild( fahar_theme_article_element( $doc, 'figcaption', fahar_theme_article_text( $caption ) ) );
			}

			$widget->parentNode->replaceChild( $figure, $widget );
		} elseif ( in_array( $type, array( 'posts', 'icon', 'spacer', 'nav-menu', 'search-form', 'social-icons', 'sidebar', 'menu-anchor' ), true ) ) {
			$widget->parentNode->removeChild( $widget );
		} elseif ( 'divider' === $type ) {
			$widget->parentNode->replaceChild( $doc->createElement( 'hr' ), $widget );
		} else {
			fahar_theme_article_unwrap( $widget );
		}
	}
}

/**
 * Dissolve Elementor's layout shells; short boxes of widgets stay as callouts.
 *
 * @param DOMDocument $doc   Document.
 * @param DOMXPath    $xpath XPath.
 * @return void
 */
function fahar_theme_article_convert_containers( DOMDocument $doc, DOMXPath $xpath ) {
	$shells = array(
		'e-con',
		'e-con-inner',
		'elementor-section',
		'elementor-container',
		'elementor-column',
		'elementor-widget-wrap',
		'elementor-widget-container',
		'elementor-section-wrap',
		'elementor-element',
		'elementor-widget',
		'elementor',
	);

	$query = array();

	foreach ( $shells as $shell ) {
		$query[] = "contains(concat(' ', normalize-space(@class), ' '), ' " . $shell . " ')";
	}

	$nodes = array_reverse( iterator_to_array( $xpath->query( '//*[' . implode( ' or ', $query ) . ']' ) ) );

	foreach ( $nodes as $node ) {
		if ( ! $node->parentNode || 'fahar-root' === $node->getAttribute( 'id' ) ) {
			continue;
		}

		// A short group of widgets (a call to action, a service list) is a callout; running text is not boxed.
		if ( fahar_theme_article_has_class( $node, array( 'e-con' ) ) && ! fahar_theme_article_has_class( $node, array( 'e-con-inner' ) ) && mb_strlen( fahar_theme_article_text( $node ) ) < 700 && mb_strlen( fahar_theme_article_text( $node ) ) > 0 ) {
			$aside = $doc->createElement( 'aside' );
			$aside->setAttribute( 'class', 'fahar-callout' );

			while ( $node->firstChild ) {
				$aside->appendChild( $node->firstChild );
			}

			$node->parentNode->replaceChild( $aside, $node );
			continue;
		}

		fahar_theme_article_unwrap( $node );
	}

	// Callouts inside callouts are one callout.
	foreach ( array_reverse( iterator_to_array( $xpath->query( "//aside[@class='fahar-callout']//aside[@class='fahar-callout']" ) ) ) as $inner ) {
		fahar_theme_article_unwrap( $inner );
	}
}

/**
 * Strip every attribute the theme does not need, and tidy images, links, tables and embeds.
 *
 * @param DOMDocument $doc   Document.
 * @param DOMXPath    $xpath XPath.
 * @return void
 */
function fahar_theme_article_clean_nodes( DOMDocument $doc, DOMXPath $xpath ) {
	$allowed = array(
		'a'      => array( 'href', 'title', 'target', 'rel', 'hreflang' ),
		'img'    => array( 'src', 'srcset', 'sizes', 'alt', 'width', 'height', 'loading', 'decoding' ),
		'iframe' => array( 'src', 'title', 'allowfullscreen', 'allow', 'loading' ),
		'video'  => array( 'src', 'poster', 'controls', 'preload' ),
		'audio'  => array( 'src', 'controls', 'preload' ),
		'source' => array( 'src', 'srcset', 'type', 'media' ),
		'td'     => array( 'colspan', 'rowspan' ),
		'th'     => array( 'colspan', 'rowspan', 'scope' ),
		'ol'     => array( 'start', 'reversed' ),
		'blockquote' => array( 'cite' ),
		'time'   => array( 'datetime' ),
		// The consultation form ([fahar_lead_form]) must keep working inside an article.
		'form'     => array( 'method', 'action' ),
		'input'    => array( 'type', 'name', 'value', 'id', 'required', 'autocomplete', 'inputmode', 'dir', 'placeholder', 'maxlength', 'tabindex' ),
		'textarea' => array( 'name', 'id', 'rows', 'maxlength' ),
		'label'    => array( 'for' ),
		'button'   => array( 'type' ),
	);

	// Spans and fonts only ever carried inline looks.
	foreach ( array_reverse( iterator_to_array( $xpath->query( '//span[not(starts-with(@class, "fahar-"))] | //font | //center' ) ) ) as $node ) {
		fahar_theme_article_unwrap( $node );
	}

	foreach ( iterator_to_array( $xpath->query( '//*[@data-src and not(@src)]' ) ) as $node ) {
		$node->setAttribute( 'src', $node->getAttribute( 'data-src' ) );
	}

	foreach ( iterator_to_array( $xpath->query( '//div[@id="fahar-root"]//*' ) ) as $node ) {
		$tag  = strtolower( $node->nodeName );
		$keep = isset( $allowed[ $tag ] ) ? $allowed[ $tag ] : array();
		$class = preg_grep( '/^fahar-/', preg_split( '/\s+/', trim( $node->getAttribute( 'class' ) ) ) );
		$id    = preg_match( '/^h[1-6]$/', $tag ) ? $node->getAttribute( 'id' ) : '';

		foreach ( iterator_to_array( $node->attributes ) as $attribute ) {
			if ( ! in_array( $attribute->name, $keep, true ) ) {
				$node->removeAttribute( $attribute->name );
			}
		}

		if ( $class ) {
			$node->setAttribute( 'class', implode( ' ', $class ) );
		}

		if ( '' !== $id ) {
			$node->setAttribute( 'id', $id );
		}
	}

	foreach ( iterator_to_array( $xpath->query( '//h1' ) ) as $h1 ) {
		$h2 = $doc->createElement( 'h2' );

		while ( $h1->firstChild ) {
			$h2->appendChild( $h1->firstChild );
		}

		$h1->parentNode->replaceChild( $h2, $h1 );
	}

	foreach ( iterator_to_array( $xpath->query( '//img' ) ) as $img ) {
		$src = $img->getAttribute( 'src' );

		if ( '' === $src || 0 === strpos( $src, 'data:image/svg' ) ) {
			$img->parentNode->removeChild( $img );
			continue;
		}

		$img->setAttribute( 'loading', 'lazy' );
		$img->setAttribute( 'decoding', 'async' );
	}

	foreach ( iterator_to_array( $xpath->query( '//a[@target="_blank"]' ) ) as $link ) {
		$link->setAttribute( 'rel', 'noopener' );
	}

	foreach ( iterator_to_array( $xpath->query( '//a[starts-with(@href, "javascript:")]' ) ) as $link ) {
		$link->removeAttribute( 'href' );
	}

	foreach ( iterator_to_array( $xpath->query( '//iframe' ) ) as $frame ) {
		$host = (string) wp_parse_url( $frame->getAttribute( 'src' ), PHP_URL_HOST );

		if ( ! preg_match( '/(^|\.)(youtube\.com|youtube-nocookie\.com|youtu\.be|aparat\.com|vimeo\.com|google\.com)$/i', $host ) ) {
			$frame->parentNode->removeChild( $frame );
			continue;
		}

		$wrap = $doc->createElement( 'div' );
		$wrap->setAttribute( 'class', 'fahar-embed' );
		$frame->setAttribute( 'loading', 'lazy' );
		$frame->parentNode->replaceChild( $wrap, $frame );
		$wrap->appendChild( $frame );
	}

	foreach ( iterator_to_array( $xpath->query( '//table' ) ) as $table ) {
		$wrap = $doc->createElement( 'div' );
		$wrap->setAttribute( 'class', 'fahar-table' );
		$table->parentNode->replaceChild( $wrap, $table );
		$wrap->appendChild( $table );
	}
}

/**
 * Remove leftovers with nothing in them.
 *
 * @param DOMXPath $xpath XPath.
 * @return void
 */
function fahar_theme_article_remove_empty( DOMXPath $xpath ) {
	$media = array( 'img', 'iframe', 'video', 'audio', 'hr', 'table', 'picture', 'source' );

	for ( $pass = 0; $pass < 4; $pass++ ) {
		$removed = false;

		foreach ( iterator_to_array( $xpath->query( '//div[@id="fahar-root"]//*[self::p or self::div or self::aside or self::ul or self::ol or self::li or self::figure or self::a or self::strong or self::em or self::b or self::i or self::u or self::section or self::h2 or self::h3 or self::h4 or self::h5 or self::h6]' ) ) as $node ) {
			if ( ! $node->parentNode || '' !== fahar_theme_article_text( $node ) ) {
				continue;
			}

			$has_media = false;

			foreach ( $media as $tag ) {
				if ( $node->getElementsByTagName( $tag )->length ) {
					$has_media = true;
					break;
				}
			}

			if ( ! $has_media ) {
				$node->parentNode->removeChild( $node );
				$removed = true;
			}
		}

		if ( ! $removed ) {
			break;
		}
	}
}

/**
 * Reduce rendered article content to plain semantic HTML.
 *
 * @param string $html Rendered content.
 * @return string
 */
function fahar_theme_sanitize_article_html( $html ) {
	if ( ! class_exists( 'DOMDocument' ) || ! class_exists( 'DOMXPath' ) ) {
		return $html;
	}

	$previous = libxml_use_internal_errors( true );
	$doc      = new DOMDocument( '1.0', 'UTF-8' );
	$loaded   = $doc->loadHTML( '<?xml encoding="UTF-8"><body><div id="fahar-root">' . $html . '</div></body>', LIBXML_NOERROR | LIBXML_NOWARNING );

	libxml_clear_errors();
	libxml_use_internal_errors( $previous );

	if ( ! $loaded ) {
		return $html;
	}

	$xpath = new DOMXPath( $doc );
	$root  = $xpath->query( '//div[@id="fahar-root"]' )->item( 0 );

	if ( ! $root ) {
		return $html;
	}

	// Nothing here is for reading: scripts, styles, contents boxes, backgrounds, decoration.
	$drop = array_merge(
		iterator_to_array( $xpath->query( '//script | //style | //noscript | //link | //template | //svg | //i[contains(@class, "fa")] | //button[not(ancestor::form)]' ) ),
		iterator_to_array( $xpath->query( implode( ' | ', array_map( 'fahar_theme_article_xpath_class', array( 'lwptoc', 'elementor-background-overlay', 'elementor-shape', 'elementor-background-video-container', 'elementor-element-overlay', 'elementor-motion-effects-container' ) ) ) ) )
	);

	foreach ( $drop as $node ) {
		if ( $node->parentNode ) {
			$node->parentNode->removeChild( $node );
		}
	}

	fahar_theme_article_convert_inline_related( $doc, $xpath );
	fahar_theme_article_convert_widgets( $doc, $xpath );
	fahar_theme_article_convert_containers( $doc, $xpath );
	fahar_theme_article_clean_nodes( $doc, $xpath );
	fahar_theme_article_remove_empty( $xpath );

	$clean = '';

	foreach ( $root->childNodes as $child ) {
		$clean .= $doc->saveHTML( $child );
	}

	return trim( $clean );
}

/**
 * Print an article's content without the builder's layout.
 *
 * @param string $content Rendered post content.
 * @return string
 */
function fahar_theme_filter_article_content( $content ) {
	if ( is_admin() || ! fahar_theme_is_blog_article() || ! in_the_loop() || ! is_main_query() || '' === trim( (string) $content ) ) {
		return $content;
	}

	$key    = 'fahar_art_' . md5( FAHAR_THEME_VERSION . $content );
	$cached = get_transient( $key );

	if ( is_string( $cached ) && '' !== $cached ) {
		return $cached;
	}

	$clean = fahar_theme_sanitize_article_html( (string) $content );

	set_transient( $key, $clean, DAY_IN_SECONDS );

	return $clean;
}
add_filter( 'the_content', 'fahar_theme_filter_article_content', 99 );
