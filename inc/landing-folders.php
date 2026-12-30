<?php
/** The existing home hero folders, populated with portfolios relevant to each landing. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function fahar_theme_landing_folder($term_id){
	$term=get_term($term_id);if(!$term instanceof WP_Term){return '';}
	$key='fahar_folder_previews_'.$term_id;$items=get_transient($key);
	if(!is_array($items)){
		$query=fahar_theme_query_portfolios(array('post_type'=>fahar_theme_get_portfolio_post_type(),'post_status'=>'publish','posts_per_page'=>6,'no_found_rows'=>true,'orderby'=>'date','order'=>'DESC','tax_query'=>array(array('taxonomy'=>$term->taxonomy,'field'=>'term_id','terms'=>array($term_id)))));
		$items=array();foreach($query->posts as $post){$cover=fahar_theme_get_portfolio_cover_id($post);if(!$cover){continue;}$image=wp_get_attachment_image_url($cover,'medium_large');if(!$image){continue;}$items[]=array('id'=>$post->ID,'title'=>get_the_title($post),'url'=>get_permalink($post),'image'=>$image);if(count($items)===3){break;}}
		set_transient($key,$items,HOUR_IN_SECONDS);
	}
	if(!$items){return '';}
	$doc=fahar_theme_landing_load_dom(file_get_contents(FAHAR_THEME_DIR.'/template-parts/landing/folder-reference.html'));if(!$doc){return '';}$xp=new DOMXPath($doc);$root=$doc->documentElement;$root->setAttribute('data-fahar-folder','');$root->setAttribute('data-term-id',(string)$term_id);
	$find=static function($class)use($xp){return $xp->query('//*[contains(concat(" ",normalize-space(@class)," ")," '.$class.' ")]');};
	$find('gf-title')->item(0)->nodeValue=$term->name;
	$find('gf-title')->item(0)->setAttribute('title',$term->name);
	$find('gf-meta')->item(0)->nodeValue=fahar_theme_localize_digits(count($items)).' '.__('نمونه‌کار','fahar-theme-child');
	$find('gf-files')->item(0)->setAttribute('aria-label',$term->name);
	$find('gf-hit')->item(0)->setAttribute('aria-label',sprintf(__('باز کردن نمونه‌کارهای %s','fahar-theme-child'),$term->name));
	$all=get_term_link($term);if(is_wp_error($all)){return '';}$find('gf-key')->item(0)->setAttribute('href',$all);$find('gf-key')->item(0)->setAttribute('aria-label',sprintf(__('مشاهده همه نمونه‌کارهای %s','fahar-theme-child'),$term->name));
	foreach(iterator_to_array($find('gf-sheet')) as $i=>$sheet){if(!isset($items[$i])){$sheet->parentNode->parentNode->removeChild($sheet->parentNode);continue;}$item=$items[$i];$sheet->setAttribute('href',$item['url']);$sheet->setAttribute('aria-label',$item['title']);$img=$sheet->getElementsByTagName('img')->item(0);$img->setAttribute('src',$item['image']);$img->setAttribute('alt','');$sp=new DOMXPath($doc);$sp->query('.//*[contains(@class,"gf-sheet-name")]',$sheet)->item(0)->nodeValue=$item['title'];$sp->query('.//*[contains(@class,"gf-sheet-meta")]',$sheet)->item(0)->nodeValue=mb_substr($term->name,0,18);}
	return '<div class="fahar-folder-cell">'.$doc->saveHTML($root).'</div>';
}

function fahar_theme_landing_folder_groups($html,$block){
	if(!fahar_theme_components_enabled() || empty($block['attrs']['className']) || strpos($block['attrs']['className'],'fahar-grid')===false){return $html;}
	$id=get_queried_object_id();$terms=array();$preserve_links=true;
	if($id===1901 && strpos($html,'تیزر تبلیغاتی فیلم رئال')!==false){$terms=array(383,223,222,410);$preserve_links=false;}
	elseif($id===3708 && strpos($html,'قوطی انرژی')!==false){$terms=array(203,201,200,202);}
	elseif($id===3523 && strpos($html,'#logo')!==false && strpos($html,'#photomontage')!==false){$terms=array(146,181,180,182);}
	elseif($id===18961 && strpos($html,'#tala')!==false){$terms=array(187,188,185,186);}
	if(!$terms){return $html;}
	$folders=array_map('fahar_theme_landing_folder',$terms);if(in_array('',$folders,true)){return $html;}
	$links='';if($preserve_links){$doc=fahar_theme_landing_load_dom($html);$seen=array();if($doc){foreach($doc->getElementsByTagName('a') as $a){$text=trim($a->textContent);$url=$a->getAttribute('href');if(!$text||!$url||$url==='#'||isset($seen[$url])){continue;}
		if(!preg_match('/[\x{0600}-\x{06ff}]/u',$text)){$parent=$a->parentNode;for($i=0;$i<4 && $parent instanceof DOMElement;$i++,$parent=$parent->parentNode){$image=$parent->getElementsByTagName('img')->item(0);if($image && preg_match('/[\x{0600}-\x{06ff}]/u',$image->getAttribute('alt'))){$text=$image->getAttribute('alt');break;}}}
		$seen[$url]=true;$links.='<a href="'.esc_url($url).'">'.esc_html($text).'</a>';}}}
	static $defs_printed=false;$defs='';if(!$defs_printed){$defs=file_get_contents(FAHAR_THEME_DIR.'/template-parts/landing/folder-defs.html');$defs_printed=true;}
	return '<div class="fahar-folders" data-fahar-folders>'.$defs.'<div class="fahar-folder-grid">'.implode('',$folders).'</div>'.($links?'<nav class="fahar-folder-links" aria-label="'.esc_attr__('خدمات مرتبط','fahar-theme-child').'">'.$links.'</nav>':'').'</div>';
}
add_filter('render_block_core/group','fahar_theme_landing_folder_groups',70,2);

add_action('wp_enqueue_scripts',static function(){
	if(!fahar_theme_components_enabled() || !is_page(array(1901,3708,3523,18961))){return;}
	fahar_theme_enqueue_component_assets('landing-folders','landing-folders');
},PHP_INT_MAX);

add_action('save_post_astra-portfolio',static function($post_id){$terms=wp_get_object_terms($post_id,'astra-portfolio-categories',array('fields'=>'ids'));if(!is_wp_error($terms)){foreach($terms as $term){delete_transient('fahar_folder_previews_'.$term);}}});
