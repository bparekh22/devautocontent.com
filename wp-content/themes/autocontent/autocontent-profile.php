<?php
/**
 * Template Name: Profile
 */

// Ensure the user is logged in
if (!is_user_logged_in()) {
    wp_redirect(wp_login_url());
    exit;
}

// Get the current user info
$current_user = wp_get_current_user();
$user_id = $current_user->ID;

// Get current profile picture (if set)
$profile_picture = get_user_meta($user_id, 'profile_picture', true);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    // Update user data
    $user_data = [
        'ID'           => $user_id,
        'user_email'   => sanitize_email($_POST['email']),
        'first_name'   => sanitize_text_field($_POST['first_name']),
        'last_name'    => sanitize_text_field($_POST['last_name']),
        'user_url'     => esc_url($_POST['website']),
    ];

    // Update password if provided
    if (!empty($_POST['password'])) {
        wp_set_password($_POST['password'], $user_id);
    }

    wp_update_user($user_data);

    // Handle profile picture upload
    if (!empty($_FILES['profile_picture']['name'])) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        $uploaded_file = $_FILES['profile_picture'];

        // Handle upload and save attachment ID
        $upload_overrides = ['test_form' => false];
        $movefile = wp_handle_upload($uploaded_file, $upload_overrides);

        if ($movefile && !isset($movefile['error'])) {
            // Save the URL to user meta
            update_user_meta($user_id, 'profile_picture', $movefile['url']);
            $profile_picture = $movefile['url'];
        } else {
            // Handle the error if any
            echo '<p class="error">Error uploading profile picture: ' . $movefile['error'] . '</p>';
        }
    }

    echo '<p class="success">Profile updated successfully!</p>';
}

get_header();
?>
<style>
    .edit-profile-form {
        max-width: 500px;
        margin: 0 auto;
    }

    .edit-profile-form label {
        display: block;
        margin-top: 10px;
        font-weight: bold;
    }

    .edit-profile-form input {
        width: 100%;
        padding: 10px;
        margin: 5px 0 15px;
        box-sizing: border-box;
    }

    .edit-profile-form button {
        padding: 10px 20px;
        background-color: #0073aa;
        color: #fff;
        border: none;
        cursor: pointer;
    }

    .edit-profile-form button:hover {
        background-color: #005177;
    }

    .success {
        color: green;
        font-weight: bold;
    }
    .file-input-wrapper {
        position: relative;
        width: 300px;
        height: 40px;
        border: 2px solid #ccc;
        border-radius: 5px;
        display: flex;
        align-items: center;
    }

    .file-input-wrapper input[type="file"] {
        position: absolute;
        width: 100%;
        height: 100%;
        opacity: 0;
        z-index: 1;
        cursor: pointer;
    }

    .file-input-wrapper span {
        position: absolute;
        left: 10px;
        color: #999;
    }
</style>
     <div class="edit-profile-form">
    <form method="POST" action="" enctype="multipart/form-data">
        <label for="first_name">First Name</label>
        <input type="text" id="first_name" name="first_name" value="<?php echo esc_attr($current_user->first_name); ?>" required>

        <label for="last_name">Last Name</label>
        <input type="text" id="last_name" name="last_name" value="<?php echo esc_attr($current_user->last_name); ?>" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?php echo esc_attr($current_user->user_email); ?>" required>

        <label for="website">Website</label>
        <input type="url" id="website" name="website" value="<?php echo esc_url($current_user->user_url); ?>">

        <label for="password">New Password (leave blank to keep current)</label>
        <input type="password" id="password" name="password">

        <!-- Profile Picture Upload -->
        <label for="profile_picture">Profile Picture<br></label>
        <img src="<?php echo esc_url( get_avatar_url( $user->ID ) ); ?>" alt="User Avatar" class="ac-avatar">
        <?php if ($profile_picture): ?>
            <img src="<?php echo esc_url($profile_picture); ?>" alt="Profile Picture" style="max-width: 150px; display: block; margin-bottom: 10px;">
        <?php endif; ?>
        <div class="file-input-wrapper">
            <input type="file" id="profile_picture" namee="profile_picture" accept="image/*" required>
            <span>Browse for photo...</span>
        </div>
        <!--        <input type="file" id="profile_picture" name="profile_picture" accept="image/*">-->
        <br>
        <button type="submit" name="update_profile">Update Profile</button><br>
        <span style="font-weight:normal;"><small>Maximum filesize 5MB. Recommended size is 250x250.</small></span>

    </form>
</div>
<script>
        document.getElementById('profile_picture').addEventListener('change', function() {
        const file = this.files[0];
        if (file && file.size > 5 * 1024 * 1024) { // 5MB in bytes
        alert('File size must be 5MB or less');
        this.value = ''; // Clear the input field
    }
    });
</script>
<?php get_footer(); ?>
