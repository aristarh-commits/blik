<?php
/**
 * Яндекс Метрика. Номер счётчика — «Компания → Поиск и аналитика» (inc/seo.php).
 *
 * Здесь только настройки для страницы: window.blikplusMetrika = { id, live }.
 * Сам счётчик загружает assets/js/main.js (раздел 7) — и только у посетителей,
 * которые нажали «Принять» в плашке про cookie (152-ФЗ, политика, раздел 8).
 *
 * live = false — счётчик не грузится, в консоли браузера видно, что он сделал бы:
 * - на локальном и тестовом сайте (WP_ENVIRONMENT_TYPE не production);
 * - для сотрудников, вошедших в админку, — чтобы их визиты не попадали в отчёты.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Номер счётчика (только цифры) или ''.
 */
function blikplus_metrika_id(): string {
	return (string) preg_replace( '/\D/', '', (string) blikplus_seo( 'metrika_id' ) );
}

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		$id = blikplus_metrika_id();
		if ( '' === $id ) {
			return;
		}
		$config = array(
			'id'   => (int) $id,
			'live' => 'production' === wp_get_environment_type() && ! is_user_logged_in(),
		);
		wp_add_inline_script( 'blikplus-main', 'window.blikplusMetrika = ' . wp_json_encode( $config ) . ';', 'before' );
	},
	20
);
