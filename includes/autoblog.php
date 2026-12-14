<?php
/**
 * Ajustes para posts publicados automaticamente (plugin Autoblog e similares).
 *
 * - Se o post chegar sem imagem destacada, usa a primeira imagem da
 *   biblioteca de mídia encontrada no conteúdo como destacada.
 * - Garante um resumo (excerpt) para listagens e SEO.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tenta descobrir o ID de anexo da primeira imagem do conteúdo.
 */
function pmb_find_content_attachment_id( $content ) {
	// Imagens inseridas pelo editor têm a classe wp-image-ID.
	if ( preg_match( '/wp-image-(\d+)/', $content, $m ) ) {
		$id = (int) $m[1];
		if ( $id && wp_attachment_is_image( $id ) ) {
			return $id;
		}
	}

	if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $m ) ) {
		// Remove o sufixo de tamanho (-800x450) para achar o original.
		$url = preg_replace( '/-\d+x\d+(?=\.[a-z]{3,4}(\?|$))/i', '', $m[1] );
		$id  = attachment_url_to_postid( $url );
		if ( $id && wp_attachment_is_image( $id ) ) {
			return (int) $id;
		}
	}

	return 0;
}

function pmb_autoblog_prepare_post( $post_id, $post ) {
	if ( 'post' !== $post->post_type || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}

	if ( ! has_post_thumbnail( $post_id ) ) {
		$attachment_id = pmb_find_content_attachment_id( $post->post_content );
		if ( $attachment_id ) {
			set_post_thumbnail( $post_id, $attachment_id );
		}
	}

	if ( '' === trim( $post->post_excerpt ) && '' !== trim( $post->post_content ) ) {
		remove_action( 'wp_insert_post', 'pmb_autoblog_on_insert', 20 );
		wp_update_post(
			array(
				'ID'           => $post_id,
				'post_excerpt' => pmb_excerpt( $post, 30 ),
			)
		);
		add_action( 'wp_insert_post', 'pmb_autoblog_on_insert', 20, 3 );
	}
}

/**
 * Roda em qualquer inserção/atualização (REST, XML-RPC, wp_insert_post direto),
 * mas só age quando o post está publicado ou agendado.
 */
function pmb_autoblog_on_insert( $post_id, $post, $update ) {
	if ( ! in_array( $post->post_status, array( 'publish', 'future' ), true ) ) {
		return;
	}
	pmb_autoblog_prepare_post( $post_id, $post );
}
add_action( 'wp_insert_post', 'pmb_autoblog_on_insert', 20, 3 );
