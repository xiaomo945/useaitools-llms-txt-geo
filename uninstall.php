<?php
/**
 * Uninstall cleanup for UseAITools LLMs.txt & GEO Generator.
 *
 * @package useaitools-llms-txt-geo
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'uat_llms_txt_settings' );
flush_rewrite_rules();
