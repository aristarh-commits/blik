<?php
/**
 * Блок «Проекты»: заголовок со ссылкой на раздел и сетка карточек.
 * Главная, «Виды работ», страница вида работ, карточка проекта.
 *
 * @var array $args {
 *     @type WP_Post[] $projects Проекты. Пусто — блок не выводится.
 *     @type string    $title    Заголовок, по умолчанию «Проекты».
 *     @type string    $id       id заголовка.
 *     @type string    $lead     Пояснение. Необязательно.
 *     @type array     $link     [ 'url' => ..., 'label' => ... ]; по умолчанию «Все проекты».
 *     @type bool      $surface  Серый фон.
 *     @type bool      $dark     Графит с чертёжной сеткой (главная).
 *     @type string    $class    Доп. класс секции.
 * }
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'projects' => array(),
		'title'    => __( 'Проекты', 'blikplus' ),
		'id'       => 'projects-title',
		'lead'     => '',
		'link'     => array(
			'url'   => (string) get_post_type_archive_link( 'blik_project' ),
			'label' => __( 'Все проекты', 'blikplus' ),
		),
		'surface'  => false,
		'dark'     => false,
		'class'    => '',
	)
);

if ( ! $args['projects'] ) {
	return;
}

$classes = 'section';
if ( $args['dark'] ) {
	$classes .= ' theme-dark blueprint';
} elseif ( $args['surface'] ) {
	$classes .= ' section--surface';
}
$classes = trim( $classes . ' ' . $args['class'] );
$columns = min( 4, max( 2, count( $args['projects'] ) ) );
?>
<section class="<?php echo esc_attr( $classes ); ?>" aria-labelledby="<?php echo esc_attr( $args['id'] ); ?>">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'title' => $args['title'],
				'id'    => $args['id'],
				'lead'  => $args['lead'],
				'link'  => $args['link'],
			)
		);
		?>
		<ul class="grid grid--<?php echo esc_attr( (string) $columns ); ?>" role="list" data-reveal="stagger">
			<?php foreach ( $args['projects'] as $project ) : ?>
				<li><?php get_template_part( 'template-parts/cards/project', null, blikplus_project_card( $project ) ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
