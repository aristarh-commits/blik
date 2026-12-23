<?php
/**
 * Первая настройка сайта на хостинге (Beget): чистый WordPress → сайт «Блик+».
 *
 * Делает то же, что локально делают playground/blueprint.json и scripts/seed.php:
 * русский язык, часовой пояс, формат дат, ЧПУ, тема blikplus, удаление
 * демо-записи, затем наполнение (виды работ, проекты, документы, фото, PDF).
 *
 * Запуск по SSH из распакованного пакета (corepack pnpm package):
 *   php deploy/setup.php ~/new.blikplus.ru/public_html
 * Первый запуск включает тему и просит запустить команду ещё раз: тема
 * подключается к WordPress только при следующей загрузке.
 *
 * Переезд с тестового адреса на боевой (при переключении домена):
 *   php deploy/setup.php ~/blikplus.ru/public_html --switch-to=https://blikplus.ru
 * меняет адрес сайта в настройках и в текстах записей и открывает сайт
 * для поисковиков.
 *
 * Права: только из командной строки, в браузере файл ничего не делает.
 */

if ( 'cli' !== PHP_SAPI ) {
	http_response_code( 404 );
	exit;
}

/**
 * Сообщение в консоль.
 */
function setup_say( string $message ): void {
	fwrite( STDOUT, $message . "\n" );
}

/**
 * Ошибка и выход.
 */
function setup_fail( string $message ): void {
	fwrite( STDERR, 'Ошибка: ' . $message . "\n" );
	exit( 1 );
}

$setup_args   = array_slice( $argv, 1 );
$setup_switch = '';
$setup_wp     = '';
foreach ( $setup_args as $setup_arg ) {
	if ( str_starts_with( $setup_arg, '--switch-to=' ) ) {
		$setup_switch = substr( $setup_arg, strlen( '--switch-to=' ) );
	} elseif ( '' === $setup_wp && ! str_starts_with( $setup_arg, '--' ) ) {
		$setup_wp = $setup_arg;
	} else {
		setup_fail( "непонятный аргумент {$setup_arg}" );
	}
}

if ( '' === $setup_wp || ! is_file( rtrim( $setup_wp, '/' ) . '/wp-load.php' ) ) {
	setup_fail( 'укажите папку WordPress (где лежит wp-load.php): php deploy/setup.php ~/new.blikplus.ru/public_html' );
}

if ( '' !== $setup_switch && ! preg_match( '#^https://[a-z0-9.-]+\.[a-z]{2,}$#', $setup_switch ) ) {
	setup_fail( '--switch-to: нужен адрес вида https://blikplus.ru (без слеша в конце)' );
}

// WordPress в консоли не знает домена: подставляем любой, адреса он берёт из настроек.
$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';

require rtrim( $setup_wp, '/' ) . '/wp-load.php';

if ( '' !== $setup_switch ) {
	setup_switch_domain( $setup_switch );
	exit( 0 );
}

/*
 * 1. Тема. Включается сразу, но её код WordPress подхватит только при следующем
 * запуске — поэтому после включения просим повторить команду.
 */
$setup_theme = wp_get_theme( 'blikplus' );
if ( ! $setup_theme->exists() ) {
	setup_fail( 'нет темы wp-content/themes/blikplus — сначала скопируйте её из пакета' );
}
if ( $setup_theme->errors() ) {
	setup_fail( 'тема blikplus повреждена: ' . $setup_theme->errors()->get_error_message() );
}
if ( 'blikplus' !== get_stylesheet() ) {
	switch_theme( 'blikplus' );
	setup_say( 'Тема blikplus включена. Запустите эту же команду ещё раз — она наполнит сайт.' );
	exit( 0 );
}

/*
 * 2. Язык и настройки — как в playground/blueprint.json, кроме индексации:
 * она закрыта до переключения домена (--switch-to открывает).
 */
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/translation-install.php';

if ( ! in_array( 'ru_RU', get_available_languages(), true ) ) {
	setup_say( 'Скачиваю русский перевод WordPress…' );
	if ( ! wp_download_language_pack( 'ru_RU' ) ) {
		setup_fail( 'не удалось скачать русский перевод: поставьте его в «Настройки → Общие → Язык сайта» и запустите снова' );
	}
}

$setup_options = array(
	'WPLANG'                 => 'ru_RU',
	'blogname'               => 'БЛИК+',
	'blogdescription'        => 'Электротехническая компания',
	'timezone_string'        => 'Europe/Volgograd',
	'gmt_offset'             => '',
	'date_format'            => 'j F Y',
	'time_format'            => 'H:i',
	'start_of_week'          => 1,
	'default_comment_status' => 'closed',
	'default_ping_status'    => 'closed',
);
if ( ! get_option( 'blikplus_seeded' ) ) {
	$setup_options['blog_public'] = 0;
}
foreach ( $setup_options as $setup_name => $setup_value ) {
	update_option( $setup_name, $setup_value );
}
switch_to_locale( 'ru_RU' );

// ЧПУ — через $wp_rewrite, а не update_option: иначе правила адресов этого
// запуска сохранятся по старой схеме (с датой), и неизвестные адреса не дадут 404.
$GLOBALS['wp_rewrite']->set_permalink_structure( '/%postname%/' );

/*
 * 3. Демо-содержимое свежей установки: «Привет, мир!», «Пример страницы» и
 * комментарий к ним. Только если их никто не правил.
 */
foreach ( array(
	1 => 'post',
	2 => 'page',
) as $setup_id => $setup_type ) {
	$setup_post = get_post( $setup_id );
	if ( $setup_post && $setup_type === $setup_post->post_type && $setup_post->post_date_gmt === $setup_post->post_modified_gmt ) {
		wp_delete_post( $setup_id, true );
		setup_say( "Удалено демо: {$setup_post->post_title}" );
	}
}

/*
 * 4. Наполнение — scripts/seed.php из пакета, файлы — из папки content/ рядом.
 */
$setup_root = dirname( __DIR__ );
if ( ! is_file( $setup_root . '/scripts/seed.php' ) || ! is_dir( $setup_root . '/content/documents' ) ) {
	setup_fail( "в пакете {$setup_root} нет scripts/seed.php или content/ — распакуйте пакет целиком" );
}
define( 'SEED_CONTENT', $setup_root . '/content/' );

// Повторный запуск вернул бы тексты к пакету и стёр правки в админке:
// настройки выше применяются снова, а наполнение — только с BLIKPLUS_SEED_FORCE=1.
if ( get_option( 'blikplus_seeded' ) && ! getenv( 'BLIKPLUS_SEED_FORCE' ) ) {
	setup_say( 'Сайт уже наполнен — наполнение пропущено (правки в админке целы).' );
} else {
	setup_say( 'Наполняю сайт (пара минут: WordPress режет фото на размеры)…' );
	require $setup_root . '/scripts/seed.php';
}

flush_rewrite_rules( false );

/*
 * 5. Что проверить руками.
 */
$setup_plugins = (array) get_option( 'active_plugins', array() );
if ( $setup_plugins ) {
	setup_say( 'Внимание: включены плагины (сайту они не нужны): ' . implode( ', ', $setup_plugins ) );
}
setup_say( 'Адрес сайта: ' . home_url( '/' ) );
setup_say( 'Окружение: ' . wp_get_environment_type() . ( 'production' === wp_get_environment_type() ? '' : ' (Метрика не считает визиты — так и нужно до переключения домена)' ) );
setup_say( 'Поисковики: ' . ( get_option( 'blog_public' ) ? 'сайт открыт' : 'сайт закрыт от индексации' ) );
setup_say( 'setup: ok' );

/**
 * Переезд на боевой адрес: настройки home/siteurl, ссылки в текстах записей,
 * в полях записей и настройках (с учётом сериализованных массивов). GUID не
 * трогаем — это идентификаторы, а не адреса.
 *
 * @param string $to Новый адрес, например https://blikplus.ru.
 */
function setup_switch_domain( string $to ): void {
	global $wpdb;

	if ( defined( 'WP_HOME' ) || defined( 'WP_SITEURL' ) ) {
		setup_fail( 'в wp-config.php задан WP_HOME или WP_SITEURL — поменяйте адрес там и уберите эти строки' );
	}

	$from = untrailingslashit( (string) get_option( 'home' ) );
	if ( $from === $to ) {
		setup_say( "Сайт уже на {$to}." );
	} else {
		// Старый адрес — в обоих вариантах: тестовый сайт могли поставить ещё по http.
		$host  = (string) wp_parse_url( $from, PHP_URL_HOST ) . ( wp_parse_url( $from, PHP_URL_PORT ) ? ':' . wp_parse_url( $from, PHP_URL_PORT ) : '' );
		$path  = (string) wp_parse_url( $from, PHP_URL_PATH );
		$pairs = array(
			"https://{$host}{$path}" => $to,
			"http://{$host}{$path}"  => $to,
		);
		$like  = '%' . $wpdb->esc_like( "//{$host}{$path}" ) . '%';

		// Тексты записей — простые строки, меняем запросом.
		$posts = 0;
		foreach ( array( 'post_content', 'post_excerpt' ) as $column ) {
			foreach ( $pairs as $old => $new ) {
				$posts += (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET {$column} = REPLACE({$column}, %s, %s) WHERE {$column} LIKE %s", $old, $new, '%' . $wpdb->esc_like( $old ) . '%' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- имя колонки из списка выше.
			}
		}

		// Поля и настройки могут быть массивами: разбираем, меняем, сохраняем.
		$replace = static function ( $value ) use ( &$replace, $pairs ) {
			if ( is_string( $value ) ) {
				return strtr( $value, $pairs );
			}
			if ( is_array( $value ) ) {
				return array_map( $replace, $value );
			}
			return $value;
		};

		$meta = 0;
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, meta_value FROM {$wpdb->postmeta} WHERE meta_value LIKE %s", $like ) ) as $row ) {
			update_metadata_by_mid( 'post', (int) $row->meta_id, $replace( maybe_unserialize( $row->meta_value ) ) );
			++$meta;
		}

		$options = 0;
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_value LIKE %s AND option_name NOT LIKE %s", $like, $wpdb->esc_like( '_' ) . '%transient%' ) ) as $row ) {
			update_option( $row->option_name, $replace( maybe_unserialize( $row->option_value ) ) );
			++$options;
		}

		update_option( 'home', $to );
		update_option( 'siteurl', $to );
		wp_cache_flush();

		setup_say( "Адрес сменён: {$from} → {$to}. Записей: {$posts}, полей: {$meta}, настроек: {$options}." );
	}

	update_option( 'blog_public', 1 );
	setup_say( 'Сайт открыт для поисковиков.' );

	if ( 'production' !== wp_get_environment_type() ) {
		setup_say( "Не забудьте: в wp-config.php define( 'WP_ENVIRONMENT_TYPE', 'production' ) — иначе Метрика не считает визиты." );
	}
	setup_say( 'switch: ok' );
}
