<?php
/**
 * Página Contato (slug "contato").
 * Se o conteúdo da página não tiver o shortcode [pm_contato], o formulário é exibido automaticamente.
 */

get_header();

while ( have_posts() ) :
	the_post();
	$pm_email = get_theme_mod( 'pm_show_email', false ) ? pmb_contact_recipient() : '';
	$pm_links = pmb_social_links();
	?>
	<article <?php post_class( 'contact' ); ?>>
		<div class="container contact__inner">
			<div class="contact__intro">
				<p class="kicker">Contato</p>
				<h1 class="page-head__title"><?php the_title(); ?></h1>

				<?php if ( $pm_email || $pm_links ) : ?>
					<ul class="contact__channels">
						<?php if ( $pm_email ) : ?>
							<li><a href="mailto:<?php echo esc_attr( antispambot( $pm_email ) ); ?>"><?php echo pmb_icon( 'mail' ); // phpcs:ignore ?> <?php echo esc_html( antispambot( $pm_email ) ); ?></a></li>
						<?php endif; ?>
						<?php foreach ( $pm_links as $pm_key => $pm_link ) : ?>
							<li><a href="<?php echo esc_url( $pm_link['url'] ); ?>" target="_blank" rel="noopener me"><?php echo pmb_icon( $pm_key ); // phpcs:ignore ?> <?php echo esc_html( $pm_link['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<div class="contact__form card-surface">
				<div class="prose">
					<?php the_content(); ?>
				</div>
				<?php
				if ( ! has_shortcode( get_the_content(), 'pm_contato' ) ) {
					echo do_shortcode( '[pm_contato]' );
				}
				?>
			</div>
		</div>
	</article>
	<?php
endwhile;

get_footer();
