<?php
/**
 * Шапка сайта — плавающая, как у «ПКБ БЛИК+», но в нашем языке: стеклянные
 * плашки со срезанными углами (как стрелки знака и буквы Tektur) вместо круглых.
 * Слева — логотип (при наведении по лентам бежит ток), в центре — плашка
 * главного меню с мега-меню, справа — «Запросить расчёт» и «бургер», который
 * на любой ширине открывает меню на весь экран (template-parts/header/menu.php).
 * При прокрутке вниз шапка уходит вверх, при прокрутке вверх возвращается
 * (main.js, раздел 1). Открывает <main>, закрывается в footer.php.
 */

defined( 'ABSPATH' ) || exit;

$main_phone = blikplus_company_main_phone();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'К основному содержанию', 'blikplus' ); ?></a>

<span class="read-progress" aria-hidden="true" data-progress></span>

<header class="site-header theme-dark" data-header>
	<div class="container site-header__bar">
		<div class="site-header__brand plate">
			<?php get_template_part( 'template-parts/header/brand', null, array( 'run' => true ) ); ?>
		</div>

		<?php get_template_part( 'template-parts/header/nav' ); ?>

		<div class="site-header__end">
			<?php if ( $main_phone ) : ?>
				<a class="site-header__phone plate" href="tel:<?php echo esc_attr( $main_phone['tel'] ); ?>">
					<?php echo blikplus_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
					<?php echo esc_html( $main_phone['display'] ); ?>
				</a>
			<?php endif; ?>

			<a class="btn btn--primary site-header__cta" href="<?php echo esc_url( home_url( '/contacts/#request' ) ); ?>" data-modal-open="request">
				<?php echo blikplus_icon( 'spark' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php esc_html_e( 'Запросить расчёт', 'blikplus' ); ?>
			</a>

			<?php // Без JavaScript «бургер» — якорь к меню в конце страницы; скрипт делает из него кнопку. ?>
			<a class="burger plate" href="#site-menu" aria-controls="site-menu" data-nav-toggle>
				<span class="screen-reader-text"><?php esc_html_e( 'Меню', 'blikplus' ); ?></span>
				<span class="burger__lines" aria-hidden="true"><i></i><i></i></span>
			</a>
		</div>
	</div>
</header>

<div class="site-veil" aria-hidden="true" data-veil></div>

<main id="main" class="site-main" tabindex="-1">
