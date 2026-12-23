<?php
/**
 * Заголовок раздела: номер «01», заголовок КАПСОМ, справа — лид и ссылка.
 *
 * @var array $args {
 *     @type string $num   Номер раздела, например «01». Необязательно.
 *     @type string $eyebrow Надзаголовок над заголовком. Необязательно.
 *     @type string $title Заголовок; *слово* в звёздочках — цветом акцента.
 *     @type string $tag   Тег заголовка, по умолчанию h2.
 *     @type string $lead  Короткое пояснение. Необязательно.
 *     @type array  $link  [ 'url' => ..., 'label' => ... ]. Необязательно.
 *     @type string $id    id заголовка (для aria-labelledby секции).
 * }
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'num'     => '',
		'eyebrow' => '',
		'title'   => '',
		'tag'     => 'h2',
		'lead'    => '',
		'link'    => array(),
		'id'      => '',
	)
);

$tag = in_array( $args['tag'], array( 'h1', 'h2', 'h3' ), true ) ? $args['tag'] : 'h2';
?>
<header class="section-head" data-reveal>
	<div class="section-head__main">
		<?php if ( $args['num'] ) : ?>
			<span class="section-head__num" aria-hidden="true"><?php echo esc_html( $args['num'] ); ?></span>
		<?php endif; ?>
		<?php if ( $args['eyebrow'] ) : ?>
			<span class="eyebrow section-head__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></span>
		<?php endif; ?>
		<<?php echo esc_html( $tag ); ?> class="h2"<?php echo $args['id'] ? ' id="' . esc_attr( $args['id'] ) . '"' : ''; ?>>
			<?php echo blikplus_accent( $args['title'], false ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_accent(). ?>
		</<?php echo esc_html( $tag ); ?>>
	</div>

	<?php if ( $args['lead'] || $args['link'] ) : ?>
		<div class="section-head__aside">
			<?php if ( $args['lead'] ) : ?>
				<p class="lead"><?php echo esc_html( $args['lead'] ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $args['link']['url'] ) ) : ?>
				<a class="link-arrow" href="<?php echo esc_url( $args['link']['url'] ); ?>">
					<?php echo esc_html( $args['link']['label'] ); ?>
					<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
				</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</header>
