<?php
/**
 * Блок «Новости»: заголовок со ссылкой на раздел и сетка карточек.
 * Главная и страница новости («Другие новости»).
 *
 * @var array $args {
 *     @type WP_Post[] $news  Новости. Пусто — блок не выводится.
 *     @type string    $title Заголовок, по умолчанию «Новости».
 *     @type string    $id    id заголовка.
 *     @type string    $lead  Пояснение. Необязательно.
 *     @type string    $class Доп. класс секции.
 * }
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'news'  => array(),
		'title' => __( 'Новости', 'blikplus' ),
		'id'    => 'news-title',
		'lead'  => '',
		'class' => '',
	)
);

if ( ! $args['news'] ) {
	return;
}
?>
<section class="<?php echo esc_attr( trim( 'section ' . $args['class'] ) ); ?>" aria-labelledby="<?php echo esc_attr( $args['id'] ); ?>">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'title' => $args['title'],
				'id'    => $args['id'],
				'lead'  => $args['lead'],
				'link'  => array(
					'url'   => (string) get_post_type_archive_link( 'blik_news' ),
					'label' => __( 'Все новости', 'blikplus' ),
				),
			)
		);
		?>
		<ul class="grid grid--<?php echo esc_attr( (string) min( 4, max( 2, count( $args['news'] ) ) ) ); ?>" role="list" data-reveal="stagger">
			<?php foreach ( $args['news'] as $item ) : ?>
				<li>
					<?php
					get_template_part(
						'template-parts/cards/news',
						null,
						array(
							'url'   => (string) get_permalink( $item ),
							'title' => get_the_title( $item ),
							'date'  => get_the_date( 'Y-m-d', $item ),
						)
					);
					?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
