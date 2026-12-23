<?php
/**
 * Переадресация со старого сайта (Joomla): /kontakty.html → /contacts/ и т. п.
 * Код 301 — поисковики переносят позиции старой страницы на новую,
 * а люди со старыми закладками и ссылками попадают куда нужно.
 *
 * Срабатывает только для адресов, которых на новом сайте нет (404).
 * Встроенный список — ниже; дополнительные адреса редактор добавляет
 * в «Компания → Поиск и аналитика» (inc/seo.php), они важнее встроенных.
 *
 * ⚠️ На хостинге проверить после переезда: если веб-сервер сам отвечает 404
 * на несуществующие .html, .jpg и .pdf, не передавая их WordPress, —
 * переадресацию этих адресов нужно включить в настройках сайта у хостинга.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Встроенный список: старый адрес → новый. Звёздочка в конце — «и всё, что дальше».
 * Регистр не важен: Joomla отдавала /images/Raboti/ и /images/raboti/ одинаково.
 *
 * @return array<string, string>
 */
function blikplus_redirect_defaults(): array {
	$card = wp_get_attachment_url( (int) blikplus_company( 'partner_card' ) );

	return array(
		// Виды работ.
		'/vidy-rabot/stroitelstvo-i-rekonstruktsiya-transformatornykh-podstantsij-do-220kv.html'                => '/services/substations/',
		'/vidy-rabot/stroitelstvo-vozdushnykh-linij-elektroperedachi-0-4-220kv.html'                           => '/services/power-lines/',
		'/vidy-rabot/elektromontazhnye-raboty.html'                                                             => '/services/electrical-installation/',
		'/vidy-rabot/razrabotka-tekhnicheskikh-reshenij-i-rabochej-dokumentatsii-po-elektrosnabzheniyu-ob-ektov.html' => '/services/design/',
		'/vidy-rabot/provedenie-vsego-kompleksa-vysokovoltnykh-ispytanij-i-izmerenij.html'                     => '/services/testing/',
		'/vidy-rabot.html'                                                                                      => '/services/',
		'/vidy-rabot/*'                                                                                         => '/services/',

		// Остальные страницы.
		'/index.html'                                         => '/',
		'/fotogalereya.html'                                  => '/gallery/',
		'/fotogalereya/*'                                     => '/gallery/',
		'/sotrudniki.html'                                    => '/company/',
		'/dokumenty.html'                                     => '/company/documents/',
		'/dokumenty/elektrotekhnicheskaya-laboratoriya.html'  => '/laboratory/',
		'/dokumenty/*'                                        => '/company/documents/',
		'/kontakty.html'                                      => '/contacts/',

		// Файлы и картинки старого сайта.
		'/files/karta-partnera-ooo-blik-plus.pdf'             => $card ? $card : '/company/documents/',
		'/files/*'                                            => '/company/documents/',
		'/images/raboti/*'                                    => '/gallery/',
		'/images/etl/*'                                       => '/laboratory/',
		'/images/documenti/*'                                 => '/company/documents/',
		'/images/blagodarnosti/*'                             => '/company/documents/',
		'/images/diplomi/*'                                   => '/company/documents/',
		'/images/pisma-ot-partnyorov/*'                       => '/company/documents/',

		// Привычный адрес карты сайта.
		'/sitemap.xml'                                        => '/wp-sitemap.xml',
	);
}

/**
 * Путь для сравнения: без адреса сайта, /index.php, параметров и конечного «/»,
 * в нижнем регистре, с раскодированной кириллицей.
 */
function blikplus_redirect_normalize( string $url ): string {
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	$path = mb_strtolower( rawurldecode( $path ) );

	// Сайт в подпапке — считаем от неё.
	$base = untrailingslashit( mb_strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ) );
	if ( '' !== $base && str_starts_with( $path, $base . '/' ) ) {
		$path = substr( $path, strlen( $base ) );
	}

	// Joomla без ЧПУ: /index.php/kontakty.html.
	$path = (string) preg_replace( '#^/index\.php(?=/|$)#', '', $path );
	$path = '/' . trim( $path, '/' );

	return $path;
}

/**
 * Все правила: сначала адреса из настроек, затем встроенные.
 *
 * @return array<string, string> нормализованный старый адрес (может кончаться на «*») → новый.
 */
function blikplus_redirect_rules(): array {
	$rules = array();
	foreach ( (array) blikplus_seo( 'redirects' ) as $row ) {
		$from = trim( (string) ( $row['from'] ?? '' ) );
		$to   = trim( (string) ( $row['to'] ?? '' ) );
		if ( '' === $from || '' === $to ) {
			continue;
		}
		$star = str_ends_with( $from, '*' );
		$key  = blikplus_redirect_normalize( rtrim( $from, '*' ) );
		$key  = $star ? rtrim( $key, '/' ) . '/*' : $key;
		$rules[ $key ] ??= $to;
	}
	foreach ( blikplus_redirect_defaults() as $from => $to ) {
		$rules[ $from ] ??= $to;
	}
	return $rules;
}

/**
 * Новый адрес для старого или '' — если правила нет.
 *
 * @param string $path Нормализованный путь запроса.
 */
function blikplus_redirect_find( string $path ): string {
	$rules = blikplus_redirect_rules();
	if ( isset( $rules[ $path ] ) ) {
		return $rules[ $path ];
	}

	// «/vidy-rabot/*»: самое длинное подходящее начало.
	$found  = '';
	$length = 0;
	foreach ( $rules as $from => $to ) {
		if ( ! str_ends_with( $from, '/*' ) ) {
			continue;
		}
		$prefix = substr( $from, 0, -1 ); // «/vidy-rabot/».
		if ( str_starts_with( $path . '/', $prefix ) && strlen( $prefix ) > $length ) {
			$found  = $to;
			$length = strlen( $prefix );
		}
	}
	return $found;
}

/**
 * Полный адрес перехода; '' — если он ведёт на другой сайт или туда же, откуда пришли.
 *
 * @param string $to   Новый адрес из правила.
 * @param string $path Нормализованный путь запроса.
 */
function blikplus_redirect_target( string $to, string $path ): string {
	$url = preg_match( '#^https?://#i', $to ) ? $to : home_url( '/' . ltrim( $to, '/' ) );
	$url = wp_validate_redirect( $url, '' );
	if ( '' === $url || blikplus_redirect_normalize( $url ) === $path ) {
		return '';
	}
	return $url;
}

add_action(
	'template_redirect',
	static function (): void {
		// phpcs:disable WordPress.Security.NonceVerification -- только читаем адрес.
		$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- сравнивается с правилами, не выводится.

		// Joomla без ЧПУ: /index.php?option=com_content&view=article&id=5&Itemid=3 → главная.
		$joomla = ( isset( $_GET['option'] ) && is_string( $_GET['option'] ) && str_starts_with( $_GET['option'], 'com_' ) ) || isset( $_GET['Itemid'] );
		// phpcs:enable
		if ( $joomla ) {
			wp_safe_redirect( home_url( '/' ), 301, 'Blik+' );
			exit;
		}

		if ( ! is_404() ) {
			return;
		}

		$path = blikplus_redirect_normalize( (string) $request );
		$to   = blikplus_redirect_find( $path );
		$url  = '' !== $to ? blikplus_redirect_target( $to, $path ) : '';
		if ( '' !== $url ) {
			wp_safe_redirect( $url, 301, 'Blik+' );
			exit;
		}
	},
	0
);
