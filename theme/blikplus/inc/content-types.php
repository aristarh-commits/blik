<?php
/**
 * Разделы контента в админке: типы записей и справочники.
 *
 * Модель — research/01-analiz-saytov.md, раздел 5.
 * Адреса разделов совпадают с главным меню: /services/, /projects/, /news/.
 * Документы и приборы ЭТЛ отдельных страниц не имеют: они выводятся списками
 * на страницах «Документы» и «Электролаборатория».
 */

defined( 'ABSPATH' ) || exit;

/**
 * Типы записей темы, у которых есть свои поля.
 *
 * @return string[]
 */
function blikplus_content_types(): array {
	return array( 'blik_service', 'blik_project', 'blik_news', 'blik_document', 'blik_device' );
}

add_action(
	'init',
	static function (): void {
		$common = array(
			'show_in_rest'    => true,
			'capability_type' => 'post',
			'map_meta_cap'    => true,
		);

		register_post_type(
			'blik_service',
			$common + array(
				'labels'        => array(
					'name'               => 'Виды работ',
					'singular_name'      => 'Вид работ',
					'menu_name'          => 'Виды работ',
					'add_new'            => 'Добавить',
					'add_new_item'       => 'Новый вид работ',
					'edit_item'          => 'Редактировать вид работ',
					'new_item'           => 'Новый вид работ',
					'view_item'          => 'Открыть на сайте',
					'view_items'         => 'Открыть раздел на сайте',
					'search_items'       => 'Найти вид работ',
					'not_found'          => 'Виды работ не найдены',
					'not_found_in_trash' => 'В корзине пусто',
					'all_items'          => 'Все виды работ',
					'featured_image'     => 'Фото для страницы',
					'set_featured_image' => 'Выбрать фото',
					'remove_featured_image' => 'Убрать фото',
					'use_featured_image' => 'Использовать как фото',
					'item_published'     => 'Вид работ опубликован.',
					'item_updated'       => 'Вид работ обновлён.',
				),
				'description'   => 'Пять направлений компании: меню, главная, страница услуги.',
				'public'        => true,
				'has_archive'   => 'services',
				'rewrite'       => array(
					'slug'       => 'services',
					'with_front' => false,
				),
				'menu_position' => 7,
				'menu_icon'     => 'dashicons-hammer',
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions' ),
			)
		);

		register_post_type(
			'blik_project',
			$common + array(
				'labels'        => array(
					'name'               => 'Проекты',
					'singular_name'      => 'Проект',
					'menu_name'          => 'Проекты',
					'add_new'            => 'Добавить',
					'add_new_item'       => 'Новый проект',
					'edit_item'          => 'Редактировать проект',
					'new_item'           => 'Новый проект',
					'view_item'          => 'Открыть на сайте',
					'view_items'         => 'Открыть раздел на сайте',
					'search_items'       => 'Найти проект',
					'not_found'          => 'Проекты не найдены',
					'not_found_in_trash' => 'В корзине пусто',
					'all_items'          => 'Все проекты',
					'featured_image'     => 'Главное фото',
					'set_featured_image' => 'Выбрать главное фото',
					'remove_featured_image' => 'Убрать главное фото',
					'use_featured_image' => 'Сделать главным фото',
					'item_published'     => 'Проект опубликован.',
					'item_updated'       => 'Проект обновлён.',
				),
				'description'   => 'Объекты из референт-листа: раздел «Проекты», главная, страницы услуг.',
				'public'        => true,
				'has_archive'   => 'projects',
				'rewrite'       => array(
					'slug'       => 'projects',
					'with_front' => false,
				),
				'menu_position' => 6,
				'menu_icon'     => 'dashicons-location-alt',
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			)
		);

		register_post_type(
			'blik_news',
			$common + array(
				'labels'        => array(
					'name'               => 'Новости',
					'singular_name'      => 'Новость',
					'menu_name'          => 'Новости',
					'add_new'            => 'Добавить',
					'add_new_item'       => 'Новая новость',
					'edit_item'          => 'Редактировать новость',
					'new_item'           => 'Новая новость',
					'view_item'          => 'Открыть на сайте',
					'view_items'         => 'Открыть раздел на сайте',
					'search_items'       => 'Найти новость',
					'not_found'          => 'Новости не найдены',
					'not_found_in_trash' => 'В корзине пусто',
					'all_items'          => 'Все новости',
					'featured_image'     => 'Фото к новости',
					'set_featured_image' => 'Выбрать фото',
					'remove_featured_image' => 'Убрать фото',
					'use_featured_image' => 'Использовать как фото',
					'item_published'     => 'Новость опубликована.',
					'item_updated'       => 'Новость обновлена.',
				),
				'public'        => true,
				'has_archive'   => 'news',
				'rewrite'       => array(
					'slug'       => 'news',
					'with_front' => false,
				),
				'menu_position' => 5,
				'menu_icon'     => 'dashicons-megaphone',
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			)
		);

		$listed_only = array(
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'rewrite'             => false,
		);

		register_post_type(
			'blik_document',
			array( 'show_in_rest' => false ) + $common + $listed_only + array(
				'labels'        => array(
					'name'               => 'Документы',
					'singular_name'      => 'Документ',
					'menu_name'          => 'Документы',
					'add_new'            => 'Добавить',
					'add_new_item'       => 'Новый документ',
					'edit_item'          => 'Редактировать документ',
					'new_item'           => 'Новый документ',
					'search_items'       => 'Найти документ',
					'not_found'          => 'Документы не найдены',
					'not_found_in_trash' => 'В корзине пусто',
					'all_items'          => 'Все документы',
					'item_published'     => 'Документ опубликован.',
					'item_updated'       => 'Документ обновлён.',
				),
				'description'   => 'Допуски, свидетельства, награды и письма. Документ с истёкшим сроком сам пропадает с сайта.',
				'menu_position' => 8,
				'menu_icon'     => 'dashicons-media-document',
				'supports'      => array( 'title', 'page-attributes', 'revisions' ),
			)
		);

		register_post_type(
			'blik_device',
			array( 'show_in_rest' => false ) + $common + $listed_only + array(
				'labels'        => array(
					'name'               => 'Приборы ЭТЛ',
					'singular_name'      => 'Прибор',
					'menu_name'          => 'Приборы ЭТЛ',
					'add_new'            => 'Добавить',
					'add_new_item'       => 'Новый прибор',
					'edit_item'          => 'Редактировать прибор',
					'new_item'           => 'Новый прибор',
					'search_items'       => 'Найти прибор',
					'not_found'          => 'Приборы не найдены',
					'not_found_in_trash' => 'В корзине пусто',
					'all_items'          => 'Все приборы',
					'featured_image'     => 'Фото прибора',
					'set_featured_image' => 'Выбрать фото',
					'remove_featured_image' => 'Убрать фото',
					'use_featured_image' => 'Использовать как фото',
					'item_published'     => 'Прибор опубликован.',
					'item_updated'       => 'Прибор обновлён.',
				),
				'description'   => 'Оборудование электролаборатории для страницы «Электролаборатория».',
				'menu_position' => 9,
				'menu_icon'     => 'dashicons-performance',
				'supports'      => array( 'title', 'thumbnail', 'page-attributes' ),
			)
		);

		// Справочники. Иерархические — чтобы в карточке были галочки, а не поле
		// со свободным вводом, где опечатка создаёт новый пункт.
		$dictionary = array(
			'public'             => false,
			'show_ui'            => true,
			'show_in_rest'       => true,
			'show_admin_column'  => true,
			'show_in_quick_edit' => true,
			'hierarchical'       => true,
			'rewrite'            => false,
			'query_var'          => false,
		);

		register_taxonomy(
			'blik_industry',
			'blik_project',
			$dictionary + array(
				'labels'      => array(
					'name'          => 'Отрасли',
					'singular_name' => 'Отрасль',
					'menu_name'     => 'Отрасли',
					'all_items'     => 'Все отрасли',
					'edit_item'     => 'Изменить отрасль',
					'add_new_item'  => 'Добавить отрасль',
					'new_item_name' => 'Название отрасли',
					'search_items'  => 'Найти отрасль',
					'not_found'     => 'Отрасли не найдены',
					'back_to_items' => '← К списку отраслей',
				),
				'description' => 'Фильтр в разделе «Проекты» и блок «Отрасли» на главной.',
			)
		);

		register_taxonomy(
			'blik_region',
			'blik_project',
			$dictionary + array(
				'labels'      => array(
					'name'          => 'Регионы',
					'singular_name' => 'Регион',
					'menu_name'     => 'Регионы',
					'all_items'     => 'Все регионы',
					'edit_item'     => 'Изменить регион',
					'add_new_item'  => 'Добавить регион',
					'new_item_name' => 'Название региона',
					'search_items'  => 'Найти регион',
					'not_found'     => 'Регионы не найдены',
					'back_to_items' => '← К списку регионов',
				),
				'description' => 'География проектов.',
			)
		);

		register_taxonomy(
			'blik_doc_type',
			'blik_document',
			$dictionary + array(
				'labels'      => array(
					'name'          => 'Категории документов',
					'singular_name' => 'Категория',
					'menu_name'     => 'Категории',
					'all_items'     => 'Все категории',
					'edit_item'     => 'Изменить категорию',
					'add_new_item'  => 'Добавить категорию',
					'new_item_name' => 'Название категории',
					'search_items'  => 'Найти категорию',
					'not_found'     => 'Категории не найдены',
					'back_to_items' => '← К списку категорий',
				),
				'description' => 'Группы на странице «Документы»: допуски, электролаборатория, награды, письма.',
			)
		);
	},
	5
);

/**
 * Классический экран редактирования для разделов темы и страниц: все поля
 * на одной странице, как обычная форма. У страниц с особым шаблоном
 * («Как мы работаем», «Электролаборатория») под текстом идут свои поля.
 */
add_filter(
	'use_block_editor_for_post_type',
	static fn( bool $use, string $post_type ): bool => 'page' === $post_type || in_array( $post_type, blikplus_content_types(), true ) ? false : $use,
	10,
	2
);

/**
 * Подсказка в поле заголовка — пример правильного названия.
 */
add_filter(
	'enter_title_here',
	static function ( string $text, WP_Post $post ): string {
		$hints = array(
			'blik_service'  => 'Название вида работ, например: Подстанции до 220 кВ',
			'blik_project'  => 'Название объекта, например: ПС 110/10 кВ «Фунтовская» и ВЛ 110 кВ',
			'blik_news'     => 'Заголовок новости',
			'blik_document' => 'Название документа, например: Лицензия МЧС России',
			'blik_device'   => 'Название прибора, например: РЕТОМ-61',
		);
		return $hints[ $post->post_type ] ?? $text;
	},
	10,
	2
);

/**
 * «Отрывок» → «Краткое описание»: так понятнее, зачем это поле.
 */
add_action(
	'add_meta_boxes',
	static function ( string $post_type ): void {
		if ( ! in_array( $post_type, array( 'blik_service', 'blik_project', 'blik_news' ), true ) ) {
			return;
		}
		remove_meta_box( 'postexcerpt', $post_type, 'normal' );
		add_meta_box(
			'postexcerpt',
			'Краткое описание — 1–2 предложения для карточки в списке',
			'post_excerpt_meta_box',
			$post_type,
			'normal',
			'high'
		);
	}
);

/**
 * Сообщения после сохранения в классическом редакторе: «Проект обновлён»
 * вместо общего «Запись обновлена».
 */
add_filter(
	'post_updated_messages',
	static function ( array $messages ): array {
		$names = array(
			'blik_service'  => array( 'Вид работ', 'обновлён', 'опубликован', 'сохранён как черновик', true ),
			'blik_project'  => array( 'Проект', 'обновлён', 'опубликован', 'сохранён как черновик', true ),
			'blik_news'     => array( 'Новость', 'обновлена', 'опубликована', 'сохранена как черновик', true ),
			'blik_document' => array( 'Документ', 'обновлён', 'опубликован', 'сохранён как черновик', false ),
			'blik_device'   => array( 'Прибор', 'обновлён', 'опубликован', 'сохранён как черновик', false ),
		);
		$post  = get_post();

		foreach ( $names as $post_type => list( $name, $updated, $published, $draft, $viewable ) ) {
			$link = '';
			if ( $viewable && $post && $post->post_type === $post_type && 'publish' === $post->post_status ) {
				$link = sprintf( ' <a href="%s">Открыть на сайте</a>', esc_url( (string) get_permalink( $post ) ) );
			}
			$messages[ $post_type ] = array(
				0  => '',
				1  => $name . ' ' . $updated . '.' . $link,
				4  => $name . ' ' . $updated . '.',
				6  => $name . ' ' . $published . '.' . $link,
				7  => $name . ' ' . str_replace( 'обновл', 'сохран', $updated ) . '.',
				8  => 'Отправлено на проверку.',
				10 => $name . ' ' . $draft . '.',
			);
		}
		return $messages;
	}
);
