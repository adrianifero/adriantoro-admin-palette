<?php
/**
 * Admin brand colors: live panel + CSS custom properties.
 *
 * @package AdrianToro_Admin_Palette
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Brand / palette module.
 */
final class ATAC_Brand_Colors {

	const OPTION_KEY = 'atac_brand_colors';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_live_css' ), 20 );
		add_action( 'admin_footer', array( $this, 'render_panel_markup' ) );
		add_action( 'wp_ajax_atac_save_brand_colors', array( $this, 'ajax_save' ) );
		add_action( 'wp_ajax_atac_reset_brand_colors', array( $this, 'ajax_reset' ) );
	}

	/**
	 * Default palette: WordPress admin defaults (no rebrand until the user chooses).
	 *
	 * @return array<string,string>
	 */
	public static function defaults() {
		// WordPress 7.2 Modern / Default admin scheme.
		return array(
			'menu_bg'         => '#1e1e1e',
			'menu_text'       => '#ffffff',
			'menu_highlight'  => '#3858e9',
			'admin_bar'       => '#1e1e1e',
			'primary_button'  => '#3858e9',
			'link'            => '#3858e9',
		);
	}

	/**
	 * Generic starter palettes (not tied to any business).
	 *
	 * @return array<string,array{label:string,colors:array<string,string>}>
	 */
	public static function presets() {
		return array(
			'default' => array(
				'label'  => __( 'WordPress default', 'adriantoro-admin-palette' ),
				'colors' => self::defaults(),
			),
			'slate'   => array(
				'label'  => __( 'Slate', 'adriantoro-admin-palette' ),
				'colors' => array(
					'menu_bg'        => '#2c3338',
					'menu_text'      => '#f0f0f1',
					'menu_highlight' => '#3c434a',
					'admin_bar'      => '#1d2327',
					'primary_button' => '#3858e9',
					'link'           => '#3858e9',
				),
			),
			'ocean'   => array(
				'label'  => __( 'Ocean', 'adriantoro-admin-palette' ),
				'colors' => array(
					'menu_bg'        => '#0b3d4a',
					'menu_text'      => '#e8f4f7',
					'menu_highlight' => '#14859b',
					'admin_bar'      => '#082c36',
					'primary_button' => '#14859b',
					'link'           => '#0e6e80',
				),
			),
			'forest'  => array(
				'label'  => __( 'Forest', 'adriantoro-admin-palette' ),
				'colors' => array(
					'menu_bg'        => '#1e3323',
					'menu_text'      => '#eef5ef',
					'menu_highlight' => '#2f6b3a',
					'admin_bar'      => '#152318',
					'primary_button' => '#2f6b3a',
					'link'           => '#246b34',
				),
			),
			'warm'    => array(
				'label'  => __( 'Warm', 'adriantoro-admin-palette' ),
				'colors' => array(
					'menu_bg'        => '#3a2a22',
					'menu_text'      => '#faf3ee',
					'menu_highlight' => '#c45c26',
					'admin_bar'      => '#2b1f19',
					'primary_button' => '#c45c26',
					'link'           => '#a84b1c',
				),
			),
		);
	}

	/**
	 * Field labels for the panel.
	 *
	 * @return array<string,string>
	 */
	public static function field_labels() {
		return array(
			'menu_bg'        => __( 'Menu background', 'adriantoro-admin-palette' ),
			'menu_text'      => __( 'Menu text', 'adriantoro-admin-palette' ),
			'menu_highlight' => __( 'Menu highlight', 'adriantoro-admin-palette' ),
			'admin_bar'      => __( 'Admin bar', 'adriantoro-admin-palette' ),
			'primary_button' => __( 'Primary button', 'adriantoro-admin-palette' ),
			'link'           => __( 'Links', 'adriantoro-admin-palette' ),
		);
	}

	/**
	 * Saved colors merged with defaults.
	 *
	 * @return array<string,string>
	 */
	public function get_colors() {
		$saved = get_option( self::OPTION_KEY, null );
		if ( null === $saved ) {
			$legacy = get_option( 'cad_brand_colors', null );
			if ( is_array( $legacy ) ) {
				update_option( self::OPTION_KEY, $legacy, false );
				delete_option( 'cad_brand_colors' );
				$saved = $legacy;
			} else {
				$saved = array();
			}
		}
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$colors = array_merge( self::defaults(), $saved );
		foreach ( $colors as $key => $value ) {
			$colors[ $key ] = $this->sanitize_hex( $value, self::defaults()[ $key ] );
		}
		return $colors;
	}

	/**
	 * Whether saved colors differ from WordPress defaults.
	 *
	 * @return bool
	 */
	public function is_customized() {
		return self::defaults() !== $this->get_colors();
	}

	/**
	 * Sanitize a hex color.
	 *
	 * @param string $color   Input.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	public function sanitize_hex( $color, $fallback = '#000000' ) {
		$color = is_string( $color ) ? trim( $color ) : '';
		if ( preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', $color ) ) {
			$color = strtolower( $color );
			if ( 4 === strlen( $color ) ) {
				$color = '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3];
			}
			return $color;
		}
		$sanitized = sanitize_hex_color( $color );
		return $sanitized ? strtolower( $sanitized ) : $fallback;
	}

	/**
	 * Enqueue panel assets on all admin screens for capable users.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue_assets( $hook_suffix ) {
		unset( $hook_suffix );

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_enqueue_style(
			'atac-color-panel',
			ATAC_PLUGIN_URL . 'assets/css/color-panel.css',
			array(),
			ATAC_VERSION
		);

		wp_enqueue_style(
			'atac-settings',
			ATAC_PLUGIN_URL . 'assets/css/settings.css',
			array(),
			ATAC_VERSION
		);

		wp_enqueue_script(
			'atac-color-panel',
			ATAC_PLUGIN_URL . 'assets/js/color-panel.js',
			array(),
			ATAC_VERSION,
			true
		);

		wp_localize_script(
			'atac-color-panel',
			'atacColorPanel',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'atac_brand_colors' ),
				'colors'   => $this->get_colors(),
				'defaults' => self::defaults(),
				'presets'  => self::presets(),
				'labels'   => self::field_labels(),
				'i18n'     => array(
					'title'           => __( 'Admin colors', 'adriantoro-admin-palette' ),
					'subtitle'        => __( 'Choose a starter palette or pick your own. Changes preview live. Save when you like them.', 'adriantoro-admin-palette' ),
					'starters'        => __( 'Starters', 'adriantoro-admin-palette' ),
					'yourColors'      => __( 'Your colors', 'adriantoro-admin-palette' ),
					'save'            => __( 'Save palette', 'adriantoro-admin-palette' ),
					'reset'           => __( 'Reset to default', 'adriantoro-admin-palette' ),
					'close'           => __( 'Close', 'adriantoro-admin-palette' ),
					'saved'           => __( 'Palette saved.', 'adriantoro-admin-palette' ),
					'resetDone'       => __( 'Reset to WordPress default.', 'adriantoro-admin-palette' ),
					'error'           => __( 'Could not save. Try again.', 'adriantoro-admin-palette' ),
					'openAria'        => __( 'Open admin color customizer', 'adriantoro-admin-palette' ),
					'saving'          => __( 'Saving…', 'adriantoro-admin-palette' ),
				),
			)
		);
	}

	/**
	 * Enqueue applied CSS variables + rules via wp_add_inline_style.
	 */
	public function enqueue_live_css() {
		if ( ! is_admin() ) {
			return;
		}

		$colors = $this->get_colors();
		$apply  = self::defaults() !== $colors;
		$css    = $this->build_css( $colors, $apply );

		wp_register_style( 'atac-brand-vars', false, array(), ATAC_VERSION );
		wp_enqueue_style( 'atac-brand-vars' );
		wp_add_inline_style( 'atac-brand-vars', $css );
	}

	/**
	 * Build CSS from a color map.
	 *
	 * @param array<string,string> $colors Color map.
	 * @param bool                 $apply  Whether to apply theme rules (not only vars).
	 * @return string
	 */
	public function build_css( $colors, $apply = true ) {
		$tokens = $this->derive_tokens( $colors );
		$vars   = sprintf(
			':root{--atac-menu-bg:%1$s;--atac-menu-text:%2$s;--atac-menu-highlight:%3$s;--atac-admin-bar:%4$s;--atac-primary:%5$s;--atac-link:%6$s;--atac-submenu-bg:%7$s;--atac-adminbar-submenu-bg:%8$s;--atac-submenu-hover:%9$s;--atac-primary-rgb:%10$s;--atac-primary-dark-10:%11$s;--atac-primary-dark-10-rgb:%12$s;--atac-primary-dark-20:%13$s;--atac-primary-dark-20-rgb:%14$s;}',
			$colors['menu_bg'],
			$colors['menu_text'],
			$colors['menu_highlight'],
			$colors['admin_bar'],
			$colors['primary_button'],
			$colors['link'],
			$tokens['submenu_bg'],
			$tokens['adminbar_submenu_bg'],
			$tokens['submenu_hover'],
			$tokens['primary_rgb'],
			$tokens['primary_dark_10'],
			$tokens['primary_dark_10_rgb'],
			$tokens['primary_dark_20'],
			$tokens['primary_dark_20_rgb']
		);

		if ( ! $apply ) {
			return $vars;
		}

		// Keep this rule block identical to assets/js/color-panel.js.
		$rules = <<<'CSS'
:root,body,body[class*="admin-color-"]{--wp-admin-theme-color:var(--atac-primary);--wp-admin-theme-color--rgb:var(--atac-primary-rgb);--wp-admin-theme-color-darker-10:var(--atac-primary-dark-10);--wp-admin-theme-color-darker-10--rgb:var(--atac-primary-dark-10-rgb);--wp-admin-theme-color-darker-20:var(--atac-primary-dark-20);--wp-admin-theme-color-darker-20--rgb:var(--atac-primary-dark-20-rgb)}
#wpadminbar{background:var(--atac-admin-bar)!important}
#wpadminbar .ab-item,#wpadminbar a.ab-item,#wpadminbar>#wp-toolbar span.ab-label,#wpadminbar>#wp-toolbar span.noticon{color:#fff!important}
#wpadminbar .menupop .ab-sub-wrapper,#wpadminbar .quicklinks .menupop ul.ab-sub-secondary,#wpadminbar .quicklinks .menupop ul.ab-sub-secondary .ab-submenu,#wpadminbar:not(.mobile) .ab-top-menu>li:hover,#wpadminbar.nojs .ab-top-menu>li.menupop:hover,#wpadminbar .ab-top-menu>li.menupop.hover{background:var(--atac-adminbar-submenu-bg)!important}
#wpadminbar:not(.mobile) .ab-top-menu>li:hover>.ab-item,#wpadminbar .quicklinks .menupop ul li a:hover,#wpadminbar .quicklinks .menupop ul li a:focus{color:var(--atac-submenu-hover)!important}
#adminmenuback,#adminmenuwrap,#adminmenu{background:var(--atac-menu-bg)!important}
#adminmenu a{color:var(--atac-menu-text)!important}
#adminmenu div.wp-menu-image:before{color:var(--atac-menu-text)!important}
#adminmenu li.menu-top:hover,#adminmenu li.opensub>a.menu-top,#adminmenu li>a.menu-top:focus{background:var(--atac-menu-highlight)!important;color:#fff!important}
#adminmenu li.wp-has-current-submenu a.wp-has-current-submenu,#adminmenu li.current a.menu-top,#adminmenu .wp-menu-arrow,#adminmenu .wp-has-current-submenu .wp-submenu .wp-submenu-head{background:var(--atac-menu-highlight)!important}
#adminmenu .wp-submenu,#adminmenu .wp-has-current-submenu .wp-submenu,#adminmenu .wp-has-current-submenu.opensub .wp-submenu,#adminmenu a.wp-has-current-submenu:focus+.wp-submenu{background:var(--atac-submenu-bg)!important}
#adminmenu li.wp-has-submenu.wp-not-current-submenu.opensub:hover:after,#adminmenu li.wp-has-submenu.wp-not-current-submenu:focus-within:after{border-right-color:var(--atac-submenu-bg)!important}
#adminmenu .wp-submenu a,#adminmenu .wp-has-current-submenu .wp-submenu a,#adminmenu a.wp-has-current-submenu:focus+.wp-submenu a,#adminmenu .wp-submenu .wp-submenu-head{color:var(--atac-menu-text)!important}
#adminmenu .wp-submenu a:hover,#adminmenu .wp-submenu a:focus,#adminmenu .wp-has-current-submenu .wp-submenu a:hover,#adminmenu .wp-has-current-submenu .wp-submenu a:focus,#adminmenu a.wp-has-current-submenu:focus+.wp-submenu a:hover,#adminmenu a.wp-has-current-submenu:focus+.wp-submenu a:focus{color:var(--atac-submenu-hover)!important}
#adminmenu .wp-submenu li.current a,#adminmenu a.wp-has-current-submenu:focus+.wp-submenu li.current a,#adminmenu .wp-has-current-submenu.opensub .wp-submenu li.current a{color:#fff!important}
#adminmenu .wp-submenu li.current a:hover,#adminmenu .wp-submenu li.current a:focus{color:var(--atac-submenu-hover)!important}
body.wp-core-ui .button-primary{background:var(--atac-primary)!important;border-color:var(--atac-primary)!important;color:#fff!important}
body.wp-core-ui .button-primary:hover,body.wp-core-ui .button-primary:focus{background:var(--atac-primary-dark-10)!important;border-color:var(--atac-primary-dark-10)!important;color:#fff!important}
body.wp-core-ui .button-primary:active{background:var(--atac-primary-dark-20)!important;border-color:var(--atac-primary-dark-20)!important}
body.wp-core-ui .button:not(.button-primary):not(.button-link):not(:disabled):not(.disabled),body.wp-core-ui .button-secondary:not(:disabled):not(.disabled),.wrap .page-title-action{color:var(--atac-primary)!important;border-color:var(--atac-primary)!important}
body.wp-core-ui .button:not(.button-primary):not(.button-link):not(:disabled):not(.disabled):hover,body.wp-core-ui .button-secondary:not(:disabled):not(.disabled):hover,.wrap .page-title-action:hover,body.wp-core-ui .button:not(.button-primary):not(.button-link):not(:disabled):not(.disabled):active,body.wp-core-ui .button-secondary:not(:disabled):not(.disabled):active,.wrap .page-title-action:active{color:var(--atac-primary-dark-20)!important;border-color:var(--atac-primary-dark-20)!important}
.wp-core-ui .button-link,.wp-core-ui .button.button-link{color:var(--atac-link)!important}
.wp-core-ui .button-link:hover,.wp-core-ui .button.button-link:hover,.wp-core-ui .button-link:active,.wp-core-ui .button.button-link:active{color:var(--atac-primary-dark-20)!important}
a,body a{color:var(--atac-link)}
div.notice a,div.error a,div.updated a,.notice a{color:var(--atac-link)!important}
div.notice a:hover,div.error a:hover,div.updated a:hover,.notice a:hover{color:var(--atac-primary-dark-10)!important}
.notice.notice-info,.notice-info{border-left-color:var(--atac-primary)!important}
.row-actions span.delete a,.row-actions span.trash a,.row-actions span.spam a,.plugins a.delete,#all-plugins-table .plugins a.delete,#search-plugins-table .plugins a.delete,.submitbox .submitdelete,#media-items a.delete,#media-items a.delete-permanently,#nav-menu-footer .menu-delete,#delete-link a.delete,a#remove-post-thumbnail,.wp-core-ui .button-link.button-link-delete,.wp-core-ui .delete-link,.media-modal .delete-attachment,.media-modal .trash-attachment{color:#b32d2e!important}
#adminmenu .awaiting-mod,#adminmenu .update-plugins{background:var(--atac-primary)!important}
input[type="checkbox"]:checked,input[type="radio"]:checked{background-color:var(--atac-primary);border-color:var(--atac-primary)}
CSS;

		return $vars . str_replace( array( "\r", "\n" ), '', $rules );
	}

	/**
	 * Derived palette tokens used by both PHP output and the live preview.
	 *
	 * @param array<string,string> $colors Color map.
	 * @return array<string,string>
	 */
	private function derive_tokens( $colors ) {
		$primary = $colors['primary_button'];
		$dark_10 = $this->adjust_lightness( $primary, -10 );
		$dark_20 = $this->adjust_lightness( $primary, -20 );

		return array(
			'submenu_bg'           => $this->adjust_lightness( $colors['menu_bg'], -7 ),
			'adminbar_submenu_bg'  => $this->adjust_lightness( $colors['admin_bar'], -7 ),
			'submenu_hover'        => $this->submenu_hover_color( $colors['menu_highlight'] ),
			'primary_rgb'          => $this->hex_to_rgb_list( $primary ),
			'primary_dark_10'      => $dark_10,
			'primary_dark_10_rgb'  => $this->hex_to_rgb_list( $dark_10 ),
			'primary_dark_20'      => $dark_20,
			'primary_dark_20_rgb'  => $this->hex_to_rgb_list( $dark_20 ),
		);
	}

	/**
	 * Expand a hex color to an RGB list.
	 *
	 * @param string $hex Hex color.
	 * @return string
	 */
	private function hex_to_rgb_list( $hex ) {
		$rgb = $this->hex_to_rgb( $hex );
		return $rgb[0] . ', ' . $rgb[1] . ', ' . $rgb[2];
	}

	/**
	 * Convert hex to RGB channels.
	 *
	 * @param string $hex Hex color.
	 * @return array{0:int,1:int,2:int}
	 */
	private function hex_to_rgb( $hex ) {
		$hex = ltrim( strtolower( (string) $hex ), '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return array(
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) ),
		);
	}

	/**
	 * Convert RGB channels to hex.
	 *
	 * @param int $r Red.
	 * @param int $g Green.
	 * @param int $b Blue.
	 * @return string
	 */
	private function rgb_to_hex( $r, $g, $b ) {
		return sprintf( '#%02x%02x%02x', $this->clamp_byte( $r ), $this->clamp_byte( $g ), $this->clamp_byte( $b ) );
	}

	/**
	 * Clamp a channel to 0-255.
	 *
	 * @param float|int $value Channel.
	 * @return int
	 */
	private function clamp_byte( $value ) {
		$value = round( (float) $value, 8 );
		return max( 0, min( 255, (int) round( $value ) ) );
	}

	/**
	 * Adjust HSL lightness by a percentage delta.
	 *
	 * @param string $hex   Hex color.
	 * @param float  $delta Lightness delta in percent points.
	 * @return string
	 */
	private function adjust_lightness( $hex, $delta ) {
		$rgb = $this->hex_to_rgb( $hex );
		$hsl = $this->rgb_to_hsl( $rgb[0], $rgb[1], $rgb[2] );
		$hsl[2] = max( 0, min( 1, $hsl[2] + ( $delta / 100 ) ) );
		$out = $this->hsl_to_rgb( $hsl[0], $hsl[1], $hsl[2] );
		return $this->rgb_to_hex( $out[0], $out[1], $out[2] );
	}

	/**
	 * Hover color for submenu links that stays readable on a darkened menu.
	 *
	 * @param string $hex Highlight hex.
	 * @return string
	 */
	private function submenu_hover_color( $hex ) {
		$rgb = $this->hex_to_rgb( $hex );
		$hsl = $this->rgb_to_hsl( $rgb[0], $rgb[1], $rgb[2] );
		if ( $hsl[1] >= 0.12 ) {
			$hsl[1] = max( $hsl[1], 0.35 );
		}
		$hsl[2] = min( 0.82, max( $hsl[2] + 0.28, 0.62 ) );
		$out    = $this->hsl_to_rgb( $hsl[0], $hsl[1], $hsl[2] );
		return $this->rgb_to_hex( $out[0], $out[1], $out[2] );
	}

	/**
	 * RGB to HSL. Hue, saturation, and lightness are 0-1.
	 *
	 * @param int $r Red.
	 * @param int $g Green.
	 * @param int $b Blue.
	 * @return array{0:float,1:float,2:float}
	 */
	private function rgb_to_hsl( $r, $g, $b ) {
		$r /= 255;
		$g /= 255;
		$b /= 255;
		$max = max( $r, $g, $b );
		$min = min( $r, $g, $b );
		$l   = ( $max + $min ) / 2;
		if ( $max === $min ) {
			return array( 0.0, 0.0, $l );
		}
		$d = $max - $min;
		$s = $l > 0.5 ? $d / ( 2 - $max - $min ) : $d / ( $max + $min );
		if ( $max === $r ) {
			$h = ( $g - $b ) / $d + ( $g < $b ? 6 : 0 );
		} elseif ( $max === $g ) {
			$h = ( $b - $r ) / $d + 2;
		} else {
			$h = ( $r - $g ) / $d + 4;
		}
		return array( $h / 6, $s, $l );
	}

	/**
	 * HSL to RGB.
	 *
	 * @param float $h Hue 0-1.
	 * @param float $s Saturation 0-1.
	 * @param float $l Lightness 0-1.
	 * @return array{0:int,1:int,2:int}
	 */
	private function hsl_to_rgb( $h, $s, $l ) {
		if ( 0.0 === (float) $s ) {
			$v = $this->clamp_byte( $l * 255 );
			return array( $v, $v, $v );
		}
		$q = $l < 0.5 ? $l * ( 1 + $s ) : $l + $s - $l * $s;
		$p = 2 * $l - $q;
		return array(
			$this->clamp_byte( $this->hue_to_rgb( $p, $q, $h + 1 / 3 ) * 255 ),
			$this->clamp_byte( $this->hue_to_rgb( $p, $q, $h ) * 255 ),
			$this->clamp_byte( $this->hue_to_rgb( $p, $q, $h - 1 / 3 ) * 255 ),
		);
	}

	/**
	 * Hue helper for HSL conversion.
	 *
	 * @param float $p P.
	 * @param float $q Q.
	 * @param float $t T.
	 * @return float
	 */
	private function hue_to_rgb( $p, $q, $t ) {
		if ( $t < 0 ) {
			$t += 1;
		}
		if ( $t > 1 ) {
			$t -= 1;
		}
		if ( $t < 1 / 6 ) {
			return $p + ( $q - $p ) * 6 * $t;
		}
		if ( $t < 1 / 2 ) {
			return $q;
		}
		if ( $t < 2 / 3 ) {
			return $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6;
		}
		return $p;
	}

	/**
	 * Panel root (filled by JS).
	 */
	public function render_panel_markup() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div id="atac-color-root" hidden></div>';
	}

	/**
	 * AJAX: save palette.
	 */
	public function ajax_save() {
		check_ajax_referer( 'atac_brand_colors', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}

		$incoming = isset( $_POST['colors'] ) ? wp_unslash( $_POST['colors'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( is_string( $incoming ) ) {
			$decoded = json_decode( $incoming, true );
			$incoming = is_array( $decoded ) ? $decoded : array();
		}
		if ( ! is_array( $incoming ) ) {
			wp_send_json_error( array( 'message' => 'invalid' ), 400 );
		}

		$defaults = self::defaults();
		$clean    = array();
		foreach ( $defaults as $key => $fallback ) {
			$value = isset( $incoming[ $key ] ) ? $incoming[ $key ] : $fallback;
			$clean[ $key ] = $this->sanitize_hex( $value, $fallback );
		}

		update_option( self::OPTION_KEY, $clean, false );
		wp_send_json_success(
			array(
				'colors' => $clean,
				'css'    => $this->build_css( $clean, true ),
			)
		);
	}

	/**
	 * AJAX: reset to defaults.
	 */
	public function ajax_reset() {
		check_ajax_referer( 'atac_brand_colors', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}

		delete_option( self::OPTION_KEY );
		$defaults = self::defaults();
		wp_send_json_success(
			array(
				'colors' => $defaults,
				'css'    => $this->build_css( $defaults, false ),
			)
		);
	}
}
