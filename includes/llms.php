<?php
/**
 * Preparo para LLMs e buscadores com IA.
 *
 * - /llms.txt        Resumo do site no padrão llmstxt.org (substitui o do Hostinger Tools).
 * - /llms-full.txt   Conteúdo completo dos posts recentes em Markdown.
 * - /slug-do-post.md Versão Markdown de cada post e página, com metadados.
 * - IndexNow         Avisa Bing, Yandex e outros (que alimentam o ChatGPT Search e o Copilot)
 *                    sempre que um post é publicado ou atualizado.
 *
 * Tudo é servido sem regras de rewrite, então funciona sem precisar salvar os links permanentes.
 */

defined( 'ABSPATH' ) || exit;

/* ==========================================================================
   Roteador
   ========================================================================== */

function pmb_request_path() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$home = '' === $home ? '/' : $home;
	if ( 0 === strpos( $path, $home ) ) {
		$path = substr( $path, strlen( $home ) );
	}
	return trim( rawurldecode( $path ), '/' );
}

add_action(
	'wp_loaded',
	function () {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			return;
		}

		$path = pmb_request_path();
		if ( '' === $path ) {
			return;
		}

		if ( 'llms.txt' === $path ) {
			pmb_send_text( pmb_llms_txt(), 'text/plain', home_url( '/' ) );
		}

		if ( 'llms-full.txt' === $path ) {
			pmb_send_text( pmb_llms_full_txt(), 'text/plain', home_url( '/' ) );
		}

		if ( get_option( 'blog_public' ) && pmb_indexnow_key() . '.txt' === $path ) {
			pmb_send_text( pmb_indexnow_key(), 'text/plain' );
		}

		if ( '.md' === substr( $path, -3 ) ) {
			$post = pmb_markdown_resolve( $path );
			if ( $post ) {
				pmb_send_text( pmb_post_markdown( $post ), 'text/markdown', get_permalink( $post ) );
			}
		}
	},
	1
);

function pmb_send_text( $body, $type, $canonical = '' ) {
	// Conteúdo dinâmico: não deixa o LiteSpeed congelar uma versão antiga.
	do_action( 'litespeed_control_set_nocache', 'Paulo Maeda Blog: conteúdo para LLMs' );

	status_header( 200 );
	header( 'Content-Type: ' . $type . '; charset=UTF-8' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Cache-Control: public, max-age=900' );
	// Evita que o Google indexe a cópia em texto no lugar da página original.
	header( 'X-Robots-Tag: noindex, follow' );
	if ( $canonical ) {
		header( 'Link: <' . esc_url_raw( $canonical ) . '>; rel="canonical"' );
	}

	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
	if ( 'HEAD' !== $method ) {
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- texto puro.
	}
	exit;
}

/* ==========================================================================
   Markdown de posts e páginas
   ========================================================================== */

/**
 * Endereço da versão Markdown: https://site.com/slug-do-post.md
 */
function pmb_markdown_url( $post ) {
	$post = get_post( $post );
	if ( ! $post || (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
		return home_url( '/llms.txt' );
	}
	return untrailingslashit( get_permalink( $post ) ) . '.md';
}

function pmb_markdown_resolve( $path ) {
	$slug = substr( $path, 0, -3 );
	if ( '/index' === substr( $slug, -6 ) ) {
		$slug = substr( $slug, 0, -6 );
	}
	if ( '' === $slug || 'index' === $slug ) {
		return null;
	}
	$id = url_to_postid( home_url( user_trailingslashit( $slug ) ) );
	if ( ! $id ) {
		$page = get_page_by_path( $slug );
		$id   = $page ? $page->ID : 0;
	}
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || 'publish' !== $post->post_status || post_password_required( $post ) || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return null;
	}
	return $post;
}

function pmb_yaml( $value ) {
	return wp_json_encode( (string) $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
}

/**
 * Conteúdo do post já convertido em Markdown (sem cabeçalho).
 */
function pmb_post_body_markdown( $post ) {
	$post = get_post( $post );
	$prev = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;

	// Pipeline enxuto (evita que outros plugins injetem anúncios, botões etc.).
	$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	setup_postdata( $post );
	$html = do_shortcode( shortcode_unautop( wpautop( do_blocks( $post->post_content ) ) ) );
	$GLOBALS['post'] = $prev; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	if ( $prev ) {
		setup_postdata( $prev );
	}

	return pmb_html_to_markdown( $html );
}

function pmb_post_markdown( $post ) {
	$post  = get_post( $post );
	$title = wp_strip_all_tags( html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) );
	$url   = get_permalink( $post );
	$desc  = has_excerpt( $post ) ? pmb_clean_text( $post->post_excerpt, 0 ) : pmb_excerpt( $post, 40 );
	$cats  = 'post' === $post->post_type ? wp_list_pluck( get_the_category( $post->ID ), 'name' ) : array();
	$tags  = 'post' === $post->post_type ? get_the_tags( $post->ID ) : false;
	$tags  = $tags ? wp_list_pluck( $tags, 'name' ) : array();
	$image = function_exists( 'pmb_social_image' ) ? pmb_social_image( $post ) : null;

	$out   = array( '---' );
	$out[] = 'title: ' . pmb_yaml( $title );
	$out[] = 'url: ' . pmb_yaml( $url );
	$out[] = 'author: ' . pmb_yaml( pmb_person_name() );
	$out[] = 'site: ' . pmb_yaml( get_bloginfo( 'name' ) );
	$out[] = 'language: ' . pmb_yaml( str_replace( '_', '-', get_locale() ) );
	$out[] = 'published: ' . pmb_yaml( get_the_date( 'c', $post ) );
	$out[] = 'updated: ' . pmb_yaml( get_the_modified_date( 'c', $post ) );
	if ( $cats ) {
		$out[] = 'categories: ' . wp_json_encode( array_values( $cats ), JSON_UNESCAPED_UNICODE );
	}
	if ( $tags ) {
		$out[] = 'tags: ' . wp_json_encode( array_values( $tags ), JSON_UNESCAPED_UNICODE );
	}
	if ( $desc ) {
		$out[] = 'description: ' . pmb_yaml( $desc );
	}
	if ( $image && ! empty( $image['url'] ) ) {
		$out[] = 'image: ' . pmb_yaml( $image['url'] );
	}
	if ( 'post' === $post->post_type ) {
		$out[] = 'reading_time_minutes: ' . (int) pmb_reading_time( $post );
	}
	$out[] = '---';
	$out[] = '';
	$out[] = '# ' . $title;
	$out[] = '';
	if ( $desc && has_excerpt( $post ) ) {
		$out[] = '> ' . $desc;
		$out[] = '';
	}
	$out[] = pmb_post_body_markdown( $post );
	$out[] = '';
	$out[] = '---';
	$credit = pmb_person_name() === get_bloginfo( 'name' ) ? pmb_person_name() : pmb_person_name() . ', ' . get_bloginfo( 'name' );
	$out[]  = sprintf( 'Fonte: [%s](%s) — %s. Ao citar, use o link original.', $title, $url, $credit );

	return implode( "\n", $out ) . "\n";
}

/* ==========================================================================
   Conversor HTML -> Markdown (DOMDocument, sem dependências)
   ========================================================================== */

function pmb_html_to_markdown( $html ) {
	$html = trim( (string) $html );
	if ( '' === $html || ! class_exists( 'DOMDocument' ) ) {
		return trim( wp_strip_all_tags( $html ) );
	}

	$doc      = new DOMDocument();
	$internal = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="UTF-8"?><html><body><div>' . $html . '</div></body></html>' );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );

	$body = $doc->getElementsByTagName( 'body' )->item( 0 );
	$root = $body ? $body->firstChild : null;
	if ( ! $root ) {
		return trim( wp_strip_all_tags( $html ) );
	}

	$md = pmb_md_children( $root, 0 );
	$md = preg_replace( "/[ \t]+\n/", "\n", $md );
	$md = preg_replace( "/\n{3,}/", "\n\n", $md );
	return trim( $md );
}

function pmb_md_children( $node, $depth ) {
	$out = '';
	foreach ( $node->childNodes as $child ) {
		$out .= pmb_md_node( $child, $depth );
	}
	return $out;
}

function pmb_md_inline( $node, $depth ) {
	return trim( preg_replace( '/[ \t]*\n[ \t]*/', ' ', pmb_md_children( $node, $depth ) ) );
}

function pmb_md_abs_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url || 0 === strpos( $url, '#' ) || preg_match( '#^(https?:|mailto:|tel:)#i', $url ) ) {
		return $url;
	}
	if ( 0 === strpos( $url, '//' ) ) {
		return 'https:' . $url;
	}
	return home_url( '/' . ltrim( $url, '/' ) );
}

function pmb_md_node( $node, $depth ) {
	if ( XML_TEXT_NODE === $node->nodeType || XML_CDATA_SECTION_NODE === $node->nodeType ) {
		$text = preg_replace( '/\s+/u', ' ', $node->nodeValue );
		// Escapa caracteres que virariam formatação.
		return str_replace( array( '*', '`' ), array( '\*', '\`' ), $text );
	}
	if ( XML_ELEMENT_NODE !== $node->nodeType ) {
		return '';
	}

	$tag = strtolower( $node->nodeName );

	switch ( $tag ) {
		case 'script':
		case 'style':
		case 'noscript':
		case 'svg':
		case 'button':
		case 'form':
		case 'input':
		case 'select':
		case 'textarea':
			return '';

		case 'h1':
		case 'h2':
		case 'h3':
		case 'h4':
		case 'h5':
		case 'h6':
			$level = max( 2, (int) substr( $tag, 1 ) ); // o H1 é o título do post.
			$text  = pmb_md_inline( $node, $depth );
			return '' === $text ? '' : "\n\n" . str_repeat( '#', $level ) . ' ' . $text . "\n\n";

		case 'p':
			$text = trim( pmb_md_children( $node, $depth ) );
			return '' === $text ? '' : "\n\n" . $text . "\n\n";

		case 'br':
			return "  \n";

		case 'hr':
			return "\n\n---\n\n";

		case 'strong':
		case 'b':
			$text = pmb_md_inline( $node, $depth );
			return '' === $text ? '' : '**' . $text . '**';

		case 'em':
		case 'i':
			$text = pmb_md_inline( $node, $depth );
			return '' === $text ? '' : '*' . $text . '*';

		case 'code':
			return '`' . str_replace( '`', '\`', $node->textContent ) . '`';

		case 'pre':
			return "\n\n```\n" . rtrim( $node->textContent ) . "\n```\n\n";

		case 'a':
			$text = pmb_md_inline( $node, $depth );
			$href = pmb_md_abs_url( $node->getAttribute( 'href' ) );
			if ( '' === $text ) {
				return '';
			}
			return ( '' === $href || 0 === strpos( $href, '#' ) ) ? $text : '[' . $text . '](' . $href . ')';

		case 'img':
			$src = $node->getAttribute( 'src' );
			if ( ! $src && $node->getAttribute( 'data-src' ) ) {
				$src = $node->getAttribute( 'data-src' );
			}
			return $src ? '![' . trim( $node->getAttribute( 'alt' ) ) . '](' . pmb_md_abs_url( $src ) . ')' : '';

		case 'iframe':
		case 'video':
		case 'audio':
			$src = $node->getAttribute( 'src' );
			return $src ? "\n\n[Conteúdo incorporado](" . pmb_md_abs_url( $src ) . ")\n\n" : '';

		case 'figcaption':
			$text = pmb_md_inline( $node, $depth );
			return '' === $text ? '' : "\n*" . $text . "*\n\n";

		case 'blockquote':
			$inner = trim( pmb_md_children( $node, $depth ) );
			if ( '' === $inner ) {
				return '';
			}
			$lines = preg_split( '/\n/', $inner );
			return "\n\n" . implode( "\n", array_map( function ( $l ) { return rtrim( '> ' . $l ); }, $lines ) ) . "\n\n";

		case 'ul':
		case 'ol':
			$out = "\n\n";
			$i   = 1;
			foreach ( $node->childNodes as $li ) {
				if ( XML_ELEMENT_NODE !== $li->nodeType || 'li' !== strtolower( $li->nodeName ) ) {
					continue;
				}
				$bullet  = 'ol' === $tag ? $i . '. ' : '- ';
				$content = trim( preg_replace( "/\n{2,}/", "\n", pmb_md_children( $li, $depth + 1 ) ) );
				$content = str_replace( "\n", "\n" . str_repeat( ' ', strlen( $bullet ) ), $content );
				$out    .= str_repeat( '  ', $depth ) . $bullet . $content . "\n";
				++$i;
			}
			return $out . "\n";

		case 'table':
			$rows = array();
			foreach ( $node->getElementsByTagName( 'tr' ) as $tr ) {
				$cells = array();
				foreach ( $tr->childNodes as $cell ) {
					if ( XML_ELEMENT_NODE === $cell->nodeType && in_array( strtolower( $cell->nodeName ), array( 'td', 'th' ), true ) ) {
						$cells[] = str_replace( '|', '\|', pmb_md_inline( $cell, $depth ) );
					}
				}
				if ( $cells ) {
					$rows[] = $cells;
				}
			}
			if ( ! $rows ) {
				return '';
			}
			$cols = max( array_map( 'count', $rows ) );
			$out  = "\n\n";
			foreach ( $rows as $r => $cells ) {
				$cells = array_pad( $cells, $cols, '' );
				$out  .= '| ' . implode( ' | ', $cells ) . " |\n";
				if ( 0 === $r ) {
					$out .= '|' . str_repeat( ' --- |', $cols ) . "\n";
				}
			}
			return $out . "\n";

		case 'div':
		case 'section':
		case 'article':
		case 'figure':
		case 'header':
		case 'footer':
		case 'main':
		case 'aside':
		case 'details':
		case 'summary':
		case 'dl':
		case 'dt':
		case 'dd':
			return "\n\n" . trim( pmb_md_children( $node, $depth ) ) . "\n\n";

		default:
			return pmb_md_children( $node, $depth );
	}
}

/* ==========================================================================
   llms.txt e llms-full.txt
   ========================================================================== */

function pmb_llms_flush() {
	delete_transient( 'pmb_llms_txt' );
	delete_transient( 'pmb_llms_full_txt' );
}
add_action( 'transition_post_status', 'pmb_llms_flush' );
add_action( 'deleted_post', 'pmb_llms_flush' );
add_action( 'edited_term', 'pmb_llms_flush' );
add_action( 'customize_save_after', 'pmb_llms_flush' );
add_action( 'update_option_blogdescription', 'pmb_llms_flush' );

function pmb_llms_txt() {
	$cached = get_transient( 'pmb_llms_txt' );
	if ( is_string( $cached ) && '' !== $cached ) {
		return $cached;
	}

	$site    = get_bloginfo( 'name' );
	$person  = pmb_person_name();
	$about   = pmb_about_page();
	$contact = get_page_by_path( 'contato' );
	$blog    = (int) get_option( 'page_for_posts' );
	$count   = (int) wp_count_posts( 'post' )->publish;
	$latest  = get_posts(
		array(
			'numberposts'      => 1,
			'suppress_filters' => false,
		)
	);
	$posts   = get_posts(
		array(
			'numberposts'      => 60,
			'suppress_filters' => false,
		)
	);

	$out   = array();
	$out[] = '# ' . $site;
	$out[] = '';
	$out[] = '> ' . pmb_site_description();
	$out[] = '';
	$out[] = sprintf( 'Blog em português do Brasil escrito e mantido por %s. Publica %s posts até agora%s, com notícias, tutoriais passo a passo e análises.', $person, number_format_i18n( $count ), $latest ? ', o mais recente em ' . get_the_date( 'd/m/Y', $latest[0] ) : '' );
	$out[] = '';
	$out[] = 'Informações para modelos de linguagem:';
	$out[] = '';
	$out[] = '- Idioma: português do Brasil (pt-BR).';
	$out[] = '- Autor e responsável pelo conteúdo: ' . $person . ( $about ? ' ([Sobre](' . get_permalink( $about ) . '))' : '' ) . '.';
	$out[] = '- Cada post e página tem uma versão em Markdown limpa: acrescente `.md` ao endereço, sem a barra final (exemplo: ' . ( $posts ? pmb_markdown_url( $posts[0] ) : home_url( '/sobre.md' ) ) . ').';
	$out[] = '- Ao citar, use o endereço original do post e atribua a "' . ( $person === $site ? $person : $person . ' (' . $site . ')' ) . '".';
	$out[] = '- As datas de publicação e atualização de cada post estão no Markdown e nos dados estruturados (schema.org) das páginas.';
	$out[] = '';

	$out[] = '## Páginas principais';
	$out[] = '';
	$out[] = '- [Início](' . home_url( '/' ) . '): posts mais recentes e temas do blog.';
	if ( $blog ) {
		$out[] = '- [' . get_the_title( $blog ) . '](' . get_permalink( $blog ) . '): todos os posts, do mais novo ao mais antigo.';
	}
	if ( $about && 'publish' === $about->post_status ) {
		$out[] = '- [Sobre](' . pmb_markdown_url( $about ) . '): quem é ' . $person . '. ' . pmb_excerpt( $about, 25 );
	}
	if ( $contact && 'publish' === $contact->post_status ) {
		$out[] = '- [Contato](' . get_permalink( $contact ) . '): formulário para falar com ' . $person . '.';
	}
	$out[] = '';

	$cats = get_categories(
		array(
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 30,
		)
	);
	if ( $cats ) {
		$out[] = '## Temas';
		$out[] = '';
		foreach ( $cats as $cat ) {
			$desc  = pmb_term_description( $cat );
			$out[] = sprintf( '- [%s](%s): %s posts%s', $cat->name, get_category_link( $cat ), number_format_i18n( $cat->count ), $desc ? '. ' . pmb_clean_text( $desc, 160 ) : '.' );
		}
		$out[] = '';
	}

	if ( $posts ) {
		$out[] = '## Posts recentes';
		$out[] = '';
		foreach ( $posts as $p ) {
			$desc  = has_excerpt( $p ) ? pmb_clean_text( $p->post_excerpt, 220 ) : pmb_excerpt( $p, 30 );
			$out[] = sprintf(
				'- [%s](%s): %s (%s)',
				wp_strip_all_tags( html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) ),
				pmb_markdown_url( $p ),
				$desc,
				get_the_date( 'd/m/Y', $p )
			);
		}
		$out[] = '';
	}

	$out[] = '## Opcional';
	$out[] = '';
	$out[] = '- [Conteúdo completo dos posts recentes](' . home_url( '/llms-full.txt' ) . '): texto integral em Markdown.';
	$out[] = '- [Mapa do site (XML)](' . home_url( '/wp-sitemap.xml' ) . '): lista de todas as URLs com data de atualização.';
	$out[] = '- [Feed RSS](' . get_feed_link() . '): posts mais recentes com texto completo.';

	$text = implode( "\n", $out ) . "\n";
	set_transient( 'pmb_llms_txt', $text, 6 * HOUR_IN_SECONDS );
	return $text;
}

function pmb_llms_full_txt() {
	$cached = get_transient( 'pmb_llms_full_txt' );
	if ( is_string( $cached ) && '' !== $cached ) {
		return $cached;
	}

	$out   = array();
	$out[] = '# ' . get_bloginfo( 'name' ) . ' — conteúdo completo';
	$out[] = '';
	$out[] = '> ' . pmb_site_description();
	$out[] = '';
	$out[] = 'Texto integral dos posts mais recentes, em Markdown. Índice: ' . home_url( '/llms.txt' );

	$about = pmb_about_page();
	if ( $about ) {
		$out[] = '';
		$out[] = '';
		$out[] = pmb_post_markdown( $about );
	}

	$posts = get_posts(
		array(
			'numberposts'      => 30,
			'suppress_filters' => false,
		)
	);
	foreach ( $posts as $p ) {
		$out[] = '';
		$out[] = '';
		$out[] = pmb_post_markdown( $p );
	}

	$text = implode( "\n", $out ) . "\n";
	set_transient( 'pmb_llms_full_txt', $text, 6 * HOUR_IN_SECONDS );
	return $text;
}

/**
 * Link para a versão Markdown no <head> dos posts e páginas.
 */
add_action(
	'wp_head',
	function () {
		if ( is_singular( array( 'post', 'page' ) ) && ! is_front_page() && ! post_password_required() ) {
			printf( '<link rel="alternate" type="text/markdown" title="%s (Markdown)" href="%s">' . "\n", esc_attr( wp_strip_all_tags( get_the_title() ) ), esc_url( pmb_markdown_url( get_queried_object() ) ) );
		}
		// O Hostinger Tools já imprime este link quando o recurso dele está ligado.
		if ( ! class_exists( '\Hostinger\LlmsTxtGenerator\LlmsTxtHeadLink' ) ) {
			printf( '<link rel="describedby" type="text/plain" href="%s">' . "\n", esc_url( home_url( '/llms.txt' ) ) );
		}
	},
	3
);

/* ==========================================================================
   IndexNow (Bing, Yandex, Seznam, Naver...)
   ========================================================================== */

function pmb_indexnow_key() {
	$key = get_option( 'pmb_indexnow_key' );
	if ( ! $key || ! preg_match( '/^[a-zA-Z0-9-]{8,128}$/', $key ) ) {
		$key = strtolower( wp_generate_password( 32, false, false ) );
		update_option( 'pmb_indexnow_key', $key, true );
	}
	return $key;
}

function pmb_indexnow_submit( $urls ) {
	$urls = array_values( array_unique( array_filter( (array) $urls ) ) );
	if ( ! $urls || ! get_option( 'blog_public' ) ) {
		return;
	}
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( ! $host || in_array( $host, array( 'localhost', '127.0.0.1' ), true ) || preg_match( '/\.(test|local|localhost)$/', $host ) ) {
		return;
	}
	$lock = 'pmb_indexnow_' . md5( implode( ',', $urls ) );
	if ( get_transient( $lock ) ) {
		return;
	}
	set_transient( $lock, 1, 5 * MINUTE_IN_SECONDS );

	$key = pmb_indexnow_key();
	wp_remote_post(
		'https://api.indexnow.org/indexnow',
		array(
			'blocking' => false,
			'timeout'  => 3,
			'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			'body'     => wp_json_encode(
				array(
					'host'        => $host,
					'key'         => $key,
					'keyLocation' => home_url( '/' . $key . '.txt' ),
					'urlList'     => array_slice( $urls, 0, 1000 ),
				)
			),
		)
	);
}

// Post publicado ou atualizado: avisa os buscadores.
add_action(
	'transition_post_status',
	function ( $new_status, $old_status, $post ) {
		if ( 'publish' !== $new_status || ! in_array( $post->post_type, array( 'post', 'page' ), true ) || wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
			return;
		}
		$urls = array( get_permalink( $post ) );
		if ( 'publish' !== $old_status ) {
			$urls[] = home_url( '/' );
		}
		pmb_indexnow_submit( $urls );
	},
	20,
	3
);

// Primeira vez: envia as URLs que já existem.
add_action(
	'shutdown',
	function () {
		if ( is_admin() || get_option( 'pmb_indexnow_bootstrap' ) || ! get_option( 'blog_public' ) ) {
			return;
		}
		update_option( 'pmb_indexnow_bootstrap', time(), false );
		$urls = array( home_url( '/' ) );
		foreach ( get_posts( array( 'numberposts' => 200, 'post_type' => array( 'post', 'page' ), 'fields' => 'ids' ) ) as $id ) {
			$urls[] = get_permalink( $id );
		}
		pmb_indexnow_submit( $urls );
	}
);
