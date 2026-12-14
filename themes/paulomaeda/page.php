<?php
/**
 * Página genérica.
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'entry' ); ?>>
		<header class="page-head">
			<div class="container container--narrow">
				<h1 class="page-head__title"><?php the_title(); ?></h1>
			</div>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="entry__cover container"><?php the_post_thumbnail( 'pm-hero' ); ?></figure>
		<?php endif; ?>

		<div class="entry__content prose container container--narrow">
			<?php the_content(); ?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
