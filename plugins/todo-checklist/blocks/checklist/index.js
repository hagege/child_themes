( function ( blocks, blockEditor, components, element, i18n, data ) {
	var registerBlockType = blocks.registerBlockType;
	var InnerBlocks = blockEditor.InnerBlocks;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelColorSettings = blockEditor.PanelColorSettings;
	var __ = i18n.__;
	var el = element.createElement;
	var ALLOWED_BLOCKS = [ 'todo-checklist/item' ];
	function validColor( value ) { return typeof value === 'string' && /^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/i.test( value ) ? value : ''; }

	registerBlockType( 'todo-checklist/checklist', {
		edit: function ( props ) {
			var open = validColor( props.attributes.openColor );
			var done = validColor( props.attributes.doneColor ) || '#767676';
			var isNestedChecklist = data.useSelect( function ( select ) {
				var editor = select( 'core/block-editor' );
				var parentId = editor.getBlockRootClientId( props.clientId );
				var parent = parentId ? editor.getBlock( parentId ) : null;
				return !! parent && parent.name === 'todo-checklist/item';
			}, [ props.clientId ] );
			var blockProps = useBlockProps( { style: { '--todo-open-color': open || undefined, '--todo-done-color': done } } );
			return el( element.Fragment, null,
				! isNestedChecklist && el( InspectorControls, null,
					el( PanelColorSettings, { title: __( 'Checklist text colors', 'todo-checklist' ), colorSettings: [
						{ value: open, onChange: function ( value ) { props.setAttributes( { openColor: validColor( value ) } ); }, label: __( 'Open items', 'todo-checklist' ) },
						{ value: done, onChange: function ( value ) { props.setAttributes( { doneColor: validColor( value ) || '#767676' } ); }, label: __( 'Done items', 'todo-checklist' ) }
					] } ) ),
			el( 'ul', blockProps, el( InnerBlocks, { allowedBlocks: ALLOWED_BLOCKS, template: isNestedChecklist ? undefined : [ [ 'todo-checklist/item', {} ] ], templateLock: false, renderAppender: isNestedChecklist ? false : InnerBlocks.ButtonBlockAppender } ) )
			);
		},
		save: function () { return el( InnerBlocks.Content ); },
		deprecated: [ {
			save: function () { return el( 'ul', useBlockProps.save(), el( InnerBlocks.Content ) ); },
			migrate: function ( attributes, innerBlocks ) { return [ attributes || {}, innerBlocks || [] ]; }
		} ]
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.data );
