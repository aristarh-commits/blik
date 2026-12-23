<?php
/**
 * Страница не найдена: чертёж «Обрыв линии», который можно замкнуть, и основные
 * разделы. Сюда попадают и старые адреса сайта на Joomla без переадресации.
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part(
	'template-parts/components/page-head',
	null,
	array(
		'crumbs'  => blikplus_breadcrumbs(),
		'eyebrow' => __( 'Ошибка 404 · обрыв линии', 'blikplus' ),
		'title'   => __( 'Страница не найдена', 'blikplus' ),
		'lead'    => __( 'Возможно, её перенесли при обновлении сайта или в адресе опечатка. Вот основные разделы:', 'blikplus' ),
		'holo'    => blikplus_holo( 'broken-line', 'page-head__view' ),
		// Кнопку показывает holo.js: без него замыкать нечего.
		'after'   => sprintf(
			'<div class="page-head__actions"><button class="btn btn--primary" type="button" data-mend hidden>%s</button><p class="mend__status" role="status" data-mend-status="%s"></p></div>',
			esc_html__( 'Замкнуть линию', 'blikplus' ),
			esc_attr__( 'Линия под напряжением. Выбирайте раздел.', 'blikplus' )
		),
	)
);

$blikplus_links = array(
	array( __( 'Виды работ', 'blikplus' ), (string) get_post_type_archive_link( 'blik_service' ) ),
	array( __( 'Проекты', 'blikplus' ), (string) get_post_type_archive_link( 'blik_project' ) ),
	array( __( 'Электролаборатория', 'blikplus' ), blikplus_page_link( 'laboratory' ) ),
	array( __( 'О компании', 'blikplus' ), blikplus_page_link( 'company' ) ),
	array( __( 'Документы и допуски', 'blikplus' ), blikplus_page_link( 'company/documents' ) ),
	array( __( 'Новости', 'blikplus' ), (string) get_post_type_archive_link( 'blik_news' ) ),
	array( __( 'Контакты', 'blikplus' ), blikplus_page_link( 'contacts' ) ),
);
?>
<section class="section section--line" aria-label="<?php esc_attr_e( 'Разделы сайта', 'blikplus' ); ?>">
	<div class="container">
		<ul class="link-list link-list--grid" role="list">
			<?php foreach ( $blikplus_links as list( $blikplus_title, $blikplus_url ) ) : ?>
				<li>
					<a class="link-list__link" href="<?php echo esc_url( $blikplus_url ); ?>">
						<span><?php echo esc_html( $blikplus_title ); ?></span>
						<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="not-found__home">
			<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo blikplus_icon( 'arrow-left' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php esc_html_e( 'На главную', 'blikplus' ); ?>
			</a>
		</p>
	</div>
</section>
<?php
get_footer();
