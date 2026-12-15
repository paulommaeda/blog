<?php
/**
 * SEO técnico.
 *
 * - Configurações em Aparência > Personalizar > SEO e IA.
 * - Meta description, canonical, robots, Open Graph e Twitter Card.
 * - Dados estruturados (JSON-LD @graph): WebSite, Person, WebPage, BreadcrumbList,
 *   BlogPosting, ItemList, AboutPage, ContactPage.
 * - Imagem de compartilhamento em JPEG 1200x630 gerada a partir da imagem destacada
 *   (WhatsApp, LinkedIn e outros não exibem WebP/AVIF de forma confiável).
 * - Sitemap com lastmod, sem a lista de usuários; robots.txt com regras para IAs.
 * - Texto alternativo automático para imagens sem "alt".
 *
 * As partes de <head> desligam sozinhas se Yoast SEO, Rank Math, SEOPress ou AIOSEO estiverem ativos.
 */

defined( 'ABSPATH' ) || exit;

function pmb_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' );
}

/* ==========================================================================
   Configurações
   ========================================================================== */

function pmb_seo_defaults() {
	return array(
		'description' => 'Notícias, tutoriais e análises sobre inteligência artificial — ChatGPT, Gemini, Claude e outras ferramentas — explicadas de forma clara e prática por Paulo Maeda.',
		'tagline'     => 'Inteligência artificial explicada de forma prática',
		'person'      => 'Paulo Maeda',
		'person_bio'  => '',
		'person_job'  => '',
		'image'       => '',
		'ai_training' => true,
		'bing'        => '',
	);
}

function pmb_opt( $key ) {
	$defaults = pmb_seo_defaults();
	$saved    = get_option( 'pmb_seo', array() );
	if ( is_array( $saved ) && array_key_exists( $key, $saved ) ) {
		return $saved[ $key ];
	}
	return isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
}

add_action(
	'customize_register',
	function ( $wp_customize ) {
		$wp_customize->add_section(
			'pmb_seo',
			array(
				'title'       => 'SEO e IA',
				'description' => 'Como o site aparece no Google, nas redes sociais e para assistentes de IA (ChatGPT, Gemini, Claude, Perplexity).',
				'priority'    => 32,
			)
		);

		$defaults = pmb_seo_defaults();
		$fields   = array(
			'description' => array( 'Descrição do site', 'textarea', 'sanitize_textarea_field', 'Usada no Google, nas redes sociais e no llms.txt. Ideal: até 160 caracteres.' ),
			'tagline'     => array( 'Frase curta da página inicial', 'text', 'sanitize_text_field', 'Aparece no título da aba da página inicial: "Paulo Maeda – frase".' ),
			'person'      => array( 'Seu nome (autor)', 'text', 'sanitize_text_field', '' ),
			'person_job'  => array( 'Sua profissão ou cargo', 'text', 'sanitize_text_field', 'Opcional. Ex.: Especialista em tecnologia educacional.' ),
			'person_bio'  => array( 'Mini biografia', 'textarea', 'sanitize_textarea_field', 'Opcional. Ajuda buscadores e IAs a entender quem escreve o blog.' ),
			'image'       => array( 'Imagem padrão de compartilhamento (URL)', 'url', 'esc_url_raw', 'Usada quando a página não tem imagem própria. Ideal: 1200×630, JPG ou PNG.' ),
			'bing'        => array( 'Código de verificação do Bing', 'text', 'sanitize_text_field', 'Opcional. O valor de "content" da meta tag msvalidate.01 (Bing Webmaster Tools).' ),
		);

		foreach ( $fields as $key => $field ) {
			$wp_customize->add_setting(
				'pmb_seo[' . $key . ']',
				array(
					'type'              => 'option',
					'default'           => $defaults[ $key ],
					'sanitize_callback' => $field[2],
				)
			);
			$wp_customize->add_control(
				'pmb_seo[' . $key . ']',
				array(
					'label'       => $field[0],
					'description' => $field[3],
					'section'     => 'pmb_seo',
					'type'        => $field[1],
				)
			);
		}

		$wp_customize->add_setting(
			'pmb_seo[ai_training]',
			array(
				'type'              => 'option',
				'default'           => true,
				'sanitize_callback' => 'wp_validate_boolean',
			)
		);
		$wp_customize->add_control(
			'pmb_seo[ai_training]',
			array(
				'label'       => 'Permitir que IAs usem o conteúdo para treinamento',
				'description' => 'Desmarcado: bloqueia robôs de treinamento (GPTBot, ClaudeBot, Google-Extended, CCBot...). Os robôs de busca das IAs continuam liberados para citar o site.',
				'section'     => 'pmb_seo',
				'type'        => 'checkbox',
			)
		);
	}
);

/* ==========================================================================
   Textos
   ========================================================================== */

/**
 * Limpa e corta um texto em até $max caracteres sem quebrar palavras.
 */
function pmb_clean_text( $text, $max = 160 ) {
	$text = wp_strip_all_tags( strip_shortcodes( (string) $text ) );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	if ( $max && mb_strlen( $text ) > $max ) {
		$cut  = mb_substr( $text, 0, $max - 1 );
		$last = mb_strrpos( $cut, ' ' );
		if ( false !== $last && $last > $max * 0.6 ) {
			$cut = mb_substr( $cut, 0, $last );
		}
		$text = rtrim( $cut, " ,.;:–—-" ) . '…';
	}
	return $text;
}

function pmb_site_description() {
	$desc = trim( (string) pmb_opt( 'description' ) );
	if ( '' === $desc ) {
		$desc = (string) get_bloginfo( 'description' );
	}
	return $desc;
}

function pmb_person_name() {
	$name = trim( (string) pmb_opt( 'person' ) );
	return '' !== $name ? $name : get_bloginfo( 'name' );
}

/**
 * Descrição de um termo, ignorando o texto padrão em inglês do WordPress.
 */
function pmb_term_description( $term ) {
	$desc = $term ? trim( wp_strip_all_tags( $term->description ) ) : '';
	if ( in_array( $desc, array( 'Your blog category', 'Uncategorized' ), true ) ) {
		$desc = '';
	}
	return $desc;
}

add_filter(
	'get_the_archive_description',
	function ( $desc ) {
		if ( ( is_category() || is_tag() || is_tax() ) && '' === pmb_term_description( get_queried_object() ) ) {
			return '';
		}
		return $desc;
	}
);

/**
 * Descrição da página atual (meta description / og:description).
 */
function pmb_current_description() {
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( is_front_page() ) {
			return pmb_clean_text( pmb_site_description() );
		}
		$text = has_excerpt( $post ) ? $post->post_excerpt : pmb_excerpt( $post, 45 );
		return pmb_clean_text( $text );
	}
	if ( is_home() ) {
		return pmb_clean_text( 'Todos os posts de ' . get_bloginfo( 'name' ) . '. ' . pmb_site_description() );
	}
	if ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		$desc = pmb_term_description( $term );
		if ( '' === $desc ) {
			$desc = sprintf( 'Posts sobre %s no blog %s. %s', $term->name, get_bloginfo( 'name' ), pmb_site_description() );
		}
		return pmb_clean_text( $desc );
	}
	return pmb_clean_text( pmb_site_description() );
}

/**
 * Título "limpo" para redes sociais (sem o nome do site).
 */
function pmb_current_title() {
	if ( is_front_page() ) {
		$tagline = trim( (string) pmb_opt( 'tagline' ) );
		return get_bloginfo( 'name' ) . ( $tagline ? ' – ' . $tagline : '' );
	}
	if ( is_singular() ) {
		return wp_strip_all_tags( html_entity_decode( get_the_title( get_queried_object() ), ENT_QUOTES, 'UTF-8' ) );
	}
	if ( is_home() ) {
		$page = get_option( 'page_for_posts' );
		return $page ? get_the_title( $page ) : 'Blog';
	}
	if ( is_archive() ) {
		return wp_strip_all_tags( get_the_archive_title() );
	}
	return wp_get_document_title();
}

/**
 * Título da aba na página inicial: "Nome – frase curta".
 */
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( pmb_seo_plugin_active() ) {
			return $parts;
		}
		if ( is_front_page() && empty( $parts['tagline'] ) ) {
			$tagline = trim( (string) pmb_opt( 'tagline' ) );
			if ( $tagline ) {
				$parts['tagline'] = $tagline;
			}
		}
		return $parts;
	}
);

/**
 * URL canônica da página atual.
 */
function pmb_current_url() {
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	if ( is_singular() ) {
		return wp_get_canonical_url( get_queried_object() );
	}
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	if ( is_home() ) {
		$page = get_option( 'page_for_posts' );
		$base = $page ? get_permalink( $page ) : home_url( '/' );
		return $paged > 1 ? get_pagenum_link( $paged ) : $base;
	}
	if ( is_category() || is_tag() || is_tax() ) {
		$link = get_term_link( get_queried_object() );
		if ( is_wp_error( $link ) ) {
			return '';
		}
		return $paged > 1 ? get_pagenum_link( $paged ) : $link;
	}
	return '';
}

/* ==========================================================================
   Pessoa (autor/dono do site)
   ========================================================================== */

function pmb_about_page() {
	$page = get_page_by_path( 'sobre' );
	return ( $page && 'publish' === $page->post_status ) ? $page : null;
}

function pmb_person_image() {
	$about = pmb_about_page();
	if ( $about && has_post_thumbnail( $about ) ) {
		$src = wp_get_attachment_image_src( get_post_thumbnail_id( $about ), 'pm-portrait' );
		if ( $src ) {
			return array( 'url' => $src[0], 'width' => $src[1], 'height' => $src[2] );
		}
	}
	$admin = get_user_by( 'email', get_option( 'admin_email' ) );
	return array(
		'url'    => get_avatar_url( $admin ? $admin->ID : get_option( 'admin_email' ), array( 'size' => 512 ) ),
		'width'  => 512,
		'height' => 512,
	);
}

function pmb_person_schema() {
	$about  = pmb_about_page();
	$image  = pmb_person_image();
	$sameas = array();
	if ( function_exists( 'pmb_social_links' ) ) {
		foreach ( pmb_social_links() as $link ) {
			$sameas[] = $link['url'];
		}
	}

	$node = array(
		'@type' => 'Person',
		'@id'   => home_url( '/#person' ),
		'name'  => pmb_person_name(),
		'url'   => $about ? get_permalink( $about ) : home_url( '/' ),
		'image' => array(
			'@type'  => 'ImageObject',
			'@id'    => home_url( '/#personimage' ),
			'url'    => $image['url'],
			'width'  => $image['width'],
			'height' => $image['height'],
		),
	);
	if ( $sameas ) {
		$node['sameAs'] = $sameas;
	}
	if ( pmb_opt( 'person_job' ) ) {
		$node['jobTitle'] = pmb_opt( 'person_job' );
	}
	if ( pmb_opt( 'person_bio' ) ) {
		$node['description'] = pmb_opt( 'person_bio' );
	}
	return $node;
}

/* ==========================================================================
   Imagem de compartilhamento (JPEG 1200x630)
   ========================================================================== */

/**
 * Gera (uma vez) uma cópia JPEG 1200x630 do anexo e guarda os dados em post meta.
 */
function pmb_attachment_social_image( $attachment_id ) {
	$attachment_id = (int) $attachment_id;
	if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
		return null;
	}

	$meta = get_post_meta( $attachment_id, '_pmb_og_image', true );
	if ( is_array( $meta ) && ! empty( $meta['url'] ) && ! empty( $meta['file'] ) && file_exists( $meta['file'] ) ) {
		return $meta;
	}

	$failed = is_array( $meta ) && ! empty( $meta['failed'] ) && ( time() - (int) $meta['failed'] ) < DAY_IN_SECONDS;
	$file   = get_attached_file( $attachment_id );

	if ( ! $failed && $file && file_exists( $file ) ) {
		$editor = wp_get_image_editor( $file );
		if ( ! is_wp_error( $editor ) ) {
			$size = $editor->get_size();
			if ( ! empty( $size['width'] ) && $size['width'] >= 400 ) {
				$editor->resize( 1200, 630, true );
			}
			$editor->set_quality( 82 );
			$info  = pathinfo( $file );
			$saved = $editor->save( $info['dirname'] . '/' . $info['filename'] . '-og.jpg', 'image/jpeg' );
			if ( ! is_wp_error( $saved ) && ! empty( $saved['path'] ) ) {
				$uploads = wp_get_upload_dir();
				$url     = str_replace(
					wp_normalize_path( $uploads['basedir'] ),
					$uploads['baseurl'],
					wp_normalize_path( $saved['path'] )
				);
				$meta    = array(
					'url'    => $url,
					'width'  => (int) $saved['width'],
					'height' => (int) $saved['height'],
					'type'   => 'image/jpeg',
					'file'   => $saved['path'],
				);
				update_post_meta( $attachment_id, '_pmb_og_image', $meta );
				return $meta;
			}
		}
		update_post_meta( $attachment_id, '_pmb_og_image', array( 'failed' => time() ) );
	}

	$src = wp_get_attachment_image_src( $attachment_id, 'large' );
	return $src ? array(
		'url'    => $src[0],
		'width'  => (int) $src[1],
		'height' => (int) $src[2],
		'type'   => get_post_mime_type( $attachment_id ),
	) : null;
}

// Apaga a cópia JPEG quando a imagem original é excluída.
add_action(
	'delete_attachment',
	function ( $attachment_id ) {
		$meta = get_post_meta( $attachment_id, '_pmb_og_image', true );
		if ( is_array( $meta ) && ! empty( $meta['file'] ) && file_exists( $meta['file'] ) ) {
			wp_delete_file( $meta['file'] );
		}
	}
);

/**
 * Imagem de compartilhamento de um post: destacada > 1ª do conteúdo > padrão > ícone do site.
 */
function pmb_social_image( $post = null ) {
	$post = $post ? get_post( $post ) : null;

	if ( $post ) {
		$id = has_post_thumbnail( $post ) ? get_post_thumbnail_id( $post ) : 0;
		if ( ! $id && function_exists( 'pmb_find_content_attachment_id' ) ) {
			$id = pmb_find_content_attachment_id( $post->post_content );
		}
		if ( $id ) {
			$image = pmb_attachment_social_image( $id );
			if ( $image ) {
				$alt          = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
				$image['alt'] = '' !== $alt ? $alt : wp_strip_all_tags( get_the_title( $post ) );
				return $image;
			}
		}
		$src = pmb_first_content_image( $post );
		if ( $src ) {
			return array(
				'url' => $src,
				'alt' => wp_strip_all_tags( get_the_title( $post ) ),
			);
		}
	}

	$default = pmb_opt( 'image' );
	if ( $default ) {
		$id = attachment_url_to_postid( $default );
		if ( $id ) {
			$image = pmb_attachment_social_image( $id );
			if ( $image ) {
				$image['alt'] = get_bloginfo( 'name' );
				return $image;
			}
		}
		return array(
			'url' => $default,
			'alt' => get_bloginfo( 'name' ),
		);
	}

	$icon = get_site_icon_url( 512 );
	if ( $icon ) {
		return array(
			'url'    => $icon,
			'width'  => 512,
			'height' => 512,
			'alt'    => get_bloginfo( 'name' ),
		);
	}
	return null;
}

// Gera a imagem de compartilhamento já na publicação (posts automáticos inclusos).
add_action(
	'wp_insert_post',
	function ( $post_id, $post ) {
		if ( 'post' === $post->post_type && 'publish' === $post->post_status && has_post_thumbnail( $post_id ) ) {
			pmb_attachment_social_image( get_post_thumbnail_id( $post_id ) );
		}
	},
	30,
	2
);

/* ==========================================================================
   Breadcrumbs (usados no JSON-LD e no tema)
   ========================================================================== */

function pmb_breadcrumbs() {
	$items = array(
		array(
			'name' => 'Início',
			'url'  => home_url( '/' ),
		),
	);

	if ( is_front_page() ) {
		return $items;
	}

	$blog_page = (int) get_option( 'page_for_posts' );

	if ( is_singular( 'post' ) ) {
		$post = get_queried_object();
		$cats = get_the_category( $post->ID );
		if ( $cats ) {
			$items[] = array(
				'name' => $cats[0]->name,
				'url'  => get_category_link( $cats[0] ),
			);
		} elseif ( $blog_page ) {
			$items[] = array(
				'name' => get_the_title( $blog_page ),
				'url'  => get_permalink( $blog_page ),
			);
		}
		$items[] = array(
			'name' => wp_strip_all_tags( get_the_title( $post ) ),
			'url'  => get_permalink( $post ),
		);
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
			$items[] = array(
				'name' => get_the_title( $ancestor ),
				'url'  => get_permalink( $ancestor ),
			);
		}
		$items[] = array(
			'name' => wp_strip_all_tags( get_the_title( $post ) ),
			'url'  => get_permalink( $post ),
		);
	} elseif ( is_home() ) {
		$items[] = array(
			'name' => $blog_page ? get_the_title( $blog_page ) : 'Blog',
			'url'  => $blog_page ? get_permalink( $blog_page ) : home_url( '/' ),
		);
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy ) ) as $ancestor_id ) {
			$ancestor = get_term( $ancestor_id, $term->taxonomy );
			$items[]  = array(
				'name' => $ancestor->name,
				'url'  => get_term_link( $ancestor ),
			);
		}
		$items[] = array(
			'name' => $term->name,
			'url'  => get_term_link( $term ),
		);
	} elseif ( is_search() ) {
		$items[] = array(
			'name' => 'Busca: ' . get_search_query(),
			'url'  => get_search_link(),
		);
	}

	return $items;
}

/* ==========================================================================
   JSON-LD
   ========================================================================== */

function pmb_image_object( $image, $id = '' ) {
	if ( ! $image || empty( $image['url'] ) ) {
		return null;
	}
	$node = array(
		'@type' => 'ImageObject',
		'url'   => $image['url'],
	);
	if ( $id ) {
		$node['@id'] = $id;
	}
	if ( ! empty( $image['width'] ) ) {
		$node['width']  = (int) $image['width'];
		$node['height'] = (int) $image['height'];
	}
	if ( ! empty( $image['alt'] ) ) {
		$node['caption'] = $image['alt'];
	}
	return $node;
}

function pmb_schema_graph() {
	$home     = home_url( '/' );
	$lang     = str_replace( '_', '-', get_locale() );
	$url      = pmb_current_url();
	$url      = $url ? $url : home_url( add_query_arg( array() ) );
	$page_id  = $url . '#webpage';
	$graph    = array();
	$person   = pmb_person_schema();
	$graph[]  = $person;
	$graph[]  = array(
		'@type'           => 'WebSite',
		'@id'             => $home . '#website',
		'url'             => $home,
		'name'            => get_bloginfo( 'name' ),
		'description'     => pmb_site_description(),
		'inLanguage'      => $lang,
		'publisher'       => array( '@id' => $person['@id'] ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'       => 'EntryPoint',
				'urlTemplate' => $home . '?s={search_term_string}',
			),
			'query-input' => 'required name=search_term_string',
		),
	);

	// Trilha
	$crumbs = pmb_breadcrumbs();
	$list   = array();
	foreach ( $crumbs as $i => $crumb ) {
		$item = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'name'     => $crumb['name'],
		);
		if ( $i < count( $crumbs ) - 1 ) {
			$item['item'] = $crumb['url'];
		}
		$list[] = $item;
	}
	$graph[] = array(
		'@type'           => 'BreadcrumbList',
		'@id'             => $url . '#breadcrumb',
		'itemListElement' => $list,
	);

	// Página
	$type = 'WebPage';
	if ( is_front_page() || is_home() || is_archive() ) {
		$type = 'CollectionPage';
	} elseif ( is_search() ) {
		$type = 'SearchResultsPage';
	} elseif ( is_page( 'sobre' ) ) {
		$type = array( 'WebPage', 'AboutPage', 'ProfilePage' );
	} elseif ( is_page( 'contato' ) ) {
		$type = array( 'WebPage', 'ContactPage' );
	}

	$webpage = array(
		'@type'      => $type,
		'@id'        => $page_id,
		'url'        => $url,
		'name'       => wp_get_document_title(),
		'isPartOf'   => array( '@id' => $home . '#website' ),
		'breadcrumb' => array( '@id' => $url . '#breadcrumb' ),
		'inLanguage' => $lang,
	);
	$desc    = pmb_current_description();
	if ( $desc ) {
		$webpage['description'] = $desc;
	}
	if ( is_front_page() ) {
		$webpage['about'] = array( '@id' => $person['@id'] );
	}
	if ( is_page( 'sobre' ) ) {
		$webpage['mainEntity'] = array( '@id' => $person['@id'] );
	}

	if ( is_singular() && ! is_front_page() ) {
		$post                     = get_queried_object();
		$webpage['datePublished'] = get_the_date( 'c', $post );
		$webpage['dateModified']  = get_the_modified_date( 'c', $post );
		$image                    = pmb_social_image( $post );
		$image_node               = pmb_image_object( $image, $url . '#primaryimage' );
		if ( $image_node ) {
			$graph[]                       = $image_node;
			$webpage['primaryImageOfPage'] = array( '@id' => $url . '#primaryimage' );
		}

		if ( is_singular( 'post' ) ) {
			$cats     = wp_list_pluck( get_the_category( $post->ID ), 'name' );
			$tags     = get_the_tags( $post->ID );
			$keywords = $tags ? wp_list_pluck( $tags, 'name' ) : array();
			$article  = array(
				'@type'               => 'BlogPosting',
				'@id'                 => $url . '#article',
				'isPartOf'            => array( '@id' => $page_id ),
				'mainEntityOfPage'    => array( '@id' => $page_id ),
				'headline'            => mb_substr( wp_strip_all_tags( get_the_title( $post ) ), 0, 110 ),
				'description'         => $desc,
				'datePublished'       => get_the_date( 'c', $post ),
				'dateModified'        => get_the_modified_date( 'c', $post ),
				'author'              => array( '@id' => $person['@id'] ),
				'publisher'           => array( '@id' => $person['@id'] ),
				'inLanguage'          => $lang,
				'wordCount'           => str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ),
				'timeRequired'        => 'PT' . pmb_reading_time( $post ) . 'M',
				'isAccessibleForFree' => true,
				'copyrightHolder'     => array( '@id' => $person['@id'] ),
				'copyrightYear'       => (int) get_the_date( 'Y', $post ),
			);
			if ( $image_node ) {
				$article['image']        = array( '@id' => $url . '#primaryimage' );
				$article['thumbnailUrl'] = $image['url'];
			}
			if ( $cats ) {
				$article['articleSection'] = $cats;
			}
			if ( $keywords ) {
				$article['keywords'] = $keywords;
			}
			if ( function_exists( 'pmb_markdown_url' ) ) {
				$article['encoding'] = array(
					'@type'          => 'MediaObject',
					'encodingFormat' => 'text/markdown',
					'contentUrl'     => pmb_markdown_url( $post ),
				);
			}
			if ( get_comments_number( $post ) ) {
				$article['commentCount'] = (int) get_comments_number( $post );
			}
			$graph[] = $article;
		}
	}

	// Lista de posts nas páginas de listagem.
	if ( is_front_page() || is_home() || is_archive() || is_search() ) {
		$posts = array();
		if ( is_front_page() && ! is_home() ) {
			$posts = get_posts(
				array(
					'numberposts'      => 10,
					'suppress_filters' => false,
				)
			);
		} else {
			global $wp_query;
			$posts = $wp_query->posts;
		}
		$elements = array();
		foreach ( array_values( (array) $posts ) as $i => $p ) {
			$elements[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'url'      => get_permalink( $p ),
				'name'     => wp_strip_all_tags( get_the_title( $p ) ),
			);
		}
		if ( $elements ) {
			$graph[]               = array(
				'@type'           => 'ItemList',
				'@id'             => $url . '#itemlist',
				'itemListOrder'   => 'https://schema.org/ItemListOrderDescending',
				'numberOfItems'   => count( $elements ),
				'itemListElement' => $elements,
			);
			$webpage['mainEntity'] = array( '@id' => $url . '#itemlist' );
		}
	}

	$graph[] = $webpage;

	return array(
		'@context' => 'https://schema.org',
		'@graph'   => $graph,
	);
}

/* ==========================================================================
   <head>
   ========================================================================== */

add_action(
	'wp_head',
	function () {
		if ( pmb_seo_plugin_active() || is_404() ) {
			return;
		}

		$site  = get_bloginfo( 'name' );
		$title = pmb_current_title();
		$desc  = pmb_current_description();
		$url   = pmb_current_url();
		$post  = ( is_singular() && ! is_front_page() ) ? get_queried_object() : null;
		$image = pmb_social_image( $post );
		$type  = is_singular( 'post' ) ? 'article' : 'website';

		echo "\n<!-- Paulo Maeda Blog: SEO -->\n";

		if ( $desc ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		// Canonical das páginas que o WordPress não cobre (blog, categorias, paginação).
		if ( $url && ! is_singular() && ! is_search() && ! is_author() && ! is_date() ) {
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
		}
		if ( pmb_opt( 'bing' ) ) {
			printf( '<meta name="msvalidate.01" content="%s">' . "\n", esc_attr( pmb_opt( 'bing' ) ) );
		}

		$og = array(
			'og:locale'      => get_locale(),
			'og:site_name'   => $site,
			'og:type'        => $type,
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url,
		);
		foreach ( $og as $property => $content ) {
			if ( $content ) {
				printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $content ) );
			}
		}

		if ( $image ) {
			printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image['url'] ) );
			if ( 0 === strpos( $image['url'], 'https://' ) ) {
				printf( '<meta property="og:image:secure_url" content="%s">' . "\n", esc_url( $image['url'] ) );
			}
			if ( ! empty( $image['width'] ) ) {
				printf( '<meta property="og:image:width" content="%d">' . "\n", (int) $image['width'] );
				printf( '<meta property="og:image:height" content="%d">' . "\n", (int) $image['height'] );
			}
			if ( ! empty( $image['type'] ) ) {
				printf( '<meta property="og:image:type" content="%s">' . "\n", esc_attr( $image['type'] ) );
			}
			if ( ! empty( $image['alt'] ) ) {
				printf( '<meta property="og:image:alt" content="%s">' . "\n", esc_attr( $image['alt'] ) );
			}
		}

		if ( $post && is_singular( 'post' ) ) {
			$about = pmb_about_page();
			printf( '<meta property="article:published_time" content="%s">' . "\n", esc_attr( get_the_date( 'c', $post ) ) );
			printf( '<meta property="article:modified_time" content="%s">' . "\n", esc_attr( get_the_modified_date( 'c', $post ) ) );
			printf( '<meta property="og:updated_time" content="%s">' . "\n", esc_attr( get_the_modified_date( 'c', $post ) ) );
			if ( $about ) {
				printf( '<meta property="article:author" content="%s">' . "\n", esc_url( get_permalink( $about ) ) );
			}
			$cats = get_the_category( $post->ID );
			if ( $cats ) {
				printf( '<meta property="article:section" content="%s">' . "\n", esc_attr( $cats[0]->name ) );
			}
			$tags = get_the_tags( $post->ID );
			if ( $tags ) {
				foreach ( $tags as $tag ) {
					printf( '<meta property="article:tag" content="%s">' . "\n", esc_attr( $tag->name ) );
				}
			}
			printf( '<meta name="author" content="%s">' . "\n", esc_attr( pmb_person_name() ) );
		}

		// Twitter / X
		printf( '<meta name="twitter:card" content="%s">' . "\n", ( $image && ( empty( $image['width'] ) || $image['width'] >= 600 ) ) ? 'summary_large_image' : 'summary' );
		printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
		if ( $desc ) {
			printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		if ( $image ) {
			printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $image['url'] ) );
			if ( ! empty( $image['alt'] ) ) {
				printf( '<meta name="twitter:image:alt" content="%s">' . "\n", esc_attr( $image['alt'] ) );
			}
		}
		$x = get_theme_mod( 'pm_social_x', '' );
		if ( $x && preg_match( '#(?:twitter|x)\.com/@?([A-Za-z0-9_]{1,15})#', $x, $m ) ) {
			printf( '<meta name="twitter:site" content="@%s">' . "\n", esc_attr( $m[1] ) );
			printf( '<meta name="twitter:creator" content="@%s">' . "\n", esc_attr( $m[1] ) );
		}
		if ( $post && is_singular( 'post' ) ) {
			echo '<meta name="twitter:label1" content="Escrito por">' . "\n";
			printf( '<meta name="twitter:data1" content="%s">' . "\n", esc_attr( pmb_person_name() ) );
			echo '<meta name="twitter:label2" content="Tempo de leitura">' . "\n";
			printf( '<meta name="twitter:data2" content="%s">' . "\n", esc_attr( pmb_reading_time( $post ) . ' min' ) );
		}

		echo '<script type="application/ld+json">' . wp_json_encode( pmb_schema_graph(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
		echo "<!-- /Paulo Maeda Blog: SEO -->\n";
	},
	2
);

/**
 * Diretivas de robots: libera trechos grandes e imagens grandes nos resultados;
 * tira do índice páginas sem valor próprio (busca, autor, datas, anexos).
 */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( pmb_seo_plugin_active() || ! get_option( 'blog_public' ) ) {
			return $robots;
		}
		if ( is_search() || is_404() || is_author() || is_date() || is_attachment() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			return $robots;
		}
		$robots['max-snippet']       = '-1';
		$robots['max-image-preview'] = 'large';
		$robots['max-video-preview'] = '-1';
		return $robots;
	}
);

/* ==========================================================================
   Sitemap
   ========================================================================== */

// Lista de usuários não ajuda o SEO (e expõe o login).
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);

// Data da última modificação em cada URL.
add_filter(
	'wp_sitemaps_posts_entry',
	function ( $entry, $post ) {
		$entry['lastmod'] = get_post_modified_time( 'c', true, $post );
		return $entry;
	},
	10,
	2
);

// Arquivos de autor saem do índice: redireciona para a página Sobre (blog de um autor só).
add_action(
	'template_redirect',
	function () {
		if ( is_author() && ! is_feed() ) {
			$about = pmb_about_page();
			if ( $about ) {
				wp_safe_redirect( get_permalink( $about ), 301 );
				exit;
			}
		}
	}
);

/* ==========================================================================
   robots.txt
   ========================================================================== */

add_filter(
	'robots_txt',
	function ( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}

		// Regras comuns: o robô que tem um grupo próprio ignora o grupo "*", então todos recebem as mesmas.
		$rules = array(
			'Allow: /',
			'Disallow: /wp-admin/',
			'Allow: /wp-admin/admin-ajax.php',
			'Disallow: /?s=',
			'Disallow: /search/',
		);

		// Mantém linhas extras que outros plugins tenham adicionado (menos as do grupo padrão e o Sitemap).
		$extra = array();
		foreach ( preg_split( '/\r?\n/', (string) $output ) as $line ) {
			$line = trim( $line );
			if ( '' === $line || in_array( $line, array( 'User-agent: *', 'Disallow: /wp-admin/', 'Allow: /wp-admin/admin-ajax.php' ), true ) || 0 === stripos( $line, 'Sitemap:' ) ) {
				continue;
			}
			$extra[] = $line;
		}

		$lines = array_merge( array( 'User-agent: *' ), $rules, $extra, array( '' ) );

		// Robôs de busca/resposta das IAs: sempre liberados (são eles que citam o site nas respostas).
		$search_bots = array( 'OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'DuckAssistBot', 'MistralAI-User' );
		$lines[]     = '# Assistentes de IA: liberados para ler e citar o conteúdo';
		foreach ( $search_bots as $bot ) {
			$lines[] = 'User-agent: ' . $bot;
		}
		$lines   = array_merge( $lines, $rules );
		$lines[] = '';

		$training_bots = array( 'GPTBot', 'ClaudeBot', 'anthropic-ai', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'meta-externalagent', 'Bytespider', 'Amazonbot', 'cohere-ai' );
		if ( pmb_opt( 'ai_training' ) ) {
			$lines[] = '# Robôs de treinamento de IA: liberados';
			foreach ( $training_bots as $bot ) {
				$lines[] = 'User-agent: ' . $bot;
			}
			$lines = array_merge( $lines, $rules );
		} else {
			$lines[] = '# Robôs de treinamento de IA: bloqueados';
			foreach ( $training_bots as $bot ) {
				$lines[] = 'User-agent: ' . $bot;
			}
			$lines[] = 'Disallow: /';
		}
		$lines[] = '';
		$lines[] = '# Resumo do site para modelos de linguagem: ' . home_url( '/llms.txt' );
		$lines[] = 'Sitemap: ' . home_url( '/wp-sitemap.xml' );

		return implode( "\n", $lines ) . "\n";
	},
	100,
	2
);

/* ==========================================================================
   Texto alternativo automático
   ========================================================================== */

function pmb_fallback_alt( $attachment_id = 0 ) {
	$alt = $attachment_id ? trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) : '';
	if ( '' === $alt && in_the_loop() ) {
		$alt = get_the_title();
	}
	if ( '' === $alt && $attachment_id ) {
		$parent = wp_get_post_parent_id( $attachment_id );
		$alt    = $parent ? get_the_title( $parent ) : get_the_title( $attachment_id );
	}
	if ( '' === $alt && is_singular() ) {
		$alt = get_the_title( get_queried_object_id() );
	}
	return wp_strip_all_tags( html_entity_decode( $alt, ENT_QUOTES, 'UTF-8' ) );
}

add_filter(
	'wp_get_attachment_image_attributes',
	function ( $attr, $attachment ) {
		if ( ! isset( $attr['alt'] ) || '' === trim( $attr['alt'] ) ) {
			$attr['alt'] = pmb_fallback_alt( $attachment->ID );
		}
		return $attr;
	},
	10,
	2
);

// Imagens dentro do conteúdo dos posts.
add_filter(
	'wp_content_img_tag',
	function ( $image, $context, $attachment_id ) {
		if ( preg_match( '/\salt=(["\'])\s*\1/i', $image ) || ! preg_match( '/\salt=/i', $image ) ) {
			$alt   = esc_attr( pmb_fallback_alt( $attachment_id ) );
			$image = preg_replace( '/\salt=(["\'])\s*\1/i', '', $image );
			$image = preg_replace( '/^<img\b/i', '<img alt="' . $alt . '"', $image );
		}
		return $image;
	},
	10,
	3
);
