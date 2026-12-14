<?php
/**
 * Arquivo: categorias, tags, autor e datas.
 */

get_header();
?>

<header class="page-head">
	<div class="container">
		<p class="kicker">
			<?php
			if ( is_category() ) {
				echo 'Categoria';
			} elseif ( is_tag() ) {
				echo 'Tag';
			} elseif ( is_author() ) {
				echo 'Autor';
			} elseif ( is_date() ) {
				echo 'Arquivo';
			} else {
				echo 'Arquivo';
			}
			?>
		</p>
		<h1 class="page-head__title"><?php the_archive_title(); ?></h1>
		<?php the_archive_description( '<div class="page-head__desc">', '</div>' ); ?>
		<p class="page-head__count">
			<?php
			global $wp_query;
			$pm_total = (int) $wp_query->found_posts;
			echo esc_html( sprintf( _n( '%s post', '%s posts', $pm_total, 'paulomaeda' ), number_format_i18n( $pm_total ) ) );
			?>
		</p>
	</div>
</header>

<section class="section section--tight">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/card' );
				endwhile;
				?>
			</div>
			<?php pm_pagination(); ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/empty' ); ?>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
