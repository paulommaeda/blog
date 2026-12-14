<?php
/**
 * Página de posts (Blog).
 */

get_header();

$pm_posts_page = get_option( 'page_for_posts' );
?>

<header class="page-head">
	<div class="container">
		<p class="kicker">Blog</p>
		<h1 class="page-head__title"><?php echo $pm_posts_page ? esc_html( get_the_title( $pm_posts_page ) ) : 'Todos os posts'; ?></h1>
		<p class="page-head__desc">Artigos, notas e ideias — do mais recente ao mais antigo.</p>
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
