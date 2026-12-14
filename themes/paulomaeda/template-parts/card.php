<?php
/**
 * Card de post. Uso: get_template_part( 'template-parts/card', null, array( 'featured' => true ) ).
 */

$pm_featured = ! empty( $args['featured'] );
$pm_image    = pmb_post_image( get_the_ID(), $pm_featured ? 'pm-hero' : 'pm-card', $pm_featured ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array() );
$pm_hue      = ( get_the_ID() * 47 ) % 360;
?>
<article <?php post_class( 'card' . ( $pm_featured ? ' card--featured' : '' ) ); ?>>
	<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( $pm_image ) : ?>
			<?php echo $pm_image; // phpcs:ignore ?>
		<?php else : ?>
			<span class="card__placeholder" style="--h: <?php echo (int) $pm_hue; ?>">
				<?php echo esc_html( mb_strtoupper( mb_substr( wp_strip_all_tags( get_the_title() ), 0, 1 ) ) ); ?>
			</span>
		<?php endif; ?>
	</a>
	<div class="card__body">
		<?php pm_post_category(); ?>
		<?php if ( $pm_featured ) : ?>
			<h2 class="card__title card__title--lg"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<?php else : ?>
			<h3 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<?php endif; ?>
		<p class="card__excerpt"><?php echo esc_html( pmb_excerpt( null, $pm_featured ? 40 : 22 ) ); ?></p>
		<?php pm_post_meta(); ?>
	</div>
</article>
