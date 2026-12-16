<?php
/**
 * Content importer: turns content/manifest.json + content/*.html into WordPress pages, posts
 * and the homepage tool entry, with Rank Math meta, categories, tags and featured images.
 *
 * The content files are plain HTML. This converts each top-level element into the matching
 * block so editors get normal, editable blocks:
 *   p → paragraph · h2/h3 → heading · ul/ol → list · figure.wp-block-table → table
 *   <p>[shortcode]</p> → shortcode · section.faq (h3 question + answer elements) → Rank Math
 *   FAQ block · div.tt-tool-intro and anything else → custom HTML block.
 *
 * Re-running updates existing entries in place (matched by slug and post type).
 * Dev-only here (run by dev/setup-site.php); the same file is used for the content export.
 *
 * @package timetools-dev
 */

/**
 * Inner HTML of a DOM node.
 *
 * @param DOMNode $node Node.
 * @return string
 */
function timetools_import_inner( DOMNode $node ) {
	$html = '';
	foreach ( $node->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$html .= $node->ownerDocument->saveHTML( $child ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}
	return trim( $html );
}

/**
 * Block-serialises a list element (modern list + list-item blocks).
 *
 * @param DOMElement $list ul or ol.
 * @return string
 */
function timetools_import_list( DOMElement $list ) {
	$ordered = 'ol' === $list->tagName; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	$items   = '';
	foreach ( $list->childNodes as $li ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		if ( $li instanceof DOMElement && 'li' === $li->tagName ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$items .= '<!-- wp:list-item --><li>' . timetools_import_inner( $li ) . '</li><!-- /wp:list-item -->';
		}
	}
	$tag = $ordered ? 'ol' : 'ul';
	return '<!-- wp:list' . ( $ordered ? ' {"ordered":true}' : '' ) . ' --><' . $tag . ' class="wp-block-list">' . $items . '</' . $tag . '><!-- /wp:list -->';
}

/**
 * Rank Math FAQ block from a section.faq element.
 *
 * @param DOMElement $section The FAQ section.
 * @param string     $slug    Page slug (for stable ids).
 * @return string
 */
function timetools_import_faq( DOMElement $section, $slug ) {
	$qa      = array();
	$current = null;
	foreach ( $section->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		if ( ! $child instanceof DOMElement ) {
			continue;
		}
		if ( 'h3' === $child->tagName ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$qa[]    = array(
				'q' => trim( $child->textContent ), // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				'a' => '',
			);
			$current = count( $qa ) - 1;
		} elseif ( null !== $current ) {
			$qa[ $current ]['a'] .= $child->ownerDocument->saveHTML( $child ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}
	}
	$questions = array();
	$items     = '';
	foreach ( $qa as $i => $pair ) {
		$id          = 'faq-' . $slug . '-' . ( $i + 1 );
		$answer      = trim( $pair['a'] );
		$questions[] = array(
			'id'      => $id,
			'title'   => $pair['q'],
			'content' => $answer,
			'visible' => true,
		);
		$items      .= '<div id="' . esc_attr( $id ) . '" class="rank-math-list-item"><h3 class="rank-math-question ">' . esc_html( $pair['q'] ) . '</h3><div class="rank-math-answer ">' . $answer . '</div></div>';
	}
	return '<!-- wp:rank-math/faq-block ' . wp_json_encode( array( 'questions' => $questions ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . ' --><div id="rank-math-faq" class="rank-math-block"><div class="rank-math-list ">' . $items . '</div></div><!-- /wp:rank-math/faq-block -->';
}

/**
 * Converts a content file's HTML to block markup.
 *
 * @param string $html Content HTML.
 * @param string $slug Entry slug.
 * @return string
 */
function timetools_import_to_blocks( $html, $slug ) {
	$doc = new DOMDocument();
	libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8" ?><div id="tt-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	$root = $doc->getElementById( 'tt-root' );
	$out  = '';
	foreach ( $root->childNodes as $node ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		if ( ! $node instanceof DOMElement ) {
			continue;
		}
		$tag   = $node->tagName; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$class = $node->getAttribute( 'class' );
		$inner = timetools_import_inner( $node );
		if ( 'p' === $tag && preg_match( '/^\[[a-z_]+[^\]]*\]$/', $inner ) ) {
			$out .= '<!-- wp:shortcode -->' . $inner . '<!-- /wp:shortcode -->';
		} elseif ( 'p' === $tag && '' === $class ) {
			$out .= '<!-- wp:paragraph --><p>' . $inner . '</p><!-- /wp:paragraph -->';
		} elseif ( 'h2' === $tag || 'h3' === $tag ) {
			$attrs = 'h3' === $tag ? ' {"level":3}' : '';
			$out  .= '<!-- wp:heading' . $attrs . ' --><' . $tag . ' class="wp-block-heading">' . $inner . '</' . $tag . '><!-- /wp:heading -->';
		} elseif ( ( 'ul' === $tag || 'ol' === $tag ) && '' === $class ) {
			$out .= timetools_import_list( $node );
		} elseif ( 'figure' === $tag && false !== strpos( $class, 'wp-block-table' ) ) {
			$extra = trim( str_replace( 'wp-block-table', '', $class ) );
			$attrs = array( 'hasFixedLayout' => false );
			if ( '' !== $extra ) {
				$attrs['className'] = $extra;
			}
			$out .= '<!-- wp:table ' . wp_json_encode( $attrs ) . ' --><figure class="wp-block-table' . ( $extra ? ' ' . esc_attr( $extra ) : '' ) . '">' . $inner . '</figure><!-- /wp:table -->';
		} elseif ( 'section' === $tag && 'faq' === $class ) {
			$out .= timetools_import_faq( $node, $slug );
		} else {
			$out .= '<!-- wp:html -->' . $doc->saveHTML( $node ) . '<!-- /wp:html -->';
		}
	}
	return $out;
}

/**
 * Creates or replaces a featured image from content/images/<name>.webp.
 *
 * @param string $dir     Content directory.
 * @param string $name    Image name.
 * @param array  $meta    alt, title, caption.
 * @param int    $post_id Parent post.
 * @return int Attachment ID or 0.
 */
function timetools_import_image( $dir, $name, array $meta, $post_id ) {
	$src = $dir . '/images/' . $name . '.webp';
	if ( ! file_exists( $src ) ) {
		return 0;
	}
	$existing = get_posts(
		array(
			'post_type'   => 'attachment',
			'name'        => $name,
			'numberposts' => 1,
			'post_status' => 'inherit',
		)
	);
	if ( $existing ) {
		$att = $existing[0]->ID;
	} else {
		$upload = wp_upload_dir();
		$file   = trailingslashit( $upload['path'] ) . $name . '.webp';
		copy( $src, $file );
		$att = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/webp',
				'post_name'      => $name,
				'post_title'     => $meta['title'],
				'post_excerpt'   => $meta['caption'],
				'post_content'   => $meta['caption'],
				'post_status'    => 'inherit',
			),
			$file,
			$post_id
		);
		if ( ! $att || is_wp_error( $att ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $file ) );
	}
	update_post_meta( $att, '_wp_attachment_image_alt', $meta['alt'] );
	return (int) $att;
}

/**
 * Imports every entry in the manifest.
 *
 * @param string $dir Content directory (holds manifest.json).
 * @return string[] Report lines.
 */
function timetools_import_content( $dir ) {
	$report   = array();
	$manifest = json_decode( (string) file_get_contents( $dir . '/manifest.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! is_array( $manifest ) ) {
		return array( 'content: manifest.json missing or invalid' );
	}
	foreach ( $manifest['entries'] as $entry ) {
		if ( 'timetools_tool' === $entry['type'] && ! post_type_exists( 'timetools_tool' ) ) {
			$report[] = "content: skipped {$entry['slug']} (tool post type not registered)";
			continue;
		}
		$html = (string) file_get_contents( $dir . '/' . $entry['file'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		// Internal links are written root-relative in the files; WordPress decides the real URL.
		$html = preg_replace( '#href="/(?!/)#', 'href="' . esc_url( home_url( '/' ) ), $html );
		$body = timetools_import_to_blocks( $html, $entry['slug'] );
		$args = array(
			'post_type'    => $entry['type'],
			'post_name'    => $entry['slug'],
			'post_title'   => $entry['title'],
			'post_content' => $body,
			'post_excerpt' => isset( $entry['excerpt'] ) ? $entry['excerpt'] : '',
			'post_status'  => 'publish',
			'post_author'  => 1,
		);
		$existing = get_page_by_path( $entry['slug'], OBJECT, $entry['type'] );
		if ( $existing ) {
			$args['ID'] = $existing->ID;
			$id         = wp_update_post( wp_slash( $args ), true );
		} else {
			$id = wp_insert_post( wp_slash( $args ), true );
		}
		if ( is_wp_error( $id ) ) {
			$report[] = "content: FAILED {$entry['slug']}: " . $id->get_error_message();
			continue;
		}
		update_post_meta( $id, 'rank_math_title', $entry['seo']['title'] . ' %sep% %sitename%' );
		update_post_meta( $id, 'rank_math_description', $entry['seo']['description'] );
		update_post_meta( $id, 'rank_math_focus_keyword', $entry['seo']['focus'] );
		if ( ! empty( $entry['category'] ) ) {
			$term = get_term_by( 'slug', $entry['category'], 'category' );
			if ( $term ) {
				wp_set_post_categories( $id, array( $term->term_id ) );
			}
		}
		if ( ! empty( $entry['tags'] ) ) {
			wp_set_post_tags( $id, $entry['tags'] );
		}
		if ( ! empty( $entry['image'] ) && isset( $manifest['images'][ $entry['image'] ] ) ) {
			$att = timetools_import_image( $dir, $entry['image'], $manifest['images'][ $entry['image'] ], $id );
			if ( $att ) {
				set_post_thumbnail( $id, $att );
			}
		}
		if ( ! empty( $entry['tool'] ) ) {
			update_post_meta( $id, '_timetools_tool_key', $entry['tool'] );
		}
		if ( ! empty( $entry['front'] ) ) {
			update_option( 'timetools_front_tool', $id );
			update_option( 'show_on_front', 'page' );
		}
		$report[] = ( $existing ? 'content: updated ' : 'content: created ' ) . "{$entry['type']} /{$entry['slug']}/";
	}
	return $report;
}
