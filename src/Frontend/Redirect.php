<?php
/**
 * Optional first-visit redirect to the visitor's browser language.
 *
 * @package TranslateRocket
 */

namespace TranslateRocket\Frontend;

use TranslateRocket\Plugin;
use TranslateRocket\Settings;
use TranslateRocket\AiUsage;

defined( 'ABSPATH' ) || exit;

/**
 * On a visitor's first visit, send them to the version of the page that matches
 * their browser language, then remember it (cookie) so it never fires again.
 * Opt-in; never redirects bots, logged-in users, feeds or REST.
 */
class Redirect {

	const COOKIE = 'trrocket_lang';

	/**
	 * Hook into the front end.
	 */
	public function boot(): void {
		if ( is_admin() ) {
			return;
		}
		add_action( 'template_redirect', array( $this, 'maybe_redirect' ), 1 );
	}

	/**
	 * Redirect once, on the first visit, to the best browser language.
	 */
	public function maybe_redirect(): void {
		if ( empty( Settings::get()['auto_redirect'] ) ) {
			return;
		}
		if ( Preview::hidden() ) {
			return; // Translations aren't public yet — don't send visitors there.
		}
		if ( wp_doing_ajax() || is_feed() || is_robots() || is_preview() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		if ( is_user_logged_in() ) {
			return; // editors testing the site shouldn't be bounced around
		}
		if ( isset( $_COOKIE[ self::COOKIE ] ) ) {
			return; // already remembered for this visitor
		}
		if ( AiUsage::is_bot() ) {
			return; // let crawlers index every language version
		}

		$router = Plugin::instance()->router();
		$active = $router->active_languages();
		if ( count( $active ) < 2 ) {
			return;
		}
		$current = $router->current_language();
		$best    = $this->best_language( $active );

		// Remember first (so this runs only once), then redirect if needed.
		$this->remember( '' !== $best ? $best : $current );
		if ( '' !== $best && $best !== $current ) {
			wp_safe_redirect( $router->url_for_language( $best ), 302 );
			exit;
		}
	}

	/**
	 * Best active language for the browser's Accept-Language header.
	 *
	 * @param string[] $active Active language codes.
	 */
	private function best_language( array $active ): string {
		$accept = isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) : '';
		if ( '' === $accept ) {
			return '';
		}
		$prefs = array();
		foreach ( explode( ',', $accept ) as $part ) {
			$bits = explode( ';q=', trim( $part ) );
			$lang = strtolower( trim( $bits[0] ) );
			if ( '' === $lang ) {
				continue;
			}
			$prefs[ $lang ] = isset( $bits[1] ) ? (float) $bits[1] : 1.0;
		}
		arsort( $prefs );
		foreach ( array_keys( $prefs ) as $lang ) {
			if ( in_array( $lang, $active, true ) ) {
				return $lang;
			}
			$base = explode( '-', $lang )[0];
			if ( in_array( $base, $active, true ) ) {
				return $base;
			}
		}
		return '';
	}

	/**
	 * Store the visitor's language so the redirect only ever happens once.
	 *
	 * @param string $lang Language code.
	 */
	private function remember( string $lang ): void {
		if ( headers_sent() ) {
			return;
		}
		$path = ( defined( 'COOKIEPATH' ) && COOKIEPATH ) ? COOKIEPATH : '/';
		$dom  = defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '';
		setcookie(
			self::COOKIE,
			$lang,
			array(
				'expires'  => time() + YEAR_IN_SECONDS,
				'path'     => $path,
				'domain'   => is_string( $dom ) ? $dom : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}
}
