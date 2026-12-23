<?php
/**
 * Раздел «Проекты» (/projects/): фильтр по отрасли и классу напряжения
 * (обычные ссылки, см. inc/archive.php), счётчик и сетка карточек.
 * Ссылки «Все проекты отрасли», регионы с «О компании» и виды работ
 * приходят сюда с теми же параметрами.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$blikplus_filters = blikplus_project_filters();
$blikplus_options = blikplus_project_filter_options();
$blikplus_labels  = blikplus_project_filter_keys();
$blikplus_found   = (int) $GLOBALS['wp_query']->found_posts;

// Фильтр стоит в шапке рядом с картой: выбранное условие зажигает на ней свои регионы.
$blikplus_map = blikplus_holo_map();
ob_start();
?>
<nav class="filter" id="filter" aria-labelledby="filter-title">
	<h2 class="screen-reader-text" id="filter-title"><?php esc_html_e( 'Фильтр проектов', 'blikplus' ); ?></h2>

	<?php foreach ( array( 'industry', 'voltage' ) as $blikplus_key ) : ?>
		<?php if ( count( $blikplus_options[ $blikplus_key ] ) > 1 ) : ?>
			<div class="filter__group">
				<p class="filter__label" id="filter-<?php echo esc_attr( $blikplus_key ); ?>"><?php echo esc_html( $blikplus_labels[ $blikplus_key ] ); ?></p>
				<ul class="cluster filter__chips" role="list" aria-labelledby="filter-<?php echo esc_attr( $blikplus_key ); ?>">
					<li>
						<a class="chip" data-regions="<?php echo esc_attr( blikplus_filter_region_keys( $blikplus_key ) ); ?>" href="<?php echo esc_url( blikplus_project_filter_url( $blikplus_key ) ); ?>"<?php echo isset( $blikplus_filters[ $blikplus_key ] ) ? '' : ' aria-current="true"'; ?>>
							<?php esc_html_e( 'Все', 'blikplus' ); ?>
						</a>
					</li>
					<?php foreach ( $blikplus_options[ $blikplus_key ] as $blikplus_value => $blikplus_label ) : ?>
						<li>
							<a class="chip" data-regions="<?php echo esc_attr( blikplus_filter_region_keys( $blikplus_key, (string) $blikplus_value ) ); ?>" href="<?php echo esc_url( blikplus_project_filter_url( $blikplus_key, (string) $blikplus_value ) ); ?>"<?php echo ( $blikplus_filters[ $blikplus_key ] ?? null ) === (string) $blikplus_value ? ' aria-current="true"' : ''; ?>>
								<?php echo esc_html( $blikplus_label ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	<?php endforeach; ?>

	<?php
	// Регион и вид работ выбираются ссылками с других страниц — показываем их здесь, чтобы фильтр можно было снять.
	$blikplus_extra = array_intersect_key( $blikplus_filters, array_flip( array( 'region', 'service' ) ) );
	if ( $blikplus_extra ) :
		?>
		<ul class="cluster filter__active" role="list">
			<?php foreach ( $blikplus_extra as $blikplus_key => $blikplus_value ) : ?>
				<li>
					<a class="chip" href="<?php echo esc_url( blikplus_project_filter_url( $blikplus_key ) ); ?>" aria-current="true">
						<?php echo esc_html( $blikplus_labels[ $blikplus_key ] . ': ' . blikplus_project_filter_label( $blikplus_key, $blikplus_value ) ); ?>
						<?php echo blikplus_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
						<span class="screen-reader-text"><?php esc_html_e( '— снять фильтр', 'blikplus' ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</nav>
<?php
$blikplus_nav = (string) ob_get_clean();

get_template_part(
	'template-parts/components/page-head',
	null,
	array(
		'crumbs' => blikplus_breadcrumbs(),
		'title'  => post_type_archive_title( '', false ),
		'lead'   => blikplus_archive_lead( 'blik_project' ),
		'holo'   => $blikplus_map ? blikplus_holo( 'map', 'page-head__view', array( 'map' => $blikplus_map ) ) : '',
		'after'  => $blikplus_nav,
	)
);
?>

<section class="section section--surface projects-list" aria-labelledby="filter-title">
	<div class="container">
		<p class="filter__count" role="status">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: число, 2: «проект/проекта/проектов» */
					__( 'Найдено: %1$d %2$s', 'blikplus' ),
					$blikplus_found,
					blikplus_plural( $blikplus_found, 'проект', 'проекта', 'проектов' )
				)
			);
			?>
			<?php if ( $blikplus_filters ) : ?>
				<a class="filter__reset" href="<?php echo esc_url( get_post_type_archive_link( 'blik_project' ) . '#filter' ); ?>"><?php esc_html_e( 'Сбросить фильтр', 'blikplus' ); ?></a>
			<?php endif; ?>
		</p>

		<?php if ( have_posts() ) : ?>
			<ul class="grid grid--cards" role="list" data-reveal="stagger">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<li><?php get_template_part( 'template-parts/cards/project', null, blikplus_project_card( get_post() ) + array( 'heading' => 'h2', 'wide' => blikplus_grid_wide( $GLOBALS['wp_query']->current_post, $GLOBALS['wp_query']->post_count ) ) ); ?></li>
				<?php endwhile; ?>
			</ul>
			<?php blikplus_pagination(); ?>
		<?php else : ?>
			<div class="empty">
				<p class="h4"><?php esc_html_e( 'Таких проектов пока нет', 'blikplus' ); ?></p>
				<p><?php esc_html_e( 'Снимите часть условий или посмотрите все проекты.', 'blikplus' ); ?></p>
				<a class="btn" href="<?php echo esc_url( get_post_type_archive_link( 'blik_project' ) . '#filter' ); ?>"><?php esc_html_e( 'Все проекты', 'blikplus' ); ?></a>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_template_part( 'template-parts/sections/cta' );

get_footer();
