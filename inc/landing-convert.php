<?php
/**
 * Elementor to blocks: turns an Elementor page into a private block draft
 * and checks that nothing was lost.
 *
 * Admin only, through two REST routes:
 * - POST fahar/v1/landing/convert {id}   builds (or rebuilds) the draft
 * - GET  fahar/v1/landing/compare?draft  compares draft and original
 * The original page is never written to here.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts one Elementor element tree to block markup.
 */
class Fahar_Theme_Elementor_To_Blocks {

	/**
	 * Source post ID.
	 *
	 * @var int
	 */
	private $source_id;

	/**
	 * Whether an H1 was already written.
	 *
	 * @var bool
	 */
	private $has_h1 = false;

	/**
	 * What was converted, skipped and worth a look.
	 *
	 * @var array<string, mixed>
	 */
	public $report = array(
		'converted' => array(),
		'skipped'   => array(),
		'notes'     => array(),
	);

	/**
	 * Constructor.
	 *
	 * @param int $source_id Source post ID.
	 */
	public function __construct( $source_id ) {
		$this->source_id = (int) $source_id;
	}

	/**
	 * Convert a whole tree.
	 *
	 * @param array<int, array<string, mixed>> $elements Top-level elements.
	 * @return string
	 */
	public function convert( array $elements ) {
		$out = '';

		foreach ( $elements as $element ) {
			$out .= $this->element( $element, 0, false );
		}

		// A landing needs one H1. When the page had none, its title becomes the first section.
		if ( ! $this->has_h1 ) {
			$this->note( 'برگه H1 نداشت؛ عنوان برگه به‌عنوان H1 اضافه شد.' );

			$out = $this->group( $this->heading( esc_html( get_the_title( $this->source_id ) ), 1 ), 'fahar-section' ) . $out;
		}

		return $out;
	}

	/**
	 * Count a converted element type.
	 *
	 * @param string $type Type.
	 * @return void
	 */
	private function tally( $type ) {
		$this->report['converted'][ $type ] = isset( $this->report['converted'][ $type ] ) ? $this->report['converted'][ $type ] + 1 : 1;
	}

	/**
	 * Record a skipped element.
	 *
	 * @param array<string, mixed> $element Element.
	 * @param string               $why     Reason.
	 * @return void
	 */
	private function skip( $element, $why ) {
		$type = isset( $element['widgetType'] ) ? $element['widgetType'] : ( isset( $element['elType'] ) ? $element['elType'] : '?' );

		$this->report['skipped'][] = $type . '#' . ( isset( $element['id'] ) ? $element['id'] : '' ) . ': ' . $why;
	}

	/**
	 * Record a note.
	 *
	 * @param string $note Note.
	 * @return void
	 */
	private function note( $note ) {
		$this->report['notes'][] = $note;
	}

	/**
	 * Block comment with optional JSON attributes.
	 *
	 * @param string               $name  Block name (core blocks without prefix).
	 * @param array<string, mixed> $attrs Attributes.
	 * @param string|null          $inner Inner markup, or null for a void block.
	 * @return string
	 */
	private function block( $name, $attrs, $inner ) {
		$json = $attrs ? ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '';

		if ( null === $inner ) {
			return '<!-- wp:' . $name . $json . " /-->\n\n";
		}

		return '<!-- wp:' . $name . $json . " -->\n" . $inner . "\n<!-- /wp:" . $name . " -->\n\n";
	}

	/**
	 * Group block.
	 *
	 * @param string               $inner  Inner blocks.
	 * @param string               $class  Class names.
	 * @param array<string, mixed> $layout Layout attribute.
	 * @param string               $anchor HTML anchor.
	 * @return string
	 */
	private function group( $inner, $class = '', $layout = array(), $anchor = '' ) {
		if ( '' === trim( $inner ) ) {
			return '';
		}

		$attrs = array();

		if ( '' !== $anchor ) {
			$attrs['anchor'] = $anchor;
		}

		if ( '' !== $class ) {
			$attrs['className'] = $class;
		}

		if ( $layout ) {
			$attrs['layout'] = $layout;
		}

		$id = '' !== $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '';

		return $this->block( 'group', $attrs, '<div' . $id . ' class="' . esc_attr( trim( 'wp-block-group ' . $class ) ) . "\">\n" . $inner . '</div>' );
	}

	/**
	 * Paragraph block.
	 *
	 * @param string $html  Inline HTML.
	 * @param string $class Class.
	 * @return string
	 */
	private function paragraph( $html, $class = '' ) {
		$html = trim( $html );

		if ( '' === $html ) {
			return '';
		}

		$this->tally( 'paragraph' );

		return $this->block( 'paragraph', '' !== $class ? array( 'className' => $class ) : array(), '<p' . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . $html . '</p>' );
	}

	/**
	 * Heading block. Only the first H1 stays an H1.
	 *
	 * @param string $html   Inline HTML.
	 * @param int    $level  Level.
	 * @param string $anchor Anchor.
	 * @return string
	 */
	private function heading( $html, $level, $anchor = '' ) {
		$html = trim( $html );

		if ( '' === trim( wp_strip_all_tags( $html ) ) ) {
			return '';
		}

		$level = max( 1, min( 6, (int) $level ) );

		if ( 1 === $level ) {
			if ( $this->has_h1 ) {
				$level = 2;
				$this->note( 'یک H1 دوم به H2 تبدیل شد: ' . wp_strip_all_tags( $html ) );
			}

			$this->has_h1 = true;
		}

		$attrs = array();

		if ( 2 !== $level ) {
			$attrs['level'] = $level;
		}

		if ( '' !== $anchor ) {
			$attrs['anchor'] = $anchor;
		}

		$this->tally( 'heading' );

		return $this->block( 'heading', $attrs, '<h' . $level . ' class="wp-block-heading"' . ( '' !== $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) . '>' . $html . '</h' . $level . '>' );
	}

	/**
	 * List block.
	 *
	 * @param string[] $items   Items (inline HTML).
	 * @param bool     $ordered Ordered.
	 * @return string
	 */
	private function list_block( $items, $ordered = false ) {
		$inner = '';

		foreach ( $items as $item ) {
			$item = trim( $item );

			if ( '' !== $item ) {
				$inner .= $this->block( 'list-item', array(), '<li>' . $item . '</li>' );
			}
		}

		if ( '' === $inner ) {
			return '';
		}

		$this->tally( 'list' );
		$tag = $ordered ? 'ol' : 'ul';

		return $this->block( 'list', $ordered ? array( 'ordered' => true ) : array(), '<' . $tag . ' class="wp-block-list">' . $inner . '</' . $tag . '>' );
	}

	/**
	 * Raw HTML block.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private function html( $html ) {
		$html = trim( (string) $html );

		if ( '' === $html ) {
			return '';
		}

		$this->tally( 'html' );

		return $this->block( 'html', array(), $html );
	}

	/**
	 * Image block from an attachment or a URL.
	 *
	 * @param int    $id    Attachment ID.
	 * @param string $url   Fallback URL.
	 * @param string $link  Link URL.
	 * @param string $class Class.
	 * @param string $alt   Fallback alt.
	 * @return string
	 */
	private function image( $id, $url, $link = '', $class = '', $alt = '' ) {
		$id  = absint( $id );
		$src = $id ? wp_get_attachment_image_url( $id, 'large' ) : '';
		$src = $src ? $src : (string) $url;

		if ( '' === $src ) {
			return '';
		}

		$alt_text = $id ? trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) : '';
		$alt_text = '' !== $alt_text ? $alt_text : trim( (string) $alt );

		if ( '' === $alt_text && false === strpos( $class, 'fahar-icon' ) ) {
			$this->report['missing_alt'] = isset( $this->report['missing_alt'] ) ? $this->report['missing_alt'] + 1 : 1;
		}

		$attrs = array();

		if ( $id ) {
			$attrs['id'] = $id;
		}

		$attrs['sizeSlug']        = 'large';
		$attrs['linkDestination'] = '' !== $link ? 'custom' : 'none';

		if ( '' !== $class ) {
			$attrs['className'] = $class;
		}

		$img = '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt_text ) . '"' . ( $id ? ' class="wp-image-' . $id . '"' : '' ) . '/>';
		$img = '' !== $link ? '<a href="' . esc_url( $link ) . '">' . $img . '</a>' : $img;

		$this->tally( 'image' );

		return $this->block( 'image', $attrs, '<figure class="' . esc_attr( trim( 'wp-block-image size-large ' . $class ) ) . '">' . $img . '</figure>' );
	}

	/**
	 * Buttons block with one button.
	 *
	 * @param string $text Text.
	 * @param string $url  URL.
	 * @return string
	 */
	private function button( $text, $url ) {
		$text = trim( wp_strip_all_tags( (string) $text ) );

		if ( '' === $text ) {
			return '';
		}

		$href = '' !== (string) $url ? ' href="' . esc_url( $url ) . '"' : '';
		$this->tally( 'button' );

		return $this->block(
			'buttons',
			array(),
			'<div class="wp-block-buttons">' . $this->block( 'button', array(), '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button"' . $href . '>' . esc_html( $text ) . '</a></div>' ) . '</div>'
		);
	}

	/**
	 * Element dispatcher.
	 *
	 * @param array<string, mixed> $element Element.
	 * @param int                  $depth   Depth.
	 * @param bool                 $in_grid Whether the parent is a grid.
	 * @return string
	 */
	private function element( $element, $depth, $in_grid ) {
		$settings = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();

		if ( ! empty( $settings['hide_desktop'] ) && ! empty( $settings['hide_tablet'] ) && ! empty( $settings['hide_mobile'] ) ) {
			$this->skip( $element, 'در همه دستگاه‌ها پنهان بود' );

			return '';
		}

		$type = isset( $element['elType'] ) ? $element['elType'] : '';

		if ( in_array( $type, array( 'container', 'section', 'column' ), true ) ) {
			return $this->container( $element, $settings, $depth, $in_grid );
		}

		if ( 'widget' === $type ) {
			$out  = $this->widget( $element, $settings );
			$hide = $this->hide_classes( $settings );

			return '' !== $hide && '' !== $out ? $this->group( $out, $hide ) : $out;
		}

		return '';
	}

	/**
	 * Classes for elements hidden on some devices only.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	private function hide_classes( $settings ) {
		$classes = array();

		foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) {
			if ( ! empty( $settings[ 'hide_' . $device ] ) ) {
				$classes[] = 'fahar-hide-' . $device;
			}
		}

		return implode( ' ', $classes );
	}

	/**
	 * Container, section or column.
	 *
	 * @param array<string, mixed> $element  Element.
	 * @param array<string, mixed> $settings Settings.
	 * @param int                  $depth    Depth.
	 * @param bool                 $in_grid  Whether the parent is a grid.
	 * @return string
	 */
	private function container( $element, $settings, $depth, $in_grid ) {
		$children  = isset( $element['elements'] ) && is_array( $element['elements'] ) ? $element['elements'] : array();
		$direction = isset( $settings['flex_direction'] ) ? (string) $settings['flex_direction'] : '';
		$direction = 'section' === $element['elType'] ? 'row' : ( 'column' === $element['elType'] ? 'column' : $direction );
		$is_row    = in_array( $direction, array( 'row', 'row-reverse' ), true );
		$anchor    = isset( $settings['_element_id'] ) ? sanitize_title( (string) $settings['_element_id'] ) : '';
		$class     = isset( $settings['css_classes'] ) ? trim( (string) preg_replace( '/[^A-Za-z0-9_\- ]/', '', (string) $settings['css_classes'] ) ) : '';
		$class     = trim( $class . ' ' . $this->hide_classes( $settings ) );

		if ( ! empty( $settings['background_image']['url'] ) || ! empty( $settings['background_overlay_image']['url'] ) ) {
			$this->note( 'تصویر پس‌زمینه بخش #' . $element['id'] . ' منتقل نشد (تزئینی).' );
		}

		$containers = 0;

		foreach ( $children as $child ) {
			if ( isset( $child['elType'] ) && in_array( $child['elType'], array( 'container', 'section', 'column' ), true ) ) {
				++$containers;
			}
		}

		$small = 0;

		foreach ( $children as $child ) {
			if ( isset( $child['widgetType'] ) && in_array( $child['widgetType'], array( 'icon-box', 'image-box', 'icon', 'image' ), true ) ) {
				++$small;
			}
		}

		// Two side by side are columns; a row of cards or icon boxes is a grid; a mixed row reads top to bottom.
		$is_grid = $is_row && count( $children ) >= 3 && ( count( $children ) === $containers || count( $children ) === $small );

		if ( $is_row && 2 === count( $children ) ) {
			$columns = '';

			foreach ( $children as $child ) {
				$inner = $this->element( $child, $depth + 1, false );

				if ( '' === trim( $inner ) ) {
					continue;
				}

				$unit  = isset( $child['settings']['width']['unit'] ) ? $child['settings']['width']['unit'] : '';
				$width = '%' === $unit && isset( $child['settings']['width']['size'] ) && is_numeric( $child['settings']['width']['size'] ) ? (float) $child['settings']['width']['size'] : 0;
				$attrs = $width > 0 && $width < 100 ? array( 'width' => round( $width, 2 ) . '%' ) : array();
				$style = $attrs ? ' style="flex-basis:' . $attrs['width'] . '"' : '';

				$columns .= $this->block( 'column', $attrs, '<div class="wp-block-column"' . $style . ">\n" . $inner . '</div>' );
			}

			if ( '' === $columns ) {
				return '';
			}

			$this->tally( 'columns' );
			$body = $this->block( 'columns', array(), "<div class=\"wp-block-columns\">\n" . $columns . '</div>' );
		} elseif ( $is_grid ) {
			$inner = '';

			foreach ( $children as $child ) {
				$inner .= $this->element( $child, $depth + 1, true );
			}

			$this->tally( 'grid' );
			$body = $this->group(
				$inner,
				'fahar-grid',
				array(
					'type'               => 'grid',
					'minimumColumnWidth' => count( $children ) > 6 ? '11rem' : '14rem',
				)
			);
		} else {
			$body = '';

			foreach ( $children as $child ) {
				$body .= $this->element( $child, $depth + 1, false );
			}

			if ( 0 === $depth ) {
				return $this->group( $body, trim( 'fahar-section ' . $class ), array(), $anchor );
			}

			if ( $in_grid ) {
				return $this->group( $body, trim( 'is-style-fahar-card ' . $class ), array(), $anchor );
			}

			if ( count( $children ) <= 1 && '' === $anchor && '' === $class ) {
				return $body;
			}

			return $this->group( $body, $class, array(), $anchor );
		}

		if ( 0 === $depth ) {
			return $this->group( $body, trim( 'fahar-section ' . $class ), array(), $anchor );
		}

		if ( $in_grid ) {
			return $this->group( $body, trim( 'is-style-fahar-card ' . $class ), array(), $anchor );
		}

		return '' !== $class || '' !== $anchor ? $this->group( $body, $class, array(), $anchor ) : $body;
	}

	/**
	 * Free HTML (a text editor's content) as blocks.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private function html_blocks( $html ) {
		$html = trim( (string) $html );

		if ( '' === $html ) {
			return '';
		}

		$doc      = new DOMDocument( '1.0', 'UTF-8' );
		$previous = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="UTF-8"><body><div id="fahar-convert-root">' . wpautop( $html ) . '</div></body>', LIBXML_NOERROR | LIBXML_NOWARNING );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$root = $doc->getElementById( 'fahar-convert-root' );
		$out  = '';

		if ( $root ) {
			foreach ( $root->childNodes as $node ) {
				$out .= $this->node_block( $doc, $node );
			}
		}

		return $out;
	}

	/**
	 * Inner HTML of a node.
	 *
	 * @param DOMDocument $doc  Document.
	 * @param DOMNode     $node Node.
	 * @return string
	 */
	private function inner( DOMDocument $doc, DOMNode $node ) {
		$html = '';

		foreach ( $node->childNodes as $child ) {
			$html .= $doc->saveHTML( $child );
		}

		return trim( $html );
	}

	/**
	 * One node of free HTML as a block.
	 *
	 * @param DOMDocument $doc  Document.
	 * @param DOMNode     $node Node.
	 * @return string
	 */
	private function node_block( DOMDocument $doc, DOMNode $node ) {
		if ( XML_TEXT_NODE === $node->nodeType ) {
			$text = trim( $node->textContent );

			return '' === $text ? '' : $this->paragraph( esc_html( $text ) );
		}

		if ( XML_ELEMENT_NODE !== $node->nodeType ) {
			return '';
		}

		$tag = strtolower( $node->nodeName );

		if ( 'p' === $tag ) {
			$inner = $this->inner( $doc, $node );

			if ( preg_match( '/<(img|iframe|video|table|div|figure|script)\b/i', $inner ) ) {
				return $this->html( $doc->saveHTML( $node ) );
			}

			return '' === trim( wp_strip_all_tags( $inner ) ) ? '' : $this->paragraph( $inner );
		}

		if ( preg_match( '/^h([1-6])$/', $tag, $match ) ) {
			return $this->heading( $this->inner( $doc, $node ), max( 2, (int) $match[1] ) );
		}

		if ( 'ul' === $tag || 'ol' === $tag ) {
			$items = array();

			foreach ( $node->childNodes as $child ) {
				if ( XML_ELEMENT_NODE === $child->nodeType && 'li' === strtolower( $child->nodeName ) ) {
					$items[] = $this->inner( $doc, $child );
				}
			}

			return $this->list_block( $items, 'ol' === $tag );
		}

		// A player script (Aparat) inside text is a video: it stays whole, as a raw block.
		if ( 'div' === $tag && $this->has_embed_script( $node ) ) {
			return $this->html( $doc->saveHTML( $node ) );
		}

		if ( in_array( $tag, array( 'div', 'section', 'article', 'span', 'font', 'center' ), true ) ) {
			$out = '';

			foreach ( $node->childNodes as $child ) {
				$out .= $this->node_block( $doc, $child );
			}

			return $out;
		}

		if ( in_array( $tag, array( 'strong', 'b', 'em', 'i', 'a' ), true ) ) {
			return $this->paragraph( $doc->saveHTML( $node ) );
		}

		if ( 'br' === $tag ) {
			return '';
		}

		if ( 'script' === $tag && false !== stripos( (string) $node->getAttribute( 'src' ), 'aparat.com' ) ) {
			return $this->html( $doc->saveHTML( $node ) );
		}

		if ( in_array( $tag, array( 'style', 'script' ), true ) ) {
			$this->note( 'یک تگ ' . $tag . ' داخل متن حذف شد.' );

			return '';
		}

		return $this->html( $doc->saveHTML( $node ) );
	}

	/**
	 * Whether a node holds a video player script (Aparat).
	 *
	 * @param DOMNode $node Node.
	 * @return bool
	 */
	private function has_embed_script( DOMNode $node ) {
		if ( ! $node instanceof DOMElement ) {
			return false;
		}

		foreach ( $node->getElementsByTagName( 'script' ) as $script ) {
			if ( false !== stripos( (string) $script->getAttribute( 'src' ), 'aparat.com' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Read a link URL from a setting.
	 *
	 * @param mixed $link Setting.
	 * @return string
	 */
	private function link( $link ) {
		return is_array( $link ) && ! empty( $link['url'] ) ? (string) $link['url'] : '';
	}

	/**
	 * Text of a heading-like setting, resolving the page-title dynamic tag.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $key      Key.
	 * @return string
	 */
	private function text_setting( $settings, $key ) {
		if ( ! empty( $settings['__dynamic__'][ $key ] ) && false !== strpos( (string) $settings['__dynamic__'][ $key ], 'page-title' ) ) {
			return esc_html( get_the_title( $this->source_id ) );
		}

		return isset( $settings[ $key ] ) ? wp_kses_post( (string) $settings[ $key ] ) : '';
	}

	/**
	 * An icon setting as a small image block, when it is an uploaded SVG.
	 *
	 * @param mixed $icon Icon setting.
	 * @return string
	 */
	private function icon( $icon ) {
		if ( is_array( $icon ) && isset( $icon['library'] ) && 'svg' === $icon['library'] && ! empty( $icon['value']['url'] ) ) {
			return $this->image( isset( $icon['value']['id'] ) ? $icon['value']['id'] : 0, $icon['value']['url'], '', 'fahar-icon' );
		}

		if ( is_array( $icon ) && ! empty( $icon['value'] ) ) {
			$this->report['font_icons'] = isset( $this->report['font_icons'] ) ? $this->report['font_icons'] + 1 : 1;
		}

		return '';
	}

	/**
	 * A hand-picked list of posts (Elementor "by ID") as cards: the picture and
	 * the title, both linked. It is a snapshot of the list, not a live query.
	 *
	 * @param array<string, mixed> $element  Element.
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	private function posts_by_id( $element, $settings ) {
		$ids   = isset( $settings['posts_posts_ids'] ) ? array_filter( array_map( 'absint', (array) $settings['posts_posts_ids'] ) ) : array();
		$cards = '';

		foreach ( $ids as $post_id ) {
			$post = get_post( $post_id );

			if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
				continue;
			}

			$url   = get_permalink( $post );
			$title = wp_strip_all_tags( get_the_title( $post ) );
			$thumb = get_post_thumbnail_id( $post );
			$body  = ( $thumb ? $this->image( $thumb, '', $url, '', $title ) : '' ) . $this->heading( '<a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>', 3 );
			$cards .= $this->group( $body, 'fahar-feature' );
		}

		if ( '' === $cards ) {
			$this->skip( $element, 'فهرست نوشته‌های انتخابی خالی است' );

			return '';
		}

		$this->tally( 'posts-list' );
		$this->note( 'فهرست نوشته‌های انتخابی (بر اساس شناسه) به کارت‌های ثابت تبدیل شد.' );

		return $this->group(
			$cards,
			'fahar-grid fahar-posts-list',
			array(
				'type'               => 'grid',
				'minimumColumnWidth' => '14rem',
			)
		);
	}

	/**
	 * Portfolio block from a loop carousel or posts widget.
	 *
	 * @param array<string, mixed> $element  Element.
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $prefix   Query setting prefix.
	 * @param int                  $count    Item count.
	 * @param string               $layout   carousel or grid.
	 * @return string
	 */
	private function portfolio( $element, $settings, $prefix, $count, $layout ) {
		$post_type = isset( $settings[ $prefix . '_post_type' ] ) ? (string) $settings[ $prefix . '_post_type' ] : '';

		if ( fahar_theme_get_portfolio_post_type() !== $post_type ) {
			$this->skip( $element, 'فهرست نوشته‌های نوع «' . $post_type . '» بلوک معادل ندارد' );

			return '';
		}

		$term_ids = isset( $settings[ $prefix . '_include_term_ids' ] ) ? array_values( array_filter( array_map( 'absint', (array) $settings[ $prefix . '_include_term_ids' ] ) ) ) : array();
		$this->tally( 'portfolio' );

		return $this->block(
			'fahar/portfolio',
			array(
				'termIds' => $term_ids,
				'count'   => min( 24, max( 2, (int) $count ) ),
				'layout'  => $layout,
			),
			null
		);
	}

	/**
	 * One widget.
	 *
	 * @param array<string, mixed> $element  Element.
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	private function widget( $element, $settings ) {
		$type   = isset( $element['widgetType'] ) ? (string) $element['widgetType'] : '';
		$anchor = isset( $settings['_element_id'] ) ? sanitize_title( (string) $settings['_element_id'] ) : '';

		switch ( $type ) {
			case 'heading':
				$text = $this->text_setting( $settings, 'title' );
				$link = $this->link( isset( $settings['link'] ) ? $settings['link'] : null );
				$text = '' !== $link && '' !== $text ? '<a href="' . esc_url( $link ) . '">' . $text . '</a>' : $text;
				$size = isset( $settings['header_size'] ) ? (string) $settings['header_size'] : 'h2';

				if ( preg_match( '/^h([1-6])$/', $size, $match ) ) {
					return $this->heading( $text, (int) $match[1], $anchor );
				}

				return $this->paragraph( $text, 'fahar-eyebrow' );

			case 'text-editor':
				return $this->html_blocks( isset( $settings['editor'] ) ? (string) $settings['editor'] : '' );

			case 'button':
				return $this->button( isset( $settings['text'] ) ? $settings['text'] : '', $this->link( isset( $settings['link'] ) ? $settings['link'] : null ) );

			case 'image':
				$image = isset( $settings['image'] ) && is_array( $settings['image'] ) ? $settings['image'] : array();
				$link  = isset( $settings['link_to'] ) && 'custom' === $settings['link_to'] ? $this->link( isset( $settings['link'] ) ? $settings['link'] : null ) : '';

				if ( '' === $link && isset( $settings['link_to'] ) && 'file' === $settings['link_to'] && ! empty( $image['url'] ) ) {
					$link = (string) $image['url'];
				}

				return $this->image( isset( $image['id'] ) ? $image['id'] : 0, isset( $image['url'] ) ? $image['url'] : '', $link, '', isset( $image['alt'] ) ? $image['alt'] : '' );

			case 'image-box':
			case 'icon-box':
				$raw   = isset( $settings['title_text'] ) ? (string) $settings['title_text'] : '';
				$media = 'image-box' === $type
					? $this->image( isset( $settings['image']['id'] ) ? $settings['image']['id'] : 0, isset( $settings['image']['url'] ) ? $settings['image']['url'] : '', '', '', wp_strip_all_tags( $raw ) )
					: $this->icon( isset( $settings['selected_icon'] ) ? $settings['selected_icon'] : null );
				$link  = $this->link( isset( $settings['link'] ) ? $settings['link'] : null );
				$title = wp_kses_post( $raw );
				$title = '' !== $link && '' !== $title ? '<a href="' . esc_url( $link ) . '">' . $title . '</a>' : $title;
				// Elementor's default title tag is h3; a p, div or span title was never a heading.
				$tag   = isset( $settings['title_size'] ) && '' !== (string) $settings['title_size'] ? (string) $settings['title_size'] : 'h3';
				$title = preg_match( '/^h([1-6])$/', $tag, $match ) ? $this->heading( $title, (int) $match[1] ) : $this->paragraph( $title, 'fahar-feature__title' );
				$body  = $media . $title . $this->html_blocks( isset( $settings['description_text'] ) ? (string) $settings['description_text'] : '' );

				return $this->group( $body, 'fahar-feature' );

			case 'icon':
				return $this->icon( isset( $settings['selected_icon'] ) ? $settings['selected_icon'] : null );

			case 'icon-list':
				$items = array();

				foreach ( isset( $settings['icon_list'] ) ? (array) $settings['icon_list'] : array() as $item ) {
					$text    = isset( $item['text'] ) ? wp_kses_post( (string) $item['text'] ) : '';
					$link    = $this->link( isset( $item['link'] ) ? $item['link'] : null );
					$items[] = '' !== $link && '' !== $text ? '<a href="' . esc_url( $link ) . '">' . $text . '</a>' : $text;
				}

				return $this->list_block( $items );

			case 'video':
				$video_type = isset( $settings['video_type'] ) ? (string) $settings['video_type'] : 'youtube';

				if ( 'hosted' === $video_type ) {
					$src = ! empty( $settings['insert_url'] ) && ! empty( $settings['external_url']['url'] ) ? $settings['external_url']['url'] : ( isset( $settings['hosted_url']['url'] ) ? $settings['hosted_url']['url'] : '' );
					$id  = isset( $settings['hosted_url']['id'] ) ? absint( $settings['hosted_url']['id'] ) : 0;

					if ( '' === (string) $src ) {
						$this->skip( $element, 'فایل ویدیو مشخص نیست' );

						return '';
					}

					$poster = ! empty( $settings['show_image_overlay'] ) && ! empty( $settings['image_overlay']['url'] ) ? ' poster="' . esc_url( $settings['image_overlay']['url'] ) . '"' : '';
					$this->tally( 'video' );

					return $this->block( 'video', $id ? array( 'id' => $id ) : array(), '<figure class="wp-block-video"><video controls' . $poster . ' src="' . esc_url( $src ) . '"></video></figure>' );
				}

				$url = isset( $settings[ $video_type . '_url' ] ) ? (string) $settings[ $video_type . '_url' ] : '';

				if ( '' === $url ) {
					$this->skip( $element, 'نشانی ویدیو مشخص نیست' );

					return '';
				}

				$provider = sanitize_key( $video_type );
				$this->tally( 'embed' );

				return $this->block(
					'embed',
					array(
						'url'              => $url,
						'type'             => 'video',
						'providerNameSlug' => $provider,
						'responsive'       => true,
					),
					'<figure class="wp-block-embed is-type-video is-provider-' . $provider . ' wp-block-embed-' . $provider . '"><div class="wp-block-embed__wrapper">' . "\n" . esc_url( $url ) . "\n" . '</div></figure>'
				);

			case 'gallery':
			case 'image-gallery':
			case 'image-carousel':
				$key    = 'image-carousel' === $type ? 'carousel' : ( isset( $settings['gallery'] ) ? 'gallery' : 'wp_gallery' );
				$images  = '';
				$link_to = isset( $settings['gallery_link'] ) ? (string) $settings['gallery_link'] : ( isset( $settings['link_to'] ) ? (string) $settings['link_to'] : 'file' );
				$to_file = ! in_array( $link_to, array( 'none', 'custom' ), true );

				foreach ( isset( $settings[ $key ] ) ? (array) $settings[ $key ] : array() as $item ) {
					$images .= $this->image( isset( $item['id'] ) ? $item['id'] : 0, isset( $item['url'] ) ? $item['url'] : '', $to_file && isset( $item['url'] ) ? (string) $item['url'] : '' );
				}

				if ( '' === $images ) {
					$this->skip( $element, 'گالری خالی' );

					return '';
				}

				$class = 'image-carousel' === $type ? ' is-style-fahar-slider' : '';
				$attrs = array( 'linkTo' => $to_file ? 'media' : 'none' );

				if ( '' !== $class ) {
					$attrs['className'] = trim( $class );
				}

				$this->tally( 'gallery' );

				return $this->block( 'gallery', $attrs, '<figure class="wp-block-gallery has-nested-images columns-default is-cropped' . $class . "\">\n" . $images . '</figure>' );

			case 'loop-carousel':
				return $this->portfolio( $element, $settings, 'post_query', isset( $settings['posts_per_page'] ) ? $settings['posts_per_page'] : 12, 'carousel' );

			case 'posts':
				if ( isset( $settings['posts_post_type'] ) && 'by_id' === $settings['posts_post_type'] ) {
					return $this->posts_by_id( $element, $settings );
				}

				$skin = isset( $settings['_skin'] ) ? (string) $settings['_skin'] : 'classic';

				return $this->portfolio( $element, $settings, 'posts', isset( $settings[ $skin . '_posts_per_page' ] ) ? $settings[ $skin . '_posts_per_page' ] : 12, 'grid' );

			case 'nested-tabs':
				$tabs = isset( $settings['tabs'] ) ? array_values( (array) $settings['tabs'] ) : array();
				$out  = '';

				foreach ( isset( $element['elements'] ) ? array_values( (array) $element['elements'] ) : array() as $index => $child ) {
					$title = isset( $tabs[ $index ]['tab_title'] ) ? wp_kses_post( (string) $tabs[ $index ]['tab_title'] ) : '';
					$body  = $this->element( $child, 2, false );

					if ( '' === trim( $body ) ) {
						continue;
					}

					$out .= $this->group( $this->heading( $title, 3 ) . $body, 'fahar-tab-section' );
				}

				$this->note( 'تب‌های #' . $element['id'] . ' به بخش‌های پشت‌سرهم تبدیل شدند.' );

				return $out;

			case 'nested-accordion':
				$items = isset( $settings['items'] ) ? array_values( (array) $settings['items'] ) : array();
				$out   = '';

				foreach ( isset( $element['elements'] ) ? array_values( (array) $element['elements'] ) : array() as $index => $child ) {
					$title = isset( $items[ $index ]['item_title'] ) ? wp_strip_all_tags( (string) $items[ $index ]['item_title'] ) : '';
					$out  .= $this->details( $title, $this->element( $child, 2, false ) );
				}

				return $out;

			case 'accordion':
			case 'toggle':
				$out = '';

				foreach ( isset( $settings['tabs'] ) ? (array) $settings['tabs'] : array() as $item ) {
					$out .= $this->details(
						isset( $item['tab_title'] ) ? wp_strip_all_tags( (string) $item['tab_title'] ) : '',
						$this->html_blocks( isset( $item['tab_content'] ) ? (string) $item['tab_content'] : '' )
					);
				}

				return $out;

			case 'shortcode':
				$code = trim( isset( $settings['shortcode'] ) ? (string) $settings['shortcode'] : '' );

				if ( '' === $code ) {
					return '';
				}

				if ( preg_match( '/^\[elementor-template id="?(41820|42935)"?\]$/', $code ) || '[fahar_lead_form]' === $code ) {
					$this->tally( 'lead-form' );

					return $this->block(
						'fahar/lead-form',
						array(
							'title' => 'مشاوره تخصصی',
							'text'  => 'جهت دریافت مشاوره رایگان و درخواست خدمات شماره خود را وارد نمایید.',
						),
						null
					);
				}

				if ( 0 === strpos( $code, '[elementor-template' ) ) {
					$this->note( 'شورت‌کد قالب المنتور باقی مانده و باید دستی جایگزین شود: ' . $code );
				}

				if ( 0 === strpos( $code, '[code_snippet' ) ) {
					$this->note( 'اسنیپت «نمایش همه» (' . $code . ') به کلاس‌های المنتور وابسته است؛ در نسخه بلوکی متن کامل نمایش داده می‌شود.' );
				}

				$this->tally( 'shortcode' );

				return $this->block( 'shortcode', array(), $code );

			case 'html':
				return $this->html( isset( $settings['html'] ) ? (string) $settings['html'] : '' );

			case 'divider':
				$this->tally( 'separator' );

				return $this->block( 'separator', array(), '<hr class="wp-block-separator has-alpha-channel-opacity"/>' );

			case 'menu-anchor':
				$id = isset( $settings['anchor'] ) ? sanitize_title( (string) $settings['anchor'] ) : '';

				return '' !== $id ? $this->html( '<span id="' . esc_attr( $id ) . '" class="fahar-anchor"></span>' ) : '';

			case 'spacer':
				return '';

			case 'post-comments':
				$this->note( 'بخش دیدگاه‌ها در نسخه بلوکی نیست.' );

				return '';

			case 'theme-page-title':
				$this->skip( $element, 'عنوان صفحه از قالب، تکراری' );

				return '';
		}

		$this->skip( $element, 'ویجت بدون معادل' );

		return '';
	}

	/**
	 * Details block (one FAQ item).
	 *
	 * @param string $title Summary.
	 * @param string $inner Inner blocks.
	 * @return string
	 */
	private function details( $title, $inner ) {
		$title = trim( $title );

		if ( '' === $title || '' === trim( $inner ) ) {
			return '';
		}

		$this->tally( 'details' );

		return $this->block( 'details', array(), '<details class="wp-block-details"><summary>' . esc_html( $title ) . "</summary>\n" . $inner . '</details>' );
	}
}

/**
 * Read a post's Elementor tree.
 *
 * @param int $post_id Post ID.
 * @return array<int, array<string, mixed>>
 */
function fahar_theme_get_elementor_tree( $post_id ) {
	$raw  = get_post_meta( (int) $post_id, '_elementor_data', true );
	$tree = is_string( $raw ) ? json_decode( $raw, true ) : ( is_array( $raw ) ? $raw : null );

	return is_array( $tree ) ? $tree : array();
}

/**
 * Build or rebuild the block draft of an Elementor post.
 *
 * @param int $source_id Source post ID.
 * @return array<string, mixed>|WP_Error
 */
function fahar_theme_convert_to_block_draft( $source_id ) {
	$source = get_post( (int) $source_id );

	if ( ! $source instanceof WP_Post || ! fahar_theme_is_elementor_post( $source->ID ) ) {
		return new WP_Error( 'fahar_not_elementor', 'این برگه با المنتور ساخته نشده است.', array( 'status' => 400 ) );
	}

	$tree = fahar_theme_get_elementor_tree( $source->ID );

	if ( ! $tree ) {
		return new WP_Error( 'fahar_empty_tree', 'داده المنتور این برگه خالی است.', array( 'status' => 400 ) );
	}

	$converter = new Fahar_Theme_Elementor_To_Blocks( $source->ID );
	$content   = $converter->convert( $tree );

	$existing = get_posts(
		array(
			'post_type'      => $source->post_type,
			'post_status'    => array( 'draft', 'private', 'pending' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_fahar_converted_from', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One admin lookup.
			'meta_value'     => $source->ID, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- One admin lookup.
		)
	);

	$draft = array(
		'post_type'      => $source->post_type,
		'post_status'    => 'draft',
		'post_title'     => $source->post_title,
		'post_content'   => $content,
		'post_excerpt'   => $source->post_excerpt,
		'post_parent'    => $source->post_parent,
		'menu_order'     => $source->menu_order,
		'comment_status' => 'closed',
	);

	if ( $existing ) {
		$draft['ID'] = (int) $existing[0];
	}

	$draft_id = wp_insert_post( wp_slash( $draft ), true );

	if ( is_wp_error( $draft_id ) ) {
		return $draft_id;
	}

	update_post_meta( $draft_id, '_fahar_converted_from', $source->ID );
	update_post_meta( $draft_id, '_fahar_convert_report', $converter->report );

	$thumbnail = get_post_thumbnail_id( $source );

	if ( $thumbnail ) {
		set_post_thumbnail( $draft_id, $thumbnail );
	}

	$families = wp_get_object_terms( $source->ID, 'service_family', array( 'fields' => 'ids' ) );

	if ( ! is_wp_error( $families ) && $families ) {
		wp_set_object_terms( $draft_id, array_map( 'intval', $families ), 'service_family' );
	}

	return array(
		'draft_id' => (int) $draft_id,
		'preview'  => get_preview_post_link( $draft_id ),
		'edit'     => get_edit_post_link( $draft_id, 'raw' ),
		'report'   => $converter->report,
		'compare'  => fahar_theme_compare_block_draft( $draft_id ),
	);
}

/**
 * Reduce rendered HTML to what a reader gets: text, headings, links, images.
 *
 * Dynamic project lists and the consultation form are left out on both
 * sides: they are generated on every view, not content of the page.
 *
 * @param string $html Rendered HTML.
 * @return array<string, mixed>
 */
function fahar_theme_content_fingerprint( $html ) {
	$doc      = new DOMDocument( '1.0', 'UTF-8' );
	$previous = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );

	$xpath = new DOMXPath( $doc );
	$drop  = array( 'elementor-widget-loop-carousel', 'elementor-widget-posts', 'fahar-portfolio-block', 'fahar-posts-list', 'fahar-lead', 'elementor-41820', 'elementor-42935' );

	foreach ( $drop as $class ) {
		foreach ( iterator_to_array( $xpath->query( "//*[contains(concat(' ', normalize-space(@class), ' '), ' " . $class . " ')]" ) ) as $node ) {
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
			}
		}
	}

	$embeds = array();

	foreach ( $xpath->query( '//script[@src]' ) as $node ) {
		if ( preg_match( '#aparat\.com/embed/([A-Za-z0-9]+)#', (string) $node->getAttribute( 'src' ), $match ) ) {
			$embeds[ $match[1] ] = true;
		}
	}

	foreach ( iterator_to_array( $xpath->query( '//script | //style | //noscript | //svg' ) ) as $node ) {
		if ( $node->parentNode ) {
			$node->parentNode->removeChild( $node );
		}
	}

	$norm = static function ( $text ) {
		$text = html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		// Elementor runs wptexturize, the draft check does not: compare the plain forms.
		$text = strtr(
			$text,
			array(
				"\u{2026}" => '...',
				"\u{2013}" => '-',
				"\u{2014}" => '-',
				"\u{2018}" => "'",
				"\u{2019}" => "'",
				"\u{201C}" => '"',
				"\u{201D}" => '"',
				"\u{00D7}" => 'x',
			)
		);

		return trim( (string) preg_replace( '/[\s\x{00A0}\x{200C}\x{200F}\x{200E}]+/u', ' ', $text ) );
	};

	$headings = array();

	foreach ( $xpath->query( '//h1 | //h2 | //h3 | //h4 | //h5 | //h6 | //summary' ) as $node ) {
		$text = $norm( $node->textContent );

		if ( '' !== $text ) {
			$headings[] = $text;
		}
	}

	$links = array();

	foreach ( $xpath->query( '//a[@href]' ) as $node ) {
		$href = untrailingslashit( rawurldecode( strtolower( trim( $node->getAttribute( 'href' ) ) ) ) );

		if ( '' !== $href && '#' !== $href[0] ) {
			$links[ $href ] = true;
		}
	}

	$images = array();

	foreach ( $xpath->query( '//img[@src] | //video[@src]' ) as $node ) {
		$src = basename( (string) wp_parse_url( $node->getAttribute( 'src' ), PHP_URL_PATH ) );
		$src = (string) preg_replace( '/-(scaled|\d+x\d+)(?=\.[a-z0-9]+$)/i', '', rawurldecode( $src ) );

		if ( '' !== $src ) {
			$images[ strtolower( $src ) ] = true;
		}
	}

	$body = $doc->getElementsByTagName( 'body' )->item( 0 );

	return array(
		'text'     => $body ? $norm( $body->textContent ) : '',
		'headings' => $headings,
		'links'    => array_keys( $links ),
		'images'   => array_keys( $images ),
		'embeds'   => array_keys( $embeds ),
	);
}

/**
 * Compare a block draft with its Elementor original.
 *
 * @param int $draft_id Draft ID.
 * @return array<string, mixed>|WP_Error
 */
function fahar_theme_compare_block_draft( $draft_id ) {
	$draft     = get_post( (int) $draft_id );
	$source_id = $draft ? (int) get_post_meta( $draft->ID, '_fahar_converted_from', true ) : 0;

	if ( ! $draft || ! $source_id || ! class_exists( '\Elementor\Plugin' ) ) {
		return new WP_Error( 'fahar_no_compare', 'پیش‌نویس یا برگه اصلی پیدا نشد.', array( 'status' => 404 ) );
	}

	$old = (string) \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $source_id );
	$new = do_shortcode( do_blocks( $draft->post_content ) );
	$a   = fahar_theme_content_fingerprint( $old );
	$b   = fahar_theme_content_fingerprint( $new );

	$squash  = static function ( $text ) {
		return (string) preg_replace( '/\s+/u', '', $text );
	};
	$new_all = $squash( $b['text'] );
	$missing = array();

	foreach ( preg_split( '/[\.\!\?\x{061F}\x{061B}:\n]+/u', $a['text'] ) as $sentence ) {
		$sentence = trim( $sentence );

		if ( mb_strlen( $sentence ) < 12 ) {
			continue;
		}

		if ( false === mb_strpos( $new_all, $squash( $sentence ) ) ) {
			$missing[] = $sentence;
		}
	}

	return array(
		'words_old'        => count( preg_split( '/\s+/u', $a['text'], -1, PREG_SPLIT_NO_EMPTY ) ),
		'words_new'        => count( preg_split( '/\s+/u', $b['text'], -1, PREG_SPLIT_NO_EMPTY ) ),
		'missing_text'     => array_slice( $missing, 0, 60 ),
		'missing_count'    => count( $missing ),
		'missing_headings' => array_values( array_diff( $a['headings'], $b['headings'] ) ),
		'missing_links'    => array_values( array_diff( $a['links'], $b['links'] ) ),
		'missing_images'   => array_values( array_diff( $a['images'], $b['images'] ) ),
		'missing_embeds'   => array_values( array_diff( $a['embeds'], $b['embeds'] ) ),
		'headings_old'     => count( $a['headings'] ),
		'headings_new'     => count( $b['headings'] ),
	);
}

/**
 * Register the admin-only conversion routes.
 *
 * @return void
 */
function fahar_theme_register_convert_routes() {
	$can = static function () {
		return current_user_can( 'manage_options' );
	};

	register_rest_route(
		'fahar/v1',
		'/landing/convert',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => $can,
			'args'                => array(
				'id' => array(
					'required'          => true,
					'sanitize_callback' => 'absint',
				),
			),
			'callback'            => static function ( WP_REST_Request $request ) {
				return rest_ensure_response( fahar_theme_convert_to_block_draft( (int) $request->get_param( 'id' ) ) );
			},
		)
	);

	register_rest_route(
		'fahar/v1',
		'/landing/compare',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => $can,
			'args'                => array(
				'draft' => array(
					'required'          => true,
					'sanitize_callback' => 'absint',
				),
			),
			'callback'            => static function ( WP_REST_Request $request ) {
				return rest_ensure_response( fahar_theme_compare_block_draft( (int) $request->get_param( 'draft' ) ) );
			},
		)
	);
}
add_action( 'rest_api_init', 'fahar_theme_register_convert_routes' );
