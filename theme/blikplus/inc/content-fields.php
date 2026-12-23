<?php
/**
 * Какие поля у каждого раздела. Механизм полей — inc/fields.php.
 *
 * Чтобы добавить поле, допишите его в нужный блок: оно появится в админке
 * и сохранится само. В шаблоне значение читается через blikplus_meta( 'ключ' ).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Классы напряжения для фильтра проектов.
 *
 * @return array<string, string>
 */
function blikplus_voltage_classes(): array {
	return array(
		'0.4' => '0,4 кВ',
		'6'   => '6 кВ',
		'10'  => '10 кВ',
		'35'  => '35 кВ',
		'110' => '110 кВ',
		'220' => '220 кВ',
	);
}

/**
 * Иллюстрации line-art из inc/icons.php, доступные видам работ.
 *
 * @return array<string, string>
 */
function blikplus_art_options(): array {
	return array(
		'art-substation'  => 'Подстанция',
		'art-pylon'       => 'Опора ЛЭП',
		'art-switchboard' => 'Электрощит',
		'art-blueprint'   => 'Чертёж',
		'art-testing'     => 'Испытания',
		'art-solar'       => 'Солнечная станция',
		'art-wind'        => 'Ветростанция',
		'art-rail'        => 'Железная дорога',
	);
}

/**
 * Блоки полей по типам записей.
 *
 * @return array<string, array<int, array>>
 */
function blikplus_meta_boxes(): array {
	static $boxes = null;
	if ( null !== $boxes ) {
		return $boxes;
	}

	$boxes = array(
		'blik_project'  => array(
			array(
				'id'       => 'project-params',
				'title'    => 'Параметры объекта',
				'priority' => 'high',
				'fields'   => array(
					array(
						'key'     => 'voltage',
						'type'    => 'select',
						'label'   => 'Класс напряжения',
						'options' => blikplus_voltage_classes(),
						'help'    => 'Наибольшее напряжение объекта. По нему работает фильтр в разделе «Проекты».',
					),
					array(
						'key'         => 'voltage_label',
						'label'       => 'Напряжение на карточке',
						'placeholder' => '110/10 кВ',
						'help'        => 'Как писать на сайте. Если пусто — возьмём класс напряжения.',
					),
					array(
						'key'    => 'power',
						'type'   => 'number',
						'label'  => 'Мощность',
						'suffix' => 'МВт',
						'min'    => 0,
						'max'    => 100000,
						'help'   => 'Мощность станции или подстанции, если её можно публиковать.',
					),
					array(
						'key'         => 'year',
						'type'        => 'number',
						'label'       => 'Год ввода',
						'min'         => 2000,
						'max'         => 2100,
						'placeholder' => '2018',
					),
					array(
						'key'         => 'place',
						'label'       => 'Населённый пункт',
						'placeholder' => 'г. Ахтубинск',
						'help'        => 'Регион выбирается справа, в блоке «Регионы».',
					),
					array(
						'key'         => 'coords',
						'type'        => 'coords',
						'label'       => 'Точка на карте',
						'placeholder' => '48.786100, 44.779700',
						'help'        => 'Широта и долгота. В Яндекс Картах: правый клик по месту → нажмите на координаты, они скопируются.',
					),
				),
			),
			array(
				'id'     => 'project-parties',
				'title'  => 'Заказчики',
				'fields' => array(
					array(
						'key'         => 'contractor',
						'label'       => 'Договор с (генподрядчик)',
						'placeholder' => 'АО «Генподрядчик»',
					),
					array(
						'key'         => 'customer',
						'label'       => 'Конечный заказчик',
						'placeholder' => 'АО «Заказчик»',
					),
					array(
						'key'   => 'names_public',
						'type'  => 'checkbox',
						'label' => 'Названия компаний можно показывать на сайте',
						'help'  => 'Пока галочки нет, генподрядчик и заказчик видны только здесь, в админке.',
						'wide'  => true,
					),
				),
			),
			array(
				'id'     => 'project-gallery',
				'title'  => 'Фотографии объекта',
				'fields' => array(
					array(
						'key'   => 'gallery',
						'type'  => 'gallery',
						'label' => 'Галерея',
						'help'  => 'Фото по ходу работ. Порядок меняется перетаскиванием. Главное фото для карточки — справа, в блоке «Главное фото».',
						'wide'  => true,
					),
				),
			),
			array(
				'id'      => 'project-services',
				'title'   => 'Виды работ на объекте',
				'context' => 'side',
				'fields'  => array(
					array(
						'key'       => 'services',
						'type'      => 'posts',
						'label'     => 'Что делали',
						'post_type' => 'blik_service',
						'help'      => 'Проект появится на страницах отмеченных видов работ.',
					),
				),
			),
			array(
				'id'      => 'project-show',
				'title'   => 'Показ',
				'context' => 'side',
				'fields'  => array(
					array(
						'key'   => 'featured',
						'type'  => 'checkbox',
						'label' => 'Показывать на главной',
					),
				),
			),
		),

		'blik_service'  => array(
			array(
				'id'       => 'service-params',
				'title'    => 'Параметры вида работ',
				'priority' => 'high',
				'intro'    => 'Номер 01–05 на сайте берётся из поля «Порядок» справа. Проекты привязываются в карточке проекта, в блоке «Виды работ на объекте».',
				'fields'   => array(
					array(
						'key'         => 'voltage',
						'label'       => 'Классы напряжения',
						'placeholder' => '0,4–220 кВ',
					),
					array(
						'key'     => 'art',
						'type'    => 'select',
						'label'   => 'Иллюстрация',
						'options' => blikplus_art_options(),
						'help'    => 'Линейный рисунок для карточки и меню.',
					),
					array(
						'key'       => 'spec',
						'type'      => 'rows',
						'label'     => 'Таблица параметров',
						'add_label' => 'Добавить параметр',
						'wide'      => true,
						'columns'   => array(
							array(
								'key'         => 'label',
								'label'       => 'Параметр',
								'placeholder' => 'Класс напряжения',
								'width'       => '35%',
							),
							array(
								'key'         => 'value',
								'label'       => 'Значение',
								'placeholder' => 'до 220 кВ',
							),
						),
					),
					array(
						'key'       => 'steps',
						'type'      => 'rows',
						'label'     => 'Этапы работ',
						'add_label' => 'Добавить этап',
						'wide'      => true,
						'columns'   => array(
							array(
								'key'         => 'title',
								'label'       => 'Этап',
								'placeholder' => 'Проектирование',
								'width'       => '35%',
							),
							array(
								'key'         => 'text',
								'type'        => 'textarea',
								'label'       => 'Что входит',
								'placeholder' => 'Технические решения и рабочая документация',
							),
						),
					),
				),
			),
			array(
				'id'      => 'service-documents',
				'title'   => 'Документы',
				'context' => 'side',
				'fields'  => array(
					array(
						'key'       => 'documents',
						'type'      => 'posts',
						'label'     => 'Допуски для этого вида работ',
						'post_type' => 'blik_document',
						'help'      => 'Документы с истёкшим сроком на сайте не покажутся.',
					),
				),
			),
		),

		'blik_document' => array(
			array(
				'id'       => 'document-data',
				'title'    => 'Данные документа',
				'priority' => 'high',
				'fields'   => array(
					array(
						'key'         => 'number',
						'label'       => 'Номер',
						'placeholder' => '№ 34-Б 00338',
					),
					array(
						'key'         => 'issuer',
						'label'       => 'Кем выдан',
						'placeholder' => 'Нижне-Волжское управление Ростехнадзора',
					),
					array(
						'key'   => 'issued',
						'type'  => 'date',
						'label' => 'Дата выдачи',
					),
					array(
						'key'   => 'valid_until',
						'type'  => 'date',
						'label' => 'Действует до',
						'help'  => 'Пусто — бессрочный. На следующий день после этой даты документ <strong>сам пропадёт с сайта</strong>, а в админке подсветится красным.',
					),
					array(
						'key'     => 'file',
						'type'    => 'media',
						'label'   => 'PDF для скачивания',
						'library' => 'application/pdf',
					),
					array(
						'key'   => 'scans',
						'type'  => 'gallery',
						'label' => 'Сканы страниц',
						'help'  => 'Картинки для просмотра на сайте. Можно не заполнять, если есть PDF.',
						'wide'  => true,
					),
				),
			),
			array(
				'id'      => 'document-footer',
				'title'   => 'Подвал сайта',
				'context' => 'side',
				'fields'  => array(
					array(
						'key'   => 'badge',
						'type'  => 'checkbox',
						'label' => 'Показывать в подвале',
					),
					array(
						'key'         => 'badge_label',
						'label'       => 'Подпись в подвале',
						'placeholder' => 'Лицензия МЧС России',
						'help'        => 'Короткая подпись над номером. Пусто — название документа.',
					),
				),
			),
		),

		'blik_device'   => array(
			array(
				'id'       => 'device-data',
				'title'    => 'Данные прибора',
				'priority' => 'high',
				'fields'   => array(
					array(
						'key'         => 'purpose',
						'type'        => 'textarea',
						'label'       => 'Назначение',
						'placeholder' => 'Проверка устройств релейной защиты и автоматики',
						'wide'        => true,
					),
					array(
						'key'   => 'verified_until',
						'type'  => 'date',
						'label' => 'Поверка действует до',
						'help'  => 'Когда срок пройдёт, прибор подсветится красным в списке приборов.',
					),
				),
			),
		),
	);

	// Поля страниц с особыми шаблонами — inc/pages.php.
	$boxes = apply_filters( 'blikplus_meta_boxes', $boxes );

	return $boxes;
}
