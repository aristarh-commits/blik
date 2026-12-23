<?php
/**
 * Плашка про cookie внизу экрана. Показывается, пока посетитель не выбрал
 * «Принять» или «Отказаться»; выбор хранится в браузере 12 месяцев, изменить
 * его можно ссылкой «Настройки cookie» в подвале.
 *
 * Аналитика (Яндекс Метрика, этап 7) включается только после «Принять»:
 * main.js сообщает о выборе событием blikplus:consent.
 * Без JavaScript плашка не нужна: без него нет и аналитики.
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="cookie-banner" aria-labelledby="cookie-banner-title" hidden data-cookie-banner>
	<div class="container cookie-banner__inner">
		<div class="cookie-banner__text">
			<h2 class="cookie-banner__title" id="cookie-banner-title"><?php esc_html_e( 'Файлы cookie', 'blikplus' ); ?></h2>
			<p>
				<?php esc_html_e( 'Необходимые cookie нужны для работы сайта. Аналитические (Яндекс Метрика) помогают понять, какие разделы полезны, — их включим, только если вы согласны.', 'blikplus' ); ?>
				<a href="<?php echo esc_url( blikplus_page_link( 'privacy-policy' ) . '#cookies' ); ?>"><?php esc_html_e( 'Подробнее', 'blikplus' ); ?></a>
			</p>
		</div>
		<div class="cookie-banner__actions">
			<button class="btn btn--primary btn--sm" type="button" data-cookie-choice="accept"><?php esc_html_e( 'Принять', 'blikplus' ); ?></button>
			<button class="btn btn--sm" type="button" data-cookie-choice="decline"><?php esc_html_e( 'Отказаться', 'blikplus' ); ?></button>
		</div>
	</div>
</section>
