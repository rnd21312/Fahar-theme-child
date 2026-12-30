<?php
/** Reusable facade using the theme's own tokens and the original player. */
if(!defined('ABSPATH')){exit;}$args=wp_parse_args($args,array('markup'=>'','poster'=>'','source'=>''));
$hash=fahar_theme_get_aparat_hash($args['source']);
if(!$args['poster'] && $hash){$posters=get_option('fahar_theme_video_posters',array());$args['poster']=$posters[$hash]??'';}
?>
<div class="fahar-media fahar-main fahar-watch fahar-inline-player" data-fahar-media data-fahar-player-endpoint="<?php echo esc_url(rest_url('fahar/v1/media-player')); ?>">
<?php get_template_part('template-parts/portfolio/player',null,array('deferred'=>true,'title'=>__('پخش ویدیو','fahar-theme-child'),'config'=>array(),'player'=>array('sources'=>array(),'poster'=>$args['poster'],'embed'=>'','url'=>$args['source'],'duration'=>0))); ?>
<template data-fahar-player><?php echo $args['markup']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Existing authored player HTML. ?></template>
</div>
