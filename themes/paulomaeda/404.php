<?php
/**
 * Página não encontrada.
 */

get_header();
?>

<section class="section">
	<div class="container container--narrow notfound">
		<p class="notfound__code">404</p>
		<h1 class="page-head__title">Página não encontrada</h1>
		<p>O conteúdo que você procura pode ter mudado de endereço. Tente uma busca:</p>
		<?php get_search_form(); ?>
		<p><a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo pmb_icon( 'arrow-left' ); // phpcs:ignore ?> Voltar ao início</a></p>
	</div>
</section>

<?php
get_footer();
