<?php
/**
 * Убираем из <head> то, что сайту не нужно: эмодзи-скрипт, oEmbed-обнаружение,
 * версию WordPress, RSD и WLW-ссылки. Страницы легче, а лишних внешних запросов нет.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function (): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	}
);

// Эмодзи-CDN не нужен и в подсказках resource hints.
add_filter(
	'wp_resource_hints',
	static function ( array $urls, string $relation_type ): array {
		if ( 'dns-prefetch' === $relation_type ) {
			$urls = array_filter(
				$urls,
				static fn( $url ): bool => ! ( is_string( $url ) && str_contains( $url, 's.w.org/images/core/emoji' ) )
			);
		}
		return $urls;
	},
	10,
	2
);
