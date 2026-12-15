<?php
/**
 * Post individual.
 */

get_header();

while ( have_posts() ) :
	the_post();
	$pm_image = has_post_thumbnail() ? get_the_post_thumbnail( null, 'pm-hero', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ) : '';
	$pm_url   = rawurlencode( get_permalink() );
	$pm_title = rawurlencode( wp_strip_all_tags( get_the_title() ) );
	?>
	<div class="reading-progress" aria-hidden="true"><span></span></div>

	<article <?php post_class( 'entry' ); ?>>
		<header class="entry__head container container--narrow">
			<?php pm_breadcrumbs(); ?>
			<h1 class="entry__title"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="entry__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
			<div class="entry__byline">
				<?php echo get_avatar( get_the_author_meta( 'ID' ), 40, '', '', array( 'class' => 'avatar' ) ); ?>
				<div>
					<?php pm_author_link( 'entry__author' ); ?>
					<?php pm_post_meta( null, true ); ?>
				</div>
			</div>
		</header>

		<?php if ( $pm_image ) : ?>
			<figure class="entry__cover container">
				<?php echo $pm_image; // phpcs:ignore ?>
				<?php if ( get_the_post_thumbnail_caption() ) : ?>
					<figcaption><?php the_post_thumbnail_caption(); ?></figcaption>
				<?php endif; ?>
			</figure>
		<?php endif; ?>

		<div class="entry__content prose container container--narrow">
			<?php
			the_content();
			wp_link_pages(
				array(
					'before' => '<nav class="page-links">Páginas:',
					'after'  => '</nav>',
				)
			);
			?>
		</div>

		<footer class="entry__foot container container--narrow">
			<?php
			$pm_tags = get_the_tags();
			if ( $pm_tags ) :
				?>
				<ul class="chips">
					<?php foreach ( $pm_tags as $pm_tag ) : ?>
						<li><a class="chip" href="<?php echo esc_url( get_tag_link( $pm_tag ) ); ?>">#<?php echo esc_html( $pm_tag->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<div class="share">
				<span class="share__label">Compartilhe</span>
				<a class="icon-button" href="https://twitter.com/intent/tweet?url=<?php echo $pm_url; // phpcs:ignore ?>&amp;text=<?php echo $pm_title; // phpcs:ignore ?>" target="_blank" rel="noopener" aria-label="Compartilhar no X"><?php echo pmb_icon( 'x' ); // phpcs:ignore ?></a>
				<a class="icon-button" href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo $pm_url; // phpcs:ignore ?>" target="_blank" rel="noopener" aria-label="Compartilhar no LinkedIn"><?php echo pmb_icon( 'linkedin' ); // phpcs:ignore ?></a>
				<a class="icon-button" href="https://api.whatsapp.com/send?text=<?php echo $pm_title . '%20' . $pm_url; // phpcs:ignore ?>" target="_blank" rel="noopener" aria-label="Compartilhar no WhatsApp"><?php echo pmb_icon( 'whatsapp' ); // phpcs:ignore ?></a>
				<button class="icon-button copy-link" type="button" data-url="<?php the_permalink(); ?>" aria-label="Copiar link"><?php echo pmb_icon( 'link' ); // phpcs:ignore ?></button>
				<span class="copy-link__done" role="status" aria-live="polite"></span>
			</div>

			<?php
			$pm_about = get_page_by_path( 'sobre' );
			$pm_bio   = get_the_author_meta( 'description' );
			?>
			<div class="author-box">
				<?php echo get_avatar( get_the_author_meta( 'ID' ), 72, '', '', array( 'class' => 'avatar' ) ); ?>
				<div>
					<p class="author-box__name"><?php echo esc_html( function_exists( 'pmb_person_name' ) ? pmb_person_name() : get_the_author() ); ?></p>
					<?php if ( $pm_bio ) : ?>
						<p><?php echo esc_html( $pm_bio ); ?></p>
					<?php endif; ?>
					<?php if ( $pm_about ) : ?>
						<a class="link-arrow" href="<?php echo esc_url( get_permalink( $pm_about ) ); ?>">Saiba mais sobre mim <?php echo pmb_icon( 'arrow' ); // phpcs:ignore ?></a>
					<?php endif; ?>
				</div>
			</div>

			<?php
			the_post_navigation(
				array(
					'prev_text' => '<span class="post-nav__label">← Anterior</span><span class="post-nav__title">%title</span>',
					'next_text' => '<span class="post-nav__label">Próximo →</span><span class="post-nav__title">%title</span>',
					'class'     => 'post-nav',
				)
			);
			?>
		</footer>
	</article>

	<?php
	$pm_cat_ids = wp_get_post_categories( get_the_ID() );
	$pm_related = new WP_Query(
		array(
			'post_type'           => 'post',
			'posts_per_page'      => 3,
			'post__not_in'        => array( get_the_ID() ),
			'category__in'        => $pm_cat_ids,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( $pm_related->have_posts() ) :
		?>
		<section class="section related">
			<div class="container">
				<h2 class="section__title">Leia também</h2>
				<div class="grid">
					<?php
					while ( $pm_related->have_posts() ) :
						$pm_related->the_post();
						get_template_part( 'template-parts/card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( comments_open() || get_comments_number() ) : ?>
		<div class="container container--narrow">
			<?php comments_template(); ?>
		</div>
	<?php endif; ?>

	<?php
endwhile;

get_footer();
