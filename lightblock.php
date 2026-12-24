<?php
/**
 * Plugin Name:       Lightblock
 * Plugin URI:        https://buildertoblocks.com/
 * Description:       Lightweight, server-rendered Gutenberg blocks for Google PageSpeed Insights and Lighthouse scores and metrics.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.0
 * Author:            Builder to Blocks
 * Author URI:        https://buildertoblocks.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lightblock
 *
 * @package Lightblock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'LIGHTBLOCK_VERSION', '1.0.0' );
define( 'LIGHTBLOCK_DIR', __DIR__ );

require_once LIGHTBLOCK_DIR . '/includes/class-lightblock-pagespeed-api.php';
require_once LIGHTBLOCK_DIR . '/includes/class-lightblock-blocks.php';
require_once LIGHTBLOCK_DIR . '/includes/class-lightblock-rest-controller.php';
require_once LIGHTBLOCK_DIR . '/includes/class-lightblock-abilities.php';
require_once LIGHTBLOCK_DIR . '/includes/class-lightblock-settings.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once LIGHTBLOCK_DIR . '/includes/class-lightblock-cli.php';
}

Lightblock_Blocks::register();
Lightblock_Rest_Controller::register();
Lightblock_Abilities::register();
Lightblock_Settings::register();
