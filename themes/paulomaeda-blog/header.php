<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
	<meta name="theme-color" content="#0f1115" media="(prefers-color-scheme: dark)">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main">Pular para o conteúdo</a>

<header class="site-header" id="top">
	<div class="container site-header__inner">
		<div class="brand">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a class="brand__name" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<span class="brand__mark" aria-hidden="true"><?php echo esc_html( mb_substr( get_bloginfo( 'name' ), 0, 1 ) ); ?></span>
					<span><?php bloginfo( 'name' ); ?></span>
				</a>
			<?php endif; ?>
		</div>

		<div class="site-header__actions">
			<button class="icon-button theme-toggle" type="button" aria-label="Alternar tema claro/escuro">
				<?php echo pmb_icon( 'moon', 'theme-toggle__moon' ); // phpcs:ignore ?>
				<?php echo pmb_icon( 'sun', 'theme-toggle__sun' ); // phpcs:ignore ?>
			</button>
			<button class="icon-button nav-toggle" type="button" aria-controls="site-nav" aria-expanded="false" aria-label="Abrir menu">
				<?php echo pmb_icon( 'menu', 'nav-toggle__open' ); // phpcs:ignore ?>
				<?php echo pmb_icon( 'close', 'nav-toggle__close' ); // phpcs:ignore ?>
			</button>
		</div>

		<nav class="site-nav" id="site-nav" aria-label="Menu principal">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'menu',
					'depth'          => 2,
					'fallback_cb'    => 'pm_fallback_menu',
				)
			);
			?>
			<form class="nav-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="nav-search-input">Buscar</label>
				<?php echo pmb_icon( 'search' ); // phpcs:ignore ?>
				<input id="nav-search-input" type="search" name="s" placeholder="Buscar no blog…" value="<?php echo esc_attr( get_search_query() ); ?>">
			</form>
		</nav>
	</div>
</header>

<main id="main" class="site-main" tabindex="-1">
