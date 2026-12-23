<?php
/**
 * Главная, блок 8: четыре последние новости.
 */

defined( 'ABSPATH' ) || exit;

get_template_part(
	'template-parts/sections/news',
	null,
	array(
		'news'  => blikplus_latest_news( 4 ),
		'id'    => 'home-news-title',
		'lead'  => (string) blikplus_home( 'news_lead' ),
		'class' => 'home-news',
	)
);
