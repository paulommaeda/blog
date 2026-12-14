<?php
/**
 * Comentários.
 */

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="section__title">
			<?php
			$pm_count = get_comments_number();
			echo esc_html( sprintf( _n( '%s comentário', '%s comentários', $pm_count, 'paulomaeda' ), number_format_i18n( $pm_count ) ) );
			?>
		</h2>
		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 40,
				)
			);
			?>
		</ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() ) : ?>
		<p class="comments__closed">Os comentários estão fechados.</p>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'title_reply'        => 'Deixe um comentário',
			'title_reply_before' => '<h2 id="reply-title" class="section__title">',
			'title_reply_after'  => '</h2>',
			'class_submit'       => 'button',
			'label_submit'       => 'Publicar comentário',
		)
	);
	?>
</section>
