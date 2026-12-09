<?php
/**
 * Uninstall handler for Add footer with infos.
 *
 * Data is preserved unless explicitly opted in via the constant or filter.
 *
 * @package AddFooterWithInfos
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$afwi_remove_data = defined( 'AFWI_REMOVE_DATA_ON_UNINSTALL' ) && AFWI_REMOVE_DATA_ON_UNINSTALL;
$afwi_remove_data = (bool) apply_filters( 'afwi_remove_data_on_uninstall', $afwi_remove_data );
if ( ! $afwi_remove_data ) {
	return;
}

foreach ( array( '_afwi_link', '_afwi_il', '_afwi_vl', '_fuss_link', '_fuss_il', '_fuss_vl' ) as $afwi_meta_key ) {
	delete_metadata( 'post', 0, $afwi_meta_key, '', true );
}
foreach ( array( 'afwi_metabox_context', 'fuss_metabox_context' ) as $afwi_meta_key ) {
	delete_metadata( 'user', 0, $afwi_meta_key, '', true );
}
