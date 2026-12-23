<?php
/**
 * Карта партнёра (реквизиты одним PDF) — «Документы» и «Контакты».
 * Файл выбирается в «Компания → Данные компании → Реквизиты».
 * Пока файла нет — блок не выводится.
 */

defined( 'ABSPATH' ) || exit;

$file = (int) blikplus_company( 'partner_card' );
$url  = $file ? (string) wp_get_attachment_url( $file ) : '';
if ( ! $url ) {
	return;
}

$path = get_attached_file( $file );
$meta = strtoupper( (string) pathinfo( (string) $path, PATHINFO_EXTENSION ) );
if ( $path && file_exists( $path ) ) {
	$meta .= ', ' . blikplus_file_size( (int) filesize( $path ) );
}
?>
<section class="section section--surface partner-card" aria-labelledby="partner-card-title">
	<div class="container partner-card__inner">
		<div>
			<h2 class="h3" id="partner-card-title"><?php esc_html_e( 'Карта партнёра', 'blikplus' ); ?></h2>
			<p class="partner-card__text"><?php esc_html_e( 'Реквизиты компании одним файлом — для договора и счёта.', 'blikplus' ); ?></p>
		</div>
		<a class="btn btn--primary" href="<?php echo esc_url( $url ); ?>" download>
			<?php echo blikplus_icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
			<?php esc_html_e( 'Скачать', 'blikplus' ); ?>
			<span class="partner-card__meta"><?php echo esc_html( $meta ); ?></span>
		</a>
	</div>
</section>
