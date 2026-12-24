<?php
/**
 * Главная, блок 1: первый экран. Слева — слоган компании монументальным капсом
 * (класс напряжения — цветом тока, blikplus_accent), лид и кнопки. Справа —
 * фирменный знак «БЛИК+» во всю высоту экрана: миниатюрная энергосистема,
 * на которой всё движется.
 *
 * Что происходит: в грозовом небе бьёт молния, удар включает обесточенный знак,
 * по проводам бежит ток, крутятся ветряки, идёт пар, едут машины. Дальше молнии
 * изредка бьют в ветряки и опоры. Метки на знаке подлетают к объекту и ведут
 * слева — в отрасль, справа — в вид работ (на знаке есть все пять); нажатие по пустому месту — разряд туда.
 * Вблизи между объектами переходят стрелками на карточке, клавишами ← → или
 * смахиванием, Esc возвращает весь знак.
 *
 * Сцена — веб-компонент <blik-landscape> (assets/landscape/README.md), гроза —
 * assets/js/energy.js (разделы 3–5). Знак встаёт в .hero__mark, а рисуется
 * на весь первый экран, чтобы крупный план не упирался в рамку. До запуска
 * и вместо сцены (нет WebGL 2, экономия трафика, «уменьшить движение»)
 * в том же месте стоит неподвижный кадр mark.webp (mark-large.webp — для экранов
 * высокой плотности).
 *
 * Фон — фото из «Главная страница» в графитовой обработке, едва заметное:
 * его проявляют вспышки молний (--flash).
 */

defined( 'ABSPATH' ) || exit;

$image = (int) blikplus_home( 'hero_image' );
$image = $image && wp_attachment_is_image( $image ) ? $image : 0;
$pins  = blikplus_landscape_pins();
?>
<section class="hero theme-dark<?php echo $image ? ' hero--photo' : ''; ?>" aria-labelledby="hero-title" data-hero data-view="all">
	<?php
	if ( $image ) {
		echo wp_get_attachment_image(
			$image,
			'full',
			false,
			array(
				'class'    => 'hero__photo',
				'alt'      => '',
				'loading'  => 'eager',
				'decoding' => 'async',
				'sizes'    => '100vw',
			)
		);
	}
	?>
	<div class="hero__scene" <?php echo blikplus_landscape_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в функции. ?> aria-hidden="true"></div>

	<div class="container hero__inner">
		<div class="hero__brand">
			<div class="hero__mark" data-landscape-slot role="img" aria-label="<?php esc_attr_e( 'Знак «БЛИК+» — энергетический ландшафт: зелёная стрелка с ветропарком, площадкой будущего объекта, ГЭС и солнечными панелями, графитовая — с электростанцией, ЛЭП, испытательным постом и подстанцией', 'blikplus' ); ?>">
				<img class="hero__still" src="<?php echo esc_url( blikplus_landscape_url( 'mark.webp' ) ); ?>" srcset="<?php echo esc_attr( esc_url( blikplus_landscape_url( 'mark.webp' ) ) . ' 1200w, ' . esc_url( blikplus_landscape_url( 'mark-large.webp' ) ) . ' 1800w' ); ?>" sizes="(min-width: 1200px) 50vw, 90vw" width="1200" height="1200" alt="" fetchpriority="high">
			</div>
			<?php if ( $pins ) : ?>
				<ul class="hero__pins" role="list" data-hero-pins aria-label="<?php esc_attr_e( 'Объекты на знаке', 'blikplus' ); ?>">
					<?php foreach ( $pins as $pin ) : ?>
						<li class="hero-pin hero-pin--<?php echo esc_attr( $pin['side'] ); ?>" style="left: <?php echo esc_attr( (string) $pin['x'] ); ?>%; top: <?php echo esc_attr( (string) $pin['y'] ); ?>%<?php echo $pin['reach'] ? esc_attr( sprintf( '; --reach: %s; --rise: %s', $pin['reach'], $pin['rise'] ) ) : ''; ?>">
							<button class="hero-pin__button" type="button" data-hero-view="<?php echo esc_attr( $pin['view'] ); ?>">
								<span class="hero-pin__label"><?php echo blikplus_caps( $pin['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></span>
							</button>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php echo blikplus_logo( 'word', array( 'class' => 'hero__word' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- разметка собрана в blikplus_logo(). ?>
		</div>

		<div class="hero__text">
			<?php if ( get_bloginfo( 'description' ) ) : ?>
				<p class="eyebrow hero__eyebrow"><?php echo blikplus_text( get_bloginfo( 'description' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
			<?php endif; ?>
			<h1 class="display hero__title" id="hero-title"<?php echo blikplus_fit( (string) blikplus_company( 'tagline' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php echo blikplus_accent( (string) blikplus_company( 'tagline' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- blikplus_accent экранирует сам. ?></h1>
		</div>

		<div class="hero__aside">
			<?php if ( blikplus_home( 'hero_lead' ) ) : ?>
				<p class="lead hero__lead"><?php echo blikplus_text( blikplus_home( 'hero_lead' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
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

	<?php if ( $pins ) : ?>
		<?php // Карточка одна на все объекты: стрелки и рамка стоят на месте, меняется только содержимое. ?>
		<div class="hero-tour" role="group" aria-label="<?php esc_attr_e( 'Объект крупным планом', 'blikplus' ); ?>" data-hero-tour hidden>
			<div class="hero-tour__cards">
				<?php foreach ( $pins as $pin ) : ?>
					<div class="hero-card" data-hero-card="<?php echo esc_attr( $pin['view'] ); ?>">
						<span class="hero-card__note"><?php echo esc_html( $pin['note'] ); ?></span>
						<p class="hero-card__title"<?php echo blikplus_fit( $pin['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php echo blikplus_caps( $pin['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></p>
						<a class="link-arrow hero-card__link" href="<?php echo esc_url( $pin['url'] ); ?>">
							<?php echo esc_html( $pin['link'] ); ?>
							<span class="screen-reader-text"><?php echo esc_html( ': ' . $pin['label'] ); ?></span>
							<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
						</a>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ( count( $pins ) > 1 ) : ?>
				<div class="hero-tour__nav">
					<button class="hero-tour__step" type="button" data-hero-step="-1">
						<?php echo blikplus_icon( 'arrow-left', '', __( 'Предыдущий объект', 'blikplus' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
					</button>
					<span class="hero-tour__count" aria-hidden="true"><span data-hero-number>1</span>/<?php echo count( $pins ); ?></span>
					<button class="hero-tour__step" type="button" data-hero-step="1">
						<?php echo blikplus_icon( 'arrow-right', '', __( 'Следующий объект', 'blikplus' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
					</button>
				</div>
			<?php endif; ?>
			<button class="hero-tour__back" type="button" data-hero-back>
				<?php esc_html_e( 'Весь знак', 'blikplus' ); ?>
				<?php echo blikplus_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
			</button>
			<p class="screen-reader-text" aria-live="polite" data-hero-now></p>
		</div>
	<?php endif; ?>

	<button class="hero__pause" type="button" data-hero-pause aria-pressed="false">
		<span class="screen-reader-text"><?php esc_html_e( 'Остановить анимацию', 'blikplus' ); ?></span>
	</button>

	<div class="wire hero__wire" aria-hidden="true"></div>
</section>
