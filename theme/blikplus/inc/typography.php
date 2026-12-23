<?php
/**
 * Типографика: где строку можно перенести, а где нельзя.
 *
 * Правила для всего сайта:
 * — слово в заголовке не рвётся никогда: ни посередине, ни по дефису. Если оно шире
 *   колонки, уменьшается кегль всего заголовка (blikplus_fit(), раздел 4 в main.css);
 * — предлог, союз и число не остаются в конце строки, тире не встаёт в её начало;
 * — диапазоны («35–220 кВ»), телефоны и номера документов («СРО-С-293…») не делятся.
 */

defined( 'ABSPATH' ) || exit;

const BLIKPLUS_NBSP = "\u{00A0}"; // неразрывный пробел
const BLIKPLUS_WJ   = "\u{2060}"; // «соединитель слов»: невидимый запрет переноса
const BLIKPLUS_SOFT = "\u{E000}"; // наша метка: пара держится вместе, пока помещается в колонку

/**
 * Применяет правило только к тексту: теги и их атрибуты (адреса, классы) не трогает.
 *
 * @param string   $html Текст или HTML.
 * @param callable $rule Правило для куска текста.
 */
function blikplus_text_nodes( string $html, callable $rule ): string {
	if ( ! str_contains( $html, '<' ) ) {
		return (string) $rule( $html );
	}
	$parts = preg_split( '/(<script\b.*?<\/script>|<style\b.*?<\/style>|<[^>]+>)/su', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) {
		return $html;
	}
	foreach ( $parts as $index => $part ) {
		if ( 0 === $index % 2 && '' !== $part ) {
			$parts[ $index ] = $rule( $part );
		}
	}
	return implode( '', $parts );
}

/**
 * Неразрывные пробелы: «110 кВ», «2008 года», «№ 5», «ИНН 34…»; предлог или союз
 * держится за следующее слово, тире — за предыдущее. Работает для заголовков,
 * текстов, лидов, подписей к фото и надписей темы.
 *
 * @param mixed $text Текст или HTML.
 * @return mixed
 */
function blikplus_nbsp( $text ) {
	if ( ! is_string( $text ) || ! str_contains( $text, ' ' ) ) {
		return $text; // Фильтры иногда отдают не строку — не трогаем.
	}
	return blikplus_text_nodes(
		$text,
		static function ( string $part ): string {
			$rules = array(
				'/(?<=\d) (?=(?:кВА|кВт|кВ|МВт|МВА|МВ|В|А|Гц)(?![\p{L}\d]))/u',
				'/(?<=\d) (?=\p{Ll}{1,10}(?!\p{L}))/u',
				'/(?<=№|ИНН|КПП|ОГРН|ГОСТ) (?=[\d№])/u',
				'/(?<=№) /u',
				'/(?<=\+7) (?=\()|(?<=\d\)) (?=\d)/u',
				'/(?<![\p{L}\d-])(?<!\d\x{00A0})(а|в|во|и|к|ко|о|об|обо|с|со|у|из|от|до|по|за|на|не|ни|но|да|или|для|под|над|при|без) /iu',
				'/ (?=[—–] )/u',
			);
			$with = array( BLIKPLUS_NBSP, BLIKPLUS_NBSP, BLIKPLUS_NBSP, BLIKPLUS_NBSP, BLIKPLUS_NBSP, '$1' . BLIKPLUS_NBSP, BLIKPLUS_NBSP );
			return (string) ( preg_replace( $rules, $with, $part ) ?? $part );
		}
	);
}

/**
 * Склеивает то, что не делится по дефису и тире: диапазоны и телефоны («35–220»,
 * «60-01-76»), номера и марки («СРО-С-293-13032018», «MRP-200»), «р-н». В заголовках —
 * любые слова через дефис («Александрово-Гайской»).
 *
 * @param mixed $text    Текст или HTML.
 * @param bool  $heading Заголовок: склеивать и обычные слова.
 * @return mixed
 */
function blikplus_glue( $text, bool $heading = false ) {
	if ( ! is_string( $text ) || ! preg_match( '/[-–]/u', $text ) ) {
		return $text;
	}
	return blikplus_text_nodes(
		$text,
		static function ( string $part ) use ( $heading ): string {
			$part = (string) preg_replace_callback(
				'/[\p{L}\d]+(?:-[\p{L}\d]+)+/u',
				static function ( array $found ) use ( $heading ): string {
					$code = $heading || preg_match( '/\d|(?:^|-)(?:\p{Lu}+|\p{L})(?:-|$)/u', $found[0] );
					return $code && mb_strlen( $found[0] ) <= 26 ? str_replace( '-', '-' . BLIKPLUS_WJ, $found[0] ) : $found[0];
				},
				$part
			);
			return (string) preg_replace( '/(?<=\d)–(?=\d)|(?<=»)-(?=\p{L})/u', '$0' . BLIKPLUS_WJ, $part );
		}
	);
}

/**
 * Текст страницы: оба правила сразу. Для фильтров the_content, выдержек и подписей.
 *
 * @param mixed $text Текст или HTML.
 * @return mixed
 */
function blikplus_typo( $text ) {
	return blikplus_glue( blikplus_nbsp( $text ) );
}

/**
 * Обычный текст в шаблоне: типографика и экранирование. Возвращает безопасный HTML.
 *
 * @param mixed $text Текст (не HTML).
 */
function blikplus_text( $text ): string {
	return esc_html( (string) blikplus_typo( (string) $text ) );
}

// В названиях — только неразрывные пробелы: они попадают и в <title>, и в списки админки.
add_filter( 'the_title', 'blikplus_nbsp', 20 );
foreach ( array( 'the_content', 'get_the_excerpt', 'wp_get_attachment_caption' ) as $blikplus_filter ) {
	add_filter( $blikplus_filter, 'blikplus_typo', 20 );
}
unset( $blikplus_filter );

/**
 * Заголовки внутри текста страницы (их пишут в редакторе) — по правилам заголовков:
 * слова целые, кегль подогнан под самое длинное.
 */
add_filter(
	'the_content',
	static function ( $html ) {
		if ( ! is_string( $html ) || ! str_contains( $html, '<h' ) ) {
			return $html;
		}
		return (string) preg_replace_callback(
			'/<h([2-6])((?:\s[^>]*)?)>(.*?)<\/h\1>/su',
			static function ( array $found ): string {
				$text  = html_entity_decode( wp_strip_all_tags( $found[3] ), ENT_QUOTES, 'UTF-8' );
				$style = str_contains( $found[2], 'style=' ) ? '' : blikplus_fit( $text );
				return sprintf( '<h%1$s%2$s%3$s>%4$s</h%1$s>', $found[1], $found[2], $style, blikplus_glue( $found[3], true ) );
			},
			$html
		) ?: $html;
	},
	21
);

// Надписи самой темы («Обсудим ваш объект», тексты форм и плашек) — по тем же правилам.
add_filter(
	'gettext_blikplus',
	static fn( $text ) => is_admin() ? $text : blikplus_nbsp( $text )
);

/**
 * Ширина строки в условных буквах: широкие «Щ», «Ю», «Ж» считаются за полторы,
 * знаки препинания — за половину. По ней подбирается кегль заголовка.
 */
function blikplus_text_width( string $text ): float {
	$text  = mb_strtoupper( str_replace( BLIKPLUS_WJ, '', $text ) );
	$width = 0.0;
	foreach ( mb_str_split( $text ) as $letter ) {
		if ( str_contains( 'ЩШЮЖMW', $letter ) ) {
			$width += 1.46;
		} elseif ( str_contains( 'ЫФ', $letter ) ) {
			$width += 1.36;
		} elseif ( 'М' === $letter ) {
			$width += 1.13;
		} elseif ( str_contains( '.,:;!()1-–«»' . BLIKPLUS_NBSP, $letter ) ) {
			$width += 0.75;
		} else {
			$width += 1;
		}
	}
	return $width;
}

/**
 * Заголовок: слова целые, короткие слова не висят в конце строк. Неразрывная пара не
 * шире самого длинного слова: иначе ради предлога уменьшался бы весь кегль. Пара шире
 * («для Красноармейской») помечается BLIKPLUS_SOFT — см. blikplus_soft().
 * Возвращает текст с метками, не HTML.
 */
function blikplus_heading_text( string $text ): string {
	$text  = (string) blikplus_glue( blikplus_nbsp( $text ), true );
	$words = preg_split( '/[ ' . BLIKPLUS_NBSP . ']+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
	$limit = max( 15.0, ...array_map( 'blikplus_text_width', $words ? $words : array( '' ) ) );

	$lines = array();
	foreach ( explode( ' ', $text ) as $chunk ) {
		$parts = array();
		$line  = '';
		foreach ( explode( BLIKPLUS_NBSP, $chunk ) as $word ) {
			$pair = '' === $line ? $word : $line . BLIKPLUS_NBSP . $word;
			// Тире и единица после числа держатся за соседа всегда.
			$bound = preg_match( '/^[—–]$/u', $word ) || ( preg_match( '/\d$/u', $line ) && mb_strlen( $word ) <= 3 );
			if ( '' === $line || $bound || blikplus_text_width( $pair ) <= $limit ) {
				$line = $pair;
			} else {
				$parts[] = $line;
				$line    = $word;
			}
		}
		$parts[] = $line;
		$lines[] = implode( BLIKPLUS_SOFT, $parts );
	}
	return implode( ' ', $lines );
}

/**
 * Пары с меткой BLIKPLUS_SOFT — в <span class="soft"> (inline-block): предлог уходит на
 * новую строку вместе со словом, а если пара не помещается и в целую строку,
 * переносится между словами. На вход — экранированный текст.
 */
function blikplus_soft( string $html ): string {
	$html = (string) preg_replace_callback(
		'/[^ *\x{E000}]+(?:\x{E000}[^ *\x{E000}]+)+/u',
		static function ( array $m ): string {
			// Чем короче пара, тем уже колонка, в которую она помещается целиком.
			$width = blikplus_text_width( html_entity_decode( str_replace( BLIKPLUS_SOFT, ' ', $m[0] ), ENT_QUOTES ) );
			$size  = $width <= 18 ? ' soft--s' : ( $width <= 21 ? ' soft--m' : '' );
			return '<span class="soft' . $size . '">' . $m[0] . '</span>';
		},
		$html
	);
	return str_replace( BLIKPLUS_SOFT, ' ', $html );
}

/**
 * Атрибут style заголовка: --chars — ширина самого длинного неделимого куска.
 * По нему CSS уменьшает кегль ровно настолько, чтобы слово помещалось в колонку.
 *
 * @param string $text Текст заголовка (не HTML).
 */
function blikplus_fit( string $text ): string {
	$chunks = explode( ' ', str_replace( BLIKPLUS_SOFT, ' ', blikplus_heading_text( blikplus_plain( $text ) ) ) );
	return sprintf( ' style="--chars: %s"', esc_attr( rtrim( rtrim( number_format( max( array_map( 'blikplus_text_width', $chunks ) ), 1, '.', '' ), '0' ), '.' ) ) );
}

/**
 * Заголовок с ключевым словом цветом тока: «Электроснабжение под ключ *до 220 кВ*»
 * → <em>до 220 кВ</em>. Без звёздочек выделяется класс напряжения в конце
 * («…до 220 кВ»), если он есть. Возвращает безопасный HTML.
 *
 * @param string $text Текст заголовка (из настроек или записи).
 * @param bool   $auto Искать класс напряжения, если звёздочек нет.
 */
function blikplus_accent( string $text, bool $auto = true ): string {
	$html = blikplus_soft( esc_html( blikplus_heading_text( $text ) ) );
	if ( str_contains( $html, '*' ) ) {
		$html = (string) preg_replace( '/\*([^*]+)\*/u', '<em>$1</em>', $html );
	} elseif ( $auto ) {
		$html = (string) preg_replace( '/((?:до|0,4–\x{2060}?)\s*\d+[\s\x{00A0}]*кВ)\s*$/u', '<em>$1</em>', $html, 1 );
	}
	return blikplus_units( $html );
}

/**
 * Единицы со строчными буквами («кВ», «кВт», «МВт», «кВА») в обёртке
 * <span class="unit">: в заголовках прописными (text-transform: uppercase)
 * они остаются «кВ», а не превращаются в «КВ» и «МВТ». На вход — уже
 * экранированный HTML.
 *
 * @param string $html Экранированный текст.
 */
function blikplus_units( string $html ): string {
	return (string) preg_replace( '/(?<![\p{L}\d])(кВА|кВт|кВ|МВт)(?![\p{L}\d])/u', '<span class="unit">$1</span>', $html );
}

/**
 * Заголовок или подпись прописными: экранирует, расставляет запреты переноса,
 * сохраняет регистр единиц. Возвращает безопасный HTML.
 *
 * @param string $text Текст (не HTML).
 */
function blikplus_caps( string $text ): string {
	return blikplus_units( blikplus_soft( esc_html( blikplus_heading_text( $text ) ) ) );
}
