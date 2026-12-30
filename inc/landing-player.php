<?php
/** Reuse the portfolio player; source resolution starts only after a visitor clicks. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action('rest_api_init',static function(){
	register_rest_route('fahar/v1','/media-player',array(
		'methods'=>'GET','permission_callback'=>'__return_true',
		'args'=>array('hash'=>array('type'=>'string','default'=>'','validate_callback'=>static function($value){return $value==='' || (bool)preg_match('/^[A-Za-z0-9]{3,32}$/D',$value);}), 'src'=>array('type'=>'string','default'=>''), 'title'=>array('type'=>'string','default'=>'')),
		'callback'=>static function($request){
			$hash=$request->get_param('hash');$src=esc_url_raw($request->get_param('src'));$title=mb_substr(sanitize_text_field($request->get_param('title')),0,200);
			$player=array('sources'=>array(),'poster'=>'','duration'=>0,'embed'=>'','url'=>'');
			if($hash){
				$player['url']='https://www.aparat.com/v/'.$hash;
				$player['embed']='https://www.aparat.com/video/video/embed/videohash/'.$hash.'/vt/frame';
				// Reuse the watch-page resolver and its cache. Refresh signed URLs at most once per minute.
				$throttle='fahar_inline_refresh_'.$hash;$fresh=(bool)$request->get_param('fresh') && !get_transient($throttle);
				if($fresh){set_transient($throttle,1,MINUTE_IN_SECONDS);}
				$resolved=fahar_theme_get_aparat_video($hash,$fresh);
				if($resolved){$player=array_merge($player,$resolved);}
				if($player['poster']){$posters=get_option('fahar_theme_video_posters',array());if(($posters[$hash]??'')!==$player['poster']){$posters[$hash]=$player['poster'];update_option('fahar_theme_video_posters',array_slice($posters,-512,null,true),false);}}
			}else{
				$uploads=wp_upload_dir();$base=trailingslashit($uploads['baseurl']);
				if(!$src || strpos($src,$base)!==0 || !preg_match('~\.(mp4|m4v|webm|ogv)(?:\?.*)?$~i',$src)){
					return new WP_Error('invalid_media',__('ویدیو معتبر نیست.','fahar-theme-child'),array('status'=>400));
				}
				$player['url']=$src;$player['sources']=array(array('url'=>$src,'height'=>0,'size'=>''));
			}
			if($request->get_param('poster')){return rest_ensure_response(array('poster'=>$player['poster']));}
			if(!$title){$title=__('پخش ویدیو','fahar-theme-child');}
			$query=$hash?array('hash'=>$hash):array('src'=>$src);
			$config=array('title'=>$title,'url'=>$player['url'],'sources'=>$player['sources'],'embed'=>$player['embed'],'duration'=>$player['duration'],'inline'=>true,'refresh'=>add_query_arg(array_merge($query,array('fresh'=>1)),rest_url('fahar/v1/media-player')));
			ob_start();get_template_part('template-parts/portfolio/player',null,array('player'=>$player,'title'=>$title,'config'=>$config));$html=ob_get_clean();
			$response=rest_ensure_response(array('html'=>$html,'config'=>$config,'sources'=>$player['sources']));
			$response->header('Cache-Control','no-store');return $response;
		},
	));
});

/** Turn consecutive media blocks and their captions into an RTL scroll-snap carousel. */
function fahar_theme_landing_video_carousel($html){
	if(!fahar_theme_components_enabled() || strpos($html,'data-fahar-media')===false || strpos($html,'data-fahar-video-carousel')!==false){return $html;}
	$dom=fahar_theme_landing_load_dom($html);if(!$dom){return $html;}$root=$dom->documentElement;
	$run=array();$count=0;$changed=false;
	$flush=static function()use(&$run,&$count,&$changed,$dom,$root){
		if($count>=2){
			$changed=true;
			$carousel=$dom->createElement('div');$carousel->setAttribute('class','fahar-video-carousel');$carousel->setAttribute('data-fahar-video-carousel','');$carousel->setAttribute('role','region');$carousel->setAttribute('aria-roledescription','carousel');$carousel->setAttribute('aria-label',__('نمونه ویدیوها','fahar-theme-child'));
			$track=$dom->createElement('div');$track->setAttribute('class','fahar-video-carousel__track');$track->setAttribute('data-fahar-video-track','');$track->setAttribute('tabindex','0');$track->setAttribute('aria-label',__('ویدیوها؛ برای مشاهده بیشتر پیمایش کنید','fahar-theme-child'));
			$root->insertBefore($carousel,$run[0]);$carousel->appendChild($track);$card=null;
			foreach($run as $entry){
				if($entry->tagName!=='p'){$card=$dom->createElement('article');$card->setAttribute('class','fahar-video-carousel__card');$track->appendChild($card);}
				if($card){$card->appendChild($entry);}
			}
			$nav=$dom->createElement('div');$nav->setAttribute('class','fahar-video-carousel__nav');
			foreach(array('prev'=>__('ویدیوی قبلی','fahar-theme-child'),'next'=>__('ویدیوی بعدی','fahar-theme-child')) as $direction=>$label){$button=$dom->createElement('button');$button->setAttribute('type','button');$button->setAttribute('data-fahar-carousel-'.$direction,'');$button->setAttribute('aria-label',$label);$svg=$dom->createElementNS('http://www.w3.org/2000/svg','svg');$svg->setAttribute('viewBox','0 0 24 24');$svg->setAttribute('aria-hidden','true');$path=$dom->createElementNS('http://www.w3.org/2000/svg','path');$path->setAttribute('d',$direction==='next'?'M15 6l-6 6 6 6':'M9 6l6 6-6 6');$svg->appendChild($path);$button->appendChild($svg);$nav->appendChild($button);}
			$status=$dom->createElement('span');$status->setAttribute('data-fahar-carousel-status','');$status->setAttribute('aria-live','polite');$nav->appendChild($status);$carousel->appendChild($nav);
		}
		$run=array();$count=0;
	};
	foreach(iterator_to_array($root->childNodes) as $node){
		if(!$node instanceof DOMElement){continue;}
		$is_media=$node->hasAttribute('data-fahar-media') || (new DOMXPath($dom))->query('.//*[@data-fahar-media]',$node)->length>0;
		if($is_media){$run[]=$node;$count++;}elseif($node->tagName==='p' && $count){$run[]=$node;}else{$flush();}
	}
	$flush();return $changed?$dom->saveHTML($root):$html;
}
add_filter('render_block_core/group','fahar_theme_landing_video_carousel',60);

/** Keep existing videos below the opening section on non-video service pages. */
function fahar_theme_landing_separate_hero_video( $html ) {
	if ( ! fahar_theme_is_block_landing() || 'video' === fahar_theme_get_post_family( get_queried_object_id() ) ) {
		return $html;
	}

	if ( false === strpos( $html, 'data-fahar-media' ) || ! preg_match( '/\bfahar-section--(?:intro|hero)\b/', $html ) ) {
		return $html;
	}

	$doc = fahar_theme_landing_load_dom( '<div>' . $html . '</div>' );
	if ( ! $doc ) {
		return $html;
	}

	$wrapper = $doc->documentElement;
	$xpath   = new DOMXPath( $doc );
	$hero    = $xpath->query( './*[1][contains(concat(" ",normalize-space(@class)," ")," fahar-section--intro ") or contains(concat(" ",normalize-space(@class)," ")," fahar-section--hero ")]', $wrapper )->item( 0 );
	if ( ! $hero || ! $xpath->query( './/h1', $hero )->length ) {
		return $html;
	}

	$media = $xpath->query( './/*[@data-fahar-video-carousel] | .//figure[.//*[@data-fahar-media] and not(ancestor::*[@data-fahar-video-carousel])]', $hero );
	if ( ! $media->length ) {
		return $html;
	}

	$section = $doc->createElement( 'section' );
	$section->setAttribute( 'class', 'wp-block-group fahar-section fahar-section--media fahar-section--hero-videos' );
	$section->setAttribute( 'aria-label', __( 'ویدیوهای این صفحه', 'fahar-theme-child' ) );
	foreach ( iterator_to_array( $media ) as $item ) {
		$section->appendChild( $item );
	}

	$wrapper->insertBefore( $section, $hero->nextSibling );
	$output = '';
	foreach ( $wrapper->childNodes as $node ) {
		$output .= $doc->saveHTML( $node );
	}
	return $output;
}
add_filter( 'render_block_core/group', 'fahar_theme_landing_separate_hero_video', 90 );
