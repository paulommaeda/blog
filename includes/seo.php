<?php
/**
 * SEO básico: meta description, Open Graph, Twitter Card e JSON-LD.
 * Desativa sozinho se Yoast SEO, Rank Math, SEOPress ou AIOSEO estiverem ativos.
 */

defined( 'ABSPATH' ) || exit;

function pmb_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' );
}

add_action(
	'wp_head',
	function () {
		if ( pmb_seo_plugin_active() ) {
			return;
		}

		$site  = get_bloginfo( 'name' );
		$title = wp_get_document_title();
		$desc  = get_bloginfo( 'description' );
		$url   = home_url( add_query_arg( array() ) );
		$image = get_site_icon_url( 512 );
		$type  = 'website';

		if ( is_singular() ) {
			$post  = get_queried_object();
			$desc  = pmb_excerpt( $post, 30 );
			$url   = get_permalink( $post );
			$type  = is_singular( 'post' ) ? 'article' : 'website';
			$img   = pmb_post_image_url( $post, 'large' );
			$image = $img ? $img : $image;
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term_desc = term_description();
			$desc      = $term_desc ? wp_strip_all_tags( $term_desc ) : $desc;
			$url       = get_term_link( get_queried_object() );
		}

		$desc = trim( wp_trim_words( $desc, 30, '…' ) );

		echo "\n<!-- Paulo Maeda Blog SEO -->\n";
		if ( $desc ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( $site ) );
		printf( '<meta property="og:locale" content="%s">' . "\n", esc_attr( get_locale() ) );
		printf( '<meta property="og:type" content="%s">' . "\n", esc_attr( $type ) );
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
		if ( $desc ) {
			printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		if ( ! is_wp_error( $url ) ) {
			printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
		}
		if ( $image ) {
			printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
		}
		printf( '<meta name="twitter:card" content="%s">' . "\n", $image ? 'summary_large_image' : 'summary' );

		if ( is_singular( 'post' ) ) {
			$post = get_queried_object();
			printf( '<meta property="article:published_time" content="%s">' . "\n", esc_attr( get_the_date( 'c', $post ) ) );
			printf( '<meta property="article:modified_time" content="%s">' . "\n", esc_attr( get_the_modified_date( 'c', $post ) ) );

			$schema = array(
				'@context'         => 'https://schema.org',
				'@type'            => 'BlogPosting',
				'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
				'description'      => $desc,
				'datePublished'    => get_the_date( 'c', $post ),
				'dateModified'     => get_the_modified_date( 'c', $post ),
				'mainEntityOfPage' => get_permalink( $post ),
				'author'           => array(
					'@type' => 'Person',
					'name'  => get_the_author_meta( 'display_name', $post->post_author ),
					'url'   => home_url( '/sobre/' ),
				),
				'publisher'        => array(
					'@type' => 'Organization',
					'name'  => $site,
				),
			);
			if ( $image ) {
				$schema['image'] = $image;
			}
			echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
		} elseif ( is_front_page() ) {
			$schema = array(
				'@context' => 'https://schema.org',
				'@type'    => 'WebSite',
				'name'     => $site,
				'url'      => home_url( '/' ),
			);
			echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
		}
	},
	5
);
