<?php
/**
 * Главная, блок 1: первый экран. Слева — слоган компании монументальным капсом
 * (класс напряжения — цветом тока, blikplus_accent), лид и кнопки. Справа —
 * фирменный знак, как у «ПКБ БЛИК+»: крупно, с надписью «БЛИК+» под ним.
 *
 * Знак — живой «Энергетический ландшафт» (research/05-edinyy-golos.md): ветропарк,
 * ГЭС и солнечные панели на зелёной стрелке, АЭС с градирнями, ЛЭП и подстанция
 * на графитовой. Он сразу идёт как есть, без сборки; надпись «БЛИК+» стоит под
 * знаком, знак наклоняется за курсором (main.js, раздел 10).
 * Ландшафт — веб-компонент <blik-landscape> (assets/landscape/). Скрипт тяжёлый,
 * поэтому main.js подключает его только здесь и только когда движение разрешено,
 * трафик не экономят и WebGL 2 работает. До запуска и вместо него стоит тот же
 * кадр неподвижной картинкой blik-land.png — подмена не видна.
 *
 * Фон — фото из «Главная страница» в графитовой обработке, поверх — чертёжная
 * сетка; по нижнему краю бегут два импульса тока.
 */

defined( 'ABSPATH' ) || exit;

$image = (int) blikplus_home( 'hero_image' );
$image = $image && wp_attachment_is_image( $image ) ? $image : 0;

$landscape     = '/assets/landscape/blik-landscape.js';
$landscape_src = add_query_arg( 'ver', (string) filemtime( BLIKPLUS_DIR . $landscape ), BLIKPLUS_URI . $landscape );
?>
<section class="hero theme-dark<?php echo $image ? ' hero--photo' : ''; ?>" aria-labelledby="hero-title">
	<?php
	if ( $image ) {
		echo wp_get_attachment_image(
			$image,
			'full',
			false,
			array(
				'class'         => 'hero__photo',
				'alt'           => '',
				'loading'       => 'eager',
				'fetchpriority' => 'high',
				'decoding'      => 'async',
				'sizes'         => '100vw',
			)
		);
	}
	?>
	<div class="hero__grid blueprint" aria-hidden="true"></div>

	<div class="container hero__inner">
		<div class="hero__brand" data-hero-logo role="img" aria-label="<?php esc_attr_e( 'Знак «БЛИК+» — энергетический ландшафт: зелёная стрелка с ветропарком, ГЭС и солнечными панелями, графитовая — с электростанцией, ЛЭП и подстанцией', 'blikplus' ); ?>">
			<div class="hero__tilt">
				<div class="hero__mark" data-landscape="<?php echo esc_url( $landscape_src ); ?>">
					<div class="hero__land">
						<img class="hero__still" src="<?php echo esc_url( BLIKPLUS_URI . '/assets/landscape/blik-land.png' ); ?>" width="1080" height="1080" alt="" fetchpriority="high">
						<blik-landscape class="hero__live" aria-hidden="true"></blik-landscape>
					</div>
					<i class="hero__sheen" aria-hidden="true"></i>
				</div>
				<?php echo blikplus_logo( 'word', array( 'class' => 'hero__word' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- разметка собрана в blikplus_logo(). ?>
			</div>
		</div>

		<div class="hero__text">
			<p class="eyebrow hero__eyebrow"><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p>
			<h1 class="display hero__title" id="hero-title"><?php echo blikplus_accent( (string) blikplus_company( 'tagline' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- blikplus_accent экранирует сам. ?></h1>
		</div>

		<div class="hero__aside">
			<?php if ( blikplus_home( 'hero_lead' ) ) : ?>
				<p class="lead hero__lead"><?php echo esc_html( (string) blikplus_home( 'hero_lead' ) ); ?></p>
			<?php endif; ?>
			<div class="cluster">
				<a class="btn btn--light" href="<?php echo esc_url( home_url( '/contacts/#request' ) ); ?>" data-modal-open="request">
					<?php esc_html_e( 'Запросить расчёт', 'blikplus' ); ?>
					<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
				</a>
				<a class="btn btn--ghost-light" href="<?php echo esc_url( (string) get_post_type_archive_link( 'blik_project' ) ); ?>">
					<?php esc_html_e( 'Наши проекты', 'blikplus' ); ?>
					<?php echo blikplus_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</a>
			</div>
		</div>
	</div>

	<div class="wire hero__wire" aria-hidden="true"></div>
</section>
