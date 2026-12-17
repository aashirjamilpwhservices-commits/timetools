<?php
/**
 * Contact form: [timetools_contact_form].
 *
 * Spam protection without any third-party service: nonce, hidden honeypot field, a signed
 * time trap (too-fast submissions are bots), and a per-visitor rate limit stored as a
 * transient keyed by a hash of the IP address (the IP itself is never stored).
 * Messages are emailed to the site admin (filter `timetools_contact_recipient`) and are not
 * saved in the database. Calculator entries never reach this form.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TIMETOOLS_CONTACT_MIN_SECONDS  = 3;
const TIMETOOLS_CONTACT_MAX_PER_HOUR = 3;

/**
 * Signs a timestamp so the time trap cannot be faked.
 *
 * @param int $time Unix time.
 * @return string
 */
function timetools_contact_stamp( $time ) {
	return $time . '.' . wp_hash( 'timetools_contact|' . $time, 'nonce' );
}

/**
 * Rate-limit key for the current visitor (hash only; the IP is not stored).
 *
 * @return string
 */
function timetools_contact_rate_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return 'timetools_contact_' . substr( wp_hash( 'rate|' . $ip, 'nonce' ), 0, 20 );
}

/**
 * Renders the form.
 *
 * @return string
 */
function timetools_contact_form_shortcode() {
	$status = isset( $_GET['contact'] ) ? sanitize_key( wp_unslash( $_GET['contact'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only status flag.
	$notes  = array(
		'sent'    => array( 'note', __( 'Thank you. Your message has been sent.', 'timetools-core' ) ),
		'invalid' => array( 'warning', __( 'Please fill in your name, a valid email address and a message (at least 10 characters).', 'timetools-core' ) ),
		'limit'   => array( 'warning', __( 'Too many messages from this connection. Please try again in an hour.', 'timetools-core' ) ),
		'error'   => array( 'warning', __( 'Sorry, the message could not be sent. Please try again later.', 'timetools-core' ) ),
	);
	ob_start();
	?>
	<div class="tt-contact" id="contact-form">
		<?php if ( isset( $notes[ $status ] ) ) : ?>
			<div class="tt-callout tt-callout--<?php echo esc_attr( $notes[ $status ][0] ); ?>" role="status" tabindex="-1" data-contact-status>
				<?php
				if ( function_exists( 'timetools_icon' ) ) {
					echo timetools_icon( 'sent' === $status ? 'check_circle' : 'error' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG from the theme's icon data.
				}
				?>
				<div><p><?php echo esc_html( $notes[ $status ][1] ); ?></p></div>
			</div>
		<?php endif; ?>
		<?php if ( 'sent' !== $status ) : ?>
		<form class="tt-contact__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="timetools_contact">
			<input type="hidden" name="timetools_stamp" value="<?php echo esc_attr( timetools_contact_stamp( time() ) ); ?>">
			<input type="hidden" name="timetools_return" value="<?php echo esc_url( get_permalink() ); ?>">
			<?php wp_nonce_field( 'timetools_contact', 'timetools_contact_nonce' ); ?>
			<div class="tt-field">
				<label class="tt-field__label" for="tt-contact-name"><?php esc_html_e( 'Your name', 'timetools-core' ); ?></label>
				<input class="tt-input" type="text" id="tt-contact-name" name="timetools_name" autocomplete="name" maxlength="100" required>
			</div>
			<div class="tt-field">
				<label class="tt-field__label" for="tt-contact-email"><?php esc_html_e( 'Email address', 'timetools-core' ); ?></label>
				<input class="tt-input" type="email" id="tt-contact-email" name="timetools_email" autocomplete="email" maxlength="200" required aria-describedby="tt-contact-email-help">
				<p class="tt-field__help" id="tt-contact-email-help"><?php esc_html_e( 'Used only to reply to you.', 'timetools-core' ); ?></p>
			</div>
			<div class="tt-field">
				<label class="tt-field__label" for="tt-contact-message"><?php esc_html_e( 'Message', 'timetools-core' ); ?></label>
				<textarea class="tt-textarea" id="tt-contact-message" name="timetools_message" rows="6" minlength="10" maxlength="5000" required aria-describedby="tt-contact-message-help"></textarea>
				<p class="tt-field__help" id="tt-contact-message-help"><?php esc_html_e( 'Please do not include pay records or other personal data.', 'timetools-core' ); ?></p>
			</div>
			<div class="tt-contact__hp" aria-hidden="true">
				<label for="tt-contact-website"><?php esc_html_e( 'Leave this field empty', 'timetools-core' ); ?></label>
				<input type="text" id="tt-contact-website" name="timetools_website" tabindex="-1" autocomplete="off">
			</div>
			<button type="submit" class="tt-button">
				<?php
				if ( function_exists( 'timetools_icon' ) ) {
					echo timetools_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG from the theme's icon data.
				}
				esc_html_e( 'Send message', 'timetools-core' );
				?>
			</button>
		</form>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'timetools_contact_form', 'timetools_contact_form_shortcode' );

/**
 * Handles a submission (logged-in or not) and redirects back with a status flag.
 */
function timetools_contact_handle() {
	$return = isset( $_POST['timetools_return'] ) ? esc_url_raw( wp_unslash( $_POST['timetools_return'] ) ) : home_url( '/' );
	$return = wp_validate_redirect( $return, home_url( '/' ) );
	$back   = static function ( $status ) use ( $return ) {
		wp_safe_redirect( add_query_arg( 'contact', $status, $return ) . '#contact-form' );
		exit;
	};

	if ( ! isset( $_POST['timetools_contact_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['timetools_contact_nonce'] ) ), 'timetools_contact' ) ) {
		$back( 'error' );
	}

	// Honeypot filled or time trap failed: pretend success so bots learn nothing; send nothing.
	$honeypot = isset( $_POST['timetools_website'] ) ? sanitize_text_field( wp_unslash( $_POST['timetools_website'] ) ) : '';
	$stamp    = isset( $_POST['timetools_stamp'] ) ? sanitize_text_field( wp_unslash( $_POST['timetools_stamp'] ) ) : '';
	$time     = (int) strtok( $stamp, '.' );
	$is_bot   = '' !== $honeypot
		|| ! hash_equals( timetools_contact_stamp( $time ), $stamp )
		|| time() - $time < TIMETOOLS_CONTACT_MIN_SECONDS
		|| time() - $time > DAY_IN_SECONDS;
	if ( $is_bot ) {
		/**
		 * Fires when a contact submission is blocked as spam (for logging or tests).
		 */
		do_action( 'timetools_contact_blocked' );
		$back( 'sent' );
	}

	$key   = timetools_contact_rate_key();
	$count = (int) get_transient( $key );
	if ( $count >= TIMETOOLS_CONTACT_MAX_PER_HOUR ) {
		$back( 'limit' );
	}

	$name    = isset( $_POST['timetools_name'] ) ? sanitize_text_field( wp_unslash( $_POST['timetools_name'] ) ) : '';
	$email   = isset( $_POST['timetools_email'] ) ? sanitize_email( wp_unslash( $_POST['timetools_email'] ) ) : '';
	$message = isset( $_POST['timetools_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['timetools_message'] ) ) : '';
	if ( '' === $name || ! is_email( $email ) || mb_strlen( $message ) < 10 || mb_strlen( $message ) > 5000 || mb_strlen( $name ) > 100 ) {
		$back( 'invalid' );
	}

	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	/**
	 * Filters who receives contact messages. Default: the site admin email.
	 *
	 * @param string $recipient Email address.
	 */
	$to      = apply_filters( 'timetools_contact_recipient', get_option( 'admin_email' ) );
	$subject = sprintf(
		/* translators: 1: site name, 2: sender name. */
		__( '[%1$s] Contact form: %2$s', 'timetools-core' ),
		wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		$name
	);
	$body    = sprintf( "%s\n\n--\n%s <%s>", $message, $name, $email );
	$headers = array( 'Reply-To: ' . str_replace( array( "\r", "\n" ), '', $name ) . ' <' . $email . '>' );

	$back( wp_mail( $to, $subject, $body, $headers ) ? 'sent' : 'error' );
}
add_action( 'admin_post_nopriv_timetools_contact', 'timetools_contact_handle' );
add_action( 'admin_post_timetools_contact', 'timetools_contact_handle' );

/**
 * Keeps the "message sent" state of the contact page out of search engines.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function timetools_contact_noindex_status( $robots ) {
	if ( isset( $_GET['contact'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flag.
		$robots['noindex'] = 'noindex';
	}
	return $robots;
}
add_filter( 'rank_math/frontend/robots', 'timetools_contact_noindex_status' );
