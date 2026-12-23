<?php
/**
 * Меню на весь экран — открывается «бургером» в шапке на любой ширине,
 * как у «ПКБ БЛИК+»: раскрывается кругом от кнопки. Слева — крупные пункты
 * 01, 02… шрифтом Tektur, справа — подразделы, телефоны, почта и кнопка
 * «Запросить расчёт». Подключается в footer.php, после подвала: без JavaScript
 * меню просто стоит в конце страницы, и «бургер» ведёт к нему якорем.
 * Открытие, фокус и Esc — assets/js/main.js, раздел 2.
 */

defined( 'ABSPATH' ) || exit;

$menu    = blikplus_menu_tree( 'primary' );
$company = blikplus_company();
?>
<div class="site-menu theme-dark" id="site-menu" data-menu>
	<div class="container site-menu__inner">
		<nav class="site-menu__nav" aria-label="<?php esc_attr_e( 'Меню сайта', 'blikplus' ); ?>">
			<ol class="site-menu__list">
				<?php foreach ( $menu as $index => $item ) : ?>
					<li style="--i: <?php echo (int) $index; ?>">
						<a class="site-menu__link" href="<?php echo esc_url( $item['url'] ); ?>"<?php echo 'current' === blikplus_menu_state( $item ) ? ' aria-current="page"' : ''; ?>>
							<span class="site-menu__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $index + 1 ) ); ?></span>
							<span class="site-menu__text"><?php echo blikplus_text( $item['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ol>

			<div class="site-menu__groups">
				<?php foreach ( $menu as $item ) : ?>
					<?php if ( empty( $item['children'] ) ) : ?>
						<?php continue; ?>
					<?php endif; ?>
					<div class="site-menu__group">
						<p class="eyebrow site-menu__label"><?php echo blikplus_text( $item['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
						<ul class="site-menu__sub">
							<?php foreach ( $item['children'] as $child ) : ?>
								<li>
									<a href="<?php echo esc_url( $child['url'] ); ?>"<?php echo 'current' === blikplus_menu_state( $child ) ? ' aria-current="page"' : ''; ?>>
										<?php echo blikplus_text( $child['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
			</div>
		</nav>

		<div class="site-menu__side">
			<p class="eyebrow site-menu__label"><?php esc_html_e( 'Связаться', 'blikplus' ); ?></p>
			<div class="site-menu__contacts">
				<?php foreach ( (array) $company['phones'] as $phone ) : ?>
					<a class="site-menu__phone" href="tel:<?php echo esc_attr( $phone['tel'] ); ?>">
						<span class="site-menu__hint"><?php echo esc_html( $phone['label'] ); ?></span>
						<?php echo esc_html( $phone['display'] ); ?>
					</a>
				<?php endforeach; ?>
				<?php if ( $company['email'] ) : ?>
					<a class="site-menu__email" href="mailto:<?php echo esc_attr( $company['email'] ); ?>"><?php echo esc_html( $company['email'] ); ?></a>
				<?php endif; ?>
			</div>
			<a class="btn btn--light site-menu__cta" href="<?php echo esc_url( home_url( '/contacts/#request' ) ); ?>" data-modal-open="request">
				<?php esc_html_e( 'Запросить расчёт', 'blikplus' ); ?>
				<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</a>
			<p class="site-menu__note">
				<?php
				/* translators: %d: год основания компании */
				echo blikplus_text( sprintf( __( 'Подстанции и линии электропередачи до 220 кВ — с %d года.', 'blikplus' ), (int) $company['founded'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text().
				?>
			</p>
		</div>
	</div>
</div>
