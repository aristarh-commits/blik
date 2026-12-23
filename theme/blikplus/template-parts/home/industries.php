<?php
/**
 * Главная, блок 3: отрасли — аккордеон по образцу эталона. Строка: номер,
 * название, число объектов и классы напряжения; внутри — описание отрасли
 * (из «Проекты → Отрасли») и её проекты. Аккордеон на <details>, без скриптов:
 * открыта одна строка, остальные закрываются сами (атрибут name).
 */

defined( 'ABSPATH' ) || exit;

$industries = blikplus_industries();
if ( ! $industries ) {
	return;
}
?>
<section class="section section--surface home-industries" aria-labelledby="home-industries-title">
	<div class="container">
		<header class="home-industries__head" data-reveal>
			<h2 class="giant" id="home-industries-title"<?php echo blikplus_fit( __( 'Отрасли', 'blikplus' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php esc_html_e( 'Отрасли', 'blikplus' ); ?></h2>
			<?php if ( blikplus_home( 'industries_lead' ) ) : ?>
				<p class="lead"><?php echo blikplus_text( blikplus_home( 'industries_lead' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
			<?php endif; ?>
		</header>

		<div class="accordion" data-reveal>
			<?php foreach ( $industries as $index => $industry ) : ?>
				<?php
				$count    = count( $industry['projects'] );
				$projects = array_slice( $industry['projects'], 0, 5 );
				?>
				<details class="accordion__item" name="industries"<?php echo 0 === $index ? ' open' : ''; ?>>
					<summary class="accordion__summary">
						<span class="accordion__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $index + 1 ) ); ?></span>
						<span class="accordion__title"<?php echo blikplus_fit( $industry['term']->name ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php echo blikplus_caps( $industry['term']->name ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></span>
						<span class="accordion__tags">
							<span class="tag tag--light">
								<?php echo esc_html( $count . ' ' . blikplus_plural( $count, 'объект', 'объекта', 'объектов' ) ); ?>
							</span>
							<?php foreach ( $industry['voltages'] as $voltage ) : ?>
								<span class="tag tag--outline"><?php echo blikplus_caps( (string) $voltage ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></span>
							<?php endforeach; ?>
						</span>
						<span class="accordion__icon" aria-hidden="true"><?php echo blikplus_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?></span>
					</summary>

					<div class="accordion__body">
						<?php if ( $industry['term']->description ) : ?>
							<p class="accordion__text"><?php echo blikplus_text( $industry['term']->description ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
						<?php endif; ?>
						<div class="accordion__projects">
							<ul class="accordion__list">
								<?php foreach ( $projects as $project ) : ?>
									<li>
										<a href="<?php echo esc_url( (string) get_permalink( $project ) ); ?>">
											<span><?php echo blikplus_text( get_the_title( $project ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></span>
											<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
							<a class="link-arrow" href="<?php echo esc_url( $industry['url'] ); ?>">
								<?php
								/* translators: %d: число проектов отрасли */
								echo esc_html( sprintf( __( 'Все проекты отрасли: %d', 'blikplus' ), $count ) );
								?>
								<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</a>
						</div>
					</div>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
