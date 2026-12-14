<?php
/**
 * Funções auxiliares usadas pelo tema.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tempo estimado de leitura em minutos.
 */
function pmb_reading_time( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return 1;
	}
	$words = str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) );
	return max( 1, (int) ceil( $words / 220 ) );
}

/**
 * Resumo limpo: usa o excerpt manual ou corta o conteúdo
 * (posts automáticos geralmente chegam sem excerpt).
 */
function pmb_excerpt( $post = null, $words = 24 ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$text = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
	$text = wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $text ) ) );
	$text = html_entity_decode( $text, ENT_QUOTES, get_bloginfo( 'charset' ) );
	return wp_trim_words( $text, $words, '…' );
}

/**
 * Primeira imagem encontrada no conteúdo do post.
 */
function pmb_first_content_image( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $post->post_content, $m ) ) {
		return esc_url_raw( $m[1] );
	}
	return '';
}

/**
 * HTML da imagem do post: destacada > primeira do conteúdo > vazio.
 */
function pmb_post_image( $post = null, $size = 'pm-card', $attr = array() ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$attr = wp_parse_args(
		$attr,
		array(
			'loading'  => 'lazy',
			'decoding' => 'async',
			'alt'      => '',
		)
	);

	if ( has_post_thumbnail( $post ) ) {
		return get_the_post_thumbnail( $post, $size, $attr );
	}

	$src = pmb_first_content_image( $post );
	if ( $src ) {
		$html = '<img src="' . esc_url( $src ) . '"';
		foreach ( $attr as $key => $value ) {
			$html .= ' ' . esc_attr( $key ) . '="' . esc_attr( $value ) . '"';
		}
		return $html . '>';
	}

	return '';
}

/**
 * URL da imagem do post (usada no SEO / Open Graph).
 */
function pmb_post_image_url( $post = null, $size = 'large' ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( has_post_thumbnail( $post ) ) {
		return (string) get_the_post_thumbnail_url( $post, $size );
	}
	return pmb_first_content_image( $post );
}

/**
 * Ícones SVG (traço), sem dependências externas.
 */
function pmb_icon( $name, $class = '' ) {
	$icons = array(
		'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
		'close'     => '<path d="M18 6 6 18M6 6l12 12"/>',
		'sun'       => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>',
		'moon'      => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
		'search'    => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
		'arrow'     => '<path d="M5 12h14M12 5l7 7-7 7"/>',
		'arrow-left'=> '<path d="M19 12H5M12 19l-7-7 7-7"/>',
		'clock'     => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
		'link'      => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
		'mail'      => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
		'rss'       => '<path d="M4 11a9 9 0 0 1 9 9M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/>',
		'whatsapp'  => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
		'github'    => '<path d="M15 22v-4a4.8 4.8 0 0 0-1-3.5c3 0 6-2 6-5.5.08-1.25-.27-2.48-1-3.5.28-1.15.28-2.35 0-3.5 0 0-1 0-3 1.5-2.64-.5-5.36-.5-8 0C6 2 5 2 5 2c-.3 1.15-.3 2.35 0 3.5A5.4 5.4 0 0 0 4 9c0 3.5 3 5.5 6 5.5-.39.49-.68 1.05-.85 1.65-.17.6-.22 1.23-.15 1.85v4"/><path d="M9 18c-4.51 2-5-2-7-2"/>',
		'linkedin'  => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>',
		'instagram' => '<rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><path d="M17.5 6.5h.01"/>',
		'youtube'   => '<path d="M2.5 17a24 24 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.6 49.6 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24 24 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.6 49.6 0 0 1-16.2 0A2 2 0 0 1 2.5 17"/><path d="m10 15 5-3-5-3z"/>',
		'x'         => '<path d="M4 4l11.733 16H20L8.267 4z"/><path d="M4 20l6.768-6.768M13.228 10.772 20 4"/>',
	);

	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}

	return '<svg class="icon ' . esc_attr( $class ) . '" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
}

/**
 * Redes sociais configuradas no Personalizar.
 */
function pmb_social_links() {
	$networks = array(
		'github'    => 'GitHub',
		'linkedin'  => 'LinkedIn',
		'instagram' => 'Instagram',
		'x'         => 'X',
		'youtube'   => 'YouTube',
	);
	$links    = array();
	foreach ( $networks as $key => $label ) {
		$url = get_theme_mod( 'pm_social_' . $key, '' );
		if ( $url ) {
			$links[ $key ] = array(
				'label' => $label,
				'url'   => $url,
			);
		}
	}
	return $links;
}
