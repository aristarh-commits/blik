<?php
/**
 * Навигация: дерево меню для шапки и подвала.
 *
 * Если в админке (Внешний вид → Меню) назначено меню, берём его.
 * Если нет — показываем структуру по умолчанию из карты сайта
 * (research/01-analiz-saytov.md, раздел 4.2), чтобы сайт не остался без меню.
 *
 * Описание пункта меню (поле «Описание» в админке) выводится в мега-меню
 * слева от ссылок. Чтобы поле появилось, включите его в «Настройках экрана».
 */

defined( 'ABSPATH' ) || exit;

/**
 * Структура меню по умолчанию.
 *
 * @return array<int, array<string, mixed>>
 */
function blikplus_default_menu(): array {
	$item = static fn( string $title, string $path, array $children = array(), string $description = '' ): array => array(
		'title'       => $title,
		'url'         => home_url( $path ),
		'description' => $description,
		'children'    => $children,
	);

	return array(
		$item(
			'Виды работ',
			'/services/',
			array(
				$item( 'Подстанции до 220 кВ', '/services/substations/' ),
				$item( 'Воздушные линии 0,4–220 кВ', '/services/power-lines/' ),
				$item( 'Электромонтаж и пусконаладка', '/services/electrical-installation/' ),
				$item( 'Проектирование', '/services/design/' ),
				$item( 'Высоковольтные испытания', '/services/testing/' ),
			),
			'Полный цикл: обследование, проект, строительство, наладка, испытания и ввод в работу.'
		),
		$item( 'Проекты', '/projects/' ),
		$item( 'Электролаборатория', '/laboratory/' ),
		$item(
			'Компания',
			'/company/',
			array(
				$item( 'О компании', '/company/' ),
				$item( 'Как мы работаем', '/company/process/' ),
				$item( 'Техника и оснащение', '/company/equipment/' ),
				$item( 'Документы и допуски', '/company/documents/' ),
				$item( 'Фотохроника', '/gallery/' ),
			),
			'С 2008 года строим подстанции и линии электропередачи на юге России.'
		),
		$item( 'Новости', '/news/' ),
		$item( 'Контакты', '/contacts/' ),
	);
}

/**
 * Юридические ссылки подвала по умолчанию.
 *
 * @return array<int, array<string, mixed>>
 */
function blikplus_default_legal_menu(): array {
	return array(
		array(
			'title'       => 'Политика обработки персональных данных',
			'url'         => home_url( '/privacy-policy/' ),
			'description' => '',
			'children'    => array(),
		),
		array(
			'title'       => 'Согласие на обработку персональных данных',
			'url'         => home_url( '/personal-data-consent/' ),
			'description' => '',
			'children'    => array(),
		),
	);
}

/**
 * Дерево меню по области (primary | footer).
 *
 * @return array<int, array<string, mixed>>
 */
function blikplus_menu_tree( string $location ): array {
	$locations = get_nav_menu_locations();

	if ( empty( $locations[ $location ] ) ) {
		return 'footer' === $location ? blikplus_default_legal_menu() : blikplus_default_menu();
	}

	$items = wp_get_nav_menu_items( $locations[ $location ] );
	if ( ! $items ) {
		return array();
	}

	$by_parent = array();
	foreach ( $items as $menu_item ) {
		$by_parent[ (int) $menu_item->menu_item_parent ][] = $menu_item;
	}

	$build = static function ( int $parent_id ) use ( &$build, $by_parent ): array {
		$tree = array();
		foreach ( $by_parent[ $parent_id ] ?? array() as $menu_item ) {
			$tree[] = array(
				'title'       => $menu_item->title,
				'url'         => $menu_item->url,
				'description' => $menu_item->description,
				'target'      => $menu_item->target,
				'children'    => $build( (int) $menu_item->ID ),
			);
		}
		return $tree;
	};

	return $build( 0 );
}

/**
 * Путь текущей страницы без query-строки, со слешем в конце.
 */
function blikplus_current_path(): string {
	static $path = null;

	if ( null === $path ) {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path = trailingslashit( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
	}

	return $path;
}

/**
 * Состояние пункта меню относительно текущей страницы.
 *
 * @return string 'current' — это текущая страница; 'ancestor' — текущая страница внутри раздела; '' — ни то ни другое.
 */
function blikplus_menu_state( array $item ): string {
	$item_path = trailingslashit( (string) wp_parse_url( $item['url'], PHP_URL_PATH ) );
	$current   = blikplus_current_path();

	if ( $item_path === $current ) {
		return 'current';
	}

	if ( '/' !== $item_path && str_starts_with( $current, $item_path ) ) {
		return 'ancestor';
	}

	foreach ( $item['children'] ?? array() as $child ) {
		if ( '' !== blikplus_menu_state( $child ) ) {
			return 'ancestor';
		}
	}

	return '';
}
