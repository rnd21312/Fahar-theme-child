/**
 * Editor side of the theme's dynamic blocks (inc/landing.php).
 *
 * Plain script, no build step: the blocks render on the server, so the
 * editor shows a server preview and a few settings in the sidebar.
 */
( function ( wp ) {
	if ( ! wp || ! wp.blocks ) {
		return;
	}

	const el = wp.element.createElement;
	const Fragment = wp.element.Fragment;
	const InspectorControls = wp.blockEditor.InspectorControls;
	const useBlockProps = wp.blockEditor.useBlockProps;
	const PanelBody = wp.components.PanelBody;
	const TextControl = wp.components.TextControl;
	const RangeControl = wp.components.RangeControl;
	const SelectControl = wp.components.SelectControl;
	const ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'fahar/portfolio', {
		apiVersion: 3,
		title: 'نمونه‌کارهای خدمت',
		description: 'جدیدترین نمونه‌کارهای یک یا چند دسته، به شکل اسلایدر یا گرید.',
		icon: 'grid-view',
		category: 'widgets',
		attributes: {
			termIds: { type: 'array', default: [], items: { type: 'integer' } },
			count: { type: 'integer', default: 12 },
			layout: { type: 'string', default: 'carousel' },
			title: { type: 'string', default: '' },
		},
		edit: function ( props ) {
			const a = props.attributes;
			const set = props.setAttributes;

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'تنظیمات' },
						el( TextControl, {
							label: 'شناسه دسته‌های نمونه‌کار (با کاما جدا کنید)',
							value: ( a.termIds || [] ).join( ',' ),
							onChange: function ( v ) {
								set( {
									termIds: v.split( ',' ).map( function ( s ) {
										return parseInt( s, 10 );
									} ).filter( function ( n ) {
										return n > 0;
									} ),
								} );
							},
						} ),
						el( RangeControl, {
							label: 'تعداد',
							min: 2,
							max: 24,
							value: a.count,
							onChange: function ( v ) {
								set( { count: v } );
							},
						} ),
						el( SelectControl, {
							label: 'چیدمان',
							value: a.layout,
							options: [
								{ label: 'اسلایدر', value: 'carousel' },
								{ label: 'گرید', value: 'grid' },
							],
							onChange: function ( v ) {
								set( { layout: v } );
							},
						} ),
						el( TextControl, {
							label: 'عنوان (اختیاری)',
							value: a.title,
							onChange: function ( v ) {
								set( { title: v } );
							},
						} )
					)
				),
				el( 'div', useBlockProps(), el( ServerSideRender, { block: 'fahar/portfolio', attributes: a } ) )
			);
		},
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'fahar/lead-form', {
		apiVersion: 3,
		title: 'فرم مشاوره',
		description: 'فرم درخواست مشاوره؛ درخواست‌ها در پیشخوان، منوی «درخواست‌ها» ذخیره می‌شوند.',
		icon: 'phone',
		category: 'widgets',
		attributes: {
			title: { type: 'string', default: '' },
			text: { type: 'string', default: '' },
		},
		edit: function ( props ) {
			const a = props.attributes;
			const set = props.setAttributes;

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'متن فرم' },
						el( TextControl, {
							label: 'عنوان',
							value: a.title,
							onChange: function ( v ) {
								set( { title: v } );
							},
						} ),
						el( TextControl, {
							label: 'توضیح',
							value: a.text,
							onChange: function ( v ) {
								set( { text: v } );
							},
						} )
					)
				),
				el( 'div', useBlockProps(), el( ServerSideRender, { block: 'fahar/lead-form', attributes: a } ) )
			);
		},
		save: function () {
			return null;
		},
	} );

 wp.blocks.registerBlockType( 'fahar/media', {
  apiVersion: 3, title: 'ویدیوی سبک فهار', description: 'پوستر و پخش با کلیک، بدون بارگذاری پلیر پیش از تعامل.', icon: 'video-alt3', category: 'widgets',
  attributes: { src: {type: 'string', default: ''}, poster: {type: 'string', default: ''}, kind: {type: 'string', default: 'video'} },
  edit: function ( props ) {
   const a=props.attributes, set=props.setAttributes;
   return el(Fragment, null,
    el(InspectorControls,null,el(PanelBody,{title:'تنظیمات ویدیو'},
     el(SelectControl,{label:'نوع ویدیو',value:a.kind,options:[{label:'فایل ویدیو',value:'video'},{label:'آپارات / ویدیوی خارجی',value:'embed'}],onChange:function(v){set({kind:v});}}),
     el(TextControl,{label:'نشانی ویدیو یا embed',value:a.src,onChange:function(v){set({src:v});}}),
     el(TextControl,{label:'نشانی تصویر پوستر (اختیاری)',value:a.poster,onChange:function(v){set({poster:v});}}))),
    el('div',useBlockProps(),a.src?el(ServerSideRender,{block:'fahar/media',attributes:a}):el('p',null,'نشانی ویدیو را در تنظیمات وارد کنید.')));
  }, save: function(){return null;}
 });

} )( window.wp );
