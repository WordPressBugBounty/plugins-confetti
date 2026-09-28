<?php
/**
 * WPSunshine_Confetti_Setup
 *
 * The welcome page shown once, right after the plugin is first turned on. It
 * lives on the normal settings page (options-general.php?page=wps_confetti)
 * with &wps_confetti_setup added. The questions on it come from other classes
 * through the wps_confetti_setup_fields and wps_confetti_setup_save hooks:
 * the usage data question from the telemetry class, and in the free version
 * the email signup.
 *
 * @package WPSConfetti\Classes
 */

defined( 'ABSPATH' ) || exit;

/**
 * WPSunshine_Confetti_Setup class.
 */
class WPSunshine_Confetti_Setup {

	/**
	 * Messages from a save that did not go through, shown inside the card.
	 *
	 * @var array
	 */
	private static $errors = array();

	/**
	 * Hook everything up.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'maybe_redirect' ) );
		add_action( 'admin_init', array( $this, 'save' ) );
		add_action( 'wps_confetti_setup_page', array( $this, 'page' ) );
	}

	/**
	 * The welcome page URL, or its "all set" page when $step is 'done'.
	 *
	 * @param string $step 'start' or 'done'.
	 * @return string
	 */
	public static function url( $step = 'start' ) {
		return admin_url( 'options-general.php?page=wps_confetti&wps_confetti_setup=' . $step );
	}

	/**
	 * Keep the person on the page and show them why.
	 *
	 * @param string $message What went wrong.
	 */
	public static function add_error( $message ) {
		self::$errors[] = $message;
	}

	/**
	 * Send people to the welcome page the first time the plugin is turned on.
	 * Updates never trigger this, and it only ever happens once per site.
	 */
	public function maybe_redirect() {
		if ( ! get_transient( 'wps_confetti_activated' ) ) {
			return;
		}
		delete_transient( 'wps_confetti_activated' );

		if ( get_option( 'wps_confetti_onboarding' ) || isset( $_GET['activate-multi'] ) || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		update_option( 'wps_confetti_onboarding', 'shown', false );
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Save the answers, then move on to the "all set" page.
	 */
	public function save() {
		if ( ! isset( $_POST['wps_confetti_setup'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wps_confetti_setup'] ), 'wps_confetti_setup' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		do_action( 'wps_confetti_setup_save' );

		if ( self::$errors ) {
			return;
		}

		update_option( 'wps_confetti_onboarding', 'done', false );
		wp_safe_redirect( apply_filters( 'wps_confetti_setup_done_url', self::url( 'done' ) ) );
		exit;
	}

	/**
	 * The page itself, in place of the normal settings screen.
	 */
	public function page() {
		$done = isset( $_GET['wps_confetti_setup'] ) && 'done' === $_GET['wps_confetti_setup']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wps-setup">

			<div class="wps-setup__logo">
				<img src="<?php echo esc_url( WPS_CONFETTI_PLUGIN_URL ); ?>assets/images/confetti-logo.svg" alt="Confetti by WP Sunshine" />
			</div>

			<div class="wps-setup__card">
				<?php if ( $done ) : ?>
					<?php $this->done(); ?>
				<?php else : ?>
					<?php foreach ( self::$errors as $error ) : ?>
						<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
					<?php endforeach; ?>
					<form method="post" action="<?php echo esc_url( self::url() ); ?>">
						<?php wp_nonce_field( 'wps_confetti_setup', 'wps_confetti_setup' ); ?>
						<h1><?php esc_html_e( 'Welcome to Confetti', 'confetti' ); ?></h1>
						<?php do_action( 'wps_confetti_setup_fields' ); ?>
						<div class="wps-setup__actions">
							<button type="submit" class="button button-primary"><?php echo esc_html( apply_filters( 'wps_confetti_setup_button', __( 'Continue', 'confetti' ) ) ); ?></button>
							<?php do_action( 'wps_confetti_setup_actions' ); ?>
						</div>
					</form>
				<?php endif; ?>
			</div>

			<?php if ( ! $done ) : ?>
				<p class="wps-setup__exit"><a href="<?php echo esc_url( admin_url( 'options-general.php?page=wps_confetti' ) ); ?>"><?php esc_html_e( 'Skip and go to settings', 'confetti' ); ?></a></p>
			<?php endif; ?>

		</div>
		<?php
	}

	/**
	 * The "all set" page, with where to go next.
	 */
	private function done() {
		?>
		<h1><?php esc_html_e( 'You\'re all set', 'confetti' ); ?></h1>
		<?php do_action( 'wps_confetti_setup_done' ); ?>
		<p class="wps-setup__lead"><?php esc_html_e( 'Pick a confetti style, then add it to any page with the Confetti block or the [confetti] shortcode.', 'confetti' ); ?></p>

		<ul class="wps-setup__next">
			<li>
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=wps_confetti&tab=instances' ) ); ?>">
					<strong><?php esc_html_e( 'Choose your confetti', 'confetti' ); ?></strong>
					<span><?php esc_html_e( 'Pick a style and preview it right on the settings page.', 'confetti' ); ?></span>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=wps_confetti&tab=usage' ) ); ?>">
					<strong><?php esc_html_e( 'Add it to a page', 'confetti' ); ?></strong>
					<span><?php esc_html_e( 'How to use the block and the shortcode.', 'confetti' ); ?></span>
				</a>
			</li>
			<li>
				<a href="https://wpsunshine.com/support/ticket/?utm_source=plugin&utm_medium=setup&utm_campaign=confetti" target="_blank">
					<strong><?php esc_html_e( 'Get help', 'confetti' ); ?></strong>
					<span><?php esc_html_e( 'Stuck? Send a support ticket and I\'ll help you out.', 'confetti' ); ?></span>
				</a>
			</li>
		</ul>

		<div class="wps-setup__actions">
			<a href="<?php echo esc_url( admin_url( 'options-general.php?page=wps_confetti' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Go to settings', 'confetti' ); ?></a>
		</div>
		<?php
	}

}

new WPSunshine_Confetti_Setup();
