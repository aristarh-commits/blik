<?php
/**
 * Навигация по всем видам работ 01–05 внизу страницы вида работ
 * (у эталона — «навигация по всем категориям»). Текущий — без ссылки.
 *
 * @var array $args { @type int $current ID текущего вида работ. }
 */

defined( 'ABSPATH' ) || exit;

$current  = (int) ( $args['current'] ?? 0 );
$services = blikplus_services();
if ( count( $services ) < 2 ) {
	return;
}
?>
<nav class="section section--dark service-nav" aria-labelledby="service-nav-title">
	<div class="container">
		<h2 class="h2 service-nav__title" id="service-nav-title"><?php esc_html_e( 'Виды работ', 'blikplus' ); ?></h2>
		<ol class="service-nav__list" role="list">
			<?php foreach ( $services as $index => $service ) : ?>
				<?php $is_current = $service->ID === $current; ?>
				<li class="service-nav__item">
					<a class="service-nav__link" href="<?php echo esc_url( (string) get_permalink( $service ) ); ?>"<?php echo $is_current ? ' aria-current="page"' : ''; ?>>
						<span class="service-nav__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $index + 1 ) ); ?></span>
						<span class="service-nav__name"<?php echo blikplus_fit( get_the_title( $service ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php echo blikplus_caps( get_the_title( $service ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></span>
						<?php
						$art = (string) blikplus_meta( 'art', $service );
						if ( $art ) {
							echo blikplus_icon( $art, 'service-nav__art' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG.
						}
						?>
					</a>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</nav>
