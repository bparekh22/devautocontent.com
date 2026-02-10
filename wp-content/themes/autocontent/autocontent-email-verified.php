<?php
/* Template Name: Autocontent Verified Page */
get_header(); ?>

<div class="verified-page-container" style="text-align: center; padding: 50px;">
    <h3 style="color: #0478A9;">Email Verified Successfully!</h3>
    <p>Thank you for verifying your email address. You can now access all the features of your account.</p>

    <div style="margin: 30px 0;">
        <a href="<?php echo esc_url( home_url('/login') ); ?>" class="btn" style="background-color: #0478A9; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Go to Dashboard</a>
    </div>

    <p>If you have any questions, feel free to <a href="<?php echo esc_url( home_url('/contact') ); ?>" style="color: #0478A9;">contact us</a>.</p>
</div>

<?php get_footer(); ?>
