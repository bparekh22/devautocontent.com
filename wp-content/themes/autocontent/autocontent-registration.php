<?php
/**
 * Template Name: Autocontent Registration
 */

if (is_user_logged_in()) {
    wp_redirect(home_url('/dashboard'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ac-register-nonce']) && wp_verify_nonce($_POST['ac-register-nonce'], 'ac-register-action')) {
    $recaptcha_response = $_POST['g-recaptcha-response'];

    // Verify reCAPTCHA response
    $recaptcha_secret = '6LczYmUqAAAAALa-FpyuUvB3fOu_-wXA_qw8NBAO';
    $recaptcha_verify_url = 'https://www.google.com/recaptcha/api/siteverify';

    $response = wp_remote_post($recaptcha_verify_url, [
        'body' => [
            'secret' => $recaptcha_secret,
            'response' => $recaptcha_response
        ]
    ]);

    $response_body = wp_remote_retrieve_body($response);
    $result = json_decode($response_body);

    if (!$result->success) {
        $errors[] = 'reCAPTCHA verification failed. Please try again.';
    }

    // Proceed only if there are no reCAPTCHA errors
    if (empty($errors)) {
        $email = sanitize_email($_POST['ac-email']);
        $password = sanitize_text_field($_POST['ac-password']);
        $confirm_password = sanitize_text_field($_POST['ac-confirm-password']);
        $errors = [];

        // Validate input fields
        if (empty($email) || empty($password) || empty($confirm_password)) {
            $errors[] = 'Email, Password, and Confirm Password are required.';
        } elseif (email_exists($email)) {
            $errors[] = 'This email is already taken.';
        } elseif (!is_email($email)) {
            $errors[] = 'The email you entered is not valid.';
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'The email format is incorrect.';
        } elseif (!checkdnsrr(array_pop(explode('@', $email)), 'MX')) {
            $errors[] = 'The email domain is invalid.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $user_id = wp_create_user($email, $password, $email);
            if (!is_wp_error($user_id)) {
                // Prevent the user from logging in immediately and mark as unverified
                update_user_meta($user_id, 'email_verified', 'false');

                // Trigger EDD verification email (assuming this is handled by EDD)
                update_user_meta( $user_id, '_edd_pending_verification', '1' );

                // edd_send_user_verification_email($user_id);

                // Redirect to a page informing the user to check their email
                wp_redirect(home_url('/check-email'));
                exit;
            } else {
                $errors[] = 'There was an error creating your account. Please try again.';
            }
        }
    }
}

get_header();
?>

<div class="ac-registration-page">

    <?php if (!empty($errors)) : ?>
        <div class="ac-error-messages">
            <ul>
                <?php foreach ($errors as $error) : ?>
                    <li style="color: red"><?php echo esc_html($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?php echo esc_url(get_permalink()); ?>" class="ac-registration-form">
        <label for="ac-email">Email</label>
        <input type="email" name="ac-email" id="ac-email" required>

        <label for="ac-password">Password</label>
        <input type="password" name="ac-password" id="ac-password" required>

        <label for="ac-confirm-password">Confirm Password</label>
        <input type="password" name="ac-confirm-password" id="ac-confirm-password" required>

        <?php wp_nonce_field('ac-register-action', 'ac-register-nonce'); ?>
        <input type="submit" value="Create Account" class="g-recaptcha" data-sitekey="6LczYmUqAAAAACokcUIRbRF9PPN1Bb6oUzw5l97l" data-callback='onSubmit' data-action='submit'>
    </form>

    <p>If you have an account, then <a href="/login">login here</a>.</p>
</div>
<br><br>

<script src="https://www.google.com/recaptcha/api.js"></script>

<script>
    function onSubmit(token) {
        // Select the form by class
        document.querySelector(".ac-registration-form").submit();
    }
</script>

<?php
get_footer();
?>
