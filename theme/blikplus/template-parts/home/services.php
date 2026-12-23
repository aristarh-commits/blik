<?php
/**
 * Главная, блок 2: «Полный цикл на одной схеме». Слева — виды работ 01–05,
 * справа — однолинейная схема: проект → линия → подстанция → ЗРУ → испытания.
 * Наведение (или фокус) на вид работ подсвечивает его участок схемы; без
 * наведения схема сама проходит участки по очереди (main.js, раздел 8).
 *
 * Участок схемы связан с видом работ по ярлыку записи (slug): design,
 * power-lines, substations, electrical-installation, testing. Вид работ
 * с другим ярлыком просто стоит в списке без подсветки.
 *
 * Карточки — из раздела «Виды работ» по полю «Порядок».
 */

defined( 'ABSPATH' ) || exit;

$services = blikplus_services();
if ( ! $services ) {
	return;
}
?>
<section class="section home-cycle theme-dark" aria-labelledby="home-services-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'eyebrow' => __( 'Полный цикл — один подрядчик', 'blikplus' ),
				'title'   => __( 'Виды работ', 'blikplus' ),
				'id'      => 'home-services-title',
				'lead'    => (string) blikplus_home( 'services_lead' ),
				'link'    => array(
					'url'   => (string) get_post_type_archive_link( 'blik_service' ),
					'label' => __( 'Все виды работ', 'blikplus' ),
				),
			)
		);
		?>
		<div class="cycle" data-cycle>
			<ol class="cycle__list">
				<?php foreach ( $services as $index => $service ) : ?>
					<li class="cycle__row" data-zone="<?php echo esc_attr( $service->post_name ); ?>">
						<span class="cycle__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $index + 1 ) ); ?></span>
						<div class="cycle__body">
							<h3 class="cycle__title"<?php echo blikplus_fit( get_the_title( $service ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>>
								<a class="cycle__link" href="<?php echo esc_url( (string) get_permalink( $service ) ); ?>"><?php echo blikplus_caps( get_the_title( $service ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></a>
							</h3>
							<p class="cycle__text"><?php echo blikplus_text( get_the_excerpt( $service ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
						</div>
						<span class="cycle__go" aria-hidden="true"><?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?></span>
					</li>
				<?php endforeach; ?>
			</ol>

			<figure class="cycle__figure" aria-hidden="true">
				<svg class="scheme" viewBox="0 0 640 520" fill="none" stroke="currentColor" focusable="false">
					<defs>
						<filter id="scheme-glow" x="-20%" y="-20%" width="140%" height="140%">
							<feGaussianBlur stdDeviation="3" result="blur"/>
							<feMerge>
								<feMergeNode in="blur"/>
								<feMergeNode in="SourceGraphic"/>
							</feMerge>
						</filter>
					</defs>

					<g class="scheme__zone" data-zone="design">
						<rect x="28" y="34" width="196" height="140"/>
						<rect class="thin" x="40" y="40" width="178" height="128"/>
						<path class="thin" d="M138 140H218M138 154H218M166 140V168M194 140V168"/>
						<circle cx="80" cy="70" r="9"/>
						<circle cx="80" cy="82" r="9"/>
						<path d="M80 50V61M80 91V104M56 104H124M64 104V124M96 104V124M124 104V124"/>
						<path class="thin" d="M60 124l4 6 4-6M92 124l4 6 4-6M120 124l4 6 4-6"/>
						<rect class="thin" x="150" y="58" width="56" height="40"/>
						<path class="thin" d="M150 70l12-12M150 82l24-24M150 94l36-36M158 98l40-40M170 98l36-36M182 98l24-24M194 98l12-12"/>
						<path class="thin" d="M150 112H206M150 108V116M206 108V116"/>
						<text x="28" y="198">ПРОЕКТ · РД</text>
					</g>

					<g class="scheme__zone" data-zone="power-lines">
						<path d="M572 160L584 44H596L608 160M572 160L604.9 130L578.2 100L598.9 72M608 160L575.1 130L601.8 100L581.1 72M558 58H622M564 84H616M584 44L590 34L596 44"/>
						<path d="M427 160L439 44H451L463 160M427 160L459.9 130L433.2 100L453.9 72M463 160L430.1 130L456.8 100L436.1 72M413 58H477M419 84H471M439 44L445 34L451 44"/>
						<path class="thin" d="M558 58v10M622 58v10M564 84v10M616 84v10M413 58v10M477 58v10M419 84v10M471 84v10M564 160H616M419 160H471"/>
						<path d="M558 68Q517.5 90 477 68M564 94Q517.5 116 471 94M622 68Q631 75 640 75M616 94Q628 100 640 101"/>
						<path class="thin" d="M590 34Q517.5 46 445 34"/>
						<text x="487" y="150">ВЛ 110 кВ</text>
					</g>

					<g class="scheme__zone" data-zone="substations">
						<path d="M477 68C492 120 470 190 445 214"/>
						<path d="M415 268V206M475 268V206M409 214H481M445 214V236L457 254M439 258H451M445 258V272M445 288V300M445 358V392"/>
						<rect x="437" y="272" width="16" height="16"/>
						<circle cx="445" cy="317" r="17"/>
						<circle cx="445" cy="341" r="17"/>
						<rect class="thin dash" x="392" y="196" width="106" height="176"/>
						<text x="510" y="232">ПС 110/10 кВ</text>
					</g>

					<g class="scheme__zone" data-zone="electrical-installation">
						<path class="bus" d="M250 392H630"/>
						<path d="M290 392V410M290 422V462M365 392V410M365 422V462M525 392V410M525 422V462M600 392V410M600 422V462"/>
						<path class="thin" d="M285 454l5 10 5-10M360 454l5 10 5-10M520 454l5 10 5-10M595 454l5 10 5-10"/>
						<rect x="284" y="410" width="12" height="12"/>
						<rect x="359" y="410" width="12" height="12"/>
						<rect x="519" y="410" width="12" height="12"/>
						<rect x="594" y="410" width="12" height="12"/>
						<g class="scheme__nodes">
							<circle cx="290" cy="392" r="3"/>
							<circle cx="365" cy="392" r="3"/>
							<circle cx="445" cy="392" r="3"/>
							<circle cx="525" cy="392" r="3"/>
							<circle cx="600" cy="392" r="3"/>
						</g>
						<text x="250" y="380">ЗРУ 10 кВ</text>
					</g>

					<g class="scheme__zone" data-zone="testing">
						<rect x="36" y="316" width="156" height="112" rx="3"/>
						<rect class="thin" x="50" y="330" width="128" height="54"/>
						<path class="thin dash" d="M50 357H178"/>
						<clipPath id="scheme-screen"><rect x="52" y="332" width="124" height="50"/></clipPath>
						<g clip-path="url(#scheme-screen)"><path class="scheme__wave" d="M42 357q7-16 14 0t14 0 14 0 14 0 14 0 14 0 14 0 14 0 14 0 14 0 14 0 14 0"/></g>
						<circle cx="66" cy="406" r="8"/>
						<circle cx="96" cy="406" r="8"/>
						<path class="thin" d="M66 406l4-5M96 406l-4-5"/>
						<circle cx="150" cy="406" r="4"/>
						<circle cx="172" cy="406" r="4"/>
						<path class="thin" d="M150 410V446M140 446H160M144 451H156M148 456H152"/>
						<path class="thin dash" d="M172 402C230 360 330 300 428 317"/>
						<text x="36" y="486">ЭТЛ · ИСПЫТАНИЯ</text>
					</g>

					<path class="scheme__pulse" pathLength="100" filter="url(#scheme-glow)" d="M640 75Q631 75 622 68H558Q517.5 90 477 68C492 120 470 190 445 214V392H525V462"/>
				</svg>
			</figure>
		</div>
	</div>
</section>
