<?php
/**
 * Plugin Name:       UseAITools LLMs.txt & GEO Generator
 * Plugin URI:        https://github.com/xiaomo945/useaitools-llms-txt-geo
 * Description:       Generates a clean /llms.txt endpoint, optional AI crawler robots.txt rules, and an EU AI Act Article 50 [ai_disclosure] shortcode inside WordPress.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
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
define( 'UAT_LLMS_VER', '1.1.0' );

/**
 * Default settings derived from WordPress site options.
 *
 * @return array<string, mixed>
 */
function uat_llms_get_settings() {
	$defaults = array(
		'enabled'             => 1,
		'summary'             => wp_strip_all_tags( (string) get_bloginfo( 'description' ) ),
		'max_posts'           => 20,
		'extra_links'         => '',
		'allow_ai_bots'       => 1,
		'ai_disclosure_mode'  => 'assisted',
		'ai_disclosure_label' => 'AI-assisted content reviewed by human editors.',
		'ai_meta_sitewide'    => 0,
	);
	$saved = get_option( UAT_LLMS_OPT, array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

/**
 * Sanitize plugin options before database persistence.
 *
 * @param mixed $input Raw submitted form array.
 * @return array<string, mixed>
 */
function uat_llms_sanitize_settings( $input ) {
	if ( ! is_array( $input ) ) {
		$input = array();
	}

	$out                  = array();
	$out['enabled']       = ! empty( $input['enabled'] ) ? 1 : 0;
	$out['summary']       = sanitize_textarea_field( (string) ( $input['summary'] ?? '' ) );
	$max                  = isset( $input['max_posts'] ) ? absint( $input['max_posts'] ) : 20;
	$out['max_posts']     = max( 5, min( 100, $max ) );
	$out['extra_links']   = sanitize_textarea_field( (string) ( $input['extra_links'] ?? '' ) );
	$out['allow_ai_bots'] = ! empty( $input['allow_ai_bots'] ) ? 1 : 0;

	$raw_mode                 = sanitize_key( (string) ( $input['ai_disclosure_mode'] ?? 'assisted' ) );
	$out['ai_disclosure_mode'] = in_array( $raw_mode, array( 'assisted', 'generated', 'none' ), true ) ? $raw_mode : 'assisted';

	$raw_label                 = sanitize_text_field( (string) ( $input['ai_disclosure_label'] ?? '' ) );
	$out['ai_disclosure_label'] = '' !== $raw_label ? $raw_label : 'AI-assisted content reviewed by human editors.';
	$out['ai_meta_sitewide']    = ! empty( $input['ai_meta_sitewide'] ) ? 1 : 0;

	return $out;
}

/**
 * Register virtual /llms.txt rewrite endpoint on init & activation.
 */
function uat_llms_register_rewrites() {
	add_rewrite_rule( '^llms\.txt$', 'index.php?uat_llms_txt=1', 'top' );
}
add_action( 'init', 'uat_llms_register_rewrites' );

/**
 * Flush rewrite rules cleanly upon activation.
 */
function uat_llms_activate() {
	uat_llms_register_rewrites();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'uat_llms_activate' );

/**
 * Flush rewrite rules cleanly upon deactivation.
 */
function uat_llms_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'uat_llms_deactivate' );

/**
 * Whitelist custom query var for /llms.txt resolution.
 *
 * @param array<int, string> $vars Registered query vars.
 * @return array<int, string>
 */
function uat_llms_query_vars( $vars ) {
	$vars[] = 'uat_llms_txt';
	return $vars;
}
add_filter( 'query_vars', 'uat_llms_query_vars' );

/**
 * Serve plain-text Markdown /llms.txt dynamically from live WordPress content.
 */
function uat_llms_template_redirect() {
	if ( ! get_query_var( 'uat_llms_txt' ) ) {
		return;
	}
	$opts = uat_llms_get_settings();
	if ( empty( $opts['enabled'] ) ) {
		return;
	}

	$site_name = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
	$summary   = '' !== $opts['summary'] ? $opts['summary'] : wp_strip_all_tags( (string) get_bloginfo( 'description' ) );

	$lines = array(
		'# ' . $site_name,
		'',
		'> ' . $summary,
		'',
		'Site URL: ' . esc_url_raw( home_url( '/' ) ),
		'',
		'## Key Pages',
	);

	$pages = get_pages(
		array(
			'number'      => 10,
			'post_status' => 'publish',
			'sort_column' => 'menu_order',
		)
	);
	if ( is_array( $pages ) ) {
		foreach ( $pages as $pg ) {
			$lines[] = sprintf(
				'- [%s](%s)',
				wp_strip_all_tags( (string) $pg->post_title ),
				esc_url_raw( (string) get_permalink( $pg ) )
			);
		}
	}

	$lines[] = '';
	$lines[] = '## Recent Posts';
	$posts   = get_posts(
		array(
			'numberposts' => (int) $opts['max_posts'],
			'post_status' => 'publish',
		)
	);
	if ( is_array( $posts ) ) {
		foreach ( $posts as $post_item ) {
			$raw_body = '' !== $post_item->post_excerpt ? $post_item->post_excerpt : $post_item->post_content;
			$excerpt  = wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $raw_body ) ), 24 );
			$lines[]  = sprintf(
				'- [%s](%s): %s',
				wp_strip_all_tags( (string) $post_item->post_title ),
				esc_url_raw( (string) get_permalink( $post_item ) ),
				$excerpt
			);
		}
	}

	if ( ! empty( $opts['extra_links'] ) ) {
		$lines[]     = '';
		$lines[]     = '## Additional Resources';
		$extra_lines = preg_split( '/\r\n|\r|\n/', (string) $opts['extra_links'] );
		if ( is_array( $extra_lines ) ) {
			foreach ( $extra_lines as $extra ) {
				$trim = trim( (string) $extra );
				if ( '' !== $trim ) {
					$lines[] = $trim;
				}
			}
		}
	}

	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Robots-Tag: noindex' );
	echo implode( "\n", $lines ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text text/plain endpoint with nosniff.
	exit;
}
add_action( 'template_redirect', 'uat_llms_template_redirect' );

/**
 * Append explicit AI search/assistant Allow rules in WordPress virtual robots.txt when enabled.
 *
 * @param string $output Existing virtual robots.txt text.
 * @param bool   $public Whether the site is marked searchable in Reading settings.
 * @return string
 */
function uat_llms_robots_txt( $output, $public ) {
	if ( ! $public ) {
		return $output;
	}
	$opts = uat_llms_get_settings();
	if ( empty( $opts['allow_ai_bots'] ) ) {
		return $output;
	}

	$ai_bots = array( 'GPTBot', 'OAI-SearchBot', 'ClaudeBot', 'Claude-SearchBot', 'PerplexityBot' );
	$append  = "\n# AI Search & Assistant Crawlers (UseAITools LLMs.txt & GEO)\n";
	foreach ( $ai_bots as $bot ) {
		if ( false === stripos( $output, 'User-agent: ' . $bot ) ) {
			$append .= "User-agent: {$bot}\nAllow: /\n\n";
		}
	}
	return rtrim( (string) $output ) . "\n" . $append;
}
add_filter( 'robots_txt', 'uat_llms_robots_txt', 20, 2 );

/**
 * Render an EU AI Act Article 50 compliant transparent disclosure notice via [ai_disclosure].
 *
 * @param array<string, string>|string $atts Shortcode attributes.
 * @return string Escaped semantic HTML notice.
 */
function uat_llms_ai_disclosure_shortcode( $atts ) {
	$opts = uat_llms_get_settings();
	$pair = shortcode_atts(
		array(
			'mode'  => 'none' === $opts['ai_disclosure_mode'] ? 'assisted' : $opts['ai_disclosure_mode'],
			'label' => $opts['ai_disclosure_label'],
			'tool'  => '',
			'note'  => '',
			'link'  => '',
		),
		is_array( $atts ) ? $atts : array(),
		'ai_disclosure'
	);

	$mode_raw = sanitize_key( (string) $pair['mode'] );
	$mode     = in_array( $mode_raw, array( 'assisted', 'generated' ), true ) ? $mode_raw : 'assisted';
	$badge    = 'generated' === $mode
		? __( 'AI-Generated Content (EU AI Act Art. 50)', 'useaitools-llms-txt-geo' )
		: __( 'AI-Assisted Content (EU AI Act Art. 50)', 'useaitools-llms-txt-geo' );

	$label    = sanitize_text_field( (string) $pair['label'] );
	$tool     = sanitize_text_field( (string) $pair['tool'] );
	$note     = sanitize_text_field( (string) $pair['note'] );
	$link_url = '' !== $pair['link'] ? esc_url( (string) $pair['link'], array( 'http', 'https' ) ) : '';

	$html  = '<aside class="uat-ai-disclosure" role="note" data-article-50="true" data-ai-mode="' . esc_attr( $mode ) . '" style="margin:1rem 0;padding:0.75rem 1rem;border-left:4px solid #0f766e;background:#f8fafc;color:#0f172a;font-size:0.92rem;line-height:1.5;">';
	$html .= '<strong>' . esc_html( $badge ) . ':</strong> ';
	$html .= '<span>' . esc_html( $label ) . '</span>';
	if ( '' !== $tool ) {
		$html .= ' <span>(' . esc_html__( 'Tools:', 'useaitools-llms-txt-geo' ) . ' ' . esc_html( $tool ) . ')</span>';
	}
	if ( '' !== $note ) {
		$html .= ' <span>' . esc_html( $note ) . '</span>';
	}
	if ( '' !== $link_url ) {
		$html .= ' <a href="' . esc_url( $link_url ) . '" rel="noopener noreferrer">' . esc_html__( 'Provenance details', 'useaitools-llms-txt-geo' ) . '</a>';
	}
	$html .= '</aside>';

	return $html;
}
add_shortcode( 'ai_disclosure', 'uat_llms_ai_disclosure_shortcode' );

/**
 * Output machine-readable Article 50 disclosure meta tags when active on page or sitewide.
 */
function uat_llms_head_meta() {
	$opts = uat_llms_get_settings();
	if ( 'none' === $opts['ai_disclosure_mode'] ) {
		return;
	}

	$should_emit = ! empty( $opts['ai_meta_sitewide'] );
	if ( ! $should_emit && is_singular() ) {
		$post_obj = get_post();
		if ( $post_obj instanceof WP_Post && has_shortcode( (string) $post_obj->post_content, 'ai_disclosure' ) ) {
			$should_emit = true;
		}
	}

	if ( ! $should_emit ) {
		return;
	}

	echo '<meta name="ai-disclosure" content="' . esc_attr( $opts['ai_disclosure_mode'] ) . '" />' . "\n";
	echo '<meta name="ai-provenance-standard" content="eu-ai-act-article-50;iptc-trainedAlgorithmicMedia" />' . "\n";
}
add_action( 'wp_head', 'uat_llms_head_meta', 5 );

/**
 * Add Settings -> LLMs.txt & GEO admin page.
 */
function uat_llms_admin_menu() {
	add_options_page(
		__( 'LLMs.txt & GEO', 'useaitools-llms-txt-geo' ),
		__( 'LLMs.txt & GEO', 'useaitools-llms-txt-geo' ),
		'manage_options',
		'uat-llms-txt-geo',
		'uat_llms_render_settings_page'
	);
}
add_action( 'admin_menu', 'uat_llms_admin_menu' );

/**
 * Register plugin settings group and sanitization handler.
 */
function uat_llms_admin_init() {
	register_setting(
		'uat_llms_group',
		UAT_LLMS_OPT,
		array( 'sanitize_callback' => 'uat_llms_sanitize_settings' )
	);
}
add_action( 'admin_init', 'uat_llms_admin_init' );

/**
 * Render the Settings -> LLMs.txt & GEO admin configuration screen.
 */
function uat_llms_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts       = uat_llms_get_settings();
	$llms_url   = home_url( '/llms.txt' );
	$site_url   = home_url( '/' );
	$audit_link = 'https://useaitools.me/tools/llms-txt-generator/?url=' . rawurlencode( $site_url );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'LLMs.txt, GEO & EU AI Act Article 50 Settings', 'useaitools-llms-txt-geo' ); ?></h1>
		<p>
			<?php esc_html_e( 'Live endpoint:', 'useaitools-llms-txt-geo' ); ?>
			<a href="<?php echo esc_url( $llms_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $llms_url ); ?></a>
			&nbsp;|&nbsp;
			<a href="<?php echo esc_url( $audit_link ); ?>" class="button button-secondary" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Run Free Live GEO & Article 50 Audit', 'useaitools-llms-txt-geo' ); ?></a>
		</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'uat_llms_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable /llms.txt', 'useaitools-llms-txt-geo' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( UAT_LLMS_OPT ); ?>[enabled]" value="1" <?php checked( 1, (int) $opts['enabled'] ); ?> /> <?php esc_html_e( 'Serve spec-compliant /llms.txt automatically', 'useaitools-llms-txt-geo' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Allow AI Search Crawlers', 'useaitools-llms-txt-geo' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( UAT_LLMS_OPT ); ?>[allow_ai_bots]" value="1" <?php checked( 1, (int) $opts['allow_ai_bots'] ); ?> /> <?php esc_html_e( 'Allow GPTBot, OAI-SearchBot, ClaudeBot, and PerplexityBot in virtual robots.txt', 'useaitools-llms-txt-geo' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Site AI Summary', 'useaitools-llms-txt-geo' ); ?></th>
					<td><textarea name="<?php echo esc_attr( UAT_LLMS_OPT ); ?>[summary]" rows="3" class="large-text"><?php echo esc_textarea( (string) $opts['summary'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Max Recent Posts', 'useaitools-llms-txt-geo' ); ?></th>
					<td><input type="number" min="5" max="100" name="<?php echo esc_attr( UAT_LLMS_OPT ); ?>[max_posts]" value="<?php echo esc_attr( (string) $opts['max_posts'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Extra Markdown Lines', 'useaitools-llms-txt-geo' ); ?></th>
					<td><textarea name="<?php echo esc_attr( UAT_LLMS_OPT ); ?>[extra_links]" rows="4" class="large-text" placeholder="- [Docs](https://example.com/docs): Product documentation"><?php echo esc_textarea( (string) $opts['extra_links'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'EU AI Act Article 50 Default Mode', 'useaitools-llms-txt-geo' ); ?></th>
					<td>
						<select name="<?php echo esc_attr( UAT_LLMS_OPT ); ?>[ai_disclosure_mode]">
							<option value="assisted" <?php selected( 'assisted', $opts['ai_disclosure_mode'] ); ?>><?php esc_html_e( 'assisted (AI-assisted + human reviewed)', 'useaitools-llms-txt-geo' ); ?></option>
							<option value="generated" <?php selected( 'generated', $opts['ai_disclosure_mode'] ); ?>><?php esc_html_e( 'generated (AI-generated disclosure)', 'useaitools-llms-txt-geo' ); ?></option>
							<option value="none" <?php selected( 'none', $opts['ai_disclosure_mode'] ); ?>><?php esc_html_e( 'none (Disable automatic meta emission)', 'useaitools-llms-txt-geo' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Default [ai_disclosure] Label', 'useaitools-llms-txt-geo' ); ?></th>
					<td><input type="text" class="regular-text" name="<?php echo esc_attr( UAT_LLMS_OPT ); ?>[ai_disclosure_label]" value="<?php echo esc_attr( (string) $opts['ai_disclosure_label'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Sitewide Article 50 Meta Tags', 'useaitools-llms-txt-geo' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( UAT_LLMS_OPT ); ?>[ai_meta_sitewide]" value="1" <?php checked( 1, (int) $opts['ai_meta_sitewide'] ); ?> /> <?php esc_html_e( 'Emit ai-disclosure & IPTC provenance meta tags across all pages (otherwise only on posts using [ai_disclosure])', 'useaitools-llms-txt-geo' ); ?></label></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<hr />
		<h2><?php esc_html_e( 'EU AI Act Article 50 [ai_disclosure] Shortcode Usage', 'useaitools-llms-txt-geo' ); ?></h2>
		<p><?php esc_html_e( 'Drop the shortcode below into any post or page to display a clean transparency notice and emit machine-readable provenance meta tags:', 'useaitools-llms-txt-geo' ); ?></p>
		<pre><code>[ai_disclosure mode="assisted" label="Drafted with AI assistance and verified by human editors." tool="Claude / GPT"]</code></pre>
		<h2><?php esc_html_e( 'Free GEO, Image Provenance & AI Directory Resources', 'useaitools-llms-txt-geo' ); ?></h2>
		<p>
			<a href="<?php echo esc_url( $audit_link ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Live LLMs.txt Generator & Checker', 'useaitools-llms-txt-geo' ); ?></a>
			&nbsp;·&nbsp;
			<a href="https://useaiimage.com/article-50-ai-provenance/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Free Image C2PA / IPTC Article 50 Inspector', 'useaitools-llms-txt-geo' ); ?></a>
			&nbsp;·&nbsp;
			<a href="https://useaitools.me/tools/eu-gpsr-label-generator/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'EU GPSR Label Generator', 'useaitools-llms-txt-geo' ); ?></a>
			&nbsp;·&nbsp;
			<a href="https://kdp-geo-micro-api.f76560453.workers.dev/health" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'GEO Auditor Micro-API Spec', 'useaitools-llms-txt-geo' ); ?></a>
			&nbsp;·&nbsp;
			<a href="https://useaitools.me/submit/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'List Your AI Tool on UseAITools', 'useaitools-llms-txt-geo' ); ?></a>
		</p>
	</div>
	<?php
}
