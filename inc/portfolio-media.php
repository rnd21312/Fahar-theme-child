<?php
/**
 * Portfolio media resolution.
 *
 * Project media is resolved server-side from stored fields rather than scraped
 * out of rendered content: on this catalogue only ~2% of portfolio items carry
 * images inside their content, so a content-derived slider shows nothing for
 * almost every project. Attachment `post_parent` is deliberately never used as
 * a source — bulk uploads on this install attributed unrelated files to
 * whichever post was open in the uploader.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the ordered, de-duplicated media list for a portfolio item.
 *
 * Each entry is an array with type, id, url, width, height, provider, and the
 * source step that produced it.
 *
 * A project with a video opens on that video, and its cover becomes the
 * video's poster (see case-study-media.php) rather than a slide of its own.
 * Without a video the cover opens the slider, so the case study continues the
 * card that was clicked.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return array<int,array<string,mixed>>
 */
function fahar_theme_get_portfolio_media( $post = null ) {
	$post = fahar_theme_normalize_portfolio_post( $post );

	if ( ! $post ) {
		return array();
	}

	$videos = fahar_theme_get_portfolio_video_media( $post );
	$cover  = fahar_theme_build_portfolio_image_media( fahar_theme_get_portfolio_cover_id( $post ) );
	$media  = $videos;

	if ( $cover && ! $videos ) {
		$media[] = $cover;
	}

	$image_ids = array_merge(
		fahar_theme_get_case_study_field( $post, 'gallery' ),
		fahar_theme_get_portfolio_stored_gallery_ids( $post ),
		fahar_theme_get_portfolio_builder_gallery_ids( $post ),
		fahar_theme_get_portfolio_content_image_ids( $post ),
		array( fahar_theme_get_portfolio_lightbox_image_id( $post ) )
	);

	foreach ( $image_ids as $image_id ) {
		$image = fahar_theme_build_portfolio_image_media( $image_id );

		// The poster is already on screen as the video's cover.
		if ( $image && ! ( $videos && $cover && $cover['id'] === $image['id'] ) ) {
			$media[] = $image;
		}
	}

	$media = fahar_theme_dedupe_portfolio_media( $media );

	return array_values( (array) apply_filters( 'fahar_theme_portfolio_media', $media, $post ) );
}

/**
 * Return every playable video of a portfolio item, in source priority order.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return array<int,array<string,mixed>>
 */
function fahar_theme_get_portfolio_video_media( $post = null ) {
	$post = fahar_theme_normalize_portfolio_post( $post );

	if ( ! $post ) {
		return array();
	}

	$video  = fahar_theme_build_portfolio_video_media( $post );
	$videos = array_merge(
		$video ? array( $video ) : array(),
		fahar_theme_get_portfolio_embedded_video_media( $post ),
		fahar_theme_get_portfolio_file_video_media( $post )
	);

	return fahar_theme_dedupe_portfolio_media( $videos );
}

/**
 * Determine whether a portfolio item carries a video anywhere in its media.
 *
 * Cheap enough per feed card: the query has already primed the post meta the
 * scanners read, and they only run pattern matches over it.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return bool
 */
function fahar_theme_portfolio_has_video( $post = null ) {
	$post = fahar_theme_normalize_portfolio_post( $post );

	if ( ! $post ) {
		return false;
	}

	return 'video' === fahar_theme_get_portfolio_type( $post ) || (bool) fahar_theme_get_portfolio_video_media( $post );
}

/**
 * Determine whether a portfolio item has more than one media entry.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @return bool
 */
function fahar_theme_has_portfolio_media_slider( $post = null ) {
	return count( fahar_theme_get_portfolio_media( $post ) ) > 1;
}

/**
 * Discover a per-post stored gallery without depending on the field name.
 *
 * The catalogue was imported in bulk, so a gallery may sit in plain post meta
 * under a name this theme does not own, with or without ACF's companion
 * `_<field_name>` reference. A value therefore qualifies structurally: it must
 * resolve to at least two verified image attachments, which a cover or single
 * image field never does. An ACF-backed match wins over a bare one when both
 * exist. Underscore-prefixed keys are skipped so large builder payloads such as
 * `_elementor_data` are never unserialized.
 *
 * @internal
 * @param WP_Post $post Portfolio post.
 * @return int[]
 */
function fahar_theme_get_portfolio_stored_gallery_ids( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return array();
	}

	$meta = get_post_meta( $post->ID );

	if ( ! is_array( $meta ) ) {
		return array();
	}

	$ignored = (array) apply_filters(
		'fahar_theme_portfolio_gallery_ignored_meta_keys',
		array_merge(
			array_values( fahar_theme_get_portfolio_meta_keys() ),
			array_values( fahar_theme_get_case_study_meta_keys() )
		)
	);

	$gallery           = array();
	$referenced_gallery = array();

	foreach ( $meta as $meta_key => $meta_values ) {
		$meta_key = (string) $meta_key;

		if ( '' === $meta_key || '_' === $meta_key[0] || ! isset( $meta_values[0] ) ) {
			continue;
		}

		if ( in_array( $meta_key, $ignored, true ) ) {
			continue;
		}

		$candidate = fahar_theme_normalize_image_attachment_ids( maybe_unserialize( $meta_values[0] ) );

		if ( count( $candidate ) < 2 ) {
			continue;
		}

		$field_reference = get_post_meta( $post->ID, '_' . $meta_key, true );
		$is_acf_field    = is_string( $field_reference ) && 0 === strpos( $field_reference, 'field_' );

		// The richest verified gallery wins: a field group can hold several image fields.
		if ( $is_acf_field && count( $candidate ) > count( $referenced_gallery ) ) {
			$referenced_gallery = $candidate;
		}

		if ( count( $candidate ) > count( $gallery ) ) {
			$gallery = $candidate;
		}
	}

	return $referenced_gallery ? $referenced_gallery : $gallery;
}

/**
 * Collect image attachments from the post's own page-builder gallery widgets.
 *
 * Elementor gallery widgets render their images as CSS background layers with
 * no <img> element, so neither a DOM scrape nor a meta scan can see them, yet
 * for most of this catalogue that widget is where the project photos actually
 * live. The builder's stored JSON is read for attachment IDs only — never for
 * markup — and every ID is verified against the media library before use.
 *
 * @internal
 * @param WP_Post $post Portfolio post.
 * @return int[]
 */
function fahar_theme_get_portfolio_builder_gallery_ids( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return array();
	}

	$builder_data = get_post_meta( $post->ID, '_elementor_data', true );

	if ( ! is_string( $builder_data ) || '' === $builder_data ) {
		return array();
	}

	$decoded = json_decode( $builder_data, true );

	if ( ! is_array( $decoded ) ) {
		return array();
	}

	$ids = array();
	fahar_theme_collect_builder_image_ids( $decoded, $ids );

	$gallery = array();

	foreach ( $ids as $candidate ) {
		$image_id = fahar_theme_normalize_image_attachment_id( $candidate );

		if ( $image_id && ! in_array( $image_id, $gallery, true ) ) {
			$gallery[] = $image_id;
		}
	}

	return $gallery;
}

/**
 * Walk decoded builder data and collect gallery and image widget attachment IDs.
 *
 * Only real media widgets are read, in document order: an Image widget's
 * picture and the items of Gallery, Image Gallery, Image Carousel and Media
 * Carousel. Other widgets that merely carry an `image` setting (image boxes,
 * call-to-action backgrounds, testimonials) are decoration and never become
 * slides. case-study.js removes exactly these widget types from the content.
 *
 * @internal
 * @param array $nodes     Decoded builder nodes.
 * @param int[] $collected Collected IDs, by reference.
 * @return void
 */
function fahar_theme_collect_builder_image_ids( $nodes, &$collected ) {
	$gallery_settings = array(
		'gallery'        => 'gallery',
		'image-gallery'  => 'wp_gallery',
		'image-carousel' => 'carousel',
		'media-carousel' => 'slides',
	);

	foreach ( $nodes as $node ) {
		if ( ! is_array( $node ) ) {
			continue;
		}

		$widget   = isset( $node['widgetType'] ) ? (string) $node['widgetType'] : '';
		$settings = isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : array();

		if ( 'image' === $widget && isset( $settings['image']['id'] ) ) {
			$collected[] = $settings['image']['id'];
		} elseif ( isset( $gallery_settings[ $widget ], $settings[ $gallery_settings[ $widget ] ] ) && is_array( $settings[ $gallery_settings[ $widget ] ] ) ) {
			foreach ( $settings[ $gallery_settings[ $widget ] ] as $item ) {
				// Media Carousel nests each picture under `image`; the others store it flat.
				if ( is_array( $item ) && isset( $item['image']['id'] ) ) {
					$collected[] = $item['image']['id'];
				} elseif ( is_array( $item ) && isset( $item['id'] ) ) {
					$collected[] = $item['id'];
				}
			}
		}

		if ( ! empty( $node['elements'] ) && is_array( $node['elements'] ) ) {
			fahar_theme_collect_builder_image_ids( $node['elements'], $collected );
		}
	}
}

/**
 * Normalize a stored value into a list of verified image attachment IDs.
 *
 * @internal
 * @param mixed $value Array, comma-separated string, or scalar ID.
 * @return int[]
 */
function fahar_theme_normalize_image_attachment_ids( $value ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}

	if ( is_scalar( $value ) ) {
		$value = array( $value );
	}

	if ( ! is_array( $value ) ) {
		return array();
	}

	$ids = array();

	foreach ( $value as $entry ) {
		// ACF returns arrays of attachment arrays when the field returns objects.
		if ( is_array( $entry ) && isset( $entry['ID'] ) ) {
			$entry = $entry['ID'];
		} elseif ( is_array( $entry ) && isset( $entry['id'] ) ) {
			$entry = $entry['id'];
		}

		if ( ! is_scalar( $entry ) ) {
			return array();
		}

		$image_id = fahar_theme_normalize_image_attachment_id( $entry );

		// A partially valid list means the field is not a gallery; reject it whole.
		if ( ! $image_id ) {
			return array();
		}

		$ids[] = $image_id;
	}

	return $ids;
}

/**
 * Build one image media entry from an attachment ID.
 *
 * @internal
 * @param mixed $attachment_id Possible image attachment ID.
 * @return array<string,mixed>|null
 */
function fahar_theme_build_portfolio_image_media( $attachment_id ) {
	$attachment_id = fahar_theme_normalize_image_attachment_id( $attachment_id );

	if ( ! $attachment_id ) {
		return null;
	}

	$url = wp_get_attachment_image_url( $attachment_id, 'full' );

	if ( ! $url ) {
		return null;
	}

	$metadata = wp_get_attachment_metadata( $attachment_id );

	return array(
		'type'     => 'image',
		'id'       => $attachment_id,
		'url'      => $url,
		'width'    => isset( $metadata['width'] ) ? absint( $metadata['width'] ) : 0,
		'height'   => isset( $metadata['height'] ) ? absint( $metadata['height'] ) : 0,
		'provider' => '',
		'embed'    => '',
	);
}

/**
 * Build the video media entry for a portfolio item.
 *
 * Only resolvable provider URLs become slides. Stored embed markup stays
 * untrusted and is left to the existing content rendering path.
 *
 * @internal
 * @param WP_Post $post Portfolio post.
 * @return array<string,mixed>|null
 */
function fahar_theme_build_portfolio_video_media( $post ) {
	$source = fahar_theme_get_portfolio_video_source( $post );

	if ( ! isset( $source['type'] ) || 'url' !== $source['type'] ) {
		return null;
	}

	$url = fahar_theme_normalize_http_url( $source['value'] );

	if ( ! $url ) {
		return null;
	}

	$provider = isset( $source['provider'] ) ? sanitize_key( (string) $source['provider'] ) : 'unknown';

	return array(
		'type'     => 'video',
		'id'       => 0,
		'url'      => $url,
		'embed'    => fahar_theme_get_portfolio_video_embed_url( $url, $provider ),
		'width'    => 0,
		'height'   => 0,
		'provider' => $provider,
	);
}

/**
 * Remove repeated media entries while preserving first-seen order.
 *
 * @internal
 * @param array<int,array<string,mixed>> $media Resolved media entries.
 * @return array<int,array<string,mixed>>
 */
function fahar_theme_dedupe_portfolio_media( $media ) {
	$seen   = array();
	$unique = array();

	foreach ( $media as $entry ) {
		if ( ! is_array( $entry ) || empty( $entry['type'] ) ) {
			continue;
		}

		if ( ! empty( $entry['id'] ) ) {
			$identity = (string) $entry['id'];
		} elseif ( ! empty( $entry['embed'] ) ) {
			$identity = (string) $entry['embed'];
		} else {
			$identity = isset( $entry['url'] ) ? (string) $entry['url'] : '';
		}

		$key = $entry['type'] . ':' . $identity;

		if ( isset( $seen[ $key ] ) ) {
			continue;
		}

		$seen[ $key ] = true;
		$unique[]     = $entry;
	}

	return $unique;
}

/**
 * Return the project's stored markup as one searchable string.
 *
 * Both the builder payload and the classic content are scanned, because a
 * project's media is as likely to sit in an Elementor text widget as in a
 * media widget. The builder stores JSON, so escaped slashes and HTML entities
 * are normalized once here rather than in every scanner.
 *
 * @internal
 * @param WP_Post $post Portfolio post.
 * @return string
 */
function fahar_theme_get_portfolio_media_haystack( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return '';
	}

	// Three scanners read the same payload, and a builder payload is large.
	static $haystacks = array();

	if ( ! isset( $haystacks[ $post->ID ] ) ) {
		$haystack = (string) get_post_meta( $post->ID, '_elementor_data', true ) . ' ' . (string) $post->post_content;

		if ( '' === trim( $haystack ) ) {
			$haystacks[ $post->ID ] = '';
		} else {
			// Builder payloads are JSON, so slashes arrive escaped.
			$haystack = str_replace( '\/', '/', $haystack );

			$haystacks[ $post->ID ] = html_entity_decode( $haystack, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
	}

	return $haystacks[ $post->ID ];
}

/**
 * Collect the project images written straight into its content.
 *
 * Many case studies lay their photography out inside a text widget rather than
 * an Image or Gallery widget, so the builder walk never sees it and the slider
 * ends up holding only the cover. WordPress marks every inserted image with a
 * `wp-image-<id>` class, which resolves to the attachment without trusting the
 * `src` — useful here, where content URLs point at a second domain.
 *
 * Small pictures are skipped: an inline logo or badge is decoration, not a
 * slide. The threshold is the long edge, in pixels.
 *
 * @internal
 * @param WP_Post $post Portfolio post.
 * @return int[]
 */
function fahar_theme_get_portfolio_content_image_ids( $post ) {
	$haystack = fahar_theme_get_portfolio_media_haystack( $post );

	if ( '' === $haystack || ! preg_match_all( '/wp-image-(\d+)/i', $haystack, $matches ) ) {
		return array();
	}

	$minimum = absint( apply_filters( 'fahar_theme_portfolio_content_image_min_size', 480, $post ) );
	$images  = array();

	foreach ( $matches[1] as $candidate ) {
		$image_id = fahar_theme_normalize_image_attachment_id( $candidate );

		if ( ! $image_id || in_array( $image_id, $images, true ) ) {
			continue;
		}

		$metadata = wp_get_attachment_metadata( $image_id );
		$long     = max(
			isset( $metadata['width'] ) ? absint( $metadata['width'] ) : 0,
			isset( $metadata['height'] ) ? absint( $metadata['height'] ) : 0
		);

		// An attachment with no stored dimensions still counts; only a known-small one is dropped.
		if ( $long && $long < $minimum ) {
			continue;
		}

		$images[] = $image_id;
	}

	return $images;
}

/**
 * Resolve self-hosted videos carried by the project's own content.
 *
 * A `[video]` shortcode, or a bare `<video>`/`<source>`, is a project film just
 * as much as an Aparat embed is, but it has no provider to rebuild a frame
 * from. The file URL becomes the slide and the slider plays it natively.
 *
 * @internal
 * @param WP_Post $post Portfolio post.
 * @return array<int,array<string,mixed>>
 */
function fahar_theme_get_portfolio_file_video_media( $post ) {
	$haystack = fahar_theme_get_portfolio_media_haystack( $post );

	if ( '' === $haystack ) {
		return array();
	}

	/*
	 * Only formats a browser plays inline. The provider scanners own everything
	 * with a player behind it; this is the plain file case.
	 */
	$extensions = (array) apply_filters( 'fahar_theme_portfolio_video_file_extensions', array( 'mp4', 'm4v', 'webm', 'ogv' ), $post );
	$extensions = array_filter( array_map( 'sanitize_key', $extensions ) );

	if ( ! $extensions ) {
		return array();
	}

	$pattern = '#https?://[^\s<>"\\\\]+\.(?:' . implode( '|', array_map( 'preg_quote', $extensions ) ) . ')(?:\?[^\s<>"\\\\]*)?#iu';

	if ( ! preg_match_all( $pattern, $haystack, $matches ) ) {
		return array();
	}

	$media = array();
	$seen  = array();

	foreach ( $matches[0] as $candidate ) {
		// The shortcode player appends a cache-buster; the same file must not become two slides.
		$url = fahar_theme_normalize_http_url( remove_query_arg( '_', $candidate ) );

		if ( ! $url || isset( $seen[ $url ] ) ) {
			continue;
		}

		$seen[ $url ] = true;
		$media[]      = array(
			'type'     => 'video',
			'id'       => 0,
			'url'      => $url,
			'embed'    => '',
			'width'    => 0,
			'height'   => 0,
			'provider' => 'file',
		);
	}

	return $media;
}

/**
 * Resolve provider videos embedded in the project's own content.
 *
 * Most video projects here carry an Aparat player as a `<script>` inside a
 * text widget, so nothing exists in the DOM until that script runs and the
 * stored video URL meta is empty. Rather than waiting for the provider or
 * echoing stored markup, the provider's own identifier is read out of the
 * builder payload and a frame URL is rebuilt from it.
 *
 * @internal
 * @param WP_Post $post Portfolio post.
 * @return array<int,array<string,mixed>>
 */
function fahar_theme_get_portfolio_embedded_video_media( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return array();
	}

	$haystack = fahar_theme_get_portfolio_media_haystack( $post );

	if ( '' === $haystack ) {
		return array();
	}

	$patterns = array(
		'aparat'  => array(
			'#aparat\.com/video/video/embed/videohash/([A-Za-z0-9]+)#i',
			'#aparat\.com/embed/([A-Za-z0-9]+)#i',
			'#aparat\.com/v/([A-Za-z0-9]+)#i',
		),
		'youtube' => array(
			'#youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{6,})#i',
			'#youtu\.be/([A-Za-z0-9_-]{6,})#i',
			'#youtube\.com/watch\?v=([A-Za-z0-9_-]{6,})#i',
		),
		'vimeo'   => array(
			'#player\.vimeo\.com/video/(\d+)#i',
			'#vimeo\.com/(\d+)#i',
		),
	);

	$media = array();
	$seen  = array();

	foreach ( $patterns as $provider => $provider_patterns ) {
		foreach ( $provider_patterns as $pattern ) {
			if ( ! preg_match_all( $pattern, $haystack, $matches ) ) {
				continue;
			}

			foreach ( $matches[1] as $identifier ) {
				$key = $provider . ':' . $identifier;

				if ( isset( $seen[ $key ] ) ) {
					continue;
				}

				$seen[ $key ] = true;
				$watch_url    = fahar_theme_get_portfolio_video_watch_url( $identifier, $provider );
				$embed_url    = fahar_theme_get_portfolio_video_embed_url( $watch_url, $provider );

				if ( ! $embed_url ) {
					continue;
				}

				$media[] = array(
					'type'     => 'video',
					'id'       => 0,
					'url'      => $watch_url,
					'embed'    => $embed_url,
					'width'    => 0,
					'height'   => 0,
					'provider' => $provider,
				);
			}
		}
	}

	return $media;
}

/**
 * Rebuild a provider watch URL from a bare video identifier.
 *
 * @internal
 * @param string $identifier Provider video hash or ID.
 * @param string $provider   Normalized provider slug.
 * @return string
 */
function fahar_theme_get_portfolio_video_watch_url( $identifier, $provider ) {
	switch ( $provider ) {
		case 'aparat':
			return 'https://www.aparat.com/v/' . $identifier;

		case 'youtube':
			return 'https://www.youtube.com/watch?v=' . $identifier;

		case 'vimeo':
			return 'https://vimeo.com/' . $identifier;
	}

	return '';
}

/**
 * Build a provider embed URL for a portfolio video.
 *
 * Returns an empty string for providers with no known frame endpoint so the
 * caller can fall back to a plain link instead of guessing a URL.
 *
 * @param string $url      Provider watch URL.
 * @param string $provider Normalized provider slug.
 * @return string
 */
function fahar_theme_get_portfolio_video_embed_url( $url, $provider ) {
	$url = fahar_theme_normalize_http_url( $url );

	if ( ! $url ) {
		return '';
	}

	$parts = wp_parse_url( $url );
	$path  = isset( $parts['path'] ) ? trim( $parts['path'], '/' ) : '';
	$query = array();

	if ( isset( $parts['query'] ) ) {
		wp_parse_str( $parts['query'], $query );
	}

	$segments = $path ? explode( '/', $path ) : array();

	switch ( sanitize_key( (string) $provider ) ) {
		case 'youtube':
			$video_id = isset( $query['v'] ) ? (string) $query['v'] : '';

			if ( ! $video_id && $segments ) {
				// youtu.be/ID and youtube.com/embed/ID both end in the ID.
				$video_id = (string) end( $segments );
			}

			$video_id = preg_replace( '/[^A-Za-z0-9_-]/', '', $video_id );

			return $video_id ? 'https://www.youtube-nocookie.com/embed/' . $video_id : '';

		case 'vimeo':
			$video_id = '';

			foreach ( array_reverse( $segments ) as $segment ) {
				if ( ctype_digit( $segment ) ) {
					$video_id = $segment;
					break;
				}
			}

			return $video_id ? 'https://player.vimeo.com/video/' . $video_id : '';

		case 'aparat':
			$video_hash = '';

			foreach ( $segments as $index => $segment ) {
				if ( 'v' === $segment && isset( $segments[ $index + 1 ] ) ) {
					$video_hash = $segments[ $index + 1 ];
					break;
				}
			}

			$video_hash = preg_replace( '/[^A-Za-z0-9_-]/', '', $video_hash );

			return $video_hash ? 'https://www.aparat.com/video/video/embed/videohash/' . $video_hash . '/vt/frame' : '';
	}

	return '';
}
