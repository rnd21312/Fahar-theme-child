<?php
/** Reversible WebP derivatives: original files and attachment metadata are never replaced. */
if(!defined('ABSPATH')){exit;}

function fahar_theme_variant_key($url){return rawurldecode((string)wp_parse_url($url,PHP_URL_PATH));}

function fahar_theme_variant_attributes($attributes){
	if(!fahar_theme_components_enabled() || empty($attributes['src'])){return $attributes;}
	$map=get_option('fahar_theme_landing_image_variants',array());$key=fahar_theme_variant_key($attributes['src']);
	if(empty($map[$key]['sizes'])){return $attributes;}
	$item=$map[$key];$sizes=$item['sizes'];$last=end($sizes);
	$attributes['src']=$last['url'];$attributes['srcset']=implode(', ',array_map(static function($s){return $s['url'].' '.$s['width'].'w';},$sizes));
	$attributes['sizes']='(max-width: 767px) calc(100vw - 40px), (max-width: 1199px) 50vw, 640px';
	$attributes['width']=$last['width'];$attributes['height']=$last['height'];return $attributes;
}
add_filter('wp_get_attachment_image_attributes','fahar_theme_variant_attributes',30);

/** Keep WordPress responsive candidates in sync with the optimized source files. */
add_filter('wp_calculate_image_srcset',static function($sources){
	if(!fahar_theme_components_enabled() || !is_array($sources)){return $sources;}
	$out=array();foreach($sources as $width=>$source){$optimized=fahar_theme_variant_attributes(array('src'=>$source['url']));if($optimized['src']!==$source['url']){$source['url']=$optimized['src'];$source['value']=$optimized['width'];$width=$optimized['width'];}$out[$width]=$source;}return $out;
},30);

function fahar_theme_variant_markup($html){
	if(!fahar_theme_components_enabled() || strpos($html,'<img')===false){return $html;}
	$processor=new WP_HTML_Tag_Processor($html);
	while($processor->next_tag('IMG')){
		$source=$processor->get_attribute('src');if(!is_string($source)){continue;}
		$attributes=fahar_theme_variant_attributes(array('src'=>$source));
		foreach($attributes as $name=>$value){$processor->set_attribute($name,$value);}
		if(empty($attributes['srcset'])){$set=$processor->get_attribute('srcset');if(is_string($set)){$set=preg_replace_callback('/(\S+)\s+(\d+)w/',static function($match){$a=fahar_theme_variant_attributes(array('src'=>$match[1]));return $a['src'].' '.(isset($a['width'])?$a['width']:$match[2]).'w';},$set);$processor->set_attribute('srcset',$set);}}
	}
	return $processor->get_updated_html();
}
add_filter('the_content','fahar_theme_variant_markup',40);
add_filter('render_block_core/image','fahar_theme_variant_markup',40);
add_filter('render_block_core/html','fahar_theme_variant_markup',40);

function fahar_theme_optimize_variants($urls){
	$uploads=wp_upload_dir();$base=realpath($uploads['basedir']);$map=get_option('fahar_theme_landing_image_variants',array());$results=array();
	foreach(array_slice(array_unique(array_map('esc_url_raw',(array)$urls)),0,8) as $url){
		$key=fahar_theme_variant_key($url);
		if(isset($map[$key])){$results[]=array('url'=>$url,'cached'=>true,'sizes'=>$map[$key]['sizes']);continue;}
		$prefix=rtrim(fahar_theme_variant_key($uploads['baseurl']),'/').'/';
		if(wp_parse_url($url,PHP_URL_HOST)!==wp_parse_url($uploads['baseurl'],PHP_URL_HOST) || strpos($key,$prefix)!==0){$results[]=array('url'=>$url,'error'=>'Uploads only');continue;}
		$file=realpath($uploads['basedir'].'/'.substr($key,strlen($prefix)));
		if(!$file||!$base||strpos($file,$base.DIRECTORY_SEPARATOR)!==0||!is_file($file)||!preg_match('/\.(jpe?g|png|gif)$/i',$file)){$results[]=array('url'=>$url,'error'=>'Unsupported or missing image');continue;}
		if(filesize($file)<40000 && !preg_match('/\.gif$/i',$file)){$results[]=array('url'=>$url,'skipped'=>'already small');continue;}
		$info=wp_getimagesize($file);if(!$info){continue;}$sizes=array();
		foreach(array(640,1280) as $width){
			$target=dirname($file).'/'.pathinfo($file,PATHINFO_FILENAME).'-fahar-'.$width.'.webp';
			if(!file_exists($target)){
				$editor=wp_get_image_editor($file);if(is_wp_error($editor)){$results[]=array('url'=>$url,'error'=>$editor->get_error_message());break;}
				$editor->set_quality(78);$editor->resize(min($width,$info[0]),null,false);$saved=$editor->save($target,'image/webp');
				if(is_wp_error($saved)){$results[]=array('url'=>$url,'error'=>$saved->get_error_message());break;}
			}
			$dimensions=wp_getimagesize($target);if(!$dimensions){continue;}
			$variant_url=trailingslashit($uploads['baseurl']).str_replace(DIRECTORY_SEPARATOR,'/',substr($target,strlen(trailingslashit($uploads['basedir']))));
			$sizes[]=array('url'=>$variant_url,'width'=>(int)$dimensions[0],'height'=>(int)$dimensions[1],'bytes'=>filesize($target));
			if($info[0]<=$width){break;}
		}
		if($sizes){
			$original_bytes=filesize($file);$largest=end($sizes);
			// Keep an already efficient source rather than serving a larger derivative.
			if($largest['bytes']<$original_bytes||preg_match('/\.gif$/i',$file)){$map[$key]=array('sizes'=>$sizes,'original_bytes'=>$original_bytes);}
			$results[]=array('url'=>$url,'original_bytes'=>$original_bytes,'sizes'=>$sizes,'applied'=>isset($map[$key]));
		}
	}
	update_option('fahar_theme_landing_image_variants',$map,false);return $results;
}

add_action('rest_api_init',static function(){
	register_rest_route('fahar/v1','/landing/image-variants',array('methods'=>'POST','permission_callback'=>static function(){return current_user_can('manage_options');},'args'=>array('urls'=>array('required'=>true,'type'=>'array','items'=>array('type'=>'string','format'=>'uri'))),'callback'=>static function($request){return rest_ensure_response(fahar_theme_optimize_variants($request->get_param('urls')));}));
});
