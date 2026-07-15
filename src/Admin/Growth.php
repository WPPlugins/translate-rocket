<?php
/**
 * Growth: help/feedback page, review request and welcome opt-in.
 *
 * @package TranslateRocket
 */

namespace TranslateRocket\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Lead-generation and engagement, all opt-in and dismissible. No data leaves the
 * site automatically: the help/feedback/subscribe actions are links the user
 * chooses to follow (with the site domain passed along).
 */
class Growth {

	const INSTALLED      = 'trrocket_installed';
	const REVIEW_DONE    = 'trrocket_review_dismissed';
	const WELCOME_DONE   = 'trrocket_welcome_dismissed';
	const DONATE_DONE    = 'trrocket_donate_dismissed';
	const SITE           = 'https://translaterocket.com/';
	const REVIEW_URL     = 'https://wordpress.org/support/plugin/translate-rocket/reviews/#new-post';

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'ensure_install_time' ) );
		add_action( 'admin_init', array( $this, 'maybe_dismiss' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
	}

	public function ensure_install_time(): void {
		if ( ! get_option( self::INSTALLED ) ) {
			add_option( self::INSTALLED, time() );
		}
	}

	/**
	 * "Help & Feedback" submenu.
	 */
	public function menu(): void {
		add_submenu_page(
			'translate-rocket',
			__( 'Help & Feedback', 'translate-rocket' ),
			__( 'Help & Feedback', 'translate-rocket' ),
			'manage_options',
			'translate-rocket-help',
			array( $this, 'render_help' )
		);
	}

	/**
	 * Site domain, to pass along on outgoing links.
	 */
	private function domain(): string {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return is_string( $host ) ? $host : '';
	}

	/**
	 * Build an outgoing link to translaterocket.com with the site domain.
	 *
	 * @param string              $path Path on the site.
	 * @param array<string,string> $args Extra query args.
	 */
	private function link( string $path, array $args = array() ): string {
		$args = array_merge(
			array(
				'utm_source' => 'plugin',
				'site'       => $this->domain(),
			),
			$args
		);
		return add_query_arg( $args, self::SITE . ltrim( $path, '/' ) );
	}

	/**
	 * Dismiss a notice (?trrocket_dismiss=review|welcome with nonce).
	 */
	public function maybe_dismiss(): void {
		if ( ! isset( $_GET['trrocket_dismiss'], $_GET['_wpnonce'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'trrocket_dismiss' ) ) {
			return;
		}
		$which = sanitize_key( $_GET['trrocket_dismiss'] );
		if ( 'review' === $which ) {
			update_option( self::REVIEW_DONE, 1 );
		} elseif ( 'welcome' === $which ) {
			update_option( self::WELCOME_DONE, 1 );
		} elseif ( 'donate' === $which ) {
			update_option( self::DONATE_DONE, 1 );
		}
	}

	private function dismiss_url( string $which ): string {
		return wp_nonce_url( add_query_arg( 'trrocket_dismiss', $which ), 'trrocket_dismiss' );
	}

	/**
	 * Name of another active translation plugin, or '' if none. Detected by each
	 * plugin's own constant/class so it works regardless of the folder name.
	 */
	private function conflicting_plugin(): string {
		if ( class_exists( 'TRP_Translate_Press' ) ) {
			return 'TranslatePress';
		}
		if ( defined( 'POLYLANG_VERSION' ) || defined( 'POLYLANG_BASENAME' ) ) {
			return 'Polylang';
		}
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return 'WPML';
		}
		if ( defined( 'WEGLOT_VERSION' ) ) {
			return 'Weglot';
		}
		if ( defined( 'GTRANSLATE_VERSION' ) ) {
			return 'GTranslate';
		}
		return '';
	}

	/**
	 * Welcome (once) and review-request (after 14 days) notices.
	 */
	public function notices(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Two translation plugins fighting over the same output cause conflicts.
		$conflict = $this->conflicting_plugin();
		if ( '' !== $conflict ) {
			echo '<div class="notice notice-warning"><p>';
			printf(
				/* translators: %s: the other translation plugin's name. */
				esc_html__( '⚠️ TranslateRocket found another translation plugin active: %s. Running two at once will conflict — please keep only one enabled.', 'translate-rocket' ),
				'<strong>' . esc_html( $conflict ) . '</strong>'
			);
			echo '</p></div>';
			return;
		}

		if ( ! get_option( self::WELCOME_DONE ) ) {
			echo '<div class="notice notice-info is-dismissible"><p>';
			echo '🚀 ' . esc_html__( 'Thanks for installing TranslateRocket!', 'translate-rocket' ) . ' ';
			printf(
				/* translators: %s: settings page link. */
				esc_html__( 'Pick your languages in %s to get started.', 'translate-rocket' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=translate-rocket' ) ) . '">' . esc_html__( 'TranslateRocket settings', 'translate-rocket' ) . '</a>'
			);
			echo ' &middot; <a href="' . esc_url( $this->link( 'subscribe' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get tips & updates', 'translate-rocket' ) . '</a>';
			echo ' &middot; <a href="' . esc_url( $this->dismiss_url( 'welcome' ) ) . '">' . esc_html__( 'Dismiss', 'translate-rocket' ) . '</a>';
			echo '</p></div>';
			return;
		}

		$installed = (int) get_option( self::INSTALLED );
		$age       = $installed > 0 ? ( time() - $installed ) : 0;

		// After 14 days: ask for a review.
		if ( ! get_option( self::REVIEW_DONE ) && $age > ( 14 * DAY_IN_SECONDS ) ) {
			echo '<div class="notice notice-info is-dismissible"><p>';
			echo esc_html__( 'Enjoying TranslateRocket? A quick review really helps the project grow. 🙏', 'translate-rocket' );
			echo ' <a href="' . esc_url( self::REVIEW_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Leave a review', 'translate-rocket' ) . '</a>';
			echo ' &middot; <a href="' . esc_url( $this->dismiss_url( 'review' ) ) . '">' . esc_html__( 'No thanks', 'translate-rocket' ) . '</a>';
			echo '</p></div>';
			return;
		}

		// After 30 days: a gentle, one-time donation nudge (no tracking — just a link).
		if ( ! get_option( self::DONATE_DONE ) && $age > ( 30 * DAY_IN_SECONDS ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>';
			echo '❤️ ' . esc_html__( 'You’ve been translating with TranslateRocket for a while now. It’s free forever — if it saved you a paid plugin, a small donation keeps it alive and growing.', 'translate-rocket' );
			echo ' <a class="button button-primary button-small" style="margin-left:6px" href="' . esc_url( $this->link( 'donate' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Buy me a coffee ☕', 'translate-rocket' ) . '</a>';
			echo ' &middot; <a href="' . esc_url( $this->dismiss_url( 'donate' ) ) . '">' . esc_html__( 'Maybe later', 'translate-rocket' ) . '</a>';
			echo '</p></div>';
		}
	}

	/**
	 * Render the Help & Feedback page.
	 */
	public function render_help(): void {
		?>
		<div class="wrap trrocket-wrap">
			<?php \TranslateRocket\Admin\Admin::header( 'translate-rocket-help' ); ?>
			<h1 class="trr-page-title"><?php esc_html_e( 'Help & Feedback', 'translate-rocket' ); ?></h1>
			<p class="trrocket-tagline"><?php esc_html_e( 'Need a hand, want a feature, or just want to say hi? Here’s how.', 'translate-rocket' ); ?></p>

			<div class="trrocket-card">
				<h2>🛠️ <?php esc_html_e( 'Request a custom setup', 'translate-rocket' ); ?></h2>
				<p><?php esc_html_e( 'Want a professional multilingual setup, reviewed translations, or a custom feature? I can help as a service.', 'translate-rocket' ); ?></p>
				<a class="button button-primary" href="<?php echo esc_url( $this->link( 'customization' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Request customization', 'translate-rocket' ); ?></a>
			</div>

			<div class="trrocket-card">
				<h2>💬 <?php esc_html_e( 'Send feedback', 'translate-rocket' ); ?></h2>
				<p><?php esc_html_e( 'Found a bug or have an idea? Tell me — it shapes what gets built next.', 'translate-rocket' ); ?></p>
				<a class="button" href="<?php echo esc_url( $this->link( 'feedback' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Send feedback', 'translate-rocket' ); ?></a>
			</div>

			<div class="trrocket-card">
				<h2>⭐ <?php esc_html_e( 'Leave a review', 'translate-rocket' ); ?></h2>
				<p><?php esc_html_e( 'If TranslateRocket helps you, a review on WordPress.org means a lot.', 'translate-rocket' ); ?></p>
				<a class="button" href="<?php echo esc_url( self::REVIEW_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Write a review', 'translate-rocket' ); ?></a>
			</div>

			<div class="trrocket-card trrocket-donate">
				<h2>❤️ <?php esc_html_e( 'Support the project', 'translate-rocket' ); ?></h2>
				<p><?php esc_html_e( 'TranslateRocket is 100% free. A small donation keeps it alive and updated.', 'translate-rocket' ); ?></p>
				<a class="button button-primary" href="<?php echo esc_url( $this->link( 'donate' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Make a donation', 'translate-rocket' ); ?></a>
			</div>
		</div>
		<?php
	}
}
