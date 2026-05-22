<?php
/**
 * Admin settings page for Utviklet Av.
 *
 * Settings → Utviklet Av
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Utvav_Settings {

	const OPTION_KEY = 'utvav_options';
	const PAGE_SLUG  = 'utviklet-av';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_filter(
			'plugin_action_links_' . plugin_basename( UTVAV_PLUGIN_DIR . 'utviklet-av.php' ),
			array( __CLASS__, 'action_links' )
		);
	}

	public static function add_menu() {
		add_options_page(
			__( 'Utviklet Av', 'utviklet-av' ),
			__( 'Utviklet Av', 'utviklet-av' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'utviklet-av' ) . '</a>'
		);
		return $links;
	}

	public static function register_settings() {
		register_setting(
			'utvav_settings_group',
			self::OPTION_KEY,
			array( __CLASS__, 'sanitize' )
		);

		add_settings_section(
			'utvav_source',
			__( 'Source', 'utviklet-av' ),
			array( __CLASS__, 'render_source_intro' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'mode',
			__( 'Mode', 'utviklet-av' ),
			array( __CLASS__, 'render_field' ),
			self::PAGE_SLUG,
			'utvav_source',
			array( 'key' => 'mode', 'type' => 'mode', 'desc' => __( 'CDN mode pulls the widget from your central script, so updates push to all sites automatically.', 'utviklet-av' ) )
		);
		add_settings_field(
			'cdn_url',
			__( 'CDN script URL', 'utviklet-av' ),
			array( __CLASS__, 'render_field' ),
			self::PAGE_SLUG,
			'utvav_source',
			array( 'key' => 'cdn_url', 'type' => 'url', 'desc' => __( 'Used when Mode is set to CDN. Typically the jsDelivr URL from the deploy guide.', 'utviklet-av' ) )
		);

		add_settings_section(
			'utvav_main',
			__( 'Widget content', 'utviklet-av' ),
			array( __CLASS__, 'render_content_intro' ),
			self::PAGE_SLUG
		);

		$fields = array(
			'logo_url'     => array( __( 'Logo URL', 'utviklet-av' ), 'text', __( 'Full URL to the logo image (SVG, PNG, or AVIF).', 'utviklet-av' ) ),
			'logo_width'   => array( __( 'Logo width (px)', 'utviklet-av' ), 'number', __( 'Width in pixels. Height auto-scales.', 'utviklet-av' ) ),
			'pre_text'     => array( __( 'Pre-text', 'utviklet-av' ), 'text', __( 'Text shown before the logo, e.g. "Utviklet av:".', 'utviklet-av' ) ),
			'tooltip_text' => array( __( 'Tooltip text', 'utviklet-av' ), 'text', __( 'The text that appears on hover/focus.', 'utviklet-av' ) ),
			'link_url'     => array( __( 'Link URL', 'utviklet-av' ), 'url', __( 'Where clicking the logo (or tooltip) sends the visitor.', 'utviklet-av' ) ),
			'link_target'  => array( __( 'Open link in', 'utviklet-av' ), 'target', '' ),
			'bg_color'     => array( __( 'Tooltip background', 'utviklet-av' ), 'color', '' ),
			'text_color'   => array( __( 'Tooltip text color', 'utviklet-av' ), 'color', '' ),
			'auto_footer'  => array( __( 'Auto-inject into site footer', 'utviklet-av' ), 'checkbox', __( 'Adds the widget automatically via wp_footer. Leave off if you want to place it manually with the shortcode.', 'utviklet-av' ) ),
		);

		foreach ( $fields as $key => $meta ) {
			add_settings_field(
				$key,
				$meta[0],
				array( __CLASS__, 'render_field' ),
				self::PAGE_SLUG,
				'utvav_main',
				array(
					'key'  => $key,
					'type' => $meta[1],
					'desc' => $meta[2],
				)
			);
		}
	}

	public static function sanitize( $input ) {
		$out = array();
		$out['mode']         = ( isset( $input['mode'] ) && 'cdn' === $input['mode'] ) ? 'cdn' : 'local';
		$out['cdn_url']      = isset( $input['cdn_url'] ) ? esc_url_raw( $input['cdn_url'] ) : '';
		$out['logo_url']     = isset( $input['logo_url'] ) ? esc_url_raw( $input['logo_url'] ) : '';
		$out['logo_width']   = isset( $input['logo_width'] ) ? max( 20, min( 600, (int) $input['logo_width'] ) ) : 100;
		$out['pre_text']     = isset( $input['pre_text'] ) ? sanitize_text_field( $input['pre_text'] ) : '';
		$out['tooltip_text'] = isset( $input['tooltip_text'] ) ? sanitize_text_field( $input['tooltip_text'] ) : '';
		$out['link_url']     = isset( $input['link_url'] ) ? esc_url_raw( $input['link_url'] ) : '';
		$out['link_target']  = ( isset( $input['link_target'] ) && '_self' === $input['link_target'] ) ? '_self' : '_blank';
		$out['bg_color']     = isset( $input['bg_color'] ) ? self::sanitize_color( $input['bg_color'] ) : '#03aca8';
		$out['text_color']   = isset( $input['text_color'] ) ? self::sanitize_color( $input['text_color'] ) : '#ffffff';
		$out['auto_footer']  = ! empty( $input['auto_footer'] ) ? 1 : 0;
		return $out;
	}

	private static function sanitize_color( $value ) {
		$value = trim( (string) $value );
		if ( preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', $value ) ) {
			return $value;
		}
		return '';
	}

	public static function render_source_intro() {
		echo '<p>' . esc_html__( 'Choose whether this site uses the bundled local widget or loads it from your central CDN script.', 'utviklet-av' ) . '</p>';
	}

	public static function render_content_intro() {
		echo '<p>' . esc_html__( 'In Local mode these fields are used directly. In CDN mode they are passed to the remote loader as overrides — leave any field empty to inherit the CDN default.', 'utviklet-av' ) . '</p>';
	}

	public static function render_field( $args ) {
		$opt   = utvav_get_options();
		$key   = $args['key'];
		$type  = $args['type'];
		$desc  = $args['desc'];
		$value = isset( $opt[ $key ] ) ? $opt[ $key ] : '';
		$name  = self::OPTION_KEY . '[' . $key . ']';

		switch ( $type ) {
			case 'number':
				printf(
					'<input type="number" name="%s" value="%s" min="20" max="600" step="1" class="small-text" />',
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;
			case 'url':
			case 'text':
				printf(
					'<input type="%s" name="%s" value="%s" class="regular-text" />',
					esc_attr( $type ),
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;
			case 'color':
				printf(
					'<input type="color" name="%s" value="%s" />',
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;
			case 'checkbox':
				printf(
					'<label><input type="checkbox" name="%s" value="1" %s /> %s</label>',
					esc_attr( $name ),
					checked( 1, (int) $value, false ),
					esc_html( $desc )
				);
				$desc = ''; // already shown in label
				break;
			case 'target':
				$value = $value ? $value : '_blank';
				printf(
					'<select name="%s">
						<option value="_blank"%s>%s</option>
						<option value="_self"%s>%s</option>
					</select>',
					esc_attr( $name ),
					selected( '_blank', $value, false ),
					esc_html__( 'New tab', 'utviklet-av' ),
					selected( '_self', $value, false ),
					esc_html__( 'Same tab', 'utviklet-av' )
				);
				break;
			case 'mode':
				$value = $value ? $value : 'local';
				printf(
					'<label style="display:block;margin-bottom:6px"><input type="radio" name="%1$s" value="local" %2$s /> %3$s</label>
					<label style="display:block"><input type="radio" name="%1$s" value="cdn" %4$s /> %5$s</label>',
					esc_attr( $name ),
					checked( 'local', $value, false ),
					esc_html__( 'Local — bundled CSS and markup (this plugin only)', 'utviklet-av' ),
					checked( 'cdn', $value, false ),
					esc_html__( 'CDN — load from central script (auto-updates across all sites)', 'utviklet-av' )
				);
				break;
		}

		if ( $desc ) {
			echo ' <p class="description">' . esc_html( $desc ) . '</p>';
		}
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$opt = utvav_get_options();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Utviklet Av', 'utviklet-av' ); ?></h1>

			<p>
				<?php esc_html_e( 'Insert the widget anywhere with the shortcode:', 'utviklet-av' ); ?>
				<code>[utviklet_av]</code>
			</p>
			<p>
				<?php esc_html_e( 'You can override any field per-shortcode, e.g.', 'utviklet-av' ); ?>
				<code>[utviklet_av text="Trenger du ny nettside?" url="https://utavboksen.no/nettside"]</code>
			</p>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'utvav_settings_group' );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>

			<h2><?php esc_html_e( 'Live preview', 'utviklet-av' ); ?></h2>
			<div style="background:#f6f7f7;border:1px solid #dcdcde;padding:24px;border-radius:6px;">
				<?php echo utvav_render(); ?>
			</div>
			<p class="description">
				<?php esc_html_e( 'Hover the logo to see the tooltip. Save changes to refresh the preview.', 'utviklet-av' ); ?>
			</p>
		</div>
		<?php
	}
}
