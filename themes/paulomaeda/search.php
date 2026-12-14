<?php
/**
 * Resultados de busca.
 */

get_header();
global $wp_query;
?>

<header class="page-head">
	<div class="container">
		<p class="kicker">Busca</p>
		<h1 class="page-head__title">Resultados para “<?php echo esc_html( get_search_query() ); ?>”</h1>
		<p class="page-head__count"><?php echo esc_html( sprintf( _n( '%s resultado', '%s resultados', (int) $wp_query->found_posts, 'paulomaeda' ), number_format_i18n( (int) $wp_query->found_posts ) ) ); ?></p>
		<?php get_search_form(); ?>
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
			<div class="empty">
				<p class="empty__title">Nenhum resultado encontrado.</p>
				<p>Tente outras palavras-chave.</p>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
