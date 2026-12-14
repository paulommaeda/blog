<?php
/**
 * Ativação: cria as páginas principais e define a página inicial.
 */

defined( 'ABSPATH' ) || exit;

function pmb_default_pages() {
	return array(
		'inicio'  => array(
			'title'   => 'Início',
			'content' => '',
		),
		'blog'    => array(
			'title'   => 'Blog',
			'content' => '',
		),
		'sobre'   => array(
			'title'   => 'Sobre',
			'content' => "<!-- wp:paragraph -->\n<p>Olá! Eu sou o Paulo Maeda. Este é o meu espaço para compartilhar ideias, aprendizados e novidades.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>Edite esta página em <strong>Páginas &gt; Sobre</strong> e defina uma imagem destacada para exibir sua foto.</p>\n<!-- /wp:paragraph -->",
		),
		'contato' => array(
			'title'   => 'Contato',
			'content' => "<!-- wp:paragraph -->\n<p>Quer falar comigo? Preencha o formulário abaixo e eu respondo assim que possível.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:shortcode -->\n[pm_contato]\n<!-- /wp:shortcode -->",
		),
	);
}

function pmb_activate() {
	$ids = array();

	foreach ( pmb_default_pages() as $slug => $page ) {
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing ) {
			$ids[ $slug ] = (int) $existing->ID;
			continue;
		}

		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $page['title'],
				'post_name'    => $slug,
				'post_content' => $page['content'],
			)
		);

		if ( $id && ! is_wp_error( $id ) ) {
			$ids[ $slug ] = (int) $id;
		}
	}

	// Só altera a leitura se o site ainda mostra os posts na página inicial (padrão do WP).
	if ( 'posts' === get_option( 'show_on_front' ) && ! empty( $ids['inicio'] ) && ! empty( $ids['blog'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['inicio'] );
		update_option( 'page_for_posts', $ids['blog'] );
	}

	update_option( 'pmb_version', PMB_VERSION );
	flush_rewrite_rules();
}

/**
 * Aviso no painel para ativar o tema incluído no plugin.
 */
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'switch_themes' ) || PMB_THEME === get_stylesheet() ) {
			return;
		}
		$url = wp_nonce_url(
			admin_url( 'themes.php?action=activate&stylesheet=' . rawurlencode( PMB_THEME ) ),
			'switch-theme_' . PMB_THEME
		);
		printf(
			'<div class="notice notice-info"><p><strong>Paulo Maeda Blog:</strong> o tema do blog está instalado. <a class="button button-primary" href="%s">Ativar tema</a></p></div>',
			esc_url( $url )
		);
	}
);

/**
 * Link "Ativar tema" na lista de plugins.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( PMB_FILE ),
	function ( $links ) {
		$links[] = '<a href="' . esc_url( admin_url( 'customize.php' ) ) . '">Personalizar</a>';
		return $links;
	}
);
