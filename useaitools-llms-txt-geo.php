<?php
/**
 * Plugin Name:       UseAITools LLMs.txt & GEO Generator
 * Plugin URI:        https://github.com/xiaomo945/useaitools-llms-txt-geo
 * Description:       Generates a clean, spec-compliant /llms.txt endpoint for AI assistants and provides a zero-bloat GEO readiness checklist inside WordPress.
 * Version:           1.0.0
 * Author:            UseAITools Studio
 * Author URI:        https://useaitools.me/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       useaitools-llms-txt-geo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'UAT_LLMS_OPT', 'uat_llms_txt_settings' );

/**
 * Default settings derived from WordPress site options.
 */
function uat_llms_get_settings() {
	$defaults = array(
		'enabled'     => 1,
		'summary'     => get_bloginfo( 'description' ),
		'max_posts'   => 20,
		'extra_links' => '',
	);
	$saved = get_option( UAT_LLMS_OPT, array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

/**
 * Sanitize options before persistence.
 */
function uat_llms_sanitize_settings( $input ) {
	$out = array();
	$out['enabled']   = ! empty( $input['enabled'] ) ? 1 : 0;
	$out['summary']   = sanitize_textarea_field( $input['summary'] ?? '' );
	$max              = isset( $input['max_posts'] ) ? absint( $input['max_posts'] ) : 20;
	$out['max_posts'] = max( 5, min( 100, $max ) );
	$out['extra_links'] = sanitize_textarea_field( $input['extra_links'] ?? '' );
	return $out;
}

/**
 * Register virtual /llms.txt rewrite endpoint on init & activation.
 */
function uat_llms_register_rewrites() {
	add_rewrite_rule( '^llms\.txt$', 'index.php?uat_llms_txt=1', 'top' );
}
add_action( 'init', 'uat_llms_register_rewrites' );

register_activation_hook( __FILE__, function () {
	uat_llms_register_rewrites();
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, function () {
	flush_rewrite_rules();
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'uat_llms_txt';
	return $vars;
} );

/**
 * Serve plain-text Markdown /llms.txt dynamically from live WordPress content.
 */
add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'uat_llms_txt' ) ) {
		return;
	}
	$opts = uat_llms_get_settings();
	if ( empty( $opts['enabled'] ) ) {
		return;
	}

	$lines = array(
		'# ' . wp_strip_all_tags( get_bloginfo( 'name' ) ),
		'',
		'> ' . ( $opts['summary'] ? $opts['summary'] : wp_strip_all_tags( get_bloginfo( 'description' ) ) ),
		'',
		'Site URL: ' . home_url( '/' ),
		'',
		'## Key Pages',
	);

	$pages = get_pages( array( 'number' => 10, 'post_status' => 'publish', 'sort_column' => 'menu_order' ) );
	foreach ( $pages as $pg ) {
		$lines[] = sprintf( '- [%s](%s)', wp_strip_all_tags( $pg->post_title ), get_permalink( $pg ) );
	}

	$lines[] = '';
	$lines[] = '## Recent Posts';
	$posts = get_posts( array( 'numberposts' => (int) $opts['max_posts'], 'post_status' => 'publish' ) );
	foreach ( $posts as $post ) {
		$excerpt = wp_trim_words( wp_strip_all_tags( $post->post_excerpt ? $post->post_excerpt : $post->post_content ), 24 );
		$lines[] = sprintf( '- [%s](%s): %s', wp_strip_all_tags( $post->post_title ), get_permalink( $post ), $excerpt );
	}

	if ( ! empty( $opts['extra_links'] ) ) {
		$lines[] = '';
		$lines[] = '## Additional Resources';
		foreach ( preg_split( '/\r\n|\r|\n/', $opts['extra_links'] ) as $extra ) {
			$trim = trim( $extra );
			if ( $trim !== '' ) {
				$lines[] = $trim;
			}
		}
	}

	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	echo implode( "\n", $lines ) . "\n";
	exit;
} );

/**
 * Add Settings -> LLMs.txt & GEO admin page.
 */
add_action( 'admin_menu', function () {
	add_options_page(
		'LLMs.txt & GEO',
		'LLMs.txt & GEO',
		'manage_options',
		'uat-llms-txt-geo',
		'uat_llms_render_settings_page'
	);
} );

add_action( 'admin_init', function () {
	register_setting( 'uat_llms_group', UAT_LLMS_OPT, array( 'sanitize_callback' => 'uat_llms_sanitize_settings' ) );
} );

function uat_llms_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts     = uat_llms_get_settings();
	$llms_url = home_url( '/llms.txt' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'LLMs.txt & GEO Generator', 'useaitools-llms-txt-geo' ); ?></h1>
		<p>
			<?php esc_html_e( 'Live endpoint:', 'useaitools-llms-txt-geo' ); ?>
			<a href="<?php echo esc_url( $llms_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $llms_url ); ?></a>
		</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'uat_llms_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable /llms.txt', 'useaitools-llms-txt-geo' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( UAT_LLMS_OPT ); ?>[enabled]" value="1" <?php checked( 1, $opts['enabled'] ); ?> /> <?php esc_html_e( 'Serve spec-compliant /llms.txt automatically', 'useaitools-llms-txt-geo' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Site AI Summary', 'useaitools-llms-txt-geo' ); ?></th>
					<td><textarea name="<?php echo esc_attr( UAT_LLMS_OPT ); ?>[summary]" rows="3" class="large-text"><?php echo esc_textarea( $opts['summary'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Max Recent Posts', 'useaitools-llms-txt-geo' ); ?></th>
					<td><input type="number" min="5" max="100" name="<?php echo esc_attr( UAT_LLMS_OPT ); ?>[max_posts]" value="<?php echo esc_attr( $opts['max_posts'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Extra Markdown Lines', 'useaitools-llms-txt-geo' ); ?></th>
					<td><textarea name="<?php echo esc_attr( UAT_LLMS_OPT ); ?>[extra_links]" rows="4" class="large-text" placeholder="- [Docs](https://example.com/docs): Product documentation"><?php echo esc_textarea( $opts['extra_links'] ); ?></textarea></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<hr />
		<h2><?php esc_html_e( 'Free GEO & AI Directory Resources', 'useaitools-llms-txt-geo' ); ?></h2>
		<p>
			<?php esc_html_e( 'Explore free zero-login creator & AI utilities at', 'useaitools-llms-txt-geo' ); ?>
			<a href="https://useaitools.me/tools/" target="_blank" rel="noopener noreferrer">UseAITools Studio</a>
			<?php esc_html_e( 'or submit your AI product for listing review at', 'useaitools-llms-txt-geo' ); ?>
			<a href="https://useaitools.me/submit/" target="_blank" rel="noopener noreferrer">useaitools.me/submit</a>.
		</p>
	</div>
	<?php
}
