<?php
/**
 * Главная, блок 7: проекты — до четырёх карточек (отмеченные «Показывать
 * на главной», затем последние).
 */

defined( 'ABSPATH' ) || exit;

get_template_part(
	'template-parts/sections/projects',
	null,
	array(
		'projects' => blikplus_home_projects( 4 ),
		'id'       => 'home-projects-title',
		'lead'     => (string) blikplus_home( 'projects_lead' ),
		'dark'     => true,
		'class'    => 'home-projects',
	)
);
