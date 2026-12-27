<?php
/**
 * Страницы сайта: обязательные разделы, их шаблоны и поля.
 *
 * Разделы «О компании», «Как мы работаем», «Документы», «Электролаборатория»,
 * «Контакты» и др. — обычные страницы WordPress: их заголовок, лид и текст
 * сотрудник правит в «Страницах». Вид страницы задаёт шаблон
 * (templates/*.php, выбирается справа в «Атрибутах страницы»), а списки —
 * документы, приборы, цифры — берутся из своих разделов админки.
 *
 * При включении темы недостающие страницы создаются сами (blikplus_ensure_pages()).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Обязательные страницы: путь → данные. Родитель должен идти раньше детей.
 *
 * @return array<string, array<string, mixed>>
 */
function blikplus_required_pages(): array {
	// Ссылка без домена: переживёт переезд с тестового адреса на боевой.
	$lab_url = wp_make_link_relative( home_url( '/laboratory/' ) );

	return array(
		'company'           => array(
			'title'    => 'О компании',
			'template' => 'templates/about.php',
			'order'    => 1,
			'excerpt'  => 'С 2008 года строим подстанции и линии электропередачи до 220 кВ на юге России — от обследования площадки до ввода в работу.',
			'content'  => '<p>ООО «БЛИК +» — электротехническая компания из Волгоградской области. Строим трансформаторные подстанции и распределительные пункты до 220 кВ и линии электропередачи до 220 кВ полным циклом: предпроектное обследование, изыскания, проектирование, строительно-монтажные, электромонтажные и пусконаладочные работы, комплексные испытания и ввод объектов в работу.</p>'
				. "\n\n" . '<p>У компании собственный проектный отдел, отдельные бригады по видам работ, 20 единиц спецтехники, строительная лаборатория и электролаборатория с двумя полными комплектами испытательного оборудования до 220 кВ. Поэтому объект энергоснабжения мы строим своими силами — от площадки до подачи напряжения.</p>'
				. "\n\n" . '<p>Работаем на юге России: в Волгоградской, Астраханской и Саратовской областях, Калмыкии и Ставропольском крае. Наши объекты — подстанции солнечных и ветровых электростанций, промышленных предприятий, железной дороги и оборонных объектов.</p>',
		),
		'company/process'   => array(
			'title'    => 'Как мы работаем',
			'template' => 'templates/process.php',
			'order'    => 2,
			'excerpt'  => 'Строим объект энергоснабжения полным циклом: от обследования площадки до ввода в работу. За весь результат отвечает один подрядчик.',
			'content'  => '<p>Проектировщики, монтажные бригады и электролаборатория работают в одной компании. Решения из проекта проверяют на площадке те же инженеры, а испытания проводит собственная лаборатория — без поиска сторонних подрядчиков на каждом этапе.</p>',
			'meta'     => array(
				'steps'    => array(
					array(
						'title' => 'Обследование площадки',
						'text'  => 'Выезд на объект, сбор исходных данных, предпроектное обследование.',
					),
					array(
						'title' => 'Инженерные изыскания',
						'text'  => 'Изыскательские работы для проектирования и строительства.',
					),
					array(
						'title' => 'Проектирование',
						'text'  => 'Технические решения и рабочая документация, расчёт электрических режимов.',
					),
					array(
						'title' => 'Строительно-монтажные работы',
						'text'  => 'Фундаменты, конструкции и здания подстанций, опоры линий — своей спецтехникой.',
					),
					array(
						'title' => 'Электромонтаж',
						'text'  => 'Монтаж оборудования подстанций и линий до 220 кВ отдельными профильными бригадами.',
					),
					array(
						'title' => 'Пусконаладка',
						'text'  => 'Наладка оборудования, релейной защиты и автоматики.',
					),
					array(
						'title' => 'Комплексные испытания',
						'text'  => 'Испытания и измерения собственной электролабораторией до 220 кВ включительно.',
					),
					array(
						'title' => 'Ввод в работу',
						'text'  => 'Сдача объекта заказчику, техническое сопровождение и авторский надзор.',
					),
				),
				'features' => array(
					array(
						'title' => 'Собственный проектный отдел',
						'text'  => 'Работает напрямую с конструкторскими отделами производителей оборудования.',
					),
					array(
						'title' => '20 единиц спецтехники',
						'text'  => 'Техника приспособлена к работе в стеснённых условиях.',
					),
					array(
						'title' => 'Два комплекта испытательного оборудования',
						'text'  => 'Для испытаний и наладки подстанций и распределительных пунктов до 220 кВ включительно.',
					),
					array(
						'title' => 'Строительная лаборатория',
						'text'  => 'Собственный комплект приборов для контроля строительных работ.',
					),
					array(
						'title' => 'Дегазационная установка Globe Core',
						'text'  => 'Собственная установка для обработки трансформаторного масла.',
					),
					array(
						'title' => 'Профильные бригады',
						'text'  => 'Отдельные бригады по видам работ, повышение квалификации и контроль безопасного производства работ.',
					),
				),
			),
		),
		'company/equipment' => array(
			'title'   => 'Техника и оснащение',
			'order'   => 3,
			'layout'  => 'sections', // Разделы текста (h2) — карточками, см. page.php.
			'excerpt' => 'Собственный парк спецтехники, испытательное оборудование и лаборатории — работаем без аренды и сторонних подрядчиков.',
			'content' => '<h2>Спецтехника</h2>'
				. "\n\n" . '<p>20 единиц спецтехники, приспособленной к работе в стеснённых условиях. В 2020 году их было 11.</p>'
				. "\n\n" . '<h2>Испытательное оборудование</h2>'
				. "\n\n" . '<p>Два полных комплекта измерительного и испытательного оборудования для испытаний и наладки подстанций и распределительных пунктов до 220 кВ включительно. Список приборов — на странице <a href="' . esc_url( $lab_url ) . '">«Электролаборатория»</a>.</p>'
				. "\n\n" . '<h2>Дегазационная установка Globe Core</h2>'
				. "\n\n" . '<p>Собственная установка для обработки трансформаторного масла.</p>'
				. "\n\n" . '<h2>Строительная лаборатория</h2>'
				. "\n\n" . '<p>Собственная строительная лаборатория с комплектом приборов для контроля строительных работ.</p>',
		),
		'company/documents' => array(
			'title'    => 'Документы и допуски',
			'template' => 'templates/documents.php',
			'order'    => 4,
			'excerpt'  => 'Допуски, лицензии, свидетельства лабораторий, награды, благодарственные письма и письма заводов-изготовителей. Здесь только действующие документы.',
			'content'  => '',
		),
		'laboratory'        => array(
			'title'    => 'Электролаборатория',
			'template' => 'templates/laboratory.php',
			'order'    => 2,
			'excerpt'  => 'Испытания и измерения в электроустановках до 220 кВ включительно — на объектах, которые строим сами, и по отдельным заявкам.',
			'content'  => '<p>Электролаборатория «БЛИК+» работает с 2017 года. Два полных комплекта измерительного и испытательного оборудования позволяют испытывать и налаживать оборудование подстанций и распределительных пунктов до 220 кВ включительно.</p>',
			'meta'     => array(
				'stats'      => array(
					array(
						'prefix' => 'до',
						'value'  => '220',
						'suffix' => 'кВ',
						'label'  => 'испытания и измерения в электроустановках',
					),
					array(
						'prefix' => '',
						'value'  => '2',
						'suffix' => '',
						'label'  => 'полных комплекта испытательного оборудования',
					),
					array(
						'prefix' => '',
						'value'  => '2017',
						'suffix' => '',
						'label'  => 'год регистрации электролаборатории',
					),
				),
				'directions' => array(
					array(
						'title' => 'Испытания изоляции повышенным напряжением',
						'text'  => 'Кабели, оборудование подстанций и средства защиты. Приборы: АИД-70М, АИД-70/50.',
					),
					array(
						'title' => 'Сопротивление изоляции',
						'text'  => 'Измерение сопротивления изоляции электроустановок. Приборы: мегаомметр Е6-24.',
					),
					array(
						'title' => 'Релейная защита и автоматика',
						'text'  => 'Проверка устройств РЗА и простых защит, измерения во вторичных цепях. Приборы: РЕТОМ-61, РЕТОМ-21.2, РЕТОМ-11М, Ретометр-М2.',
					),
					array(
						'title' => 'Заземление и петля «фаза — нуль»',
						'text'  => 'Сопротивление заземляющих устройств и петли «фаза — нуль». Приборы: ИС-10, ИФН-200.',
					),
					array(
						'title' => 'Автоматические выключатели и УЗО',
						'text'  => 'Проверка автоматических выключателей, параметров УЗО и напряжения прикосновения. Приборы: Сатурн-М, MRP-200.',
					),
					array(
						'title' => 'Сопротивление постоянному току',
						'text'  => 'Обмотки, контакты и соединения. Приборы: мост постоянного тока Р333, миллиомметр ПТФ-1.',
					),
				),
			),
		),
		'gallery'           => array(
			'title'    => 'Фотохроника',
			'template' => 'templates/gallery.php',
			'order'    => 3,
			'excerpt'  => 'Фотографии с объектов «БЛИК+»: строительство подстанций и линий, монтаж оборудования, испытания.',
			'content'  => '',
		),
		'contacts'          => array(
			'title'    => 'Контакты',
			'template' => 'templates/contacts.php',
			'order'    => 9,
			'excerpt'  => 'Позвоните, напишите или оставьте заявку — инженер свяжется с вами и уточнит детали объекта.',
			'content'  => '',
		),
		// Юридические страницы (inc/legal.php). В меню не входят — ссылки в подвале и у форм.
		'privacy-policy'        => array(
			'title'   => 'Политика обработки персональных данных',
			'order'   => 20,
			'excerpt' => 'Как мы собираем, используем, храним и защищаем персональные данные посетителей сайта.',
			'content' => blikplus_legal_policy_content(),
		),
		'personal-data-consent' => array(
			'title'   => 'Согласие на обработку персональных данных',
			'order'   => 21,
			'excerpt' => 'Это согласие вы даёте, когда отправляете заявку или вопрос через формы сайта.',
			'content' => blikplus_legal_consent_content(),
		),
	);
}

/**
 * Создаёт недостающие страницы. Черновик с тем же адресом (например,
 * «Политика конфиденциальности», которую WordPress создаёт при установке)
 * заменяется опубликованной страницей темы.
 *
 * @param bool $reset Перезаписать и существующие страницы значениями по умолчанию (для примеров).
 * @return array<string, int> Путь → ID страницы.
 */
function blikplus_ensure_pages( bool $reset = false ): array {
	$ids = array();

	foreach ( blikplus_required_pages() as $path => $page ) {
		$existing = get_page_by_path( $path, OBJECT, 'page' );
		if ( $existing && ! $reset && 'publish' === $existing->post_status ) {
			$ids[ $path ] = $existing->ID;
			continue;
		}

		$parent = str_contains( $path, '/' ) ? ( $ids[ dirname( $path ) ] ?? 0 ) : 0;
		$data   = array(
			'post_type'     => 'page',
			'post_status'   => 'publish',
			'post_title'    => $page['title'],
			'post_name'     => basename( $path ),
			'post_parent'   => $parent,
			'post_excerpt'  => $page['excerpt'] ?? '',
			'post_content'  => $page['content'] ?? '',
			'menu_order'    => $page['order'] ?? 0,
			'page_template' => $page['template'] ?? 'default',
		);
		if ( $existing ) {
			$data['ID'] = $existing->ID;
		}

		$id = $existing ? wp_update_post( wp_slash( $data ), true ) : wp_insert_post( wp_slash( $data ), true );
		if ( is_wp_error( $id ) ) {
			continue;
		}

		foreach ( $page['meta'] ?? array() as $key => $value ) {
			update_post_meta( $id, BLIKPLUS_META_PREFIX . $key, $value );
		}
		$ids[ $path ] = (int) $id;
	}

	/**
	 * Страницы на месте.
	 *
	 * @param array<string, int> $ids Путь → ID страницы.
	 */
	do_action( 'blikplus_pages_ensured', $ids );

	return $ids;
}

add_action( 'after_switch_theme', static fn() => blikplus_ensure_pages() );

// Новая версия темы могла добавить страницы (например, юридические на этапе 6) —
// создаём недостающие при первом заходе в админку после обновления.
add_action(
	'admin_init',
	static function (): void {
		if ( get_option( 'blikplus_pages_version' ) !== BLIKPLUS_VERSION && current_user_can( 'edit_pages' ) ) {
			blikplus_ensure_pages();
			update_option( 'blikplus_pages_version', BLIKPLUS_VERSION );
		}
	}
);

/**
 * Вид обычной страницы из настроек темы (поле layout в blikplus_required_pages()):
 * 'sections' — разделы текста карточками. Задан в коде, а не в базе: работает
 * и для страниц, созданных раньше. Пусто — обычный текст.
 *
 * @param WP_Post|null $post Страница; по умолчанию текущая.
 */
function blikplus_page_layout( ?WP_Post $post = null ): string {
	$post = $post ?? get_post();
	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
		return '';
	}
	$pages = blikplus_required_pages();
	return (string) ( $pages[ get_page_uri( $post ) ]['layout'] ?? '' );
}

/**
 * Готовый HTML записи (после the_content), разрезанный по заголовкам h2:
 * текст до первого заголовка и разделы «заголовок + текст под ним».
 *
 * @param string $html HTML записи.
 * @return array{intro: string, sections: string[]}
 */
function blikplus_content_sections( string $html ): array {
	$parts = preg_split( '/(?=<h2[\s>])/i', $html );
	$parts = is_array( $parts ) ? $parts : array( $html );
	$intro = '';
	if ( $parts && ! preg_match( '/^\s*<h2[\s>]/i', $parts[0] ) ) {
		$intro = trim( (string) array_shift( $parts ) );
	}
	return array(
		'intro'    => $intro,
		'sections' => array_values( array_filter( array_map( 'trim', $parts ) ) ),
	);
}

/**
 * Страница по пути (company/process) — для ссылок и хлебных крошек.
 */
function blikplus_page_link( string $path ): string {
	$page = get_page_by_path( $path, OBJECT, 'page' );
	return $page ? (string) get_permalink( $page ) : home_url( '/' . trailingslashit( $path ) );
}

/*
 * Лид страницы — в поле «Краткое описание» (у страниц WordPress его по умолчанию нет).
 */
add_action( 'init', static fn() => add_post_type_support( 'page', 'excerpt' ) );

/*
 * Поля, которые есть только у страниц с определённым шаблоном.
 */
add_filter(
	'blikplus_meta_boxes',
	static function ( array $boxes ): array {
		$title_text = static fn( string $title_label, string $title_hint, string $text_hint ): array => array(
			array(
				'key'         => 'title',
				'label'       => $title_label,
				'placeholder' => $title_hint,
				'width'       => '35%',
			),
			array(
				'key'         => 'text',
				'type'        => 'textarea',
				'label'       => 'Пояснение',
				'placeholder' => $text_hint,
			),
		);

		$boxes['page'] = array(
			array(
				'id'       => 'page-process-steps',
				'template' => 'templates/process.php',
				'title'    => 'Этапы работ',
				'intro'    => 'Номера 01, 02… ставятся сами в порядке строк. Порядок меняется перетаскиванием.',
				'fields'   => array(
					array(
						'key'       => 'steps',
						'type'      => 'rows',
						'label'     => 'Этапы',
						'add_label' => 'Добавить этап',
						'wide'      => true,
						'columns'   => $title_text( 'Этап', 'Проектирование', 'Технические решения и рабочая документация' ),
					),
				),
			),
			array(
				'id'       => 'page-process-features',
				'template' => 'templates/process.php',
				'title'    => 'Что обеспечивает результат',
				'intro'    => 'Собственные ресурсы компании: отдел, техника, лаборатории.',
				'fields'   => array(
					array(
						'key'       => 'features',
						'type'      => 'rows',
						'label'     => 'Ресурсы',
						'add_label' => 'Добавить строку',
						'wide'      => true,
						'columns'   => $title_text( 'Что', 'Собственный проектный отдел', 'Работает напрямую с производителями оборудования' ),
					),
				),
			),
			array(
				'id'       => 'page-lab-stats',
				'template' => 'templates/laboratory.php',
				'title'    => 'Цифры лаборатории',
				'intro'    => 'Две-три крупные цифры под заголовком страницы.',
				'fields'   => array(
					array(
						'key'       => 'stats',
						'type'      => 'rows',
						'label'     => 'Цифры',
						'add_label' => 'Добавить цифру',
						'wide'      => true,
						'columns'   => array(
							array(
								'key'         => 'prefix',
								'label'       => 'Перед числом',
								'placeholder' => 'до',
								'width'       => '12%',
							),
							array(
								'key'         => 'value',
								'label'       => 'Число',
								'placeholder' => '220',
								'width'       => '12%',
							),
							array(
								'key'         => 'suffix',
								'label'       => 'После числа',
								'placeholder' => 'кВ',
								'width'       => '12%',
							),
							array(
								'key'         => 'label',
								'label'       => 'Подпись',
								'placeholder' => 'испытания и измерения в электроустановках',
							),
						),
					),
				),
			),
			array(
				'id'       => 'page-lab-directions',
				'template' => 'templates/laboratory.php',
				'title'    => 'Виды испытаний',
				'intro'    => 'Нумерованный список направлений. Сами приборы — в разделе <a href="' . esc_url( admin_url( 'edit.php?post_type=blik_device' ) ) . '">«Приборы ЭТЛ»</a>, свидетельства — в <a href="' . esc_url( admin_url( 'edit.php?post_type=blik_document' ) ) . '">«Документах»</a> (категория «Электролаборатория»).',
				'fields'   => array(
					array(
						'key'       => 'directions',
						'type'      => 'rows',
						'label'     => 'Направления',
						'add_label' => 'Добавить направление',
						'wide'      => true,
						'columns'   => $title_text( 'Испытание', 'Сопротивление изоляции', 'Измерение сопротивления изоляции. Приборы: Е6-24' ),
					),
				),
			),
			array(
				'id'       => 'page-gallery-photos',
				'template' => 'templates/gallery.php',
				'title'    => 'Фотографии',
				'intro'    => 'Общий альбом страницы. Ниже на сайте сами добавятся фото из карточек проектов (блок «Фотографии объекта»).',
				'fields'   => array(
					array(
						'key'         => 'photos_title',
						'label'       => 'Название альбома',
						'placeholder' => 'Строительство ПС 110 кВ',
					),
					array(
						'key'   => 'photos',
						'type'  => 'gallery',
						'label' => 'Фото',
						'help'  => 'Подпись к фото берётся из медиатеки («Подпись к изображению»). Порядок меняется перетаскиванием.',
						'wide'  => true,
					),
				),
			),
		);

		return $boxes;
	}
);

/*
 * «Отрывок» у страниц → «Лид»: текст под заголовком страницы.
 */
add_action(
	'add_meta_boxes_page',
	static function (): void {
		remove_meta_box( 'postexcerpt', 'page', 'normal' );
		add_meta_box( 'postexcerpt', 'Лид — 1–2 предложения под заголовком страницы', 'post_excerpt_meta_box', 'page', 'normal', 'high' );
	}
);

/*
 * WordPress по умолчанию прячет «Отрывок» на экране редактирования —
 * а у нас это «Краткое описание» и «Лид», без них карточки и страницы пустые.
 */
add_filter(
	'default_hidden_meta_boxes',
	static function ( array $hidden, WP_Screen $screen ): array {
		if ( 'page' === $screen->post_type || in_array( $screen->post_type, blikplus_content_types(), true ) ) {
			$hidden = array_values( array_diff( $hidden, array( 'postexcerpt' ) ) );
		}
		return $hidden;
	},
	10,
	2
);
