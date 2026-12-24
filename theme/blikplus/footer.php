<?php
/**
 * Подвал: крупные телефоны, почта и адрес; колонки ссылок из главного меню;
 * допуски; «Группа «БЛИК+»» — ссылки на сайты компаний группы; реквизиты,
 * юридические ссылки и «Настройки cookie». Здесь же — меню на весь экран
 * (template-parts/header/menu.php), модальные формы «Запросить расчёт»
 * и «Консультация» и плашка про cookie.
 */

defined( 'ABSPATH' ) || exit;

$company = blikplus_company();
$menu    = blikplus_menu_tree( 'primary' );
$legal   = blikplus_menu_tree( 'footer' );

// Разделы с подпунктами — отдельные колонки, остальные собираем в одну.
$columns = array();
$singles = array();
foreach ( $menu as $item ) {
	if ( $item['children'] ) {
		$columns[] = $item;
	} else {
		$singles[] = $item;
	}
}
if ( $singles ) {
	$columns[] = array(
		'title'    => __( 'Разделы', 'blikplus' ),
		'url'      => '',
		'children' => $singles,
	);
}

// Документы с галочкой «Показывать в подвале»; истёкшие сюда не попадают.
$badges = blikplus_footer_badges();

$founded = (int) $company['founded'];
$year    = (int) wp_date( 'Y' );
?>
</main>

<footer class="site-footer">
	<div class="container">
		<div class="site-footer__top">
			<div class="site-footer__contacts">
				<?php
				get_template_part(
					'template-parts/header/brand',
					null,
					array(
						'class' => 'site-footer__brand',
						'desc'  => false,
					)
				);
				?>

				<div class="footer-phones">
					<?php foreach ( $company['phones'] as $phone ) : ?>
						<div>
							<span class="footer-label"><?php echo esc_html( $phone['label'] ); ?></span>
							<a href="tel:<?php echo esc_attr( $phone['tel'] ); ?>"><?php echo esc_html( $phone['display'] ); ?></a>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( $company['email'] ) : ?>
					<div>
						<span class="footer-label"><?php esc_html_e( 'Почта', 'blikplus' ); ?></span>
						<a class="footer-email" href="mailto:<?php echo esc_attr( $company['email'] ); ?>"><?php echo esc_html( $company['email'] ); ?></a>
					</div>
				<?php endif; ?>

				<?php if ( $company['office_address'] ) : ?>
					<div>
						<span class="footer-label"><?php esc_html_e( 'Офис', 'blikplus' ); ?></span>
						<address class="footer-address"><?php echo esc_html( blikplus_address( (string) $company['office_address'] ) ); ?></address>
					</div>
				<?php endif; ?>
			</div>

			<nav class="site-footer__nav" aria-label="<?php esc_attr_e( 'Разделы сайта', 'blikplus' ); ?>">
				<?php foreach ( $columns as $column ) : ?>
					<div class="footer-col">
						<p class="footer-col__title">
							<?php if ( $column['url'] ) : ?>
								<a href="<?php echo esc_url( $column['url'] ); ?>"><?php echo blikplus_text( $column['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></a>
							<?php else : ?>
								<?php echo blikplus_text( $column['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?>
							<?php endif; ?>
						</p>
						<ul class="footer-col__list">
							<?php foreach ( $column['children'] as $link ) : ?>
								<li><a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo blikplus_text( $link['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
			</nav>
		</div>

		<?php if ( $badges ) : ?>
			<ul class="site-footer__badges" aria-label="<?php esc_attr_e( 'Допуски и лицензии', 'blikplus' ); ?>">
				<?php foreach ( $badges as $badge ) : ?>
					<li class="badge"><?php echo esc_html( $badge['label'] ); ?><?php if ( $badge['number'] ) : ?><strong><?php echo esc_html( $badge['number'] ); ?></strong><?php endif; ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php
		$group = array_filter( (array) ( $company['group'] ?? array() ), static fn( $site ) => ! empty( $site['url'] ) && ! empty( $site['name'] ) );
		if ( $group ) :
			?>
			<div class="site-footer__group">
				<p class="footer-label"><?php esc_html_e( 'Группа «БЛИК+»', 'blikplus' ); ?></p>
				<ul class="family">
					<li class="family__item is-current">
						<?php echo blikplus_logo( 'sign', array( 'class' => 'family__sign' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<span><strong><?php echo esc_html( mb_strtoupper( (string) $company['brand'] ) ); ?></strong> <?php esc_html_e( 'энергетика: подстанции и ЛЭП до 220 кВ', 'blikplus' ); ?></span>
					</li>
					<?php foreach ( $group as $site ) : ?>
						<li class="family__item">
							<?php
							echo 'pkb' === ( $site['mark'] ?? '' ) // phpcs:ignore WordPress.Security.EscapeOutput -- разметка знаков собрана в inc/logo.php.
								? blikplus_pkb_mark( 'family__sign' )
								: blikplus_logo( 'sign', array( 'class' => 'family__sign' ) );
							?>
							<a class="family__link" href="<?php echo esc_url( $site['url'] ); ?>" rel="noopener">
								<strong><?php echo esc_html( $site['name'] ); ?></strong>
								<?php echo esc_html( (string) ( $site['note'] ?? '' ) ); ?>
								<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<div class="site-footer__bottom">
			<p>
				&copy; <?php echo esc_html( $founded < $year ? $founded . '–' . $year : (string) $year ); ?>
				<?php echo esc_html( $company['legal_name'] ); ?>
				· <?php echo blikplus_text( 'ИНН ' . $company['inn'] . ' · ОГРН ' . $company['ogrn'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?>
			</p>
			<ul class="site-footer__legal">
				<?php foreach ( $legal as $link ) : ?>
					<li><a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo blikplus_text( $link['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></a></li>
				<?php endforeach; ?>
				<li class="site-footer__cookies"><button class="link-button" type="button" data-cookie-settings><?php esc_html_e( 'Настройки cookie', 'blikplus' ); ?></button></li>
			</ul>
		</div>

		<?php // SVG — запасной вид и источник контуров; живую сцену рисует assets/js/footer-mark.js. ?>
		<div class="site-footer__mark" data-footer-mark="<?php echo esc_url( add_query_arg( 'ver', blikplus_asset_version( 'assets/js/footer-mark.js' ), BLIKPLUS_URI . '/assets/js/footer-mark.js' ) ); ?>">
			<?php echo blikplus_logo( 'row' ); // phpcs:ignore WordPress.Security.EscapeOutput -- разметка собрана в blikplus_logo(). ?>
		</div>
	</div>
	<button class="hero__pause holo__pause" type="button" data-footer-pause aria-pressed="false" hidden><span class="screen-reader-text"><?php esc_html_e( 'Остановить анимацию', 'blikplus' ); ?></span></button>
</footer>

<?php
get_template_part( 'template-parts/header/menu' );
get_template_part( 'template-parts/modals/request' );
get_template_part( 'template-parts/modals/request', null, array( 'type' => 'consult' ) );
get_template_part( 'template-parts/cookie-banner' );
?>

<?php wp_footer(); ?>
</body>
</html>
