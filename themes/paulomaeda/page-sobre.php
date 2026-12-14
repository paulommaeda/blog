<?php
/**
 * Página Sobre (slug "sobre"). A imagem destacada da página é usada como foto.
 */

get_header();

while ( have_posts() ) :
	the_post();
	$pm_contact = get_page_by_path( 'contato' );
	?>
	<article <?php post_class( 'about' ); ?>>
		<div class="container about__inner">
			<div class="about__photo">
				<?php if ( has_post_thumbnail() ) : ?>
					<?php the_post_thumbnail( 'pm-portrait', array( 'loading' => 'eager' ) ); ?>
				<?php else : ?>
					<?php echo get_avatar( (int) get_post_field( 'post_author' ), 480, '', get_the_title(), array( 'class' => 'about__avatar' ) ); ?>
				<?php endif; ?>
			</div>

			<div class="about__text">
				<p class="kicker">Sobre</p>
				<h1 class="page-head__title"><?php the_title(); ?></h1>
				<div class="prose">
					<?php the_content(); ?>
				</div>

				<div class="about__actions">
					<?php if ( $pm_contact ) : ?>
						<a class="button" href="<?php echo esc_url( get_permalink( $pm_contact ) ); ?>">Fale comigo <?php echo pmb_icon( 'arrow' ); // phpcs:ignore ?></a>
					<?php endif; ?>
					<?php pm_social_list(); ?>
				</div>
			</div>
		</div>
	</article>

	<?php
	$pm_latest = new WP_Query(
		array(
			'posts_per_page'      => 3,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( $pm_latest->have_posts() ) :
		?>
		<section class="section">
			<div class="container">
				<h2 class="section__title">Últimos posts</h2>
				<div class="grid">
					<?php
					while ( $pm_latest->have_posts() ) :
						$pm_latest->the_post();
						get_template_part( 'template-parts/card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>
	<?php
endwhile;

get_footer();
