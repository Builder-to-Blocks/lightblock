<?php
/**
 * Removes Lightblock options and cached post metadata when the plugin is uninstalled.
 *
 * @package Lightblock
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'lightblock_pagespeed_api_key' );
delete_option( 'lightblock_pagespeed_strategy' );
delete_option( 'lightblock_pagespeed_data' );

delete_post_meta_by_key( 'lightblock_pagespeed_data' );
