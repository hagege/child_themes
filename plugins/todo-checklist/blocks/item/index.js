( function ( blocks, blockEditor, components, element, i18n, data ) {
	var registerBlockType = blocks.registerBlockType;
	var RichText = blockEditor.RichText;
	var InnerBlocks = blockEditor.InnerBlocks;
	var useBlockProps = blockEditor.useBlockProps;
	var BlockControls = blockEditor.BlockControls;
	var InspectorControls = blockEditor.InspectorControls;
	var CheckboxControl = components.CheckboxControl;
	var PanelBody = components.PanelBody;
	var ToolbarGroup = components.ToolbarGroup;
	var ToolbarButton = components.ToolbarButton;
	var Fragment = element.Fragment;
	var useEffect = element.useEffect;
	var __ = i18n.__;
	var el = element.createElement;
	var ALLOWED_BLOCKS = [ 'todo-checklist/checklist' ];

	function getListContext( clientId, editor ) {
		var item = editor.getBlock( clientId );
		var listId = editor.getBlockRootClientId( clientId );
		var list = listId ? editor.getBlock( listId ) : null;
		if ( ! item || item.name !== 'todo-checklist/item' || ! list || list.name !== 'todo-checklist/checklist' ) {
			return { listId: null, list: null, index: -1, parentItemId: null, outerListId: null, parentIndex: -1 };
		}
		var order = editor.getBlockOrder( listId ) || [];
		var index = editor.getBlockIndex( clientId, listId );
		var parentItemId = editor.getBlockRootClientId( listId );
		var parentItem = parentItemId ? editor.getBlock( parentItemId ) : null;
		var outerListId = parentItem && parentItem.name === 'todo-checklist/item' ? editor.getBlockRootClientId( parentItemId ) : null;
		var outerList = outerListId ? editor.getBlock( outerListId ) : null;
		var parentIndex = outerList && outerList.name === 'todo-checklist/checklist' ? editor.getBlockIndex( parentItemId, outerListId ) : -1;
		return {
			listId: listId,
			list: list,
			order: order,
			index: index,
			parentItemId: parentIndex >= 0 ? parentItemId : null,
			outerListId: parentIndex >= 0 ? outerListId : null,
			parentIndex: parentIndex
		};
	}

	function normalizeDirectChildren( children ) {
		var normalized = [];
		var directItems = [];
		function flushDirectItems() {
			if ( directItems.length ) {
				normalized.push( blocks.createBlock( 'todo-checklist/checklist', {}, directItems ) );
				directItems = [];
			}
		}
		( children || [] ).forEach( function ( child ) {
			if ( child.name === 'todo-checklist/item' ) { directItems.push( child ); }
			else { flushDirectItems(); normalized.push( child ); }
		} );
		flushDirectItems();
		return normalized;
	}

	function canIndent( clientId, editor ) {
		var context = getListContext( clientId, editor );
		if ( ! context.list || context.index < 1 || ! context.order ) { return false; }
		var previous = editor.getBlock( context.order[ context.index - 1 ] );
		return !! previous && previous.name === 'todo-checklist/item';
	}

	function canOutdent( clientId, editor ) {
		var context = getListContext( clientId, editor );
		return !! ( context.parentItemId && context.outerListId && context.parentIndex >= 0 );
	}

	function batch( registry, callback ) {
		if ( registry && typeof registry.batch === 'function' ) { registry.batch( callback ); }
		else { callback(); }
	}

	function selectMovedBlock( clientId, dispatch ) {
		if ( dispatch.selectBlock ) { dispatch.selectBlock( clientId ); }
	}

	function getOrCreateNestedList( itemId, editor, dispatch ) {
		var item = editor.getBlock( itemId );
		var children = item && item.innerBlocks ? item.innerBlocks : [];
		for ( var i = 0; i < children.length; i++ ) {
			if ( children[ i ].name === 'todo-checklist/checklist' ) { return children[ i ]; }
		}
		dispatch.insertBlock( blocks.createBlock( 'todo-checklist/checklist' ), children.length, itemId );
		item = editor.getBlock( itemId );
		children = item && item.innerBlocks ? item.innerBlocks : [];
		for ( var j = 0; j < children.length; j++ ) {
			if ( children[ j ].name === 'todo-checklist/checklist' ) { return children[ j ]; }
		}
		return null;
	}

	function indentItem( clientId, editor, dispatch, registry ) {
		if ( ! canIndent( clientId, editor ) ) { return false; }
		var context = getListContext( clientId, editor );
		var previous = editor.getBlock( context.order[ context.index - 1 ] );
		var nested = null;
		var children = previous.innerBlocks || [];
		for ( var i = 0; i < children.length; i++ ) {
			if ( children[ i ].name === 'todo-checklist/checklist' ) { nested = children[ i ]; break; }
		}
		batch( registry, function () {
			if ( ! nested ) { nested = getOrCreateNestedList( previous.clientId, editor, dispatch ); }
			if ( nested ) {
				var nestedOrder = editor.getBlockOrder( nested.clientId ) || [];
				dispatch.moveBlocksToPosition( [ clientId ], context.listId, nested.clientId, nestedOrder.length );
				selectMovedBlock( clientId, dispatch );
			}
		} );
		return !! nested;
	}

	function getFollowingSiblingIds( context, clientId, editor ) {
		var ids = [];
		var nextId = editor.getNextBlockClientId( clientId );
		var index = context.index + 1;
		while ( index < context.order.length ) {
			var expected = context.order[ index ];
			if ( nextId && nextId !== expected ) { break; }
			ids.push( expected );
			index++;
			nextId = editor.getNextBlockClientId( expected );
		}
		return ids;
	}

	function outdentItem( clientId, editor, dispatch, registry ) {
		if ( ! canOutdent( clientId, editor ) ) { return false; }
		var context = getListContext( clientId, editor );
		var followingIds = getFollowingSiblingIds( context, clientId, editor );
		var movedIds = [ clientId ].concat( followingIds );
		batch( registry, function () {
			// Lift the selected item and every later sibling, as core/list-item does.
			dispatch.moveBlocksToPosition( movedIds, context.listId, context.outerListId, context.parentIndex + 1 );
			if ( followingIds.length ) {
				var nested = getOrCreateNestedList( clientId, editor, dispatch );
				if ( nested ) {
					dispatch.moveBlocksToPosition( followingIds, context.outerListId, nested.clientId, ( editor.getBlockOrder( nested.clientId ) || [] ).length );
				}
			}
			if ( ( editor.getBlockOrder( context.listId ) || [] ).length === 0 ) { dispatch.removeBlock( context.listId ); }
			selectMovedBlock( clientId, dispatch );
		} );
		return true;
	}

	function isCaretAtStart( event ) {
		var selection = window.getSelection && window.getSelection();
		if ( ! selection || ! selection.isCollapsed || ! selection.rangeCount ) { return false; }
		var editable = event.target && event.target.closest ? event.target.closest( '[contenteditable="true"]' ) : null;
		if ( ! editable ) { return false; }
		var start = document.createRange();
		start.selectNodeContents( editable );
		start.collapse( true );
		return selection.getRangeAt( 0 ).compareBoundaryPoints( window.Range.START_TO_START, start ) === 0;
	}

	function isEmptyContent( value ) {
		return String( value || '' ).replace( /<[^>]*>/g, '' ).replace( /&nbsp;|&#160;/gi, ' ' ).trim() === '';
	}

	registerBlockType( 'todo-checklist/item', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var registry = data.useRegistry ? data.useRegistry() : null;
			var context = data.useSelect( function ( select ) {
				var editor = select( 'core/block-editor' );
				return { canIndent: canIndent( props.clientId, editor ), canOutdent: canOutdent( props.clientId, editor ) };
			}, [ props.clientId ] );
			var itemChildren = data.useSelect( function ( select ) {
				var block = select( 'core/block-editor' ).getBlock( props.clientId );
				return block && block.innerBlocks ? block.innerBlocks : [];
			}, [ props.clientId ] );
			useEffect( function () {
				if ( itemChildren.some( function ( child ) { return child.name === 'todo-checklist/item'; } ) ) {
					var dispatch = registry ? registry.dispatch( 'core/block-editor' ) : data.dispatch( 'core/block-editor' );
					dispatch.replaceInnerBlocks( props.clientId, normalizeDirectChildren( itemChildren ), false );
				}
			}, [ props.clientId, itemChildren ] );
			var blockProps = useBlockProps( { className: attributes.checked ? 'is-checked' : 'is-open' } );
			function runMove( outdent ) {
				var editor = registry ? registry.select( 'core/block-editor' ) : data.select( 'core/block-editor' );
				var dispatch = registry ? registry.dispatch( 'core/block-editor' ) : data.dispatch( 'core/block-editor' );
				return outdent ? outdentItem( props.clientId, editor, dispatch, registry ) : indentItem( props.clientId, editor, dispatch, registry );
			}
			function onKeyDown( event ) {
				var isTab = event.key === 'Tab';
				var isEnter = event.key === 'Enter' && isEmptyContent( attributes.content );
				var isBackspace = event.key === 'Backspace' && isCaretAtStart( event );
				if ( ! isTab && ! isEnter && ! isBackspace ) { return; }
				if ( ! isTab && ! isCaretAtStart( event ) ) { return; }
				var outdent = isTab ? event.shiftKey : ( isEnter || isBackspace );
				var editor = registry ? registry.select( 'core/block-editor' ) : data.select( 'core/block-editor' );
				if ( outdent ? ! canOutdent( props.clientId, editor ) : ! canIndent( props.clientId, editor ) ) { return; }
				if ( runMove( outdent ) ) { event.preventDefault(); event.stopPropagation(); }
			}
			return el( Fragment, null,
				el( BlockControls, null, el( ToolbarGroup, null,
					el( ToolbarButton, { icon: el( 'svg', { viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': true, focusable: false, style: { transform: document.documentElement.dir === 'rtl' ? 'scaleX(-1)' : undefined } }, el( 'path', { d: 'M3 4h18v2H3zm8 4h10v2H11zm0 4h10v2H11zm0 4h10v2H11zM8 9l-5 3 5 3z' } ) ), label: __( 'Outdent', 'todo-checklist' ), isDisabled: ! context.canOutdent, onClick: function () { runMove( true ); } } ),
					el( ToolbarButton, { icon: el( 'svg', { viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': true, focusable: false, style: { transform: document.documentElement.dir === 'rtl' ? 'scaleX(-1)' : undefined } }, el( 'path', { d: 'M3 4h18v2H3zm8 4h10v2H11zm0 4h10v2H11zm0 4h10v2H11zM3 9l5 3-5 3z' } ) ), label: __( 'Indent', 'todo-checklist' ), isDisabled: ! context.canIndent, onClick: function () { runMove( false ); } } )
				) ),
				el( InspectorControls, null, el( PanelBody, { title: __( 'Item status', 'todo-checklist' ), initialOpen: true },
					el( CheckboxControl, { label: __( 'Completed', 'todo-checklist' ), checked: !! attributes.checked, onChange: function ( value ) { props.setAttributes( { checked: value } ); } } ) ) ),
				el( 'li', blockProps,
					el( 'span', { className: 'todo-checklist__visually-hidden' }, attributes.checked ? __( 'Done:', 'todo-checklist' ) : __( 'Open:', 'todo-checklist' ) ),
					el( 'span', { className: 'todo-checklist__marker', 'aria-hidden': true } ),
					el( RichText, { tagName: 'span', className: 'todo-checklist__text', value: attributes.content, allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ], placeholder: __( 'Checklist item…', 'todo-checklist' ), onChange: function ( value ) { props.setAttributes( { content: value } ); }, onKeyDown: onKeyDown } ),
					el( InnerBlocks, { allowedBlocks: ALLOWED_BLOCKS, templateLock: false, renderAppender: false } )
				)
			);
		},
		save: function () { return el( InnerBlocks.Content ); },
		deprecated: [ {
			attributes: { content: { type: 'string', source: 'html', selector: 'span.todo-checklist__text' }, checked: { type: 'boolean', default: false } },
			save: function ( props ) {
				var checked = props.attributes.checked;
				var oldProps = useBlockProps.save( { className: checked ? 'is-checked' : '' } );
				return el( 'li', oldProps, el( 'span', { className: 'todo-checklist__visually-hidden' }, checked ? __( 'Done:', 'todo-checklist' ) : __( 'Open:', 'todo-checklist' ) ), el( 'span', { className: 'todo-checklist__text' }, props.attributes.content ) );
			},
			migrate: function ( attributes, innerBlocks ) { return [ { content: attributes.content || '', checked: !! attributes.checked }, innerBlocks || [] ]; }
		} ]
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.data );
