<?php
/**
 * «Компания → Главная страница» в админке: тексты блоков главной, фото первого
 * экрана, видео и фото со стройки, слова бегущей строки.
 * Карточки (виды работ, отрасли, проекты, новости) берутся из своих разделов.
 * Шаблоны читают значения через blikplus_home( 'ключ' ).
 */

defined( 'ABSPATH' ) || exit;

const BLIKPLUS_HOME_OPTION = 'blikplus_home';

/**
 * Этапы полного цикла по умолчанию (референт-лист, п. 18).
 *
 * @return array<int, array{title: string, text: string}>
 */
function blikplus_default_process_steps(): array {
	return array(
		array(
			'title' => 'Обследование и изыскания',
			'text'  => 'Выезд на объект, предпроектное обследование, инженерные изыскания.',
		),
		array(
			'title' => 'Проектирование',
			'text'  => 'Технические решения и рабочая документация собственным проектным отделом.',
		),
		array(
			'title' => 'Строительство',
			'text'  => 'Строительно-монтажные работы своими бригадами и спецтехникой.',
		),
		array(
			'title' => 'Электромонтаж и наладка',
			'text'  => 'Полный комплекс электромонтажных и пусконаладочных работ.',
		),
		array(
			'title' => 'Испытания и ввод',
			'text'  => 'Комплексные испытания собственной электролабораторией и ввод в работу.',
		),
	);
}

/**
 * Значения по умолчанию.
 *
 * @return array<string, mixed>
 */
function blikplus_home_defaults(): array {
	return array(
		'hero_lead'        => 'Подстанции и линии электропередачи на юге России с 2008 года: проект, строительство, наладка, испытания и ввод в работу.',
		'hero_image'       => 0,
		'services_lead'    => 'Полный цикл работ на подстанциях и линиях до 220 кВ — от обследования площадки до ввода в работу.',
		'industries_lead'  => 'Строим энергообъекты для солнечных и ветровых электростанций, промышленных предприятий, железной дороги и оборонных объектов.',
		'process_title'    => 'От обследования до ввода в работу',
		'process_steps'    => blikplus_default_process_steps(),
		'process_video'    => 0,
		'process_photos'   => array(),
		'about_title'      => 'Своими *силами*',
		'about_lead'       => '«Блик+» — электротехническая компания из Волгоградской области. Строим подстанции и линии электропередачи до 220 кВ под ключ: своим проектным отделом, бригадами, спецтехникой и электролабораторией.',
		'projects_lead'    => 'Подстанции 35–220 кВ и линии электропередачи для энергетики, промышленности и транспорта.',
		'news_lead'        => '',
	);
}

/**
 * Поля страницы по блокам.
 */
function blikplus_home_sections(): array {
	$company_url = admin_url( 'admin.php?page=blikplus-company' );

	return array(
		array(
			'title'  => '1. Первый экран',
			'intro'  => 'Заголовок — это «Слоган» на странице <a href="' . esc_url( $company_url ) . '">«Данные компании»</a>.',
			'fields' => array(
				array(
					'key'   => 'hero_lead',
					'type'  => 'textarea',
					'label' => 'Текст под заголовком',
				),
				array(
					'key'     => 'hero_image',
					'type'    => 'media',
					'library' => 'image',
					'label'   => 'Фото на весь экран',
					'help'    => 'Широкое фото объекта, от 2400 px по длинной стороне. Сайт покажет его чёрно-белым и затемнит, чтобы читался текст. Пока фото нет — на экране рисунок подстанции.',
				),
			),
		),
		array(
			'title'  => '2. Виды работ',
			'intro'  => 'Карточки берутся из раздела <a href="' . esc_url( admin_url( 'edit.php?post_type=blik_service' ) ) . '">«Виды работ»</a> в порядке поля «Порядок».',
			'fields' => array(
				array(
					'key'   => 'services_lead',
					'type'  => 'textarea',
					'label' => 'Пояснение к блоку',
					'help'  => 'Этот же текст стоит под заголовком раздела «Виды работ».',
				),
			),
		),
		array(
			'title'  => '3. О компании и цифры',
			'intro'  => 'Сами цифры — на странице <a href="' . esc_url( $company_url ) . '">«Данные компании»</a>, блок «Компания в цифрах».',
			'fields' => array(
				array(
					'key'   => 'about_title',
					'label' => 'Заголовок',
					'help'  => 'Короткая мысль крупными буквами. Слово в *звёздочках* будет зелёным.',
				),
				array(
					'key'   => 'about_lead',
					'type'  => 'textarea',
					'label' => 'Текст о компании',
				),
			),
		),
		array(
			'title'  => '4. Отрасли',
			'intro'  => 'Отрасли и их описания — в <a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=blik_industry&post_type=blik_project' ) ) . '">«Проекты → Отрасли»</a>. Первой идёт отрасль, где больше всего проектов; отрасль без проектов не показывается.',
			'fields' => array(
				array(
					'key'   => 'industries_lead',
					'type'  => 'textarea',
					'label' => 'Пояснение к блоку',
				),
			),
		),
		array(
			'title'  => '5. Как мы работаем: видео, фото, этапы',
			'intro'  => 'Если есть видео — показываем его; если видео нет, но есть фото — ленту фото. Подпись к фото берётся из медиатеки («Подпись к изображению»).',
			'fields' => array(
				array(
					'key'   => 'process_title',
					'label' => 'Заголовок блока',
					'wide'  => true,
				),
				array(
					'key'     => 'process_video',
					'type'    => 'media',
					'library' => 'video',
					'label'   => 'Видео (MP4)',
					'help'    => 'Файл до 50 МБ. Первое фото из галереи станет обложкой видео.',
				),
				array(
					'key'   => 'process_photos',
					'type'  => 'gallery',
					'label' => 'Фото со стройки',
					'help'  => 'Лучше 6–10 горизонтальных фото. Порядок меняется перетаскиванием.',
				),
				array(
					'key'       => 'process_steps',
					'type'      => 'rows',
					'label'     => 'Этапы',
					'add_label' => 'Добавить этап',
					'columns'   => array(
						array(
							'key'   => 'title',
							'label' => 'Этап',
							'width' => '30%',
						),
						array(
							'key'   => 'text',
							'type'  => 'textarea',
							'label' => 'Что входит',
						),
					),
				),
			),
		),
		array(
			'title'  => '6. Проекты',
			'intro'  => 'На главной — до четырёх проектов с галочкой «Показывать на главной» (в карточке проекта, справа). Если отмеченных меньше, добавим последние.',
			'fields' => array(
				array(
					'key'   => 'projects_lead',
					'type'  => 'textarea',
					'label' => 'Пояснение к блоку',
					'help'  => 'Этот же текст стоит под заголовком раздела «Проекты».',
				),
			),
		),
		array(
			'title'  => '7. Новости',
			'intro'  => 'Четыре последние новости из раздела «Новости».',
			'fields' => array(
				array(
					'key'   => 'news_lead',
					'type'  => 'textarea',
					'label' => 'Пояснение к блоку',
					'help'  => 'Этот же текст стоит под заголовком раздела «Новости». Можно оставить пустым.',
				),
			),
		),
	);
}

/**
 * Настройки главной или одно значение.
 *
 * @param string|null $key Ключ; null — все.
 * @return mixed
 */
function blikplus_home( ?string $key = null ) {
	static $data = null;
	if ( null === $data ) {
		$data = array_replace( blikplus_home_defaults(), blikplus_options_saved( BLIKPLUS_HOME_OPTION, blikplus_home_sections() ) );
	}
	return null === $key ? $data : ( $data[ $key ] ?? null );
}

add_filter(
	'blikplus_options_pages',
	static function ( array $pages ): array {
		$pages[] = array(
			'option'     => BLIKPLUS_HOME_OPTION,
			'slug'       => 'blikplus-home',
			'parent'     => 'blikplus-company',
			'page_title' => 'Главная страница',
			'menu_title' => 'Главная страница',
			'lead'       => 'Тексты и медиа блоков главной. Блоки пронумерованы в том порядке, в каком идут на сайте.',
			'sections'   => blikplus_home_sections(),
			'defaults'   => blikplus_home_defaults(),
		);
		return $pages;
	}
);
