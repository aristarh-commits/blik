<?php
/**
 * Шапка внутренней страницы: графитовая полоса на всю ширину с чертёжной сеткой —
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
 *     @type string   $scene   Файл рисунка-сцены из assets/img (например, broken-line.svg) вместо line-art. Необязательно.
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
		'scene'   => '',
		'view'    => '',
	)
);

$tag   = in_array( $args['tag'], array( 'h1', 'h2', 'p' ), true ) ? $args['tag'] : 'h1';
$scene = $args['scene'] ? BLIKPLUS_DIR . '/assets/img/' . basename( (string) $args['scene'] ) : '';
$scene = $scene && is_readable( $scene ) && str_ends_with( $scene, '.svg' ) ? $scene : '';

// Крупный план живого знака справа; тогда рисунок-line-art не нужен.
$view = $args['view'] ? blikplus_landscape_view( (string) $args['view'], 'page-head__view' ) : '';
if ( $view ) {
	$args['art'] = '';
}
?>
<div class="page-head theme-dark blueprint<?php echo $view ? ' page-head--view' : ''; ?>" data-storm="0.8">
<?php echo $view; // phpcs:ignore WordPress.Security.EscapeOutput -- разметка собрана в blikplus_landscape_view(). ?>
<div class="container">
	<?php if ( $args['crumbs'] ) : ?>
		<nav class="breadcrumbs" aria-label="<?php esc_attr_e( 'Хлебные крошки', 'blikplus' ); ?>">
			<ol>
				<?php foreach ( $args['crumbs'] as $crumb ) : ?>
					<li>
						<?php if ( ! empty( $crumb['url'] ) ) : ?>
							<a href="<?php echo esc_url( $crumb['url'] ); ?>"><?php echo esc_html( $crumb['title'] ); ?></a>
						<?php else : ?>
							<span aria-current="page"><?php echo esc_html( $crumb['title'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</nav>
	<?php endif; ?>

	<div class="page-head__body<?php echo $scene ? ' page-head__body--scene' : ( $args['art'] ? ' page-head__body--art' : '' ); ?>">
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
			<<?php echo esc_html( $tag ); ?> class="h1 page-head__title"><?php echo blikplus_caps( (string) $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></<?php echo esc_html( $tag ); ?>>
			<?php if ( $args['lead'] ) : ?>
				<p class="lead page-head__lead"><?php echo esc_html( $args['lead'] ); ?></p>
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
		</div>
		<?php
		if ( $scene ) {
			// Свой SVG из темы: без скриптов, только линии.
			echo file_get_contents( $scene ); // phpcs:ignore WordPress.Security.EscapeOutput, WordPress.WP.AlternativeFunctions
		} elseif ( $args['art'] ) {
			echo blikplus_icon( $args['art'], 'page-head__art' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG.
		}
		?>
	</div>
</div>
</div>
