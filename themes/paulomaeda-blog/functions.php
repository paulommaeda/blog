<?php
/**
 * Tema Paulo Maeda — funções.
 * Este tema vem dentro do plugin "Paulo Maeda Blog" e depende dele.
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'pmb_icon' ) ) {
	// Segurança: se o plugin estiver desativado, carrega os helpers dele mesmo assim.
	foreach ( array( dirname( __DIR__, 2 ) . '/includes/helpers.php', WP_PLUGIN_DIR . '/paulomaeda-blog/includes/helpers.php' ) as $pm_helpers ) {
		if ( file_exists( $pm_helpers ) ) {
			require_once $pm_helpers;
			break;
		}
	}
}

if ( ! function_exists( 'pmb_contact_recipient' ) ) {
	function pmb_contact_recipient() {
		$email = get_theme_mod( 'pm_contact_email', '' );
		return is_email( $email ) ? $email : get_option( 'admin_email' );
	}
}

define( 'PM_THEME_VERSION', '1.0.0' );

/**
 * Recursos do tema.
 */
add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'paulomaeda', get_template_directory() . '/languages' );

		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 80,
				'width'       => 240,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);

		add_editor_style( 'assets/css/editor.css' );

		add_image_size( 'pm-card', 800, 450, true );
		add_image_size( 'pm-hero', 1600, 900, true );
		add_image_size( 'pm-portrait', 720, 900, true );

		register_nav_menus(
			array(
				'primary' => 'Menu principal',
				'footer'  => 'Menu do rodapé',
			)
		);
	}
);

add_action(
	'after_setup_theme',
	function () {
		$GLOBALS['content_width'] = 760;
	},
	0
);

/**
 * CSS e JS.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$dir = get_template_directory();
		$uri = get_template_directory_uri();

		wp_enqueue_style( 'paulomaeda', get_stylesheet_uri(), array(), (string) filemtime( $dir . '/style.css' ) );

		$accent = sanitize_hex_color( get_theme_mod( 'pm_accent', '#ff5a36' ) );
		if ( $accent ) {
			wp_add_inline_style( 'paulomaeda', ':root{--accent:' . $accent . ';}' );
		}

		wp_enqueue_script( 'paulomaeda', $uri . '/assets/js/main.js', array(), (string) filemtime( $dir . '/assets/js/main.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );

		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
);

/**
 * Aplica o tema claro/escuro salvo antes da pintura (evita "piscar").
 */
add_action(
	'wp_head',
	function () {
		echo "<script>(function(){try{var t=localStorage.getItem('pm-theme');if(t){document.documentElement.setAttribute('data-theme',t);}}catch(e){}})();</script>\n";
	},
	0
);

/**
 * Personalizar (Aparência > Personalizar).
 */
add_action(
	'customize_register',
	function ( $wp_customize ) {
		$wp_customize->add_setting(
			'pm_accent',
			array(
				'default'           => '#ff5a36',
				'sanitize_callback' => 'sanitize_hex_color',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'pm_accent',
				array(
					'label'   => 'Cor de destaque',
					'section' => 'colors',
				)
			)
		);

		$wp_customize->add_section(
			'pm_social',
			array(
				'title'    => 'Redes sociais e contato',
				'priority' => 31,
			)
		);

		$wp_customize->add_setting(
			'pm_contact_email',
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_email',
			)
		);
		$wp_customize->add_control(
			'pm_contact_email',
			array(
				'label'       => 'E-mail que recebe o formulário de contato',
				'description' => 'Vazio = e-mail do administrador do site.',
				'section'     => 'pm_social',
				'type'        => 'email',
			)
		);

		$wp_customize->add_setting(
			'pm_show_email',
			array(
				'default'           => false,
				'sanitize_callback' => 'wp_validate_boolean',
			)
		);
		$wp_customize->add_control(
			'pm_show_email',
			array(
				'label'   => 'Mostrar este e-mail na página de contato',
				'section' => 'pm_social',
				'type'    => 'checkbox',
			)
		);

		foreach ( array( 'github' => 'GitHub', 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'x' => 'X (Twitter)', 'youtube' => 'YouTube' ) as $key => $label ) {
			$wp_customize->add_setting(
				'pm_social_' . $key,
				array(
					'default'           => '',
					'sanitize_callback' => 'esc_url_raw',
				)
			);
			$wp_customize->add_control(
				'pm_social_' . $key,
				array(
					'label'   => $label . ' (URL)',
					'section' => 'pm_social',
					'type'    => 'url',
				)
			);
		}
	}
);

/**
 * Menu padrão quando nenhum menu foi criado.
 */
function pm_fallback_menu() {
	$items = array();
	foreach ( array( 'inicio', 'blog', 'sobre', 'contato' ) as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			$url     = (int) get_option( 'page_on_front' ) === (int) $page->ID ? home_url( '/' ) : get_permalink( $page );
			$current = is_page( $page->ID ) || ( 'blog' === $slug && is_home() ) ? ' class="current-menu-item"' : '';
			$items[] = '<li' . $current . '><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $page ) ) . '</a></li>';
		}
	}
	if ( ! $items ) {
		$items[] = '<li><a href="' . esc_url( home_url( '/' ) ) . '">Início</a></li>';
	}
	echo '<ul class="menu">' . implode( '', $items ) . '</ul>'; // phpcs:ignore
}

/**
 * Categoria principal do post (link).
 */
function pm_post_category( $post = null ) {
	$cats = get_the_category( $post ? get_post( $post )->ID : 0 );
	if ( ! $cats ) {
		return;
	}
	printf(
		'<a class="chip" href="%s">%s</a>',
		esc_url( get_category_link( $cats[0]->term_id ) ),
		esc_html( $cats[0]->name )
	);
}

/**
 * Data + tempo de leitura.
 */
function pm_post_meta( $post = null, $show_updated = false ) {
	$post     = get_post( $post );
	$modified = (int) get_post_modified_time( 'U', true, $post );
	$updated  = $show_updated && $modified - (int) get_post_time( 'U', true, $post ) > DAY_IN_SECONDS;
	?>
	<div class="meta">
		<time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>"><?php echo esc_html( get_the_date( '', $post ) ); ?></time>
		<?php if ( $updated ) : ?>
			<span class="meta__sep" aria-hidden="true">·</span>
			<span>Atualizado em <time datetime="<?php echo esc_attr( get_the_modified_date( 'c', $post ) ); ?>"><?php echo esc_html( get_the_modified_date( '', $post ) ); ?></time></span>
		<?php endif; ?>
		<span class="meta__sep" aria-hidden="true">·</span>
		<span><?php echo pmb_icon( 'clock' ); // phpcs:ignore ?> <?php echo esc_html( pmb_reading_time( $post ) ); ?> min de leitura</span>
	</div>
	<?php
}

/**
 * Nome do autor com link para a página Sobre (rel="author").
 */
function pm_author_link( $class = '' ) {
	$name  = function_exists( 'pmb_person_name' ) ? pmb_person_name() : get_the_author();
	$about = get_page_by_path( 'sobre' );
	if ( $about ) {
		printf( '<a class="%s" href="%s" rel="author">%s</a>', esc_attr( $class ), esc_url( get_permalink( $about ) ), esc_html( $name ) );
	} else {
		printf( '<span class="%s">%s</span>', esc_attr( $class ), esc_html( $name ) );
	}
}

/**
 * Trilha de navegação visível (mesmos dados do JSON-LD).
 */
function pm_breadcrumbs() {
	if ( ! function_exists( 'pmb_breadcrumbs' ) ) {
		pm_post_category();
		return;
	}
	$items = pmb_breadcrumbs();
	if ( count( $items ) < 2 ) {
		return;
	}
	echo '<nav class="breadcrumbs" aria-label="Trilha de navegação"><ol>';
	$last = count( $items ) - 1;
	foreach ( $items as $i => $item ) {
		if ( $i === $last ) {
			printf( '<li aria-current="page"><span>%s</span></li>', esc_html( $item['name'] ) );
		} else {
			printf( '<li><a href="%s">%s</a></li>', esc_url( $item['url'] ), esc_html( $item['name'] ) );
		}
	}
	echo '</ol></nav>';
}

/**
 * Paginação padrão.
 */
function pm_pagination() {
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'prev_text'          => pmb_icon( 'arrow-left' ) . '<span class="screen-reader-text">Anterior</span>',
			'next_text'          => '<span class="screen-reader-text">Próxima</span>' . pmb_icon( 'arrow' ),
			'screen_reader_text' => 'Navegação entre páginas',
		)
	);
}

/**
 * Lista de redes sociais.
 */
function pm_social_list( $class = 'social' ) {
	$links = pmb_social_links();
	if ( ! $links ) {
		return;
	}
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( $links as $key => $link ) {
		printf(
			'<li><a href="%1$s" target="_blank" rel="noopener me" aria-label="%2$s">%3$s</a></li>',
			esc_url( $link['url'] ),
			esc_attr( $link['label'] ),
			pmb_icon( $key ) // phpcs:ignore
		);
	}
	echo '</ul>';
}

/**
 * Resumo mais curto nas listagens.
 */
add_filter(
	'excerpt_length',
	function () {
		return 24;
	}
);
add_filter(
	'excerpt_more',
	function () {
		return '…';
	}
);

/**
 * Remove o prefixo "Categoria:" / "Tag:" dos títulos de arquivo.
 */
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

/**
 * Área de widgets no rodapé (opcional).
 */
add_action(
	'widgets_init',
	function () {
		register_sidebar(
			array(
				'name'          => 'Rodapé',
				'id'            => 'footer-1',
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget-title">',
				'after_title'   => '</h2>',
			)
		);
	}
);
