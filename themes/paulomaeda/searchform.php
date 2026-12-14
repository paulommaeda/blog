<?php $pm_id = wp_unique_id( 'search-' ); ?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $pm_id ); ?>">Buscar</label>
	<input id="<?php echo esc_attr( $pm_id ); ?>" type="search" name="s" placeholder="Buscar no blog…" value="<?php echo esc_attr( get_search_query() ); ?>">
	<button type="submit" class="button" aria-label="Buscar"><?php echo pmb_icon( 'search' ); // phpcs:ignore ?></button>
</form>
