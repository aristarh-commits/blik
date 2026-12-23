<?php
/**
 * Карточка проекта: фото (или заглушка), теги отрасли, название, параметры.
 *
 * @var array $args {
 *     @type string   $url      Ссылка на страницу проекта.
 *     @type string   $title    Название объекта.
 *     @type int|null $image_id ID картинки из медиатеки; без фото — заглушка с line-art.
 *     @type string   $art      line-art для заглушки, по умолчанию art-substation.
 *     @type string   $voltage  Напряжение крупно на заглушке: «110/10 кВ». Необязательно.
 *     @type string[] $tags     Теги: отрасль, класс напряжения.
 *     @type string[] $meta     Короткие параметры: «110/10 кВ», «2018», «Астраханская обл.».
 *     @type string   $heading  Тег заголовка, по умолчанию h3.
 *     @type bool     $wide     Крупная карточка сетки (blikplus_grid_wide()): фото нужно вдвое шире.
 * }
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'url'      => '',
		'title'    => '',
		'image_id' => null,
		'art'      => 'art-substation',
		'voltage'  => '',
		'tags'     => array(),
		'meta'     => array(),
		'heading'  => 'h3',
		'wide'     => false,
	)
);

$heading = in_array( $args['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';

// На рисунке напряжение уже написано крупно — в метках и параметрах его не повторяем.
if ( ! $args['image_id'] && $args['voltage'] ) {
	$args['tags'] = array_slice( $args['tags'], 0, 1 );
	$args['meta'] = array_values( array_diff( $args['meta'], array( $args['voltage'] ) ) );
}
?>
<a class="card-project" href="<?php echo esc_url( $args['url'] ); ?>">
	<div class="card-project__media">
		<?php if ( $args['image_id'] ) : ?>
			<?php
			echo wp_get_attachment_image(
				(int) $args['image_id'],
				'large',
				false,
				array(
					'alt'     => '',
					'loading' => 'lazy',
					'sizes'   => $args['wide'] ? '(min-width: 768px) 50vw, 100vw' : '(min-width: 1280px) 25vw, (min-width: 768px) 50vw, 100vw',
				)
			);
			?>
		<?php else : ?>
			<div class="placeholder">
				<?php echo blikplus_icon( $args['art'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
				<?php if ( $args['voltage'] ) : ?>
					<span class="placeholder__mark" aria-hidden="true"><?php echo blikplus_text( $args['voltage'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( $args['tags'] ) : ?>
			<ul class="tag-list card-project__tags">
				<?php foreach ( $args['tags'] as $tag_index => $tag ) : ?>
					<li class="tag<?php echo $tag_index > 0 ? ' tag--light' : ''; ?>"><?php echo blikplus_caps( (string) $tag ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<span class="card-project__go" aria-hidden="true"><?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?></span>
	</div>

	<div class="card-project__body">
		<<?php echo esc_html( $heading ); ?> class="card-project__title"<?php echo blikplus_fit( $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php echo blikplus_caps( $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></<?php echo esc_html( $heading ); ?>>
		<?php if ( $args['meta'] ) : ?>
			<ul class="card-project__meta">
				<?php foreach ( $args['meta'] as $meta ) : ?>
					<li><?php echo blikplus_text( $meta ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</a>
