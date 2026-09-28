<?php
/**
 * WPSunshine_Confetti_Setup_Updates
 *
 * Asks free users on the welcome page to join the WP Sunshine email list.
 * Premium customers already gave their email when they bought, so they never
 * see it.
 *
 * The name and email go to a Groundhogg webhook listener on wpsunshine.com
 * (the "Confetti free signup" funnel), which tags the contact "Confetti Free".
 * If that funnel is ever rebuilt, the step ID and token change and so must
 * SIGNUP_URL.
 *
 * @package WPSConfetti\Classes
 */

defined( 'ABSPATH' ) || exit;

/**
 * WPSunshine_Confetti_Setup_Updates class.
 */
class WPSunshine_Confetti_Setup_Updates {

	const SIGNUP_URL = 'https://wpsunshine.com/wp-json/gh/v4/webhooks/40-confetti-free-signup?token=lj1fyk5';

	/**
	 * Hook into the welcome page, unless Premium is active alongside the free
	 * plugin.
	 */
	public function __construct() {
		if ( class_exists( 'WPSunshine_Confetti_Premium' ) ) {
			return;
		}
		add_action( 'wps_confetti_setup_fields', array( $this, 'fields' ), 10 );
		add_filter( 'wps_confetti_setup_button', array( $this, 'button_label' ) );
		add_action( 'wps_confetti_setup_actions', array( $this, 'skip_button' ) );
		add_action( 'wps_confetti_setup_save', array( $this, 'save' ) );
		add_action( 'wps_confetti_setup_done', array( $this, 'thanks' ) );
	}

	/**
	 * First name and email, filled in from the logged-in user.
	 */
	public function fields() {
		$user = wp_get_current_user();
		// After a failed signup, show what was typed rather than the account's details.
		$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : $user->first_name; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$email      = isset( $_POST['email'] ) ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : $user->user_email; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		?>
		<div class="wps-setup__section">
			<h2><?php esc_html_e( 'Stay up to date', 'confetti' ); ?></h2>
			<p class="wps-setup__lead"><?php esc_html_e( 'Get an email from me when Confetti gets new effects and features. You can unsubscribe at any time.', 'confetti' ); ?></p>

			<div class="wps-setup__field">
				<label for="wps-confetti-setup-first-name"><?php esc_html_e( 'First name', 'confetti' ); ?></label>
				<input type="text" id="wps-confetti-setup-first-name" name="first_name" class="large-text" value="<?php echo esc_attr( $first_name ); ?>" autocomplete="given-name" />
			</div>

			<div class="wps-setup__field">
				<label for="wps-confetti-setup-email"><?php esc_html_e( 'Email', 'confetti' ); ?></label>
				<input type="email" id="wps-confetti-setup-email" name="email" class="large-text" value="<?php echo esc_attr( $email ); ?>" autocomplete="email" required />
			</div>
		</div>
		<?php
	}

	/**
	 * The main button signs up, so it says so.
	 *
	 * @return string
	 */
	public function button_label() {
		return __( 'Sign up and continue', 'confetti' );
	}

	/**
	 * A second button that saves everything else but sends nothing.
	 */
	public function skip_button() {
		?>
		<button type="submit" name="skip_signup" value="1" class="wps-setup__skip" formnovalidate><?php esc_html_e( 'Continue without signing up', 'confetti' ); ?></button>
		<?php
	}

	/**
	 * Send the signup, but only when the person clicked "Sign up and continue".
	 * Nonce and capability are checked by WPSunshine_Confetti_Setup::save().
	 */
	public function save() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( ! empty( $_POST['skip_signup'] ) ) {
			return;
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			WPSunshine_Confetti_Setup::add_error( __( 'That email address doesn\'t look right. Check it, or click Continue without signing up.', 'confetti' ) );
			return;
		}

		$response = wp_remote_post(
			self::SIGNUP_URL,
			array(
				'timeout'    => 15,
				'user-agent' => 'Confetti/' . WPS_CONFETTI_VERSION . '; ' . home_url(),
				'headers'    => array( 'Content-Type' => 'application/json' ),
				'body'       => wp_json_encode(
					array(
						'email'      => $email,
						'first_name' => isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '',
						'time_zone'  => wp_timezone_string(),
					)
				),
			)
		);
		// phpcs:enable

		$result = json_decode( wp_remote_retrieve_body( $response ) );
		// Groundhogg sends the contact back when the signup worked.
		if ( empty( $result->contact ) ) {
			WPSunshine_Confetti_Setup::add_error( __( 'I couldn\'t sign you up right now. Try again, or click Continue without signing up.', 'confetti' ) );
			return;
		}

		add_filter(
			'wps_confetti_setup_done_url',
			function ( $url ) {
				return add_query_arg( 'signed_up', 1, $url );
			}
		);
	}

	/**
	 * A thank-you on the "all set" page after a signup.
	 */
	public function thanks() {
		if ( empty( $_GET['signed_up'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		?>
		<p class="wps-setup__thanks"><?php esc_html_e( 'Thanks for signing up. I\'ll email you when there\'s something new in Confetti.', 'confetti' ); ?></p>
		<?php
	}

}

new WPSunshine_Confetti_Setup_Updates();
