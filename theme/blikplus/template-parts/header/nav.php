<?php
/**
 * Главное меню в шапке (с 1280 px): стеклянная плашка с пунктами.
 * Пункт с подпунктами открывает мега-меню кнопкой-стрелкой (aria-expanded),
 * ссылка самого пункта ведёт на страницу раздела. Мега-меню — отдельная
 * плашка под шапкой: слева название и описание раздела, справа карточки
 * подпунктов 01, 02… и карточка «Запросить расчёт» (как у «ПКБ БЛИК+»).
 * На узких экранах всё это есть в меню на весь экран (menu.php).
 * Логика открытия — assets/js/main.js, раздел 2.
 */

defined( 'ABSPATH' ) || exit;

$menu = blikplus_menu_tree( 'primary' );
?>
<nav class="site-nav" id="site-nav" aria-label="<?php esc_attr_e( 'Главное меню', 'blikplus' ); ?>">
	<ul class="site-nav__list plate">
		<?php
		foreach ( $menu as $index => $item ) :
			$state     = blikplus_menu_state( $item );
			$has_mega  = ! empty( $item['children'] );
			$mega_id   = 'mega-' . ( $index + 1 );
			$classes   = array( 'site-nav__item' );
			$classes[] = $has_mega ? 'has-mega' : '';
			$classes[] = $state ? 'is-' . $state : '';
			?>
			<li class="<?php echo esc_attr( trim( implode( ' ', array_filter( $classes ) ) ) ); ?>">
				<a class="site-nav__link" href="<?php echo esc_url( $item['url'] ); ?>"<?php echo 'current' === $state ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $item['title'] ); ?>
				</a>

				<?php if ( $has_mega ) : ?>
					<button class="site-nav__toggle" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr( $mega_id ); ?>">
						<span class="screen-reader-text">
							<?php
							/* translators: %s: название раздела меню */
							printf( esc_html__( 'Подразделы: %s', 'blikplus' ), esc_html( $item['title'] ) );
							?>
						</span>
						<?php echo blikplus_icon( 'chevron-down' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
					</button>

					<div class="mega" id="<?php echo esc_attr( $mega_id ); ?>">
						<div class="mega__intro">
							<p class="mega__title"><?php echo blikplus_caps( (string) $item['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></p>
							<?php if ( $item['description'] ) : ?>
								<p class="mega__desc"><?php echo blikplus_text( $item['description'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
							<?php endif; ?>
							<a class="link-arrow mega__all" href="<?php echo esc_url( $item['url'] ); ?>">
								<?php esc_html_e( 'Весь раздел', 'blikplus' ); ?>
								<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</a>
						</div>

						<ul class="mega__list">
							<?php foreach ( $item['children'] as $child_index => $child ) : ?>
								<li style="--i: <?php echo (int) $child_index; ?>">
									<a class="mega__card" href="<?php echo esc_url( $child['url'] ); ?>"<?php echo 'current' === blikplus_menu_state( $child ) ? ' aria-current="page"' : ''; ?>>
										<span class="mega__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $child_index + 1 ) ); ?></span>
										<?php echo blikplus_icon( 'spark', 'mega__spark' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
										<span class="mega__name"><?php echo blikplus_caps( $child['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></span>
									</a>
								</li>
							<?php endforeach; ?>
							<li class="mega__cta" style="--i: <?php echo (int) count( $item['children'] ); ?>">
								<p><?php esc_html_e( 'Не знаете, с чего начать? Опишите задачу — инженер подскажет.', 'blikplus' ); ?></p>
								<a class="btn btn--light btn--sm" href="<?php echo esc_url( home_url( '/contacts/#request' ) ); ?>" data-modal-open="request">
									<?php esc_html_e( 'Запросить расчёт', 'blikplus' ); ?>
									<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								</a>
							</li>
						</ul>
					</div>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
