<?php
/**
 * Plugin Name: Utviklet Av
 * Plugin URI:  https://utavboksen.no/nettside
 * Description: Adds the "Utviklet av:" footer credit widget with hoverable tooltip logo, matching the design used on utavboksen.no. Configurable via Settings → Utviklet Av and insertable via the [utviklet_av] shortcode.
 * Version:     1.0.0
 * Author:      Ut av Boksen
 * Author URI:  https://utavboksen.no
 * License:     GPL2
 * Text Domain: utviklet-av
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'UTVAV_VERSION', '1.0.0' );
define( 'UTVAV_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'UTVAV_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once UTVAV_PLUGIN_DIR . 'includes/class-settings.php';

/**
 * Return plugin options merged with defaults.
 */
function utvav_get_options() {
	$defaults = array(
		'mode'          => 'local', // 'local' = bundled CSS/markup, 'cdn' = remote loader script
		'cdn_url'       => 'https://cdn.jsdelivr.net/gh/kevojuice/utviklet-av@latest/cdn/utviklet-av.js',
		'logo_url'      => UTVAV_PLUGIN_URL . 'assets/ut-av-boksen-logo.svg',
		'logo_width'    => 100,
		'pre_text'      => __( 'Utviklet av:', 'utviklet-av' ),
		'tooltip_text' => __( 'Skal vi jobbe sammen?', 'utviklet-av' ),
		'link_url'      => 'https://utavboksen.no/nettside',
		'link_target'   => '_blank',
		'bg_color'      => '#03aca8',
		'text_color'    => '#ffffff',
		'auto_footer'   => 0,
	);

	$saved = get_option( 'utvav_options', array() );
	return wp_parse_args( $saved, $defaults );
}

/**
 * Enqueue front-end stylesheet and inject CSS variables for the configured colors.
 *
 * In 'local' mode this loads the bundled CSS. In 'cdn' mode this enqueues the
 * remote loader script (the loader injects its own CSS), so updates pushed
 * to the CDN propagate to this site automatically.
 */
function utvav_enqueue_styles() {
	$opt = utvav_get_options();

	if ( 'cdn' === $opt['mode'] && ! empty( $opt['cdn_url'] ) ) {
		// Register the remote loader; data-* attributes are added below via the
		// script_loader_tag filter so per-site overrides ride along with the script.
		wp_enqueue_script( 'utviklet-av-cdn', $opt['cdn_url'], array(), null, true );
		return;
	}

	// Local mode — bundled CSS with per-site colors via inline custom properties.
	wp_enqueue_style(
		'utviklet-av',
		UTVAV_PLUGIN_URL . 'assets/utviklet-av.css',
		array(),
		UTVAV_VERSION
	);

	$inline = sprintf(
		':root{--utvav-bg:%s;--utvav-text:%s;--utvav-logo-w:%dpx;}',
		esc_attr( $opt['bg_color'] ),
		esc_attr( $opt['text_color'] ),
		(int) $opt['logo_width']
	);
	wp_add_inline_style( 'utviklet-av', $inline );
}
add_action( 'wp_enqueue_scripts', 'utvav_enqueue_styles' );

/**
 * Attach data-* attributes to the CDN <script> tag so the loader reads
 * this site's overrides instead of relying on its baked-in defaults.
 */
function utvav_filter_cdn_script_tag( $tag, $handle ) {
	if ( 'utviklet-av-cdn' !== $handle ) {
		return $tag;
	}
	$opt = utvav_get_options();
	$attrs = array(
		'data-logo'         => esc_url( $opt['logo_url'] ),
		'data-width'        => (int) $opt['logo_width'],
		'data-pre'          => esc_attr( $opt['pre_text'] ),
		'data-text'         => esc_attr( $opt['tooltip_text'] ),
		'data-url'          => esc_url( $opt['link_url'] ),
		'data-bg'           => esc_attr( $opt['bg_color'] ),
		'data-color'        => esc_attr( $opt['text_color'] ),
		'data-target-blank' => ( '_blank' === $opt['link_target'] ) ? 'true' : 'false',
	);
	$pairs = '';
	foreach ( $attrs as $k => $v ) {
		$pairs .= ' ' . $k . '="' . $v . '"';
	}
	// Insert attributes + defer right before the closing of the opening <script ...>
	return preg_replace( '/<script /', '<script defer ' . $pairs . ' ', $tag, 1 );
}
add_filter( 'script_loader_tag', 'utvav_filter_cdn_script_tag', 10, 2 );

/**
 * Render the widget. Used by both the shortcode and the optional auto-footer output.
 *
 * Accepts the same attribute keys as the shortcode so callers can override defaults.
 */
function utvav_render( $atts = array() ) {
	$opt = utvav_get_options();

	// CDN mode: output an empty mount point. The remote loader injects markup + CSS.
	if ( 'cdn' === $opt['mode'] && ! empty( $opt['cdn_url'] ) ) {
		return '<div id="utviklet-av"></div>';
	}

	$atts = shortcode_atts(
		array(
			'logo'   => $opt['logo_url'],
			'width'  => $opt['logo_width'],
			'pre'    => $opt['pre_text'],
			'text'   => $opt['tooltip_text'],
			'url'    => $opt['link_url'],
			'target' => $opt['link_target'],
		),
		$atts,
		'utviklet_av'
	);

	$target_attr = '';
	if ( '_blank' === $atts['target'] ) {
		$target_attr = ' target="_blank" rel="noopener noreferrer"';
	}

	$logo_style = '';
	if ( ! empty( $atts['width'] ) ) {
		$logo_style = sprintf( ' style="width:%dpx;height:auto;"', (int) $atts['width'] );
	}

	ob_start();
	?>
	<div class="utvav-wrap">
		<?php if ( ! empty( $atts['pre'] ) ) : ?>
			<span class="utvav-pre"><?php echo esc_html( $atts['pre'] ); ?></span>
		<?php endif; ?>
		<span class="utvav-tip" tabindex="0">
			<a class="utvav-logo-link" href="<?php echo esc_url( $atts['url'] ); ?>"<?php echo $target_attr; ?>>
				<img src="<?php echo esc_url( $atts['logo'] ); ?>" alt="<?php echo esc_attr( $atts['pre'] . ' ' . get_bloginfo( 'name' ) ); ?>"<?php echo $logo_style; ?> />
			</a>
			<span class="utvav-tooltip" role="tooltip">
				<a href="<?php echo esc_url( $atts['url'] ); ?>"<?php echo $target_attr; ?>>
					<?php echo esc_html( $atts['text'] ); ?>
				</a>
			</span>
		</span>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * [utviklet_av] shortcode.
 *
 * Examples:
 *   [utviklet_av]
 *   [utviklet_av text="Trenger du nettside?" url="https://utavboksen.no/nettside"]
 */
function utvav_shortcode( $atts ) {
	return utvav_render( $atts );
}
add_shortcode( 'utviklet_av', 'utvav_shortcode' );

/**
 * Optional: auto-append to wp_footer when enabled in settings.
 */
function utvav_maybe_auto_footer() {
	$opt = utvav_get_options();
	if ( empty( $opt['auto_footer'] ) ) {
		return;
	}
	echo '<div class="utvav-auto-footer">' . utvav_render() . '</div>';
}
add_action( 'wp_footer', 'utvav_maybe_auto_footer' );

/**
 * Boot the admin settings page.
 */
add_action( 'plugins_loaded', array( 'Utvav_Settings', 'init' ) );
