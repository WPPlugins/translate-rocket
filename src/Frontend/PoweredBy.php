<?php
/**
 * "Powered by TranslateRocket" attribution badge.
 *
 * @package TranslateRocket
 */

namespace TranslateRocket\Frontend;

use TranslateRocket\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * An optional, opt-in attribution badge with the TranslateRocket logo.
 *
 * WordPress.org forbids a mandatory "powered by" link, so this is OFF by default:
 * it only appears if the site owner enables it in Settings (auto-placed in the
 * footer) or drops the [translaterocket_poweredby] shortcode somewhere. The badge
 * is marked translate="no" so the engine leaves the brand line untranslated.
 */
class PoweredBy {

	/**
	 * Register the shortcode(s) and, if enabled, the automatic footer badge.
	 */
	public function boot(): void {
		// Shortcode names are matched case-sensitively, so register both the
		// canonical lower-case tag and the upper-case form.
		add_shortcode( 'translaterocket_poweredby', array( $this, 'shortcode' ) );
		add_shortcode( 'TRANSLATEROCKET_POWEREDBY', array( $this, 'shortcode' ) );

		if ( is_admin() ) {
			return;
		}
		if ( ! empty( Settings::get()['show_poweredby'] ) ) {
			add_action( 'wp_footer', array( $this, 'render_footer' ), 99 );
		}
	}

	/**
	 * Shortcode handler: returns the inline badge for manual placement.
	 *
	 * @param mixed $atts Shortcode attributes (unused).
	 */
	public function shortcode( $atts = array() ): string {
		unset( $atts );
		return self::badge();
	}

	/**
	 * Automatic placement: a centered badge at the bottom of the page.
	 */
	public function render_footer(): void {
		echo wp_kses( '<div class="trrocket-poweredby-wrap" style="text-align:center;padding:14px 10px;">' . self::badge() . '</div>' , \TranslateRocket\Kses::html_rules() );
	}

	/**
	 * The badge markup: logo + "Powered by TranslateRocket", linking to the site.
	 */
	public static function badge(): string {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$url  = 'https://translaterocket.com/?utm_source=poweredby&utm_medium=badge&site=' . rawurlencode( $host );

		return sprintf(
			'<a class="trrocket-poweredby" translate="no" href="%1$s" target="_blank" rel="noopener nofollow"'
			. ' style="display:inline-flex;align-items:center;gap:6px;font-size:12px;line-height:1.2;'
			. 'color:inherit;opacity:.8;text-decoration:none;vertical-align:middle;">%2$s'
			. '<span>%3$s <strong>TranslateRocket™</strong></span></a>',
			esc_url( $url ),
			self::logo(),
			esc_html__( 'Powered by', 'translate-rocket' )
		);
	}

	/**
	 * Small inline rocket logo (trusted static markup). A trimmed version of the
	 * plugin icon: rocket body, window and gradient flame, sized for a text line.
	 */
	private static function logo(): string {
		return '<svg width="15" height="17" viewBox="0 0 200 232" xmlns="http://www.w3.org/2000/svg"'
			. ' aria-hidden="true" focusable="false" style="flex:0 0 auto;">'
			. '<defs><linearGradient id="trrPbFlame" gradientUnits="userSpaceOnUse" x1="100" y1="114" x2="100" y2="218">'
			. '<stop offset="0" stop-color="#ec4899"/><stop offset="0.4" stop-color="#8b5cf6"/>'
			. '<stop offset="0.72" stop-color="#3b82f6"/><stop offset="1" stop-color="#22d3ee"/>'
			. '</linearGradient></defs>'
			. '<path d="M67 116 L43 158 L67 144 Z" fill="url(#trrPbFlame)"/>'
			. '<path d="M133 116 L157 158 L133 144 Z" fill="url(#trrPbFlame)"/>'
			. '<path d="M82 154 C80 174 87 192 100 216 C113 192 120 174 118 154 C109 160 91 160 82 154 Z" fill="url(#trrPbFlame)"/>'
			. '<path d="M100 24 C119 44 133 74 133 104 L133 138 C133 147 126 154 117 154 L83 154 C74 154 67 147 67 138 L67 104 C67 74 81 44 100 24 Z" fill="#1e1b4b"/>'
			. '<circle cx="100" cy="72" r="27" fill="#ffffff"/>'
			. '</svg>';
	}
}
