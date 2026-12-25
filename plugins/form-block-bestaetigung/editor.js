( function ( wp ) {
    const el = wp.element.createElement;
    const { Fragment } = wp.element;
    const { addFilter } = wp.hooks;
    const { InspectorControls } = wp.blockEditor;
    const { PanelBody, ToggleControl } = wp.components;
    const { __ } = wp.i18n;

    addFilter(
        'blocks.registerBlockType',
        'fbb/attribute',
        ( settings, name ) => {
            if ( name !== 'form-block/form' ) {
                return settings;
            }

            return {
                ...settings,
                attributes: {
                    ...settings.attributes,
                    fbbSendConfirmation: { type: 'boolean', default: true },
                },
            };
        }
    );

    const withToggle = wp.compose.createHigherOrderComponent(
        ( BlockEdit ) => ( props ) => {
            if ( props.name !== 'form-block/form' ) {
                return el( BlockEdit, props );
            }

            const globalEnabled = window.fbbEditor?.globalEnabled !== false;

            return el(
                Fragment,
                null,
                el( BlockEdit, props ),
                el(
                    InspectorControls,
                    null,
                    el(
                        PanelBody,
                        { title: __( 'Bestätigungs-Mail', 'form-block-bestaetigung' ) },
                        el( ToggleControl, {
                            __nextHasNoMarginBottom: true,
                            label: __( 'Bestätigungs-Mail senden', 'form-block-bestaetigung' ),
                            help: globalEnabled
                                ? __( 'Gilt nur für dieses Formular.', 'form-block-bestaetigung' )
                                : __( 'Derzeit unter Einstellungen > Allgemein für alle Formulare ausgeschaltet.', 'form-block-bestaetigung' ),
                            checked: props.attributes.fbbSendConfirmation !== false,
                            onChange: ( value ) => props.setAttributes( { fbbSendConfirmation: value } ),
                        } )
                    )
                )
            );
        },
        'fbbWithToggle'
    );

    addFilter( 'editor.BlockEdit', 'fbb/toggle', withToggle );
} )( window.wp );