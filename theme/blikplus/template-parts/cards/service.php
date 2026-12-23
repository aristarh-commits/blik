<?php
/**
 * Карточка вида работ (для тёмного фона): номер, line-art, название, подразделы.
 *
 * @var array $args {
 *     @type string $num   «01».
 *     @type string $title Название.
 *     @type string $url   Ссылка на страницу вида работ.
 *     @type string $art   Имя line-art иконки.
 *     @type string $text  Короткое описание. Необязательно.
 *     @type array  $items Подразделы: [ [ 'title' => ..., 'url' => ... ], ... ]. Необязательно.
 *     @type string $tag   Уровень заголовка: h3 (в блоке с заголовком h2, по умолчанию) или h2 (сразу под h1 страницы).
 * }
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'num'   => '',
		'title' => '',
		'url'   => '',
		'art'   => '',
		'text'  => '',
		'items' => array(),
		'tag'   => 'h3',
	)
);
$tag  = 'h2' === $args['tag'] ? 'h2' : 'h3';
?>
<article class="card-service">
	<div class="card-service__top">
		<span class="card-service__num" aria-hidden="true"><?php echo esc_html( $args['num'] ); ?></span>
		<?php
		if ( $args['art'] ) {
			echo blikplus_icon( $args['art'], 'card-service__art' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG.
		}
		?>
	</div>

	<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput -- h2 или h3. ?> class="card-service__title"<?php echo blikplus_fit( (string) $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>>
		<a class="card-service__link" href="<?php echo esc_url( $args['url'] ); ?>"><?php echo blikplus_caps( (string) $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></a>
	</<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>

	<?php if ( $args['text'] ) : ?>
		<p class="card-service__text"><?php echo blikplus_text( $args['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
	<?php endif; ?>

	<?php if ( $args['items'] ) : ?>
		<ul class="card-service__list">
			<?php foreach ( $args['items'] as $sub ) : ?>
				<li>
					<a href="<?php echo esc_url( $sub['url'] ); ?>">
						<?php echo blikplus_text( $sub['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?>
						<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</article>
