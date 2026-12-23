<?php
/**
 * Шапка внутренней страницы: графитовая полоса на всю ширину —
 * хлебные крошки, H1 КАПСОМ, лид, справа — line-art цветом тока.
 *
 * @var array $args {
 *     @type array  $crumbs Хлебные крошки: [ [ 'title' => ..., 'url' => ... ], ... ]; у последней url пустой.
 *     @type string $title  Заголовок H1.
 *     @type string $lead   Лид. Необязательно.
 *     @type string   $art     Имя line-art иконки (art-substation и т. п.). Необязательно.
 *     @type string   $tag     Тег заголовка, по умолчанию h1 (p — для примеров на витрине).
 *     @type string   $eyebrow Строка над заголовком (дата новости). Необязательно.
 *     @type string   $date    Дата Y-m-d для <time> в строке над заголовком. Необязательно.
 *     @type string[] $tags    Метки под лидом: отрасль, класс напряжения. Необязательно.
 *     @type bool     $button  Кнопка «Запросить расчёт» под лидом.
 *     @type string   $view    Крупный план живого знака справа (blikplus_landscape_view()) вместо line-art. Необязательно.
 *     @type string   $holo    Чертёж под напряжением справа: готовая разметка из blikplus_holo(). Необязательно.
 *     @type int      $photo   Фото справа, которое освещают молнии (ID вложения). Необязательно.
 *     @type string   $after   Готовая разметка под лидом (фильтр проектов). Необязательно.
 * }
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'crumbs' => array(),
		'title'  => '',
		'lead'   => '',
		'art'     => '',
		'tag'     => 'h1',
		'eyebrow' => '',
		'date'    => '',
		'tags'    => array(),
		'button'  => false,
		'view'    => '',
		'holo'    => '',
		'photo'   => 0,
		'after'   => '',
	)
);

$tag = in_array( $args['tag'], array( 'h1', 'h2', 'p' ), true ) ? $args['tag'] : 'h1';

// Справа — крупный план живого знака или чертёж; тогда рисунок-line-art не нужен.
$view = $args['view'] ? blikplus_landscape_view( (string) $args['view'], 'page-head__view' ) : '';
$view = $view ? $view : (string) $args['holo'];
if ( ! $view && $args['photo'] ) {
	$image = wp_get_attachment_image( (int) $args['photo'], 'large', false, array( 'alt' => '', 'loading' => 'eager', 'sizes' => '(min-width: 1024px) 58vw, 100vw' ) );
	$view  = $image ? '<div class="page-head__view page-head__photo" aria-hidden="true">' . $image . '</div>' : '';
}
$kind = $view ? ' page-head--view' . ( $args['holo'] ? ' page-head--holo' : '' ) : '';
if ( $view ) {
	$args['art'] = '';
}
?>
<div class="page-head theme-dark<?php echo esc_attr( $kind ); ?>" data-storm="0.8">
<?php echo $view; // phpcs:ignore WordPress.Security.EscapeOutput -- разметка собрана в blikplus_landscape_view() или blikplus_holo(). ?>
<div class="container">
	<?php if ( $args['crumbs'] ) : ?>
		<nav class="breadcrumbs" aria-label="<?php esc_attr_e( 'Хлебные крошки', 'blikplus' ); ?>">
			<ol>
				<?php foreach ( $args['crumbs'] as $crumb ) : ?>
					<li>
						<?php if ( ! empty( $crumb['url'] ) ) : ?>
							<a href="<?php echo esc_url( $crumb['url'] ); ?>"><?php echo blikplus_text( $crumb['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></a>
						<?php else : ?>
							<span aria-current="page"><?php echo blikplus_text( $crumb['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</nav>
	<?php endif; ?>

	<div class="page-head__body<?php echo $args['art'] ? ' page-head__body--art' : ''; ?>">
		<div class="page-head__main">
			<?php if ( $args['eyebrow'] ) : ?>
				<p class="eyebrow page-head__eyebrow">
					<?php if ( $args['date'] ) : ?>
						<time datetime="<?php echo esc_attr( $args['date'] ); ?>"><?php echo esc_html( $args['eyebrow'] ); ?></time>
					<?php else : ?>
						<?php echo esc_html( $args['eyebrow'] ); ?>
					<?php endif; ?>
				</p>
			<?php endif; ?>
			<<?php echo esc_html( $tag ); ?> class="h1 page-head__title"<?php echo blikplus_fit( (string) $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php echo blikplus_caps( (string) $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></<?php echo esc_html( $tag ); ?>>
			<?php if ( $args['lead'] ) : ?>
				<p class="lead page-head__lead"><?php echo blikplus_text( $args['lead'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
			<?php endif; ?>
			<?php if ( $args['tags'] ) : ?>
				<ul class="tag-list page-head__tags">
					<?php foreach ( $args['tags'] as $tag_index => $tag_label ) : ?>
						<li class="tag<?php echo $tag_index > 0 ? ' tag--outline' : ''; ?>"><?php echo blikplus_caps( (string) $tag_label ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $args['button'] ) : ?>
				<div class="page-head__actions">
					<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/contacts/#request' ) ); ?>" data-modal-open="request">
						<?php esc_html_e( 'Запросить расчёт', 'blikplus' ); ?>
						<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
					</a>
				</div>
			<?php endif; ?>
			<?php echo $args['after']; // phpcs:ignore WordPress.Security.EscapeOutput -- готовая разметка шаблона. ?>
		</div>
		<?php
		if ( $args['art'] ) {
			echo blikplus_icon( $args['art'], 'page-head__art' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG.
		}
		?>
	</div>
</div>
<?php echo $args['holo'] ? blikplus_holo_pause() : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- готовая разметка. ?>
</div>
