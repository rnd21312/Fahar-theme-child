<?php
/** Lightweight components for the existing Fahar theme; no alternative page shell. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function fahar_theme_components_enabled() {
	return !is_admin() && (bool)get_option('fahar_theme_landing_components',false);
}

function fahar_theme_components_assets() {
	if(!fahar_theme_components_enabled()){return;}
	fahar_theme_enqueue_style_asset('landing-components');
	if(fahar_theme_is_block_landing()){fahar_theme_enqueue_style_asset('landing-layout');}
	$post=get_queried_object();
	if(fahar_theme_is_portfolio_item() || ($post instanceof WP_Post && preg_match('~<video|<iframe|aparat\.com|aparat_video_section|fahar/media~i',$post->post_content))){
		fahar_theme_enqueue_component_assets('watch','watch');
	}
	fahar_theme_enqueue_script_asset('media-components');
	static $preview_added=false;
	if(!$preview_added){
		ob_start();get_template_part('template-parts/portfolio/player',null,array('deferred'=>true,'title'=>__('پخش ویدیو','fahar-theme-child'),'config'=>array(),'player'=>array('sources'=>array(),'poster'=>'','embed'=>'','url'=>'','duration'=>0)));$preview=ob_get_clean();
		wp_add_inline_script('fahar-theme-media-components','window.faharDeferredPlayerMarkup='.wp_json_encode($preview).';','before');$preview_added=true;
	}
	// A plain block page with native header and footer needs no Elementor runtime.
	$post=get_queried_object();
	$home_native=is_front_page() && $post instanceof WP_Post && !fahar_theme_is_elementor_post($post->ID) && has_blocks($post->post_content);
	if($home_native){fahar_theme_enqueue_style_asset('home-shell');fahar_theme_enqueue_style_asset('home-legacy');}
	$inactive_shop=!class_exists('WooCommerce') && is_page(array(75778,75779,75780,75781));
	$native=$post instanceof WP_Post && is_page() && (!fahar_theme_is_elementor_post($post->ID) || $inactive_shop)
		&& fahar_theme_use_theme_header() && fahar_theme_use_theme_footer()
		&& !has_shortcode($post->post_content,'elementor-template') && ($home_native || strpos($post->post_content,'data-elementor-type')===false);
	$native=$native || ((fahar_theme_is_blog_archive() || fahar_theme_is_portfolio_explore() || fahar_theme_is_portfolio_watch()) && fahar_theme_use_theme_header() && fahar_theme_use_theme_footer());
	if(!$native){return;}
	foreach(array(wp_styles(),wp_scripts()) as $registry){
		foreach(array_values($registry->queue) as $handle){
			$asset=isset($registry->registered[$handle])?$registry->registered[$handle]:null;
			if($asset && preg_match('~elementor|megatheme|persian-datepicker|e-animations~i',$handle.' '.$asset->src)){$registry->dequeue($handle);}
		}
	}
}
add_action('wp_enqueue_scripts','fahar_theme_components_assets',PHP_INT_MAX);
add_action('wp_print_footer_scripts','fahar_theme_components_assets',0);

/** Convert one existing media block to a facade; retain the original markup in an inert template. */
function fahar_theme_media_component($html,$block=array()) {
	if(!fahar_theme_components_enabled() || (strpos($html,'<iframe')===false && strpos($html,'<video')===false && strpos($html,'aparat.com/embed/')===false) || strpos($html,'data-fahar-media')!==false){return $html;}
	if(!empty($block['blockName']) && !in_array($block['blockName'],array('core/html','core/video','core/embed'),true)){return $html;}
	// Builder/library JavaScript is left intact and has a separate, explicit adapter below.
	if(stripos($html,'<script')!==false && strpos($html,'aparat.com')===false){return $html;}
	$dom=fahar_theme_landing_load_dom('<div id="fahar-media-root">'.$html.'</div>');
	if(!$dom){return $html;}
	$root=$dom->getElementById('fahar-media-root');if(!$root){return $html;}
	foreach(iterator_to_array($root->getElementsByTagName('script')) as $script){
		if(preg_match('~^https://(?:www\.)?aparat\.com/embed/([a-zA-Z0-9]+)~',$script->getAttribute('src'),$match)){
			$iframe=$dom->createElement('iframe');$iframe->setAttribute('src','https://www.aparat.com/video/video/embed/videohash/'.$match[1].'/vt/frame');$iframe->setAttribute('title',__('پخش ویدیو','fahar-theme-child'));$script->parentNode->replaceChild($iframe,$script);
		}
	}
	$nodes=array_merge(iterator_to_array($root->getElementsByTagName('iframe')),iterator_to_array($root->getElementsByTagName('video')));
	foreach($nodes as $node){
		$source=$node->getAttribute('src');$poster=$node->getAttribute('poster');
		if($node->tagName==='iframe' && !preg_match('~^https://(?:www\.)?(?:aparat\.com|youtube\.com|youtube-nocookie\.com|player\.vimeo\.com)/~i',$source)){continue;}
		if($node->tagName==='video'){$node->setAttribute('preload','none');$node->removeAttribute('autoplay');$node->setAttribute('controls','');$node->setAttribute('playsinline','');}
		$markup=$dom->saveHTML($node);
		ob_start();get_template_part('template-parts/landing/media',null,array('markup'=>$markup,'poster'=>$poster,'source'=>$source));$replacement=ob_get_clean();
		$fragment=new DOMDocument();$previous=libxml_use_internal_errors(true);$fragment->loadHTML('<?xml encoding="utf-8">'.$replacement,LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD);libxml_clear_errors();libxml_use_internal_errors($previous);
		$node->parentNode->replaceChild($dom->importNode($fragment->documentElement,true),$node);
	}
	// Old Aparat embed scripts would eagerly create a second iframe next to the facade.
	foreach(iterator_to_array($root->getElementsByTagName('script')) as $script){if(strpos($script->getAttribute('src'),'aparat.com/embed/')!==false){$script->parentNode->removeChild($script);}}
	$out='';foreach($root->childNodes as $child){$out.=$dom->saveHTML($child);}return $out;
}
add_filter('render_block','fahar_theme_media_component',30,2);

// The old shortcode is stored in some pages; suppress its frontend output without removing video records.
add_filter(
	'pre_do_shortcode_tag',
	static function ( $output, $tag ) {
		return ! is_admin() && 'aparat_video_section' === $tag ? '' : $output;
	},
	10,
	2
);

function fahar_theme_component_legacy_fallbacks($content){
	if(!fahar_theme_components_enabled() || !is_page()){return $content;}
	if(!class_exists('WooCommerce') && in_array(get_queried_object_id(),array(75778,75779,75780,75781),true)){
		return '<div class="fahar-status"><h2>'.esc_html__('ارتباط با استودیو فهار','fahar-theme-child').'</h2><p>'.esc_html__('پرداخت آنلاین در این بخش فعال نیست. برای دریافت اطلاعات خدمات و ثبت سفارش با تیم فهار تماس بگیرید.','fahar-theme-child').'</p><a href="'.esc_url(home_url('/contact/')).'">'.esc_html__('اطلاعات تماس و درخواست مشاوره','fahar-theme-child').'</a></div>';
	}
	if(!shortcode_exists('code_snippet') && preg_match('/\[code_snippet\s+id=["\x27]?45["\x27]?\s*\]/i',$content)){
		$post=get_queried_object();$has_form=$post instanceof WP_Post && strpos($post->post_content,'fahar/lead-form')!==false;
		$content=preg_replace('/\[code_snippet\s+id=["\x27]?45["\x27]?\s*\]/i',$has_form?'':fahar_theme_lead_form_shortcode(array()),$content);
	}
	return $content;
}
add_filter('the_content','fahar_theme_component_legacy_fallbacks',25);

/** Raw HTML pages use the same media component without rewriting inline CSS or JavaScript. */
function fahar_theme_component_defer_raw_media($html){
	if(!fahar_theme_components_enabled() || (strpos($html,'<video')===false && strpos($html,'<iframe')===false)){return $html;}
	$p=new WP_HTML_Tag_Processor($html);$in_template=0;$in_video=false;
	while($p->next_tag(array('tag_closers'=>'visit'))){
		$tag=$p->get_tag();
		if($tag==='TEMPLATE'){$in_template+=($p->is_tag_closer()?-1:1);continue;}
		if($in_template>0){continue;}
		if($tag==='VIDEO'){
			$in_video=!$p->is_tag_closer();if(!$in_video){continue;}
			$p->set_attribute('preload','none');$p->remove_attribute('autoplay');
			$src=$p->get_attribute('src');if(is_string($src)&&$src!==''){$p->set_attribute('data-fahar-video-src',$src);$p->remove_attribute('src');}
		}elseif($tag==='SOURCE' && $in_video){$src=$p->get_attribute('src');if(is_string($src)){$p->set_attribute('data-fahar-video-src',$src);$p->remove_attribute('src');}}
		elseif($tag==='IFRAME'&&!$p->is_tag_closer()){
			$src=$p->get_attribute('src');if(is_string($src)&&preg_match('~^https://(?:www\.)?(?:aparat\.com|youtube\.com|youtube-nocookie\.com|player\.vimeo\.com)/~i',$src)){$p->set_attribute('data-fahar-embed-src',$src);$p->remove_attribute('src');}
		}
	}
	return $p->get_updated_html();
}
add_filter('the_content','fahar_theme_component_defer_raw_media',99);
add_filter('render_block_core/html','fahar_theme_component_defer_raw_media',99);
add_filter('hello_elementor_page_title',static function($show){$post=get_queried_object();return fahar_theme_components_enabled() && is_page() && $post instanceof WP_Post && stripos($post->post_content,'<h1')!==false?false:$show;});

/** Large galleries reuse the current gallery style and reveal six images per interaction. */
function fahar_theme_component_gallery($html){
	if(!fahar_theme_components_enabled() || strpos($html,'data-fahar-gallery')!==false){return $html;}
	$dom=fahar_theme_landing_load_dom($html);if(!$dom){return $html;}$root=$dom->documentElement;
	$items=array();foreach($root->childNodes as $child){if($child instanceof DOMElement && $child->tagName==='figure'){$items[]=$child;}}
	if(count($items)<=6){return $html;}
	$template=$dom->createElement('template');$template->setAttribute('data-fahar-gallery-items','');
	foreach(array_slice($items,6) as $item){$template->appendChild($item);}$root->appendChild($template);
	return '<div class="fahar-gallery-component" data-fahar-gallery>'.$dom->saveHTML($root).'<button type="button" class="fahar-gallery-more">'.esc_html__('نمایش تصاویر بیشتر','fahar-theme-child').'</button></div>';
}
add_filter('render_block_core/gallery','fahar_theme_component_gallery',50);

/** Converted blocks use the native reading control, never the old Elementor-only footer hook. */
add_filter('render_block',static function($html){
	if(!fahar_theme_components_enabled() || !is_page() || fahar_theme_is_elementor_post(get_queried_object_id()) || strpos($html,'read-more-content-box')===false){return $html;}
	$p=new WP_HTML_Tag_Processor($html);while($p->next_tag(array('class_name'=>'read-more-content-box'))){$p->remove_class('read-more-content-box');}return $p->get_updated_html();
},35);

/** Reusable editor block alongside the existing portfolio and lead-form blocks. */
add_action('init',static function(){
	register_block_type('fahar/media',array('api_version'=>3,'editor_script'=>'fahar-theme-blocks-editor','attributes'=>array('src'=>array('type'=>'string','default'=>''),'poster'=>array('type'=>'string','default'=>''),'kind'=>array('type'=>'string','default'=>'video')),'render_callback'=>static function($attributes){
		$src=isset($attributes['src'])?esc_url($attributes['src']):'';if(!$src){return '';}
		if(isset($attributes['kind'])&&$attributes['kind']==='embed'){$html='<iframe src="'.$src.'" title="'.esc_attr__('پخش ویدیو','fahar-theme-child').'" allowfullscreen></iframe>';}
		else{$poster=isset($attributes['poster'])?esc_url($attributes['poster']):'';$html='<video src="'.$src.'" poster="'.$poster.'" controls preload="none" playsinline></video>';}
		return fahar_theme_media_component($html,array('blockName'=>'core/html'));
	}));
});

/** Admin switch gives the original theme a one-step rollback; does not alter page content. */
add_action('rest_api_init',static function(){
	register_rest_route('fahar/v1','/landing/components',array('methods'=>'POST','permission_callback'=>static function(){return current_user_can('manage_options');},'args'=>array('enabled'=>array('required'=>true,'type'=>'boolean')),'callback'=>static function($request){
		update_option('fahar_theme_landing_components',(bool)$request->get_param('enabled'),false);do_action('litespeed_purge_all');
		return rest_ensure_response(array('enabled'=>(bool)get_option('fahar_theme_landing_components'),'theme'=>get_stylesheet()));
	}));
});
