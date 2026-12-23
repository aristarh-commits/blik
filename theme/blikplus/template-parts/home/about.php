<?php
/**
 * Главная, блок 3: о компании — крупное заявление и «Компания в цифрах»
 * (цифры — из «Данные компании», первая выделена цветом).
 */

defined( 'ABSPATH' ) || exit;

$stats = array_values(
	array_filter(
		(array) blikplus_company( 'stats' ),
		static fn( $stat ): bool => is_array( $stat ) && '' !== (string) ( $stat['value'] ?? '' )
	)
);
$lead  = (string) blikplus_home( 'about_lead' );
$title = (string) blikplus_home( 'about_title' );
?>
<section class="section home-about" aria-labelledby="home-about-title">
	<div class="container">
		<div class="home-about__intro" data-reveal>
			<div class="home-about__head">
				<span class="eyebrow"><?php esc_html_e( 'О компании', 'blikplus' ); ?></span>
				<h2 class="h2" id="home-about-title"<?php echo blikplus_fit( $title ? $title : __( 'О компании', 'blikplus' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php echo blikplus_accent( $title ? $title : __( 'О компании', 'blikplus' ), false ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_accent(). ?></h2>
			</div>
			<div class="home-about__body">
				<?php if ( $lead ) : ?>
					<p class="home-about__statement"><?php echo blikplus_text( $lead ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
				<?php endif; ?>
				<a class="link-arrow" href="<?php echo esc_url( home_url( '/company/' ) ); ?>">
					<?php esc_html_e( 'Подробнее о компании', 'blikplus' ); ?>
					<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
				</a>
			</div>
		</div>
		<div>
			<?php get_template_part( 'template-parts/components/stats', null, array( 'items' => $stats ) ); ?>
		</div>
	</div>
</section>
