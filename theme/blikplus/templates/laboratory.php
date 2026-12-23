<?php
/**
 * Template Name: Электролаборатория
 *
 * По шаблону «Лаборатории» эталона: лид → цифры → текст и свидетельства →
 * виды испытаний 01–06 → приборы → CTA «Заказать испытания».
 * Цифры и виды испытаний — поля этой страницы; свидетельства — «Документы»
 * (категория «Электролаборатория»); приборы — «Приборы ЭТЛ».
 */

defined( 'ABSPATH' ) || exit;

get_header();

$blikplus_num     = 0;
$blikplus_testing = get_page_by_path( 'testing', OBJECT, 'blik_service' );

while ( have_posts() ) :
	the_post();

	$blikplus_stats      = (array) blikplus_meta( 'stats' );
	$blikplus_directions = (array) blikplus_meta( 'directions' );
	$blikplus_docs       = blikplus_documents( array( 'category' => 'lab' ) );

	get_template_part(
		'template-parts/components/page-head',
		null,
		array(
			'crumbs' => blikplus_breadcrumbs(),
			'title'  => get_the_title(),
			'lead'   => has_excerpt() ? get_the_excerpt() : '',
			'button' => true,
			'holo'   => blikplus_holo( 'laboratory', 'page-head__view' ),
		)
	);

	if ( $blikplus_stats ) :
		?>
		<section class="section section--line section--tight" aria-label="<?php esc_attr_e( 'Лаборатория в цифрах', 'blikplus' ); ?>">
			<div class="container">
				<?php get_template_part( 'template-parts/components/stats', null, array( 'items' => $blikplus_stats ) ); ?>
			</div>
		</section>
		<?php
	endif;

	if ( get_the_content() || $blikplus_docs ) :
		?>
		<section class="section section--surface" aria-labelledby="lab-docs-title">
			<div class="container split">
				<div class="split__main">
					<?php
					get_template_part(
						'template-parts/components/section-head',
						null,
						array(
							'num'   => sprintf( '%02d', ++$blikplus_num ),
							'title' => __( 'О лаборатории', 'blikplus' ),
							'id'    => 'lab-docs-title',
						)
					);
					?>
					<div class="prose"><?php the_content(); ?></div>
					<?php if ( $blikplus_testing && 'publish' === $blikplus_testing->post_status ) : ?>
						<p class="split__link">
							<a class="link-arrow" href="<?php echo esc_url( (string) get_permalink( $blikplus_testing ) ); ?>">
								<?php echo esc_html( get_the_title( $blikplus_testing ) ); ?>
								<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
							</a>
						</p>
					<?php endif; ?>
				</div>
				<?php if ( $blikplus_docs ) : ?>
					<div class="split__aside">
						<h3 class="h4 split__title"><?php esc_html_e( 'Свидетельства', 'blikplus' ); ?></h3>
						<ul class="stack" role="list">
							<?php foreach ( $blikplus_docs as $blikplus_doc ) : ?>
								<li><?php get_template_part( 'template-parts/cards/document', null, blikplus_document_card( $blikplus_doc ) ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</div>
		</section>
		<?php
	endif;

	if ( $blikplus_directions ) :
		?>
		<section class="section section--dark" aria-labelledby="lab-directions-title">
			<div class="container">
				<?php
				get_template_part(
					'template-parts/components/section-head',
					null,
					array(
						'num'   => sprintf( '%02d', ++$blikplus_num ),
						'title' => __( 'Виды испытаний', 'blikplus' ),
						'id'    => 'lab-directions-title',
					)
				);
				get_template_part( 'template-parts/components/features', null, array( 'items' => $blikplus_directions ) );
				?>
			</div>
		</section>
		<?php
	endif;
endwhile;

$blikplus_devices = blikplus_devices();
// Колонка «Поверка» — только если хотя бы у одного прибора указана дата.
$blikplus_dated = array_filter( $blikplus_devices, static fn( WP_Post $device ): bool => '' !== (string) blikplus_meta( 'verified_until', $device ) );
if ( $blikplus_devices ) :
	?>
	<section class="section" aria-labelledby="lab-devices-title">
		<div class="container">
			<?php
			get_template_part(
				'template-parts/components/section-head',
				null,
				array(
					'num'   => sprintf( '%02d', ++$blikplus_num ),
					'title' => __( 'Приборы', 'blikplus' ),
					'id'    => 'lab-devices-title',
					'lead'  => __( 'Основное измерительное и испытательное оборудование.', 'blikplus' ),
				)
			);
			?>
			<table class="spec devices">
				<caption class="screen-reader-text"><?php esc_html_e( 'Приборы электролаборатории', 'blikplus' ); ?></caption>
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Прибор', 'blikplus' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Назначение', 'blikplus' ); ?></th>
						<?php if ( $blikplus_dated ) : ?>
							<th scope="col"><?php esc_html_e( 'Поверка', 'blikplus' ); ?></th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $blikplus_devices as $blikplus_device ) : ?>
						<?php $blikplus_until = (string) blikplus_meta( 'verified_until', $blikplus_device ); ?>
						<tr>
							<th scope="row"><?php echo esc_html( get_the_title( $blikplus_device ) ); ?></th>
							<td><?php echo esc_html( (string) blikplus_meta( 'purpose', $blikplus_device ) ); ?></td>
							<?php if ( $blikplus_dated ) : ?>
							<td>
								<?php if ( $blikplus_until ) : ?>
									<span class="status status--valid">
										<?php
										/* translators: %s: дата */
										printf( esc_html__( 'до %s', 'blikplus' ), esc_html( blikplus_format_date( $blikplus_until ) ) );
										?>
									</span>
								<?php else : ?>
									<span class="text-muted">—</span>
								<?php endif; ?>
							</td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>
<?php endif; ?>

<?php
get_template_part(
	'template-parts/sections/cta',
	null,
	array(
		'title'    => __( 'Заказать испытания', 'blikplus' ),
		'subtitle' => __( 'в электролаборатории «Блик+»', 'blikplus' ),
	)
);

get_footer();
