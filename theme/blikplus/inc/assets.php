<?php
/**
 * Подключение стилей и скриптов темы. Версия файла = время его изменения,
 * чтобы браузер не держал старый кеш после правок.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Версия ассета по времени изменения файла (или версии темы, если файла нет).
 */
function blikplus_asset_version( string $relative_path ): string {
	$path = BLIKPLUS_DIR . '/' . ltrim( $relative_path, '/' );
	return file_exists( $path ) ? (string) filemtime( $path ) : BLIKPLUS_VERSION;
}

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_enqueue_style(
			'blikplus-main',
			BLIKPLUS_URI . '/assets/css/main.css',
			array(),
			blikplus_asset_version( 'assets/css/main.css' )
		);

		wp_enqueue_script(
			'blikplus-main',
			BLIKPLUS_URI . '/assets/js/main.js',
			array(),
			blikplus_asset_version( 'assets/js/main.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		// Молнии и ток. Отдельно от main.js: без этого файла сайт работает так же.
		wp_enqueue_script(
			'blikplus-energy',
			BLIKPLUS_URI . '/assets/js/energy.js',
			array( 'blikplus-main' ),
			blikplus_asset_version( 'assets/js/energy.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
);

// Стили блочного редактора не нужны: страницы и записи ведутся в классическом редакторе,
// блоков на сайте нет. Минус ~15 КБ на каждой странице.
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles' ) as $handle ) {
			wp_dequeue_style( $handle );
		}
	},
	100
);
remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );

/**
 * Шрифты, которые нужны на первом экране: браузер начинает качать их сразу,
 * не дожидаясь разбора CSS. Всего ~72 КБ.
 */
add_action(
	'wp_head',
	static function (): void {
		$fonts = array( 'tektur-cyrillic', 'tektur-latin', 'manrope-cyrillic', 'manrope-latin' );
		foreach ( $fonts as $font ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( BLIKPLUS_URI . '/assets/fonts/' . $font . '.woff2' )
			);
		}
	},
	1
);

/**
 * Класс .js на <html> — до отрисовки страницы, чтобы мобильное меню
 * не мелькало в раскладке «без JavaScript».
 */
add_action(
	'wp_head',
	static function (): void {
		wp_print_inline_script_tag( "document.documentElement.classList.add('js');" );
	},
	0
);
