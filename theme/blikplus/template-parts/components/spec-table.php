<?php
/**
 * Таблица параметров: две колонки, тонкие разделители. На телефоне строки
 * складываются в «название над значением».
 *
 * @var array $args {
 *     @type string $caption Подпись таблицы. Необязательно.
 *     @type array  $rows    [ [ 'Класс напряжения', '110/10 кВ' ], ... ].
 * }
 */

defined( 'ABSPATH' ) || exit;

$rows = $args['rows'] ?? array();
if ( ! $rows ) {
	return;
}
?>
<table class="spec">
	<?php if ( ! empty( $args['caption'] ) ) : ?>
		<caption><?php echo esc_html( $args['caption'] ); ?></caption>
	<?php endif; ?>
	<tbody>
		<?php foreach ( $rows as $row ) : ?>
			<tr>
				<th scope="row"><?php echo esc_html( $row[0] ?? '' ); ?></th>
				<td><?php echo blikplus_text( $row[1] ?? '—' ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
