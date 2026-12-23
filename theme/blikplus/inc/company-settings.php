<?php
/**
 * Страница «Компания → Данные компании» в админке: телефоны, почта, адреса,
 * реквизиты, «Карта партнёра», цифры и история. Всё хранится в одной
 * настройке blikplus_company; шаблоны читают её через blikplus_company().
 * Форма и сохранение — inc/options-pages.php.
 */

defined( 'ABSPATH' ) || exit;

const BLIKPLUS_COMPANY_OPTION = 'blikplus_company';

/**
 * Поля страницы по блокам.
 *
 * @return array<int, array{title: string, intro?: string, fields: array}>
 */
function blikplus_company_sections(): array {
	return array(
		array(
			'title'  => 'Название',
			'fields' => array(
				array(
					'key'   => 'brand',
					'label' => 'Короткое название',
					'help'  => 'Для заголовков и текста: «Блик+».',
				),
				array(
					'key'   => 'legal_name',
					'label' => 'Сокращённое юридическое',
					'help'  => 'В подвале рядом с ИНН.',
				),
				array(
					'key'   => 'full_name',
					'label' => 'Полное юридическое',
					'wide'  => true,
				),
				array(
					'key'   => 'tagline',
					'label' => 'Слоган',
					'help'  => 'Главный заголовок на главной странице. Слово, выделенное звёздочками (*до 220 кВ*), будет зелёным; без звёздочек зелёным станет класс напряжения в конце.',
					'wide'  => true,
				),
				array(
					'key'   => 'founded',
					'type'  => 'number',
					'label' => 'Год основания',
					'min'   => 1990,
					'max'   => 2100,
				),
			),
		),
		array(
			'title'  => 'Контакты',
			'fields' => array(
				array(
					'key'       => 'phones',
					'type'      => 'rows',
					'label'     => 'Телефоны',
					'help'      => 'Первый номер — основной: он в шапке сайта. Номер пишите как на визитке, ссылка для звонка соберётся сама.',
					'add_label' => 'Добавить телефон',
					'columns'   => array(
						array(
							'key'         => 'label',
							'label'       => 'Подпись',
							'placeholder' => 'Городской',
							'width'       => '30%',
						),
						array(
							'key'         => 'display',
							'label'       => 'Номер',
							'placeholder' => '+7 (8442) 60-01-76',
						),
					),
				),
				array(
					'key'   => 'email',
					'type'  => 'email',
					'label' => 'Почта для связи',
				),
				array(
					'key'   => 'office_address',
					'type'  => 'textarea',
					'label' => 'Адрес офиса',
					'help'  => 'Показывается в подвале и на странице «Контакты».',
				),
				array(
					'key'   => 'legal_address',
					'type'  => 'textarea',
					'label' => 'Юридический адрес',
				),
			),
		),
		array(
			'title'  => 'Реквизиты',
			'fields' => array(
				array(
					'key'   => 'inn',
					'label' => 'ИНН',
				),
				array(
					'key'   => 'kpp',
					'label' => 'КПП',
				),
				array(
					'key'   => 'ogrn',
					'label' => 'ОГРН',
				),
				array(
					'key'   => 'sro',
					'label' => 'Номер в реестре СРО',
				),
				array(
					'key'     => 'partner_card',
					'type'    => 'media',
					'label'   => 'Карта партнёра (PDF)',
					'library' => 'application/pdf',
					'help'    => 'Файл с реквизитами для кнопки «Скачать карту партнёра».',
					'wide'    => true,
				),
			),
		),
		array(
			'title'  => 'Компания в цифрах',
			'intro'  => 'Крупные цифры на главной и на странице «О компании». Лучше всего смотрятся 4 или 6 цифр.',
			'fields' => array(
				array(
					'key'       => 'stats',
					'type'      => 'rows',
					'label'     => 'Цифры',
					'add_label' => 'Добавить цифру',
					'columns'   => array(
						array(
							'key'         => 'prefix',
							'label'       => 'Перед числом',
							'placeholder' => 'более',
							'width'       => '12%',
						),
						array(
							'key'         => 'value',
							'label'       => 'Число',
							'placeholder' => '20',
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
							'placeholder' => 'единиц спецтехники в собственном парке',
						),
					),
				),
			),
		),
		array(
			'title'  => 'История',
			'intro'  => 'Таймлайн на странице «О компании». Порядок строк — как на сайте, меняется перетаскиванием.',
			'fields' => array(
				array(
					'key'       => 'history',
					'type'      => 'rows',
					'label'     => 'События',
					'add_label' => 'Добавить событие',
					'columns'   => array(
						array(
							'key'         => 'year',
							'label'       => 'Год',
							'placeholder' => '2018',
							'width'       => '10%',
						),
						array(
							'key'         => 'title',
							'label'       => 'Событие',
							'placeholder' => 'Вступили в СРО',
							'width'       => '30%',
						),
						array(
							'key'         => 'text',
							'type'        => 'textarea',
							'label'       => 'Подробнее',
							'placeholder' => 'Ассоциация «Строители Волгоградского региона»',
						),
					),
				),
			),
		),
	);
}

/**
 * Все поля страницы: ключ → поле.
 *
 * @return array<string, array>
 */
function blikplus_company_fields(): array {
	return blikplus_options_fields( blikplus_company_sections() );
}

/**
 * Номер «как на визитке» → ссылка tel:. 8 в начале российского номера → +7.
 */
function blikplus_phone_to_tel( string $display ): string {
	$digits = preg_replace( '/\D+/', '', $display );
	if ( 11 === strlen( $digits ) && '8' === $digits[0] ) {
		$digits = '7' . substr( $digits, 1 );
	}
	return $digits ? '+' . $digits : '';
}

/**
 * Сохранённые настройки в формате blikplus_company(), или пустой массив,
 * если страницу ещё ни разу не сохраняли.
 */
function blikplus_company_saved(): array {
	$saved = blikplus_options_saved( BLIKPLUS_COMPANY_OPTION, blikplus_company_sections() );
	if ( ! $saved ) {
		return array();
	}

	if ( isset( $saved['phones'] ) ) {
		$saved['phones'] = array_values(
			array_filter(
				array_map(
					static fn( array $row ): array => array(
						'label'   => (string) ( $row['label'] ?? '' ),
						'display' => (string) ( $row['display'] ?? '' ),
						'tel'     => blikplus_phone_to_tel( (string) ( $row['display'] ?? '' ) ),
					),
					(array) $saved['phones']
				),
				static fn( array $phone ): bool => '' !== $phone['tel']
			)
		);
	}
	if ( isset( $saved['founded'] ) ) {
		$saved['founded'] = (int) $saved['founded'];
	}

	return $saved;
}

add_filter(
	'blikplus_options_pages',
	static function ( array $pages ): array {
		$pages[] = array(
			'option'        => BLIKPLUS_COMPANY_OPTION,
			'slug'          => 'blikplus-company',
			'page_title'    => 'Данные компании',
			'menu_title'    => 'Компания',
			'submenu_title' => 'Данные компании',
			'icon'          => 'dashicons-building',
			'position'      => 21,
			'lead'          => 'Эти данные сайт показывает в шапке, подвале, на страницах «Контакты» и «О компании». Поменяйте здесь — поменяется везде.',
			'sections'      => blikplus_company_sections(),
			'defaults'      => blikplus_company_defaults(),
			'form_values'   => static function (): array {
				$values = blikplus_company();
				// В форме у телефона два поля: подпись и номер. Ссылку tel: сайт собирает сам.
				$values['phones'] = array_map(
					static fn( array $phone ): array => array(
						'label'   => $phone['label'] ?? '',
						'display' => $phone['display'] ?? '',
					),
					(array) ( $values['phones'] ?? array() )
				);
				return $values;
			},
		);
		return $pages;
	}
);
