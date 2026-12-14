</main>

<footer class="site-footer">
	<div class="container">
		<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
			<div class="footer-widgets"><?php dynamic_sidebar( 'footer-1' ); ?></div>
		<?php endif; ?>

		<div class="site-footer__inner">
			<div class="site-footer__about">
				<a class="brand__name" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<span class="brand__mark" aria-hidden="true"><?php echo esc_html( mb_substr( get_bloginfo( 'name' ), 0, 1 ) ); ?></span>
					<span><?php bloginfo( 'name' ); ?></span>
				</a>
				<?php if ( get_bloginfo( 'description' ) ) : ?>
					<p><?php bloginfo( 'description' ); ?></p>
				<?php endif; ?>
			</div>

			<nav aria-label="Menu do rodapé">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => false,
						'menu_class'     => 'footer-menu',
						'depth'          => 1,
						'fallback_cb'    => 'pm_fallback_menu',
					)
				);
				?>
			</nav>

			<div class="site-footer__social">
				<?php pm_social_list(); ?>
				<a class="icon-button" href="<?php echo esc_url( get_feed_link() ); ?>" aria-label="Feed RSS"><?php echo pmb_icon( 'rss' ); // phpcs:ignore ?></a>
			</div>
		</div>

		<div class="site-footer__bottom">
			<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. Todos os direitos reservados.</p>
			<a href="#top" class="back-to-top">Voltar ao topo ↑</a>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
