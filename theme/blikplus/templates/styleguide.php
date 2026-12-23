<?php
/**
 * Витрина компонентов (/styleguide/): вся дизайн-система на одной странице.
 * Данные в примерах — из research/02-fakty-o-kompanii.md (референт-лист, допуски).
 * Маршрут и доступ — inc/styleguide.php.
 */

defined( 'ABSPATH' ) || exit;

$url = static fn( string $path ): string => home_url( $path );

$colors = array(
	array( '--color-night', '#0D100F', 'Графит', 'Фон витрины: первый экран, сцены, проекты, CTA, подвал' ),
	array( '--color-energy', '#7CCB4F', 'Ток', 'Зелёный логотипа: линии, импульсы, ключевое слово на тёмном · 9.6:1 к графиту' ),
	array( '--color-accent', '#37741A', 'Акцент на светлом', 'Тот же зелёный, темнее: текст, цифры, кнопки · 5.7:1 (5.0:1 к «бумаге»)' ),
	array( '--color-accent-hover', '#3F7F22', 'Акцент: наведение', '4.9:1' ),
	array( '--color-accent-tint', '#EDF5E7', 'Подложка уведомлений', 'Фон, не текст' ),
	array( '--color-ink', '#171719', 'Чернила', 'Основной текст на светлом · 15.7:1 к «бумаге»' ),
	array( '--color-graphite', '#47494E', 'Вторичный текст', '9.1:1' ),
	array( '--color-muted', '#676973', 'Подписи, рамки полей', '5.5:1 к белому, 4.8:1 к «бумаге»' ),
	array( '--color-muted-2', '#A4A8AD', 'Текст на графите', '8.0:1 к #0D100F' ),
	array( '--color-surface', '#F1F0EC', '«Бумага»', 'Светлые блоки и тонкие линии · фон, не текст' ),
	array( '--color-danger', '#B3261E', 'Ошибки', '6.4:1' ),
);

$services = array(
	array(
		'title' => 'Подстанции до 220 кВ',
		'url'   => $url( '/services/substations/' ),
		'art'   => 'art-substation',
		'items' => array(
			array( 'title' => 'Строительство «под ключ»', 'url' => $url( '/services/substations/' ) ),
			array( 'title' => 'Реконструкция', 'url' => $url( '/services/substations/' ) ),
			array( 'title' => 'КТП, ЗТП, МТП', 'url' => $url( '/services/substations/' ) ),
		),
	),
	array(
		'title' => 'Воздушные линии 0,4–220 кВ',
		'url'   => $url( '/services/power-lines/' ),
		'art'   => 'art-pylon',
		'items' => array(
			array( 'title' => 'ВЛ 0,4–10 кВ, СИП', 'url' => $url( '/services/power-lines/' ) ),
			array( 'title' => 'ВЛ 35–220 кВ', 'url' => $url( '/services/power-lines/' ) ),
		),
	),
	array(
		'title' => 'Электромонтаж и пусконаладка',
		'url'   => $url( '/services/electrical-installation/' ),
		'art'   => 'art-switchboard',
		'items' => array(
			array( 'title' => 'До 1000 В', 'url' => $url( '/services/electrical-installation/' ) ),
			array( 'title' => 'Выше 1000 В', 'url' => $url( '/services/electrical-installation/' ) ),
		),
	),
	array(
		'title' => 'Проектирование',
		'url'   => $url( '/services/design/' ),
		'art'   => 'art-blueprint',
		'items' => array(
			array( 'title' => 'Технические решения', 'url' => $url( '/services/design/' ) ),
			array( 'title' => 'Рабочая документация', 'url' => $url( '/services/design/' ) ),
			array( 'title' => 'Авторский надзор', 'url' => $url( '/services/design/' ) ),
		),
	),
	array(
		'title' => 'Высоковольтные испытания',
		'url'   => $url( '/services/testing/' ),
		'art'   => 'art-testing',
		'items' => array(
			array( 'title' => 'Электролаборатория', 'url' => $url( '/laboratory/' ) ),
			array( 'title' => 'Испытания до 220 кВ', 'url' => $url( '/services/testing/' ) ),
		),
	),
);

$projects = array(
	array(
		'title' => 'ПС 110/10 кВ «Фунтовская» и ВЛ 110 кВ',
		'tags'  => array( 'СЭС', '110 кВ' ),
		'meta'  => array( '2018', 'Астраханская обл.', 'СЭС 60 МВт' ),
		'art'   => 'art-substation',
	),
	array(
		'title' => 'ПС 220 кВ на территории Трубного завода',
		'tags'  => array( 'Промышленность', '220 кВ' ),
		'meta'  => array( 'г. Волжский' ),
		'art'   => 'art-substation',
	),
	array(
		'title' => 'ПС 35/110 кВ «Берестовская», «Кузьминская», «Труновская»',
		'tags'  => array( 'ВЭС', '110 кВ' ),
		'meta'  => array( 'Ставропольский край', 'АО «Заказчик»' ),
		'art'   => 'art-pylon',
	),
	array(
		'title' => 'Сети аэродрома: СМР, ЭМР и испытания на ИВПП-2',
		'tags'  => array( 'Оборона' ),
		'meta'  => array( 'г. Ахтубинск' ),
		'art'   => 'art-testing',
	),
);

$stats = array(
	array(
		'value' => '2008',
		'label' => 'год основания компании',
	),
	array(
		'value'  => '220',
		'suffix' => 'кВ',
		'label'  => 'класс напряжения подстанций и линий, которые мы строим',
	),
	array(
		'value' => '13',
		'label' => 'подстанций 35–220 кВ в референт-листе 2017–2024 годов',
	),
	array(
		'value' => '20',
		'label' => 'единиц спецтехники в собственном парке',
	),
	array(
		'value' => '2',
		'label' => 'комплекта испытательного оборудования до 220 кВ',
	),
	array(
		'value' => '5',
		'label' => 'регионов юга России',
	),
);

$steps = array(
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
		'text'  => 'Строительно-монтажные работы своими бригадами и техникой.',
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

$spec = array(
	array( 'Объект', 'ПС 110/10 кВ «Фунтовская» и ВЛ 110 кВ' ),
	array( 'Назначение', 'Выдача мощности солнечной электростанции 60 МВт' ),
	array( 'Класс напряжения', '110/10 кВ' ),
	array( 'Регион', 'Астраханская область' ),
	array( 'Сроки', 'Апрель — декабрь 2018' ),
	array( 'Договор с', 'АО «Генподрядчик»' ),
);

$documents = array(
	array(
		'title'       => 'Членство в СРО «Строители Волгоградского региона»',
		'number'      => 'СРО-С-293-13032018',
		'issued'      => '2018-04-26',
		'valid_until' => null,
		'file_url'    => '#docs',
		'file_meta'   => 'PDF',
	),
	array(
		'title'       => 'Лицензия МЧС России',
		'number'      => '№ 34-Б 00338',
		'issued'      => '2019-12-05',
		'valid_until' => null,
	),
	array(
		'title'       => 'Свидетельство о регистрации электролаборатории',
		'number'      => '№ 38/23',
		'issued'      => '2023-08-18',
		'valid_until' => '2026-08-18',
		'issuer'      => 'Нижне-Волжское управление Ростехнадзора',
	),
);

$news = array(
	array(
		'title' => 'Зарегистрирована электролаборатория: свидетельство № 38/23',
		'date'  => '2023-08-18',
	),
	array(
		'title' => 'Строительная лаборатория получила свидетельство ИЛ-РОС-000438',
		'date'  => '2023-02-02',
	),
	array(
		'title' => 'Получена лицензия МЧС России № 34-Б 00338',
		'date'  => '2019-12-05',
	),
);

$toc = array(
	'logo'      => 'Логотип',
	'colors'    => 'Цвета',
	'type'      => 'Типографика',
	'buttons'   => 'Кнопки',
	'tags'      => 'Теги',
	'services'  => 'Виды работ',
	'projects'  => 'Проекты',
	'stats'     => 'Цифры',
	'steps'     => 'Этапы',
	'spec'      => 'Параметры',
	'docs'      => 'Документы',
	'news'      => 'Новости',
	'form'      => 'Форма',
	'page-head' => 'Шапка страницы',
	'cta'       => 'CTA',
);

get_header();
?>

<div class="page-head theme-dark blueprint">
<div class="container">
	<nav class="breadcrumbs" aria-label="Хлебные крошки">
		<ol>
			<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Главная</a></li>
			<li><span aria-current="page">Витрина компонентов</span></li>
		</ol>
	</nav>
	<h1 class="h1 page-head__title">Витрина компонентов</h1>
	<p class="lead page-head__lead">
		Дизайн-система «Блик+» на одной странице: цвета, шрифты, кнопки, карточки, формы.
		Страница служебная: поисковикам закрыта, на боевом сайте её видят только администраторы.
		В примерах — данные из референт-листа и документов компании.
	</p>
	<nav class="sg-toc" aria-label="Разделы витрины">
		<?php foreach ( $toc as $anchor => $label ) : ?>
			<a class="chip" href="#<?php echo esc_attr( $anchor ); ?>"><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>
</div>
</div>

<section class="section section--line" id="logo" aria-labelledby="logo-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'title' => 'Логотип',
				'id'    => 'logo-title',
				'lead'  => 'Знак «Блик+» — две ленты-стрелки, зелёная и серебристая, и надпись. Выводится функцией blikplus_logo() (inc/logo.php). В подвале знак «собирается светом»: по лентам бегут нити тока, вспыхивают искры, проходит блик. В шапке при наведении по лентам пробегает ток и поворачивается плюс. На главной вместо знака сразу идёт живой «Энергетический ландшафт» (assets/landscape/), надпись — под ним. Знак «ПКБ БЛИК+» — та же форма из дорожек платы, для строки «Группа «БЛИК+»» в подвале.',
			)
		);
		?>
		<ul class="sg-logos">
			<li class="sg-logo">
				<div class="sg-logo__stage"><a class="brand" href="#logo"><?php echo blikplus_logo( 'row', array( 'run' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></div>
				<span class="sg-label">row · шапка (run — ток при наведении), подвал — на тёмном</span>
			</li>
			<li class="sg-logo">
				<div class="sg-logo__stage sg-logo__stage--light"><?php echo blikplus_logo( 'row', array( 'class' => 'logo--on-light' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<span class="sg-label">row + .logo--on-light · на светлом</span>
			</li>
			<li class="sg-logo">
				<div class="sg-logo__stage sg-logo__stage--tall"><?php echo blikplus_logo( 'stack' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<span class="sg-label">stack · знак над надписью</span>
			</li>
			<li class="sg-logo">
				<div class="sg-logo__stage sg-logo__stage--tall"><?php echo blikplus_logo( 'sign' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<span class="sg-label">sign · только знак</span>
			</li>
			<li class="sg-logo">
				<div class="sg-logo__stage"><?php echo blikplus_logo( 'word' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<span class="sg-label">word · только надпись (под живым знаком)</span>
			</li>
			<li class="sg-logo">
				<div class="sg-logo__stage sg-logo__stage--tall"><?php echo blikplus_pkb_mark(); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<span class="sg-label">blikplus_pkb_mark() · знак «ПКБ БЛИК+», «Группа «БЛИК+»»</span>
			</li>
		</ul>
	</div>
</section>

<section class="section section--line" id="colors" aria-labelledby="colors-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'title' => 'Цвета',
				'id'    => 'colors-title',
				'lead'  => 'Зелёный — из логотипа «Блик+» вместо красного эталона, нейтральная основа — от эталона. Контраст — к белому фону, если не указано иное.',
			)
		);
		?>
		<ul class="sg-swatches">
			<?php foreach ( $colors as [ $token, $hex, $name, $note ] ) : ?>
				<li class="sg-swatch">
					<div class="sg-swatch__color" style="--swatch: var(<?php echo esc_attr( $token ); ?>)"></div>
					<div class="sg-swatch__body">
						<strong><?php echo esc_html( $name ); ?></strong>
						<span><?php echo esc_html( $hex ); ?> · <?php echo esc_html( $note ); ?></span>
						<code><?php echo esc_html( $token ); ?></code>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<section class="section section--line" id="type" aria-labelledby="type-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'title' => 'Типографика',
				'id'    => 'type-title',
				'lead'  => 'Заголовки — Tektur (переменная ширина и насыщенность), текст — Manrope. Размеры плавно растут от 375 до 1920 px.',
			)
		);
		?>
		<div class="sg-type">
			<div class="sg-type__row">
				<span class="sg-label">.display · Tektur 600, ширина 85 % · 34 → 112 px</span>
				<p class="display">Под ключ до 220 кВ</p>
			</div>
			<div class="sg-type__row">
				<span class="sg-label">.h1 · Tektur 600, ширина 85 % · 30 → 88 px</span>
				<p class="h1">Электроснабжение под ключ</p>
			</div>
			<div class="sg-type__row">
				<span class="sg-label">.h2 · Tektur 500, ширина 90 % · 28 → 56 px</span>
				<p class="h2">Высоковольтные испытания</p>
			</div>
			<div class="sg-type__row">
				<span class="sg-label">.h3 · Tektur 500 · 20 → 32 px</span>
				<p class="h3">Подстанция 110/10 кВ для солнечной электростанции</p>
			</div>
			<div class="sg-type__row">
				<span class="sg-label">.h4 · Manrope 700 · 19 → 22.5 px</span>
				<p class="h4">Собственная электролаборатория и спецтехника</p>
			</div>
			<div class="sg-type__row">
				<span class="sg-label">.eyebrow · Manrope 700, капс</span>
				<p class="eyebrow">Электротехническая компания</p>
			</div>
			<div class="sg-type__row">
				<span class="sg-label">.lead · Manrope 400 · 19 → 22.5 px</span>
				<p class="lead">Полный цикл строительства трансформаторных подстанций и распределительных пунктов до 220 кВ: от предпроектного обследования до комплексных испытаний и ввода объекта в работу.</p>
			</div>
			<div class="sg-type__row">
				<span class="sg-label">body · Manrope 400 · 16 → 18 px · .prose — текст из редактора</span>
				<div class="prose">
					<p>Компания работает с 2008 года. Отдельные бригады по видам работ, собственный проектный отдел и строительная лаборатория позволяют вести объект энергоснабжения целиком, без субподрядчиков на ключевых этапах.</p>
					<ul>
						<li>двадцать единиц спецтехники для стеснённых условий;</li>
						<li>дегазационная установка Globe Core для трансформаторного масла;</li>
						<li>два полных комплекта испытательного оборудования до 220 кВ.</li>
					</ul>
				</div>
			</div>
			<div class="sg-type__row">
				<span class="sg-label">.small · .num</span>
				<p class="small text-muted">Подпись, примечание, дата. <span class="num">01 02 03 04 05</span></p>
			</div>
		</div>
	</div>
</section>

<section class="section section--line" id="buttons" aria-labelledby="buttons-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'title' => 'Кнопки и ссылки',
				'id'    => 'buttons-title',
				'lead'  => 'Прямые углы, текст капсом, стрелка ↗ — переход или действие. Основная кнопка одна на экран.',
			)
		);
		?>
		<div class="sg-block">
			<span class="sg-label">На светлом: .btn--primary · .btn · .btn--sm · disabled · .link-arrow</span>
			<div class="cluster">
				<a class="btn btn--primary" href="#cta" data-modal-open="request">Запросить расчёт <?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<a class="btn" href="#projects">Все проекты <?php echo blikplus_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<a class="btn btn--sm" href="#docs">Реквизиты <?php echo blikplus_icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<button class="btn" type="button" disabled>Недоступно</button>
				<a class="link-arrow" href="#services">Подробнее <?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
		</div>
		<div class="sg-block section--dark sg-dark">
			<span class="sg-label">На тёмном: .btn--light · .btn--ghost-light · .link-arrow</span>
			<div class="cluster">
				<a class="btn btn--light" href="#cta" data-modal-open="request">Запросить расчёт <?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<a class="btn btn--ghost-light" href="#services">Виды работ <?php echo blikplus_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<a class="link-arrow" href="#services">Подробнее <?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
		</div>
	</div>
</section>

<section class="section section--line" id="tags" aria-labelledby="tags-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'title' => 'Теги и чипы',
				'id'    => 'tags-title',
				'lead'  => 'Теги подписывают карточки (отрасль, напряжение). Чипы — фильтры списка проектов: нажатый чип тёмный.',
			)
		);
		?>
		<div class="sg-block">
			<span class="sg-label">.tag · .tag--muted · .tag--outline</span>
			<ul class="tag-list">
				<li class="tag">110&nbsp;<span class="unit">кВ</span></li>
				<li class="tag tag--muted">СЭС</li>
				<li class="tag tag--outline">Действует</li>
			</ul>
		</div>
		<div class="sg-block">
			<span class="sg-label">.chip как фильтр (aria-pressed)</span>
			<div class="tag-list" role="group" aria-label="Фильтр по отрасли">
				<button class="chip" type="button" aria-pressed="true">Все</button>
				<button class="chip" type="button" aria-pressed="false">Солнечная энергетика</button>
				<button class="chip" type="button" aria-pressed="false">Ветроэнергетика</button>
				<button class="chip" type="button" aria-pressed="false">Промышленность</button>
				<button class="chip" type="button" aria-pressed="false">Железная дорога</button>
			</div>
		</div>
	</div>
</section>

<section class="section section--dark" id="services" aria-labelledby="services-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'num'   => '01',
				'title' => 'Виды работ',
				'id'    => 'services-title',
				'lead'  => 'Пять направлений, каждое — отдельная страница. Line-art нарисован для «Блик+», без чужих иллюстраций.',
				'link'  => array(
					'url'   => $url( '/services/' ),
					'label' => 'Все виды работ',
				),
			)
		);
		?>
		<ul class="grid grid--5">
			<?php foreach ( $services as $index => $service ) : ?>
				<li>
					<?php get_template_part( 'template-parts/cards/service', null, $service + array( 'num' => sprintf( '%02d', $index + 1 ) ) ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<section class="section" id="projects" aria-labelledby="projects-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'num'   => '02',
				'title' => 'Проекты',
				'id'    => 'projects-title',
				'lead'  => 'Объекты из референт-листа. Пока нет фотографий — вместо них заглушка с line-art.',
				'link'  => array(
					'url'   => $url( '/projects/' ),
					'label' => 'Все проекты',
				),
			)
		);
		?>
		<ul class="grid grid--4">
			<?php foreach ( $projects as $project ) : ?>
				<li>
					<?php get_template_part( 'template-parts/cards/project', null, $project + array( 'url' => $url( '/projects/' ) ) ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<section class="section section--line" id="stats" aria-labelledby="stats-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'num'   => '03',
				'title' => 'Компания в цифрах',
				'id'    => 'stats-title',
				'lead'  => 'Цифры из референт-листа и документов компании. Перед запуском их подтвердит руководство.',
			)
		);
		get_template_part( 'template-parts/components/stats', null, array( 'items' => $stats ) );
		?>
	</div>
</section>

<section class="section section--surface" id="steps" aria-labelledby="steps-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'num'   => '04',
				'title' => 'Как мы работаем',
				'id'    => 'steps-title',
				'lead'  => 'Нумерованные этапы вместо сплошного текста — приём эталона.',
			)
		);
		get_template_part( 'template-parts/components/steps', null, array( 'items' => $steps ) );
		?>
	</div>
</section>

<section class="section" id="spec" aria-labelledby="spec-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'num'   => '05',
				'title' => 'Параметры объекта',
				'id'    => 'spec-title',
				'lead'  => 'Таблица из двух колонок с тонкими разделителями. На телефоне название встаёт над значением.',
			)
		);
		?>
		<div class="grid grid--2">
			<?php get_template_part( 'template-parts/components/spec-table', null, array( 'rows' => $spec ) ); ?>
			<div class="card-project__media"><div class="placeholder"><?php echo blikplus_icon( 'art-substation' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div></div>
		</div>
	</div>
</section>

<section class="section section--line" id="docs" aria-labelledby="docs-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'title' => 'Документы и допуски',
				'id'    => 'docs-title',
				'lead'  => 'Статус считается по дате автоматически. Свидетельство ЭТЛ № 38/23 истекло 18.08.2026 — нужно новое.',
			)
		);
		?>
		<ul class="grid">
			<?php foreach ( $documents as $document ) : ?>
				<li><?php get_template_part( 'template-parts/cards/document', null, $document ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<section class="section section--line" id="news" aria-labelledby="news-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'title' => 'Новости',
				'id'    => 'news-title',
				'link'  => array(
					'url'   => $url( '/news/' ),
					'label' => 'Все новости',
				),
			)
		);
		?>
		<ul class="grid">
			<?php foreach ( $news as $item ) : ?>
				<li><?php get_template_part( 'template-parts/cards/news', null, $item + array( 'url' => $url( '/news/' ) ) ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<section class="section section--surface" id="form" aria-labelledby="form-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'title' => 'Форма заявки',
				'id'    => 'form-title',
				'lead'  => 'Ошибки появляются, когда поле покинули. Отправка, защита от спама и письмо на почту — этап 6.',
			)
		);
		?>
		<div class="grid grid--2">
			<div class="sg-panel">
				<?php get_template_part( 'template-parts/forms/request', null, array( 'id' => 'sg-request' ) ); ?>
			</div>
			<div class="stack">
				<p class="h4">Та же форма в модальном окне</p>
				<p class="text-muted">Её открывают «Запросить расчёт» в шапке, CTA внизу страницы и любые кнопки с атрибутом <code>data-modal-open="request"</code>. Без JavaScript ссылка ведёт на форму на странице контактов.</p>
				<p><button class="btn btn--primary" type="button" data-modal-open="request">Открыть окно <?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button></p>
			</div>
		</div>
	</div>
</section>

<section id="page-head" class="section--line" aria-label="Шапка внутренней страницы">
	<div class="container">
		<span class="sg-label" style="padding-top: var(--space-l)">Шапка внутренней страницы: крошки, H1, лид, line-art</span>
	</div>
	<?php
	get_template_part(
		'template-parts/components/page-head',
		null,
		array(
			'crumbs' => array(
				array(
					'title' => 'Главная',
					'url'   => home_url( '/' ),
				),
				array(
					'title' => 'Виды работ',
					'url'   => $url( '/services/' ),
				),
				array( 'title' => 'Подстанции до 220 кВ' ),
			),
			'title'  => 'Подстанции до 220 кВ',
			'lead'   => 'Строительство и реконструкция трансформаторных подстанций и распределительных пунктов: проект, монтаж, наладка, испытания и ввод в работу.',
			'art'    => 'art-substation',
			'tag'    => 'p',
		)
	);
	?>
</section>

<div id="cta">
	<?php get_template_part( 'template-parts/sections/cta' ); ?>
</div>

<?php
get_footer();
