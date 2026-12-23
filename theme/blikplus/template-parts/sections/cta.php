<?php
/**
 * CTA в конце каждой страницы: графитовая полоса, по верхнему краю — провод
 * с импульсом тока, крупный заголовок, две кнопки и прямые контакты. За текстом —
 * гроза над линией электропередачи (power-line.php, energy.js).
 * «Запросить расчёт» открывает форму заявки, «Вопрос инженеру» — короткую
 * форму «Консультация» (имя, телефон, вопрос). Без JavaScript обе ведут
 * на форму на странице контактов.
 *
 * @var array $args {
 *     @type string $title    Первая строка, по умолчанию «Получите консультацию».
 *     @type string $subtitle Вторая строка.
 * }
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'title'    => __( 'Получите консультацию', 'blikplus' ),
		'subtitle' => __( 'от инженеров «Блик+»', 'blikplus' ),
	)
);

$phone = blikplus_company_main_phone();
$email = blikplus_company( 'email' );
$form  = home_url( '/contacts/#request' );
?>
<section class="cta theme-dark" aria-labelledby="cta-title" data-storm="1.1">
	<?php get_template_part( 'template-parts/components/power-line' ); ?>
	<div class="wire cta__wire" aria-hidden="true"></div>
	<div class="container cta__inner">
		<div class="cta__main" data-reveal>
			<span class="eyebrow"><?php esc_html_e( 'Обсудим ваш объект', 'blikplus' ); ?></span>
			<h2 class="cta__title" id="cta-title"<?php echo blikplus_fit( (string) $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>>
				<?php echo blikplus_caps( (string) $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?>
				<span class="cta__sub"><?php echo blikplus_caps( (string) $args['subtitle'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></span>
			</h2>
			<div class="cluster cta__actions">
				<a class="btn btn--light" href="<?php echo esc_url( $form ); ?>" data-modal-open="request">
					<?php esc_html_e( 'Запросить расчёт', 'blikplus' ); ?>
					<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
				</a>
				<a class="btn btn--ghost-light" href="<?php echo esc_url( $form ); ?>" data-modal-open="consult">
					<?php esc_html_e( 'Вопрос инженеру', 'blikplus' ); ?>
				</a>
			</div>
		</div>

		<?php if ( $phone || $email ) : ?>
			<div class="cta__contacts">
				<?php if ( $phone ) : ?>
					<div>
						<span class="footer-label"><?php esc_html_e( 'Телефон', 'blikplus' ); ?></span>
						<a class="cta__phone" href="tel:<?php echo esc_attr( $phone['tel'] ); ?>"><?php echo esc_html( $phone['display'] ); ?></a>
					</div>
				<?php endif; ?>
				<?php if ( $email ) : ?>
					<div>
						<span class="footer-label"><?php esc_html_e( 'Почта', 'blikplus' ); ?></span>
						<a class="cta__email" href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
