<?php
/**
 * Launch content: installs the site's Phase 1 pages, posts and homepage tool entry from
 * launch-content/ (manifest.json + one HTML file per entry + WebP images), with Rank Math
 * title, description, focus keyword and schema, categories, tags and featured images.
 *
 * Tools → Launch content runs it in "missing" mode: it creates only entries whose slug does
 * not exist yet and never changes or deletes anything already on the site. The dev site setup
 * runs it in "update" mode, which rewrites the entries in place from the files.
 *
 * Content files are plain HTML; each top-level element becomes the matching editable block:
 *   p → paragraph · h2/h3 → heading · ul/ol → list · figure.wp-block-table → table
 *   <p>[shortcode]</p> → shortcode · section.faq (h3 question + answer elements) → Rank Math
 *   FAQ block · anything else (e.g. div.tt-tool-intro) → custom HTML block.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inner HTML of a DOM node.
 *
 * @param DOMNode $node Node.
 * @return string
 */
function timetools_core_launch_inner( DOMNode $node ) {
	$html = '';
	foreach ( $node->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$html .= $node->ownerDocument->saveHTML( $child ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}
	return trim( $html );
}

/**
 * Block-serialises a list element (modern list + list-item blocks).
 *
 * @param DOMElement $element ul or ol.
 * @return string
 */
function timetools_core_launch_list( DOMElement $element ) {
	$ordered = 'ol' === $element->tagName; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	$items   = '';
	foreach ( $element->childNodes as $li ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		if ( $li instanceof DOMElement && 'li' === $li->tagName ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$items .= '<!-- wp:list-item --><li>' . timetools_core_launch_inner( $li ) . '</li><!-- /wp:list-item -->';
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
function timetools_core_launch_faq( DOMElement $section, $slug ) {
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
 * @param string        $html     Content HTML.
 * @param string        $slug     Entry slug.
 * @param callable|null $image_cb Returns an attachment ID for an image name (in-content images).
 * @return string
 */
function timetools_core_launch_to_blocks( $html, $slug, $image_cb = null ) {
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
		$inner = timetools_core_launch_inner( $node );
		if ( 'p' === $tag && preg_match( '/^\[[a-z_]+[^\]]*\]$/', $inner ) ) {
			$out .= '<!-- wp:shortcode -->' . $inner . '<!-- /wp:shortcode -->';
		} elseif ( 'p' === $tag && '' === $class ) {
			$out .= '<!-- wp:paragraph --><p>' . $inner . '</p><!-- /wp:paragraph -->';
		} elseif ( 'h2' === $tag || 'h3' === $tag ) {
			$attrs = 'h3' === $tag ? ' {"level":3}' : '';
			$out  .= '<!-- wp:heading' . $attrs . ' --><' . $tag . ' class="wp-block-heading">' . $inner . '</' . $tag . '><!-- /wp:heading -->';
		} elseif ( ( 'ul' === $tag || 'ol' === $tag ) && '' === $class ) {
			$out .= timetools_core_launch_list( $node );
		} elseif ( 'figure' === $tag && false !== strpos( $class, 'wp-block-table' ) ) {
			$extra = trim( str_replace( 'wp-block-table', '', $class ) );
			$attrs = array( 'hasFixedLayout' => false );
			if ( '' !== $extra ) {
				$attrs['className'] = $extra;
			}
			$out .= '<!-- wp:table ' . wp_json_encode( $attrs ) . ' --><figure class="wp-block-table' . ( $extra ? ' ' . esc_attr( $extra ) : '' ) . '">' . $inner . '</figure><!-- /wp:table -->';
		} elseif ( 'figure' === $tag && 'wp-block-image' === $class && $node->getAttribute( 'data-image' ) && $image_cb ) {
			$att = (int) call_user_func( $image_cb, $node->getAttribute( 'data-image' ) );
			if ( $att ) {
				$alt     = (string) get_post_meta( $att, '_wp_attachment_image_alt', true );
				$caption = wp_get_attachment_caption( $att );
				$out    .= '<!-- wp:image {"id":' . $att . ',"sizeSlug":"large","linkDestination":"none"} --><figure class="wp-block-image size-large"><img src="' . esc_url( (string) wp_get_attachment_image_url( $att, 'large' ) ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . $att . '"/>' . ( $caption ? '<figcaption class="wp-element-caption">' . esc_html( $caption ) . '</figcaption>' : '' ) . '</figure><!-- /wp:image -->';
			}
		} elseif ( 'section' === $tag && 'faq' === $class ) {
			$out .= timetools_core_launch_faq( $node, $slug );
		} else {
			$out .= '<!-- wp:html -->' . $doc->saveHTML( $node ) . '<!-- /wp:html -->';
		}
	}
	return $out;
}

/**
 * Creates (once) a media item from launch-content/images/<name>.webp.
 *
 * @param string $dir     Content directory.
 * @param string $name    Image name.
 * @param array  $meta    alt, title, caption.
 * @param int    $post_id Parent post.
 * @return int Attachment ID or 0.
 */
function timetools_core_launch_image( $dir, $name, array $meta, $post_id ) {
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
		clearstatcache();
		wp_mkdir_p( $upload['path'] );
		$file = trailingslashit( $upload['path'] ) . $name . '.webp';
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
 * Reads the launch manifest.
 *
 * @return array|null
 */
function timetools_core_launch_manifest() {
	$file = TIMETOOLS_CORE_DIR . 'launch-content/manifest.json';
	if ( ! is_readable( $file ) ) {
		return null;
	}
	$manifest = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	return ( is_array( $manifest ) && isset( $manifest['entries'] ) ) ? $manifest : null;
}

/**
 * The existing post for a manifest entry, if any (any status except trash).
 *
 * @param array $entry Manifest entry.
 * @return WP_Post|null
 */
function timetools_core_launch_existing( array $entry ) {
	// Tool entries share /slug/ URLs with pages and posts: any of them counts as existing.
	$types = 'timetools_tool' === $entry['type'] ? array( 'timetools_tool', 'page', 'post' ) : array( $entry['type'] );
	foreach ( $types as $type ) {
		$post = get_page_by_path( $entry['slug'], OBJECT, $type );
		if ( $post && 'trash' !== $post->post_status ) {
			return $post;
		}
	}
	return null;
}

/**
 * Whether an existing post may be replaced in "missing" mode. Only WordPress's own unpublished
 * Privacy Policy draft qualifies: it is a placeholder, never live, and this content replaces it.
 *
 * @param WP_Post $post Existing post.
 * @return bool
 */
function timetools_core_launch_is_placeholder( WP_Post $post ) {
	return 'publish' !== $post->post_status && (int) get_option( 'wp_page_for_privacy_policy' ) === (int) $post->ID;
}

/**
 * Rank Math schema for an entry: Software Application for tool pages, Article for the guide,
 * or no default schema (plain WebPage). All of it stays editable in Rank Math's Schema tab.
 *
 * @param int   $id    Post ID.
 * @param array $entry Manifest entry.
 */
function timetools_core_launch_schema( $id, array $entry ) {
	if ( empty( $entry['schema'] ) ) {
		return;
	}
	foreach ( array( 'SoftwareApplication', 'Article' ) as $type ) {
		delete_post_meta( $id, 'rank_math_schema_' . $type );
	}
	delete_post_meta( $id, 'rank_math_rich_snippet' );
	$metadata = array(
		'type'      => 'template',
		'isPrimary' => 1,
		'shortcode' => 's-' . md5( 'timetools-' . $entry['slug'] ),
	);
	if ( 'software' === $entry['schema'] ) {
		$metadata['title'] = 'Software Application';
		update_post_meta(
			$id,
			'rank_math_schema_SoftwareApplication',
			array(
				'@type'               => 'SoftwareApplication',
				'metadata'            => $metadata,
				'name'                => isset( $entry['app'] ) ? $entry['app'] : $entry['title'],
				'description'         => '%seo_description%',
				'url'                 => '%url%',
				'applicationCategory' => 'BusinessApplication',
				'operatingSystem'     => 'Any (runs in a web browser)',
				'offers'              => array(
					'@type'         => 'Offer',
					'price'         => '0',
					'priceCurrency' => 'USD',
				),
			)
		);
	} elseif ( 'article' === $entry['schema'] ) {
		$metadata['title'] = 'Article';
		update_post_meta(
			$id,
			'rank_math_schema_Article',
			array(
				'@type'         => 'Article',
				'metadata'      => $metadata,
				'headline'      => '%seo_title%',
				'description'   => '%seo_description%',
				'datePublished' => '%date(Y-m-dTH:i:sP)%',
				'dateModified'  => '%modified(Y-m-dTH:i:sP)%',
				'author'        => array(
					'@type' => 'Person',
					'name'  => '%name%',
				),
			)
		);
	} elseif ( 'none' === $entry['schema'] ) {
		update_post_meta( $id, 'rank_math_rich_snippet', 'off' );
	}
}

/**
 * The block content of one manifest entry, built from its launch-content file.
 *
 * @param array $entry    Manifest entry.
 * @param array $manifest Whole manifest (images).
 * @return string
 */
function timetools_core_launch_body( array $entry, array $manifest ) {
	if ( empty( $entry['file'] ) ) {
		return '';
	}
	$dir  = TIMETOOLS_CORE_DIR . 'launch-content';
	$html = (string) file_get_contents( $dir . '/' . basename( $entry['file'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	// Internal links are written root-relative in the files; WordPress decides the real URL.
	$html   = preg_replace( '#href="/(?!/)#', 'href="' . esc_url( home_url( '/' ) ), $html );
	$images = isset( $manifest['images'] ) ? $manifest['images'] : array();
	return timetools_core_launch_canonical(
		timetools_core_launch_to_blocks(
			$html,
			$entry['slug'],
			function ( $name ) use ( $dir, $images ) {
				return isset( $images[ $name ] ) ? timetools_core_launch_image( $dir, $name, $images[ $name ], 0 ) : 0;
			}
		)
	);
}

/**
 * Block markup in WordPress's own serialization (attribute JSON escaped the way the editor and
 * every save write it), so a page saved again without changes still compares equal.
 *
 * @param string $content Block markup.
 * @return string
 */
function timetools_core_launch_canonical( $content ) {
	return trim( serialize_blocks( parse_blocks( (string) $content ) ) );
}

/**
 * Whether stored content is the same as shipped content, however WordPress re-saved it.
 *
 * @param string $stored  Content on the site.
 * @param string $shipped Content built from launch-content/.
 * @return bool
 */
function timetools_core_launch_same( $stored, $shipped ) {
	return timetools_core_launch_canonical( $stored ) === timetools_core_launch_canonical( $shipped ) || timetools_core_launch_fingerprint( $stored ) === timetools_core_launch_fingerprint( $shipped );
}

/**
 * Fingerprint of a post's content as the launch installer wrote it. A later plugin version
 * may refresh the content only while it still matches (nobody has edited it).
 *
 * @param int $id Post ID.
 */
function timetools_core_launch_remember( $id ) {
	update_post_meta( $id, '_timetools_launch_hash', timetools_core_launch_fingerprint( get_post_field( 'post_content', $id, 'raw' ) ) );
}

/**
 * A fingerprint that stays the same when WordPress saves the same content again: block
 * attributes in WordPress's serialization, HTML as the post filter (kses) writes it.
 *
 * @param string $content Block markup.
 * @return string
 */
function timetools_core_launch_fingerprint( $content ) {
	return md5( timetools_core_launch_canonical( wp_kses_post( (string) $content ) ) );
}

/**
 * Whether a post still holds the content the installer last wrote (its fingerprint). Accepts
 * fingerprints of the raw text (plugin 1.5.0 and earlier) and of the normalized form.
 *
 * @param WP_Post $post Post.
 * @param string  $hash Stored fingerprint.
 * @return bool
 */
function timetools_core_launch_matches_hash( WP_Post $post, $hash ) {
	return timetools_core_launch_fingerprint( $post->post_content ) === $hash || md5( (string) $post->post_content ) === $hash;
}

/**
 * Creates or rewrites one manifest entry with its content, SEO fields, schema, terms, image and
 * tool settings.
 *
 * @param array        $entry    Manifest entry.
 * @param int          $order    Menu order.
 * @param WP_Post|null $existing Existing post to rewrite, or null to create.
 * @param array        $manifest Whole manifest (images, groups).
 * @param string       $status   Post status for a new entry ("publish" or "draft").
 * @param bool         $update   Whether site settings (homepage, posts page) may be changed.
 * @return int|WP_Error Post ID.
 */
function timetools_core_launch_write_entry( array $entry, $order, $existing, array $manifest, $status = 'publish', $update = false ) {
	$dir  = TIMETOOLS_CORE_DIR . 'launch-content';
	$body = timetools_core_launch_body( $entry, $manifest );
	$args = array(
		'post_type'    => $entry['type'],
		'post_name'    => $entry['slug'],
		'post_title'   => $entry['title'],
		'post_content' => $body,
		'post_excerpt' => isset( $entry['excerpt'] ) ? $entry['excerpt'] : '',
		'post_status'  => $status,
		'menu_order'   => (int) $order,
		'post_author'  => get_current_user_id() ? get_current_user_id() : 1,
	);
	if ( $existing ) {
		$args['ID'] = $existing->ID;
		unset( $args['post_author'] );
		$id = wp_update_post( wp_slash( $args ), true );
	} else {
		$id = wp_insert_post( wp_slash( $args ), true );
	}
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	timetools_core_launch_remember( $id );

	if ( ! empty( $entry['seo'] ) ) {
		update_post_meta( $id, 'rank_math_title', $entry['seo']['title'] . ' %sep% %sitename%' );
		update_post_meta( $id, 'rank_math_description', $entry['seo']['description'] );
		update_post_meta( $id, 'rank_math_focus_keyword', $entry['seo']['focus'] );
	}
	timetools_core_launch_schema( $id, $entry );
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
		$att = timetools_core_launch_image( $dir, $entry['image'], $manifest['images'][ $entry['image'] ], $id );
		if ( $att ) {
			set_post_thumbnail( $id, $att );
		}
	}
	if ( ! empty( $entry['tool'] ) ) {
		update_post_meta( $id, '_timetools_tool_key', sanitize_key( $entry['tool'] ) );
	}
	if ( 'timetools_tool' === $entry['type'] ) {
		timetools_core_launch_listing( $id, $entry, $manifest );
	}
	if ( 'publish' !== $status ) {
		return $id; // Drafts never change site settings.
	}
	if ( ! empty( $entry['front'] ) && ( $update || ! get_option( 'timetools_front_tool' ) ) ) {
		update_option( 'timetools_front_tool', $id );
		update_option( 'show_on_front', 'page' );
	}
	if ( isset( $entry['role'] ) && 'posts_page' === $entry['role'] && ( $update || ! get_option( 'page_for_posts' ) ) ) {
		update_option( 'page_for_posts', $id );
	}
	if ( 'privacy-policy' === $entry['slug'] ) {
		update_option( 'wp_page_for_privacy_policy', $id );
	}
	return $id;
}

/**
 * Tool groups from the manifest: created when missing (existing groups are never changed).
 *
 * @param array $manifest Manifest.
 * @return string[] Report lines.
 */
function timetools_core_launch_groups( array $manifest ) {
	$report = array();
	if ( ! taxonomy_exists( 'timetools_tool_group' ) ) {
		return $report;
	}
	foreach ( (array) ( isset( $manifest['toolGroups'] ) ? $manifest['toolGroups'] : array() ) as $slug => $group ) {
		if ( term_exists( $slug, 'timetools_tool_group' ) ) {
			continue;
		}
		$term = wp_insert_term(
			$group['name'],
			'timetools_tool_group',
			array(
				'slug'        => $slug,
				'description' => isset( $group['description'] ) ? $group['description'] : '',
			)
		);
		if ( ! is_wp_error( $term ) ) {
			update_term_meta( (int) $term['term_id'], 'timetools_order', isset( $group['order'] ) ? (int) $group['order'] : 0 );
			/* translators: %s: group name. */
			$report[] = sprintf( __( 'Created tool group: %s', 'timetools-core' ), $group['name'] );
		}
	}
	return $report;
}

/**
 * A tool entry's listing fields from the manifest: group, icon, card description, sort, Popular.
 *
 * @param int   $id       Post ID.
 * @param array $entry    Manifest entry.
 * @param array $manifest Manifest.
 */
function timetools_core_launch_listing( $id, array $entry, array $manifest ) {
	timetools_core_launch_groups( $manifest );
	if ( ! empty( $entry['group'] ) ) {
		$term = get_term_by( 'slug', $entry['group'], 'timetools_tool_group' );
		if ( $term ) {
			wp_set_object_terms( $id, array( (int) $term->term_id ), 'timetools_tool_group' );
		}
	}
	if ( isset( $entry['icon'] ) ) {
		update_post_meta( $id, '_timetools_icon', timetools_core_sanitize_tool_icon( $entry['icon'] ) );
	}
	if ( isset( $entry['card'] ) ) {
		update_post_meta( $id, '_timetools_card_desc', sanitize_text_field( $entry['card'] ) );
	}
	if ( isset( $entry['sort'] ) ) {
		update_post_meta( $id, '_timetools_sort', (int) $entry['sort'] );
	}
	if ( isset( $entry['popular'] ) ) {
		update_post_meta( $id, '_timetools_popular', (bool) $entry['popular'] );
	}
}

/**
 * Creates (once) a media item from a brand PNG shipped with the theme.
 *
 * @param string $src  Absolute file path.
 * @param string $name Media slug.
 * @param string $alt  Alt text.
 * @return int Attachment ID or 0.
 */
function timetools_core_launch_brand_image( $src, $name, $alt ) {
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
		return (int) $existing[0]->ID;
	}
	$upload = wp_upload_dir();
	clearstatcache(); // The month folder may be gone if its last file was just deleted.
	wp_mkdir_p( $upload['path'] );
	$file = trailingslashit( $upload['path'] ) . $name . '.png';
	if ( ! copy( $src, $file ) ) {
		return 0;
	}
	$att = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/png',
			'post_name'      => $name,
			'post_title'     => $alt,
			'post_status'    => 'inherit',
		),
		$file
	);
	if ( ! $att || is_wp_error( $att ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $file ) );
	update_post_meta( $att, '_wp_attachment_image_alt', $alt );
	return (int) $att;
}

/**
 * Site identity, only where the owner has not set it: the tagline, the Site Icon, and Rank
 * Math's Organization name, logo and default share image. The images come from the theme's
 * brand files (when the theme is active). Never overwrites an owner's choice.
 *
 * @param array $manifest Launch manifest.
 * @return string[] Report lines.
 */
function timetools_core_launch_brand( array $manifest ) {
	$report  = array();
	$tagline = isset( $manifest['site']['tagline'] ) ? $manifest['site']['tagline'] : '';
	$current = get_option( 'blogdescription' );
	if ( $tagline && ( '' === $current || 'Just another WordPress site' === $current ) ) {
		update_option( 'blogdescription', $tagline );
		/* translators: %s: tagline. */
		$report[] = sprintf( __( 'Set the tagline: %s', 'timetools-core' ), $tagline );
	}
	if ( ! function_exists( 'timetools_brand_files' ) ) {
		return $report;
	}
	$files = timetools_brand_files();
	$name  = get_bloginfo( 'name' );

	if ( ! get_option( 'site_icon' ) ) {
		$icon = timetools_core_launch_brand_image( $files['site_icon'], 'site-icon', $name );
		if ( $icon ) {
			update_option( 'site_icon', $icon );
			$report[] = __( 'Set the Site Icon (browser tab and home-screen icon).', 'timetools-core' );
		}
	}

	if ( defined( 'RANK_MATH_VERSION' ) ) {
		$titles = (array) get_option( 'rank-math-options-titles', array() );
		$before = $titles;
		foreach ( array( 'knowledgegraph_name', 'website_name' ) as $key ) {
			if ( empty( $titles[ $key ] ) ) {
				$titles[ $key ] = $name;
			}
		}
		if ( empty( $titles['knowledgegraph_type'] ) ) {
			$titles['knowledgegraph_type'] = 'company';
		}
		if ( empty( $titles['knowledgegraph_logo'] ) ) {
			$logo = timetools_core_launch_brand_image( $files['site_icon'], 'site-icon', $name );
			if ( $logo ) {
				$titles['knowledgegraph_logo']    = wp_get_attachment_url( $logo );
				$titles['knowledgegraph_logo_id'] = $logo;
			}
		}
		if ( empty( $titles['open_graph_image'] ) ) {
			$social = timetools_core_launch_brand_image( $files['social'], 'social-share-default', $name );
			if ( $social ) {
				$titles['open_graph_image']    = wp_get_attachment_url( $social );
				$titles['open_graph_image_id'] = $social;
			}
		}
		if ( $titles !== $before ) {
			update_option( 'rank-math-options-titles', $titles );
			$report[] = __( 'Set the Rank Math Organization name, logo and default share image.', 'timetools-core' );
		}
	}
	return $report;
}

/**
 * Installs the launch content.
 *
 * @param string $mode "missing" (create only what does not exist) or "update" (rewrite in place).
 * @return string[] Report lines.
 */
function timetools_core_install_launch_content( $mode = 'missing' ) {
	$manifest = timetools_core_launch_manifest();
	if ( ! $manifest ) {
		return array( __( 'Launch content files are missing or invalid.', 'timetools-core' ) );
	}
	$dir    = TIMETOOLS_CORE_DIR . 'launch-content';
	$update = ( 'update' === $mode );
	$report = array();

	foreach ( (array) ( isset( $manifest['categories'] ) ? $manifest['categories'] : array() ) as $slug => $cat ) {
		$term = term_exists( $slug, 'category' );
		if ( $term && ! $update ) {
			continue;
		}
		if ( $term ) {
			wp_update_term( (int) $term['term_id'], 'category', array( 'description' => $cat['description'] ) );
		} else {
			$term = wp_insert_term(
				$cat['name'],
				'category',
				array(
					'slug'        => $slug,
					'description' => $cat['description'],
				)
			);
			if ( is_wp_error( $term ) ) {
				continue;
			}
			/* translators: %s: category name. */
			$report[] = sprintf( __( 'Created category: %s', 'timetools-core' ), $cat['name'] );
		}
		update_term_meta( (int) $term['term_id'], 'rank_math_title', $cat['seo']['title'] . ' %sep% %sitename%' );
		update_term_meta( (int) $term['term_id'], 'rank_math_description', $cat['seo']['description'] );
	}

	$report = array_merge( $report, timetools_core_launch_groups( $manifest ), timetools_core_launch_brand( $manifest ) );
	timetools_core_enable_tool_sitemap();

	foreach ( $manifest['entries'] as $order => $entry ) {
		if ( 'timetools_tool' === $entry['type'] && ! post_type_exists( 'timetools_tool' ) ) {
			continue;
		}
		$existing = timetools_core_launch_existing( $entry );
		if ( $existing && ! $update && ! timetools_core_launch_is_placeholder( $existing ) ) {
			/* translators: %s: page address, e.g. /contact/. */
			$report[] = sprintf( __( 'Kept existing %s (not changed)', 'timetools-core' ), '/' . $entry['slug'] . '/' );
			continue;
		}

		$id = timetools_core_launch_write_entry( $entry, (int) $order, $existing, $manifest, 'publish', $update );
		if ( is_wp_error( $id ) ) {
			/* translators: 1: page address, 2: error message. */
			$report[] = sprintf( __( 'Could not create %1$s: %2$s', 'timetools-core' ), '/' . $entry['slug'] . '/', $id->get_error_message() );
			continue;
		}
		/* translators: %s: page address, e.g. /contact/. */
		$report[] = sprintf( $existing ? __( 'Updated %s', 'timetools-core' ) : __( 'Created %s', 'timetools-core' ), '/' . $entry['slug'] . '/' );
	}
	return $report;
}

/**
 * Tools → Launch content (administrators only).
 */
function timetools_core_launch_menu() {
	add_management_page(
		__( 'Launch content', 'timetools-core' ),
		__( 'Launch content', 'timetools-core' ),
		'manage_options',
		'timetools-launch-content',
		'timetools_core_launch_page'
	);
}
add_action( 'admin_menu', 'timetools_core_launch_menu' );

/**
 * Renders the Launch content screen and runs the install on a confirmed request.
 */
function timetools_core_launch_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$report = array();
	if ( isset( $_POST['timetools_launch_install'] ) ) {
		check_admin_referer( 'timetools_launch_install' );
		$report = timetools_core_install_launch_content( 'missing' );
		flush_rewrite_rules( false );
	}
	if ( isset( $_POST['timetools_launch_update'] ) ) {
		check_admin_referer( 'timetools_launch_update' );
		$slugs  = isset( $_POST['timetools_launch_slugs'] ) ? array_map( 'sanitize_title', (array) wp_unslash( $_POST['timetools_launch_slugs'] ) ) : array();
		$report = timetools_core_update_launch_entries( $slugs );
		if ( ! $report ) {
			$report[] = __( 'Nothing was selected.', 'timetools-core' );
		}
	}
	if ( isset( $_POST['timetools_content_sync'] ) ) {
		check_admin_referer( 'timetools_content_sync' );
		$report = timetools_core_content_sync();
		update_option( 'timetools_core_content_version', TIMETOOLS_CORE_CONTENT_VERSION, false );
		if ( ! $report ) {
			$report[] = __( 'Every page was already current.', 'timetools-core' );
		}
	}
	$manifest = timetools_core_launch_manifest();
	echo '<div class="wrap"><h1>' . esc_html__( 'Launch content', 'timetools-core' ) . '</h1>';
	if ( $report ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Done.', 'timetools-core' ) . '</p><ul>';
		foreach ( $report as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul></div>';
	}
	echo '<p>' . esc_html__( 'Installs the site\'s launch pages, blog posts and homepage calculator with their Rank Math titles, descriptions, focus keywords, schema and images. Only items that do not exist yet are created; anything already on the site is left exactly as it is.', 'timetools-core' ) . '</p>';
	if ( ! $manifest ) {
		echo '<p>' . esc_html__( 'Launch content files are missing or invalid.', 'timetools-core' ) . '</p></div>';
		return;
	}
	echo '<p>' . esc_html__( 'A page marked "Newer version available" differs from the latest launch version, usually because it was edited on this site or installed by an older plugin version. Tick it and choose "Update selected pages" to replace its text, title, intro and Rank Math title, description and focus keyword with the latest version. WordPress keeps the old text as a revision, so you can restore it under Revisions in the editor. The privacy policy is never offered here.', 'timetools-core' ) . '</p>';
	echo '<form method="post">';
	wp_nonce_field( 'timetools_launch_update' );
	echo '<table class="widefat striped" style="max-width:56rem"><thead><tr><td class="check-column"></td><th>' . esc_html__( 'Address', 'timetools-core' ) . '</th><th>' . esc_html__( 'Title', 'timetools-core' ) . '</th><th>' . esc_html__( 'Status', 'timetools-core' ) . '</th></tr></thead><tbody>';
	$missing  = 0;
	$outdated = 0;
	foreach ( $manifest['entries'] as $entry ) {
		$existing  = timetools_core_launch_existing( $entry );
		$todo      = ! $existing || timetools_core_launch_is_placeholder( $existing );
		$newer     = ! $todo && timetools_core_launch_is_outdated( $entry, $existing, $manifest );
		$missing  += $todo ? 1 : 0;
		$outdated += $newer ? 1 : 0;
		if ( $todo ) {
			$status = __( 'Will be created', 'timetools-core' );
		} elseif ( $newer ) {
			$status = __( 'Newer version available', 'timetools-core' );
		} else {
			$status = __( 'Up to date', 'timetools-core' );
		}
		$box = $newer ? '<input type="checkbox" name="timetools_launch_slugs[]" value="' . esc_attr( $entry['slug'] ) . '" id="tt-launch-' . esc_attr( $entry['slug'] ) . '">' : '';
		printf(
			'<tr><th scope="row" class="check-column">%1$s</th><td><label for="tt-launch-%2$s"><code>%3$s</code></label></td><td>%4$s</td><td>%5$s</td></tr>',
			$box, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			esc_attr( $entry['slug'] ),
			esc_html( empty( $entry['front'] ) ? '/' . $entry['slug'] . '/' : '/' ),
			esc_html( $entry['title'] ),
			esc_html( $status )
		);
	}
	echo '</tbody></table>';
	if ( $outdated ) {
		echo '<input type="hidden" name="timetools_launch_update" value="1"><p>';
		submit_button( __( 'Update selected pages', 'timetools-core' ), 'secondary', 'submit', false );
		echo '</p>';
	}
	echo '</form>';
	if ( $missing ) {
		echo '<form method="post" style="margin-top:1rem">';
		wp_nonce_field( 'timetools_launch_install' );
		echo '<input type="hidden" name="timetools_launch_install" value="1">';
		submit_button( __( 'Install missing content', 'timetools-core' ), 'primary', 'submit', false );
		echo '</form>';
	} else {
		echo '<p>' . esc_html__( 'Everything is installed.', 'timetools-core' ) . '</p>';
	}
	echo '<h2>' . esc_html__( 'Sync all content', 'timetools-core' ) . '</h2>';
	echo '<p>' . esc_html__( 'Runs by itself once after each plugin update that ships new content. Brings every page, tool page and guide, the privacy policy and terms included, up to the shipped version: text, intro, SEO title and description. Missing guides are published. URLs and statuses do not change, and the old text of each page is kept as a revision. WP-CLI: wp timetools content-sync', 'timetools-core' ) . '</p>';
	echo '<form method="post">';
	wp_nonce_field( 'timetools_content_sync' );
	echo '<input type="hidden" name="timetools_content_sync" value="1">';
	submit_button( __( 'Sync all content now', 'timetools-core' ), 'secondary', 'submit', false );
	echo '</form>';
	echo '</div>';
}

/**
 * Whether an entry on the site differs from its latest launch version. The privacy policy is
 * never reported: a policy change is the owner's decision.
 *
 * @param array   $entry    Manifest entry.
 * @param WP_Post $post     Entry on the site.
 * @param array   $manifest Manifest.
 * @return bool
 */
function timetools_core_launch_is_outdated( array $entry, $post, array $manifest ) {
	if ( empty( $entry['file'] ) || 'privacy-policy' === $entry['slug'] ) {
		return false;
	}
	return timetools_core_content_differs( $entry, $post, $manifest );
}

/**
 * Replaces the chosen entries with their latest launch version (Tools → Launch content →
 * Update selected pages). Keeps each entry's status; WordPress stores the old text as a
 * revision. The privacy policy is skipped.
 *
 * @param string[] $slugs Entry slugs.
 * @return string[] Report lines.
 */
function timetools_core_update_launch_entries( array $slugs ) {
	$manifest = timetools_core_launch_manifest();
	$report   = array();
	if ( ! $manifest || ! $slugs ) {
		return $report;
	}
	foreach ( $manifest['entries'] as $order => $entry ) {
		if ( ! in_array( $entry['slug'], $slugs, true ) || 'privacy-policy' === $entry['slug'] || ! post_type_exists( $entry['type'] ) ) {
			continue;
		}
		$existing = timetools_core_launch_existing( $entry );
		if ( ! $existing ) {
			continue;
		}
		$id = timetools_core_launch_write_entry( $entry, (int) $order, $existing, $manifest, $existing->post_status, false );
		/* translators: %s: page address, e.g. /contact/. */
		$report[] = is_wp_error( $id ) ? sprintf( __( 'Could not update %s', 'timetools-core' ), '/' . $entry['slug'] . '/' ) : sprintf( __( 'Updated %s to the latest version', 'timetools-core' ), '/' . $entry['slug'] . '/' );
	}
	return $report;
}
