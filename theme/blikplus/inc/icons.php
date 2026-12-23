<?php
/**
 * Иконки темы: встроенные SVG, без шрифтов-иконок и внешних файлов.
 *
 * Интерфейсные иконки — сетка 24×24, линия 1.5.
 * Иллюстрации видов работ (line-art) — сетка 64×64, линия 1.25.
 * Цвет берётся из currentColor, размер задаётся в CSS (класс .icon).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Пути иконок: имя => [ viewBox, содержимое SVG ].
 *
 * @return array<string, array{0: string, 1: string}>
 */
function blikplus_icon_paths(): array {
	return array(
		// Интерфейс.
		'arrow-up-right' => array( '0 0 24 24', '<path d="M7 17 17 7M8.5 7H17v8.5"/>' ),
		'arrow-right'    => array( '0 0 24 24', '<path d="M4 12h16M14 6l6 6-6 6"/>' ),
		'arrow-left'     => array( '0 0 24 24', '<path d="M20 12H4M10 6l-6 6 6 6"/>' ),
		'chevron-down'   => array( '0 0 24 24', '<path d="m6 9 6 6 6-6"/>' ),
		'menu'           => array( '0 0 24 24', '<path d="M3 7h18M3 12h18M3 17h18"/>' ),
		'close'          => array( '0 0 24 24', '<path d="M6 6l12 12M18 6 6 18"/>' ),
		'plus'           => array( '0 0 24 24', '<path d="M12 5v14M5 12h14"/>' ),
		'check'          => array( '0 0 24 24', '<path d="m5 12.5 4.5 4.5L19 7.5"/>' ),
		'phone'          => array( '0 0 24 24', '<path d="M8.6 3.5H5.4a1.9 1.9 0 0 0-1.9 2.1 16.5 16.5 0 0 0 14.9 14.9 1.9 1.9 0 0 0 2.1-1.9v-3.2l-4-1.6-2.1 2.1a12.6 12.6 0 0 1-4.8-4.8l2.1-2.1z"/>' ),
		'mail'           => array( '0 0 24 24', '<path d="M3.5 5.5h17v13h-17z"/><path d="m4 6 8 7 8-7"/>' ),
		'map-pin'        => array( '0 0 24 24', '<path d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>' ),
		'download'       => array( '0 0 24 24', '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>' ),
		'file'           => array( '0 0 24 24', '<path d="M6 3h8.5L19 7.5V21H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/>' ),
		'paperclip'      => array( '0 0 24 24', '<path d="m20 11.5-8.1 8.1a5 5 0 0 1-7-7L13.3 4a3.3 3.3 0 0 1 4.7 4.7l-8.5 8.5a1.7 1.7 0 0 1-2.4-2.4l7.8-7.8"/>' ),
		'calendar'       => array( '0 0 24 24', '<path d="M4 5.5h16V20H4zM4 10h16M8 3v4M16 3v4"/>' ),
		// Искра ✦ — та же, что на остриях знака и в начале «провода» у надзаголовков.
		'spark'          => array( '0 0 24 24', '<path fill="currentColor" stroke="none" d="M12 2.5c.5 5.4 4.1 9 9.5 9.5-5.4.5-9 4.1-9.5 9.5-.5-5.4-4.1-9-9.5-9.5 5.4-.5 9-4.1 9.5-9.5Z"/>' ),

		// Line-art видов работ.
		'art-substation' => array(
			'0 0 64 64',
			'<path d="M4 58h56"/><path d="M14 58V32h26v26"/><path d="M40 36h14v16H40"/><path d="M44.7 36v16M49.3 36v16"/>'
			. '<path d="M20 32V16M27 32V16M34 32V16"/>'
			. '<path d="M17.5 28h5M17.5 24h5M17.5 20h5M24.5 28h5M24.5 24h5M24.5 20h5M31.5 28h5M31.5 24h5M31.5 20h5"/>'
			. '<path d="M20 16V6M27 16V6M34 16V6M8 6h48"/><path d="M18 42h18M18 48h18"/>',
		),
		'art-pylon'      => array(
			'0 0 64 64',
			'<path d="M8 60h48"/><path d="M22 60 30 10M42 60 34 10M30 10h4M32 10V3"/>'
			. '<path d="M12 20h40M16 32h32"/><path d="M12 20v6M52 20v6M16 32v6M48 32v6"/>'
			. '<circle cx="12" cy="27.5" r="1.5"/><circle cx="52" cy="27.5" r="1.5"/><circle cx="16" cy="39.5" r="1.5"/><circle cx="48" cy="39.5" r="1.5"/>'
			. '<path d="m24 48 15.5-14M40 48 24.5 34M26.1 34 37 22M37.9 34 27 22"/>',
		),
		'art-switchboard' => array(
			'0 0 64 64',
			'<path d="M14 4h36v52H14zM18 56v4M46 56v4"/>'
			. '<path d="M18 12h28v10H18zM25 12v10M32 12v10M39 12v10"/>'
			. '<path d="M21.5 15v4M28.5 15v4M35.5 15v4M42.5 15v4"/>'
			. '<path d="M18 28h28v10H18zM25 28v10M32 28v10M39 28v10"/>'
			. '<path d="M21.5 31v4M28.5 35v-4M35.5 31v4M42.5 31v4"/>'
			. '<path d="M18 44h12v7H18zM36 44h10M36 48h10"/>',
		),
		'art-blueprint'  => array(
			'0 0 64 64',
			'<path d="M10 4h34l10 10v46H10z"/><path d="M44 4v10h10"/>'
			. '<path d="M24 10v10"/><circle cx="24" cy="26" r="6"/><circle cx="24" cy="34" r="6"/><path d="M24 40v12"/>'
			. '<path d="M18 52h12"/><path d="M34 26h12M40 20v12"/><path d="M34 44h16v10H34zM34 49h16M42 44v5"/>',
		),
		'art-testing'    => array(
			'0 0 64 64',
			'<path d="M6 22h34v32H6z"/><path d="M14 22v-5M32 22v-5"/>'
			. '<path d="M14 40a9 9 0 0 1 18 0"/><path d="m23 40 5-6"/><path d="M14 47h18"/>'
			. '<path d="M32 17c0-10 22-10 22 2v7"/><path d="M51 26h6v6h-6z"/>'
			. '<path d="m56 37-5 9h6l-5 9"/>',
		),

		// Line-art отраслей: заглушки проектов СЭС, ВЭС и железной дороги.
		'art-solar'      => array(
			'0 0 64 64',
			'<path d="M4 58h56"/><circle cx="16" cy="14" r="5"/>'
			. '<path d="M24 14h3M21.7 8.3l2.1-2.1M16 6V3M10.3 8.3 8.2 6.2M8 14H5M10.3 19.7l-2.1 2.1M16 22v3M21.7 19.7l2.1 2.1"/>'
			. '<path d="M6 46 12 32h22l-6 14z"/><path d="M13.3 46l6-14M20.7 46l6-14M9 39h22"/><path d="M10 46v12M24 46v12M31 39v19"/>'
			. '<path d="M32 46 38 32h22l-6 14z"/><path d="M39.3 46l6-14M46.7 46l6-14M35 39h22"/><path d="M36 46v12M50 46v12M57 39v19"/>',
		),
		'art-wind'       => array(
			'0 0 64 64',
			'<path d="M4 58h56"/>'
			. '<path d="M22.5 58 23.4 22M25.5 58 24.6 22"/><circle cx="24" cy="20" r="2"/>'
			. '<path d="M24 18Q26.6 13 24 3Q23.2 11 24 18z"/><path d="M25.7 21Q28.8 25.8 38.7 28.5Q32.2 23.8 25.7 21z"/><path d="M22.3 21Q16.6 21.3 9.3 28.5Q16.6 25.2 22.3 21z"/>'
			. '<path d="M49.2 58 49.7 35.5M50.8 58 50.3 35.5"/><circle cx="50" cy="34" r="1.5"/>'
			. '<path d="M50.5 32.6Q53.1 30.4 53.8 23.7Q51.6 28.2 50.5 32.6z"/><path d="M51 35.2Q51.6 38.5 57.1 42.4Q54.2 38.3 51 35.2z"/><path d="M48.5 34.3Q45.3 33.1 39.2 35.9Q44.2 35.5 48.5 34.3z"/>',
		),
		'art-rail'       => array(
			'0 0 64 64',
			'<path d="M4 50h56M4 52.5h56"/><path d="M8 52.5v4M16 52.5v4M24 52.5v4M32 52.5v4M40 52.5v4M48 52.5v4M56 52.5v4"/>'
			. '<path d="M12 50V8M52 50V8M9 8h6M49 8h6"/><path d="M12 16h6M52 16h-6"/>'
			. '<path d="M18 16Q32 24 46 16"/><path d="M4 26h56"/>'
			. '<path d="M22 18v8M27 19.5V26M32 20v6M37 19.5V26M42 18v8"/>'
			. '<path d="M12 26h-3M52 26h3"/>',
		),
	);
}

/**
 * Встроенная SVG-иконка.
 *
 * @param string $name  Имя иконки из blikplus_icon_paths().
 * @param string $class Дополнительные CSS-классы.
 * @param string $label Подпись для скринридеров; пустая — иконка декоративная.
 */
function blikplus_icon( string $name, string $class = '', string $label = '' ): string {
	$icons = blikplus_icon_paths();
	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}

	[ $viewbox, $paths ] = $icons[ $name ];
	$classes             = trim( 'icon icon--' . $name . ' ' . $class );
	$a11y                = '' === $label
		? 'aria-hidden="true" focusable="false"'
		: 'role="img" aria-label="' . esc_attr( $label ) . '"';

	return sprintf(
		'<svg class="%1$s" viewBox="%2$s" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" %3$s>%4$s</svg>',
		esc_attr( $classes ),
		esc_attr( $viewbox ),
		$a11y,
		$paths // Статичная разметка из этого файла.
	);
}
