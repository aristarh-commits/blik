<?php
/**
 * Логотип «БЛИК+»: знак из двух лент-стрелок (зелёная и тёмная) и надпись.
 *
 * Контуры — из вектора, по которому собран логотип на сайте «ПКБ БЛИК+»
 * (aristarh-commits/Blikplus, site/index.html), упрощены до ~1 КБ без видимой
 * разницы. Надпись — те же буквы «БЛИК+», что у дочерней компании.
 *
 * Формы лежат один раз на странице — в скрытом SVG сразу после <body>
 * (blikplus_logo_sprite). Каждый логотип ссылается на них через <use>, поэтому
 * в шапке, на первом экране и в подвале разметка короткая.
 *
 * Варианты: row — знак и надпись в строку (шапка, подвал), stack — знак над
 * надписью, sign — только знак, word — только надпись.
 * На первом экране вместо знака сразу идёт живой «Энергетический ландшафт»,
 * под ним — надпись (word), см. template-parts/home/hero.php.
 * «Ток по лентам» при наведении (logo--run, шапка) — только CSS, см. main.css,
 * раздел «Логотип». В подвале — большой бледный логотип, по которому один раз
 * проходит блик (blikplus_footer_word), как на сайте «ПКБ БЛИК+».
 * Без анимации и при «уменьшить движение» логотип просто стоит.
 */

defined( 'ABSPATH' ) || exit;

/** Ленты знака в собственных координатах (162–478 × 92–544). */
const BLIKPLUS_LOGO_GREEN = 'M297.6 415.8L295.1 412.8 297.4 394.6 295.5 392.1 242.8 388.9 211.2 383.8 193.2 377.4 181.7 370.8 174.3 363.7 167.4 353.5 164.2 344.9 162.1 333 162.1 303.3 163.1 292.6 168.2 277 187.1 243.2 206.8 214.3 227.5 186.3 278.1 122.6 291.3 107.3 301.5 99.4 312.2 94.7 322.7 92.2 434.5 92.1 436.8 95 434.6 97.8 320.1 180.6 282.2 209.6 248.9 236.9 218.8 263.8 203.5 279.2 190.4 294.4 180.1 311 181.3 314.3 185 318.3 201.1 326.8 223 332.8 243.1 335.9 293.5 338.9 295.9 336.5 294.9 326.3 297.4 322.2 301 321.2 353 349.1 378.4 363.9 380.3 369.7 373.6 375 302.8 415.5Z';
const BLIKPLUS_LOGO_DARK  = 'M223.8 543.8L221.6 541.5 224.4 538.2 296 482.3 335 450.3 403.6 389.6 439 353.3 451.8 337.3 460.8 323 459.1 319.7 447.5 311.3 428.6 305.1 412.8 303.1 344.1 302 340.9 303.7 339.3 306.5 340.8 320.3 336.1 323.9 260.3 280.5 254.3 275.4 255.1 272.6 259.1 269.1 335.8 225.1 338.7 225.4 340.9 228.4 338.1 241.5 338.3 245.5 339.9 248.2 345.1 251 405.9 254.1 435.5 257.1 452.5 261.4 459.1 264.1 466.8 269.4 474.3 279 476.7 286.8 477.9 297.2 478 318.3 476.9 333.4 474.8 345.1 466.5 369.7 457 388.5 433.2 424 399.2 469.1 354.3 523.9 339.7 537.6 330.8 541.8 323.5 543.7Z';

/** Средние линии лент: по ним «бежит свет» в анимации. */
const BLIKPLUS_LOGO_GREEN_LINE = 'M398 97C330 148 248 210 205 258C170 298 172 334 222 339L300 346L384 362';
const BLIKPLUS_LOGO_DARK_LINE  = 'M283 537C352 470 425 402 452 335C470 290 448 266 405 268L340 269L256 273';

/** Буквы надписи: высота 60, ширина до 49. */
const BLIKPLUS_LOGO_LETTERS = array(
	'b'    => 'M1 0H43L40 10H12V21H25C38 21 46 28 46 40.5S38 60 25 60H1ZM12 31V50H24C31 50 35 47 35 40.5S31 31 24 31Z',
	'l'    => 'M0 60 21 0H33L54 60H42L27 15 12 60Z',
	'i'    => 'M1 0H12V41L37 0H48V60H37V19L12 60H1Z',
	'k'    => 'M1 0H12V25H17L35 0H48L26 29 49 60H35L17 35H12V60H1Z',
	'plus' => 'M13 11H22V24H35V33H22V46H13V33H0V24H13Z',
);

/** Положение букв по горизонтали (в единицах букв, масштаб 0,79 уже учтён). */
const BLIKPLUS_LOGO_ADVANCE = array(
	'b'    => 0,
	'l'    => 41.08,
	'i'    => 88.48,
	'k'    => 131.93,
	'plus' => 175.38,
);

/**
 * Скрытый SVG с формами и заливками логотипа — один раз на странице.
 * Не display:none: иначе браузеры не находят в нём градиенты.
 */
function blikplus_logo_sprite(): void {
	$letters = '';
	foreach ( BLIKPLUS_LOGO_LETTERS as $key => $d ) {
		$letters .= '<path id="blik-' . $key . '" transform="scale(.79)" d="' . $d . '"/>';
	}
	?>
<svg class="logo-sprite" width="0" height="0" aria-hidden="true" focusable="false">
	<defs>
		<path id="blik-g" d="<?php echo esc_attr( BLIKPLUS_LOGO_GREEN ); ?>"/>
		<path id="blik-d" d="<?php echo esc_attr( BLIKPLUS_LOGO_DARK ); ?>"/>
		<path id="blik-gl" pathLength="1" d="<?php echo esc_attr( BLIKPLUS_LOGO_GREEN_LINE ); ?>"/>
		<path id="blik-dl" pathLength="1" d="<?php echo esc_attr( BLIKPLUS_LOGO_DARK_LINE ); ?>"/>
		<?php echo $letters; // phpcs:ignore WordPress.Security.EscapeOutput -- контуры из констант темы. ?>
		<linearGradient id="blik-grad-g" x1="430" y1="95" x2="200" y2="400" gradientUnits="userSpaceOnUse">
			<stop offset="0" stop-color="#5fb23a"/><stop offset=".35" stop-color="#78c24c"/><stop offset=".62" stop-color="#4f9c2b"/><stop offset=".78" stop-color="#7cc84d"/><stop offset="1" stop-color="#5aa934"/>
		</linearGradient>
		<linearGradient id="blik-grad-d" x1="470" y1="270" x2="230" y2="540" gradientUnits="userSpaceOnUse">
			<stop offset="0" stop-color="#f6f8f3"/><stop offset=".45" stop-color="#d3d7d2"/><stop offset="1" stop-color="#9ea39f"/>
		</linearGradient>
		<linearGradient id="blik-grad-d-light" x1="470" y1="270" x2="230" y2="540" gradientUnits="userSpaceOnUse">
			<stop offset="0" stop-color="#5a5d5b"/><stop offset=".4" stop-color="#434644"/><stop offset="1" stop-color="#303331"/>
		</linearGradient>
		<linearGradient id="blik-grad-word" x1="0" y1="0" x2="0" y2="1">
			<stop offset="0" stop-color="#f6f8f3"/><stop offset="1" stop-color="#b4b9b5"/>
		</linearGradient>
		<linearGradient id="blik-grad-plus" x1="0" y1="0" x2="0" y2="1">
			<stop offset="0" stop-color="#9ee06a"/><stop offset="1" stop-color="#4f9c2b"/>
		</linearGradient>
		<linearGradient id="blik-glint" x1="0" x2="1">
			<stop offset=".42" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".6"/><stop offset=".58" stop-color="#fff" stop-opacity="0"/>
		</linearGradient>
		<radialGradient id="blik-spec">
			<stop offset="0" stop-color="#fff" stop-opacity=".4"/><stop offset=".5" stop-color="#e2ffc9" stop-opacity=".1"/><stop offset="1" stop-color="#fff" stop-opacity="0"/>
		</radialGradient>
	</defs>
</svg>
	<?php
}
add_action( 'wp_body_open', 'blikplus_logo_sprite', 1 );

/**
 * Логотип для вывода в шаблоне.
 *
 * @param string $variant row | stack | sign | word (только надпись).
 * @param array  $args {
 *     @type string $class Дополнительные классы <svg>.
 *     @type string $label Подпись для экранного диктора; пусто — логотип декоративный.
 *     @type bool   $run   Ток пробегает по лентам при наведении на ссылку с логотипом (шапка).
 * }
 */
function blikplus_logo( string $variant = 'row', array $args = array() ): string {
	static $count = 0;
	++$count;

	$args = wp_parse_args(
		$args,
		array(
			'class' => '',
			'label' => '',
			'run'   => false,
		)
	);
	$run  = (bool) $args['run'];
	$id   = 'blik-logo-' . $count;

	// viewBox, положение знака (null — без знака), положение надписи (пусто — без надписи).
	$layouts = array(
		'row'   => array( '0 0 272 76', 'translate(-27.24 -15.47) scale(.16814)', 'translate(69 14.3)' ),
		'stack' => array( '0 0 316 576', 'translate(-162 -92)', 'translate(5.75 504) scale(1.5)' ),
		'sign'  => array( '162 92 316 452', '', '' ),
		'word'  => array( '0 0 203.1 47.4', null, 'translate(0 0)' ),
	);
	list( $view_box, $sign_transform, $word_transform ) = $layouts[ $variant ] ?? $layouts['row'];
	$has_sign = null !== $sign_transform;

	$classes = trim( 'logo logo--' . $variant . ( $run ? ' logo--run' : '' ) . ' ' . $args['class'] );
	$a11y    = $args['label']
		? 'role="img" aria-label="' . esc_attr( $args['label'] ) . '"'
		: 'aria-hidden="true"';

	$svg = '<svg class="' . esc_attr( $classes ) . '" viewBox="' . $view_box . '" ' . $a11y . ' focusable="false">';

	if ( $has_sign ) {
		$svg .= '<defs><clipPath id="' . $id . '-c"><use href="#blik-g"/><use href="#blik-d"/></clipPath></defs>';

		// Знак: тёмная лента под зелёной, как в оригинале.
		$svg .= '<g class="logo__sign"' . ( $sign_transform ? ' transform="' . $sign_transform . '"' : '' ) . '>';
		$svg .= '<use class="logo__d" href="#blik-d"/><use class="logo__g" href="#blik-g"/>';
		$svg .= '<g clip-path="url(#' . $id . '-c)"><rect class="logo__glint" x="-200" y="80" width="420" height="480" fill="url(#blik-glint)"/><circle class="logo__spec" r="170" fill="url(#blik-spec)"/></g>';
		if ( $run ) {
			$svg .= '<use class="logo__run" href="#blik-gl"/><use class="logo__run logo__run--d" href="#blik-dl"/>';
		}
		$svg .= '</g>';
	}

	if ( $word_transform ) {
		$svg .= '<g class="logo__word" transform="' . $word_transform . '">';
		foreach ( BLIKPLUS_LOGO_ADVANCE as $key => $x ) {
			$class = 'plus' === $key ? 'logo__letter logo__plus' : 'logo__letter';
			// Сдвиг — на обёртке, а не атрибутом x у <use>: иначе Firefox крутит
			// и масштабирует букву (transform-box: fill-box) не вокруг её центра.
			$svg .= '<g transform="translate(' . $x . ' 0)"><use class="' . $class . '" href="#blik-' . $key . '"/></g>';
		}
		$svg .= '</g>';
	}

	return $svg . '</svg>';
}

/**
 * Логотип для подвала: знак и «БЛИК+» — окно, под которым один раз проходит полоса
 * света, как в подвале blik-pkb.ru. Цвета и движение — в main.css, раздел «Подвал».
 *
 * Окно — маска-картинка на обычном блоке, а не <mask> в SVG страницы: тогда полосу
 * двигает видеокарта отдельным слоем, и логотип не перерисовывается в каждом кадре.
 * Без JS и анимации виден просто бледный логотип.
 */
function blikplus_footer_word(): string {
	$letters = '';
	foreach ( BLIKPLUS_LOGO_ADVANCE as $key => $x ) {
		$letters .= '<path transform="translate(' . $x . ' 0) scale(.79)" d="' . BLIKPLUS_LOGO_LETTERS[ $key ] . '"/>';
	}

	// Знак и надпись стоят как в blikplus_logo( 'row' ). Тон у них один, поэтому
	// вокруг зелёной ленты оставлен зазор: иначе ленты слились бы в пятно.
	// Градиент f растворяет логотип книзу.
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 272 76" preserveAspectRatio="none">'
		. '<linearGradient id="f" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="0" y2="76"><stop offset=".36"/><stop offset=".98" stop-opacity="0"/></linearGradient>'
		. '<mask id="m" maskUnits="userSpaceOnUse" x="0" y="0" width="272" height="76"><g fill="#fff">'
		. '<g transform="translate(-27.24 -15.47) scale(.16814)"><path d="' . BLIKPLUS_LOGO_DARK . '"/>'
		. '<path d="' . BLIKPLUS_LOGO_GREEN . '" stroke="#000" stroke-width="16" paint-order="stroke"/></g>'
		. '<g transform="translate(69 14.3)">' . $letters . '</g></g></mask>'
		. '<rect width="272" height="76" fill="url(#f)" mask="url(#m)"/></svg>';

	$uri = 'data:image/svg+xml,' . strtr(
		$svg,
		array(
			'"' => "'",
			'%' => '%25',
			'#' => '%23',
			'<' => '%3C',
			'>' => '%3E',
		)
	);

	return '<div class="footer-word" style="' . esc_attr( '--footer-logo: url("' . $uri . '")' ) . '" aria-hidden="true"><span class="footer-word__light"></span></div>';
}

/**
 * Знак «ПКБ БЛИК+»: тот же знак из двух стрелок, собранный из дорожек платы
 * (контуры — с blik-pkb.ru). Для строки «Группа «БЛИК+»» в подвале: один знак —
 * разные компании, как сервисы одной семьи.
 *
 * @param string $class Дополнительные классы <svg>.
 */
function blikplus_pkb_mark( string $class = '' ): string {
	$arrow = '<path d="M15.9 46.357V35.516L35.516 15.9H63.7V10.8L79.8 19 63.7 27.2V22.1H38.084L22.1 38.084V46.357A5.75 5.75 0 1 1 15.9 46.357ZM16.35 51.2a2.65 2.65 0 1 0 5.3 0a2.65 2.65 0 1 0-5.3 0Z"/>'
		. '<path d="M27.6 58.414V40.362L40.362 27.6H55.5L51.1 32H42.185L32 42.185V58.414A5.45 5.45 0 1 1 27.6 58.414ZM27.15 63.4a2.65 2.65 0 1 0 5.3 0a2.65 2.65 0 1 0-5.3 0Z"/>';

	return '<svg class="' . esc_attr( trim( 'pkb-mark ' . $class ) ) . '" viewBox="10.25 7.8 73.5 78.4" fill-rule="evenodd" aria-hidden="true" focusable="false">'
		. '<g fill="#83c85d">' . $arrow . '</g>'
		. '<g fill="#f3f6ee" transform="rotate(180 50 50)">' . $arrow . '</g>'
		. '<path fill="#f3f6ee" d="M47.05 38.7H52.95V47.05H61.3V52.95H52.95V61.3H47.05V52.95H38.7V47.05H47.05Z"/>'
		. '</svg>';
}
