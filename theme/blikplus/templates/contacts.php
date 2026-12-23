<?php
/**
 * Template Name: Контакты
 *
 * По шаблону эталона: 01 Компания (название, реквизиты, карта партнёра) →
 * 02 Связь (телефоны, почта) → 03 Адрес (офис со ссылкой на карту,
 * юридический) → форма «Запросить расчёт» (#request — сюда ведут кнопки
 * сайта, если JavaScript не сработал). Данные — «Компания → Данные компании».
 */

defined( 'ABSPATH' ) || exit;

get_header();

$blikplus_company = blikplus_company();
$blikplus_card    = (int) $blikplus_company['partner_card'];
$blikplus_card    = $blikplus_card ? (string) wp_get_attachment_url( $blikplus_card ) : '';
$blikplus_map     = $blikplus_company['office_address']
	? 'https://yandex.ru/maps/?text=' . rawurlencode( $blikplus_company['office_address'] )
	: '';

while ( have_posts() ) :
	the_post();

	get_template_part(
		'template-parts/components/page-head',
		null,
		array(
			'crumbs' => blikplus_breadcrumbs(),
			'title'  => get_the_title(),
			'lead'   => has_excerpt() ? get_the_excerpt() : '',
			'holo'   => blikplus_holo( 'contacts', 'page-head__view' ),
		)
	);

	if ( get_the_content() ) :
		?>
		<div class="container prose page-text"><?php the_content(); ?></div>
		<?php
	endif;
endwhile;
?>

<section class="section section--line contacts" aria-label="<?php esc_attr_e( 'Контакты и реквизиты', 'blikplus' ); ?>">
	<div class="container contacts__grid">
		<div class="contacts__col">
			<h2 class="contacts__head"><span class="contacts__num" aria-hidden="true">01</span><?php esc_html_e( 'Компания', 'blikplus' ); ?></h2>
			<dl class="contacts__list">
				<div>
					<dt><?php esc_html_e( 'Полное название', 'blikplus' ); ?></dt>
					<dd><?php echo esc_html( $blikplus_company['full_name'] ); ?></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Сокращённое', 'blikplus' ); ?></dt>
					<dd><?php echo esc_html( $blikplus_company['legal_name'] ); ?></dd>
				</div>
				<?php
				foreach (
					array(
						'inn'  => __( 'ИНН', 'blikplus' ),
						'kpp'  => __( 'КПП', 'blikplus' ),
						'ogrn' => __( 'ОГРН', 'blikplus' ),
					) as $blikplus_key => $blikplus_label
				) :
					if ( empty( $blikplus_company[ $blikplus_key ] ) ) {
						continue;
					}
					?>
					<div class="contacts__inline">
						<dt><?php echo esc_html( $blikplus_label ); ?></dt>
						<dd><?php echo esc_html( $blikplus_company[ $blikplus_key ] ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
			<?php if ( $blikplus_card ) : ?>
				<a class="link-arrow contacts__link" href="<?php echo esc_url( $blikplus_card ); ?>" download>
					<?php echo blikplus_icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
					<?php esc_html_e( 'Скачать карту партнёра', 'blikplus' ); ?>
				</a>
			<?php endif; ?>
		</div>

		<div class="contacts__col">
			<h2 class="contacts__head"><span class="contacts__num" aria-hidden="true">02</span><?php esc_html_e( 'Связь', 'blikplus' ); ?></h2>
			<dl class="contacts__list">
				<?php foreach ( (array) $blikplus_company['phones'] as $blikplus_phone ) : ?>
					<?php
					if ( empty( $blikplus_phone['display'] ) ) {
						continue;
					}
					?>
					<div>
						<dt><?php echo esc_html( $blikplus_phone['label'] ?? __( 'Телефон', 'blikplus' ) ); ?></dt>
						<dd><a class="contacts__big" href="tel:<?php echo esc_attr( $blikplus_phone['tel'] ?? '' ); ?>"><?php echo esc_html( $blikplus_phone['display'] ); ?></a></dd>
					</div>
				<?php endforeach; ?>
				<?php if ( $blikplus_company['email'] ) : ?>
					<div>
						<dt><?php esc_html_e( 'Почта', 'blikplus' ); ?></dt>
						<dd><a class="contacts__big" href="mailto:<?php echo esc_attr( $blikplus_company['email'] ); ?>"><?php echo esc_html( $blikplus_company['email'] ); ?></a></dd>
					</div>
				<?php endif; ?>
			</dl>
		</div>

		<div class="contacts__col">
			<h2 class="contacts__head"><span class="contacts__num" aria-hidden="true">03</span><?php esc_html_e( 'Адрес', 'blikplus' ); ?></h2>
			<dl class="contacts__list">
				<?php if ( $blikplus_company['office_address'] ) : ?>
					<div>
						<dt><?php esc_html_e( 'Офис', 'blikplus' ); ?></dt>
						<dd><?php echo esc_html( blikplus_address( (string) $blikplus_company['office_address'] ) ); ?></dd>
					</div>
				<?php endif; ?>
				<?php if ( $blikplus_company['legal_address'] && $blikplus_company['legal_address'] !== $blikplus_company['office_address'] ) : ?>
					<div>
						<dt><?php esc_html_e( 'Юридический адрес', 'blikplus' ); ?></dt>
						<dd><?php echo esc_html( blikplus_address( (string) $blikplus_company['legal_address'] ) ); ?></dd>
					</div>
				<?php endif; ?>
			</dl>
			<?php if ( $blikplus_map ) : ?>
				<a class="link-arrow contacts__link" href="<?php echo esc_url( $blikplus_map ); ?>" target="_blank" rel="noopener">
					<?php echo blikplus_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
					<?php esc_html_e( 'Офис на карте', 'blikplus' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(Яндекс Карты, откроются в новой вкладке)', 'blikplus' ); ?></span>
				</a>
			<?php endif; ?>
		</div>
	</div>
</section>

<section class="section section--surface request" id="request" aria-labelledby="request-title" tabindex="-1">
	<div class="container request__inner">
		<div class="request__intro">
			<h2 class="h2" id="request-title"><?php esc_html_e( 'Запросить расчёт', 'blikplus' ); ?></h2>
			<p class="lead"><?php esc_html_e( 'Опишите объект — инженер свяжется с вами, уточнит детали и подготовит коммерческое предложение.', 'blikplus' ); ?></p>
		</div>
		<div class="request__form">
			<?php
			get_template_part(
				'template-parts/forms/request',
				null,
				array(
					'id'     => 'page-request',
					'anchor' => 'request',
				)
			);
			?>
		</div>
	</div>
</section>

<?php
get_footer();
