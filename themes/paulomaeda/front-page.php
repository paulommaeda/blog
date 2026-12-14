<?php
/**
 * Página inicial: apresentação + post em destaque + últimos posts + categorias.
 */

get_header();

$pm_posts = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => 7,
		'ignore_sticky_posts' => false,
		'no_found_rows'       => true,
	)
);

$pm_blog_url = get_option( 'page_for_posts' ) ? get_permalink( get_option( 'page_for_posts' ) ) : home_url( '/' );
$pm_about    = get_page_by_path( 'sobre' );
$pm_contact  = get_page_by_path( 'contato' );
?>

<section class="hero">
	<div class="container hero__inner">
		<p class="kicker"><?php echo esc_html( get_theme_mod( 'pm_hero_kicker', 'Blog pessoal' ) ); ?></p>
		<h1 class="hero__title"><?php echo esc_html( get_theme_mod( 'pm_hero_title', 'Olá, eu sou o Paulo Maeda.' ) ); ?></h1>
		<p class="hero__text"><?php echo esc_html( get_theme_mod( 'pm_hero_text', 'Escrevo sobre tecnologia, educação, carreira e as ideias que encontro pelo caminho.' ) ); ?></p>
		<div class="hero__actions">
			<a class="button" href="<?php echo esc_url( $pm_blog_url ); ?>">Ler o blog <?php echo pmb_icon( 'arrow' ); // phpcs:ignore ?></a>
			<?php if ( $pm_about ) : ?>
				<a class="button button--ghost" href="<?php echo esc_url( get_permalink( $pm_about ) ); ?>">Sobre mim</a>
			<?php endif; ?>
		</div>
		<?php pm_social_list( 'social social--hero' ); ?>
	</div>
</section>

<?php if ( $pm_posts->have_posts() ) : ?>
	<section class="section">
		<div class="container">
			<?php
			$pm_posts->the_post();
			get_template_part( 'template-parts/card', null, array( 'featured' => true ) );
			?>
		</div>
	</section>

	<?php if ( $pm_posts->have_posts() ) : ?>
		<section class="section section--tight">
			<div class="container">
				<div class="section__head">
					<h2 class="section__title">Posts recentes</h2>
					<a class="link-arrow" href="<?php echo esc_url( $pm_blog_url ); ?>">Ver todos <?php echo pmb_icon( 'arrow' ); // phpcs:ignore ?></a>
				</div>
				<div class="grid">
					<?php
					while ( $pm_posts->have_posts() ) :
						$pm_posts->the_post();
						get_template_part( 'template-parts/card' );
					endwhile;
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>
	<?php wp_reset_postdata(); ?>
<?php else : ?>
	<section class="section"><div class="container"><?php get_template_part( 'template-parts/empty' ); ?></div></section>
<?php endif; ?>

<?php
$pm_cats = get_categories(
	array(
		'orderby'    => 'count',
		'order'      => 'DESC',
		'number'     => 12,
		'hide_empty' => true,
	)
);
if ( $pm_cats ) :
	?>
	<section class="section section--tight">
		<div class="container">
			<h2 class="section__title">Explore por tema</h2>
			<ul class="chips">
				<?php foreach ( $pm_cats as $pm_cat ) : ?>
					<li><a class="chip chip--lg" href="<?php echo esc_url( get_category_link( $pm_cat ) ); ?>"><?php echo esc_html( $pm_cat->name ); ?> <span><?php echo (int) $pm_cat->count; ?></span></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<?php if ( $pm_contact ) : ?>
	<section class="section">
		<div class="container">
			<div class="cta">
				<div>
					<h2 class="cta__title">Vamos conversar?</h2>
					<p>Ideias, parcerias, dúvidas ou só um oi — minha caixa de entrada está aberta.</p>
				</div>
				<a class="button button--light" href="<?php echo esc_url( get_permalink( $pm_contact ) ); ?>">Entrar em contato <?php echo pmb_icon( 'arrow' ); // phpcs:ignore ?></a>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
get_footer();
