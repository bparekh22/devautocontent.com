<?php
/**
 * Enqueue styles
 */
function my_theme_enqueue_styles() {
    $parent_style = 'parent-style'; // This is 'twentytwentyone-style' for the Twenty Twenty-One theme.

    wp_enqueue_style($parent_style, get_template_directory_uri() . '/style.css');
    wp_enqueue_style('child-style',
        get_stylesheet_directory_uri() . '/style.css',
        array($parent_style),
        wp_get_theme()->get('Version')
    );
}
add_action('wp_enqueue_scripts', 'my_theme_enqueue_styles');

/**
 * Redirect unauthenticated users from the dashboard to the login page
 */
function redirect_unauthenticated_users_from_dashboard() {
    // Check if the current user is not logged in
    if (!is_user_logged_in()) {
        // Check if the user is trying to access the dashboard page
        if (is_page('dashboard')) { // Replace 'dashboard' with the slug of your dashboard page
            $redirect_url = home_url('/login'); // Replace '/login' with the slug of your custom login page
            $redirect_to = home_url('/dashboard/'); // Redirect back to the dashboard after login
            wp_redirect(add_query_arg('redirect_to', urlencode($redirect_to), $redirect_url));
            exit;
        }
    }
}
add_action('template_redirect', 'redirect_unauthenticated_users_from_dashboard');

/**
 * Add a Function to Redirect Users After Login
 */
function custom_login_redirect( $redirect_to, $request, $user ) {
    // Check if $user is an instance of WP_User and if the user has roles
    // FIX: Updated to match live site logic
    if ( isset( $user ) && is_a( $user, 'WP_User' ) && is_array( $user->roles ) ) {
        // Redirect to the user dashboard page
        return home_url('/dashboard/');
    }
    // Default behavior for all other cases
    return $redirect_to;
}
add_filter( 'login_redirect', 'custom_login_redirect', 10, 3 );

/**
 * To add a "User Dashboard" link that appears only after the user logs in
 */
function add_dashboard_link_to_menu($items, $args) {
    // Check if the user is logged in
    if (is_user_logged_in()) {
        // Get the dashboard URL
        $dashboard_url = home_url('/dashboard/');

        // Create the dashboard link
        $dashboard_link = '<li class="menu-item menu-item-type-post_type menu-item-object-page"><a href="' . $dashboard_url . '"><span>Dashboard</span></a></li>';
        $contact_us_link = '<li class="menu-item menu-item-type-post_type menu-item-object-page"><a href="/contact/"><span>Contact Us</span></a></li>';

        // Add the dashboard link to the existing menu items
        $items .= $dashboard_link .= $contact_us_link;
    }

    return $items;
}
add_filter('wp_nav_menu_items', 'add_dashboard_link_to_menu', 10, 2);

/**
 * To add a "Registration" link that appears only after the user logs out
 */
function ac_add_registration_link($items, $args) {
    if (is_user_logged_in()) {
        return $items; // If user is logged in, don't add the link
    } else {
        $registration_url = home_url('/login/');
        $registration_link = '<li class="menu-item menu-item-type-post_type menu-item-object-page"><a href="' . $registration_url . '"><span>Login</span></a></li>';
        $contact_us_link = '<li class="menu-item menu-item-type-post_type menu-item-object-page"><a href="/contact/"><span>Contact Us</span></a></li>';
        $items .= $registration_link .= $contact_us_link;
        return $items;
    }
}
add_filter('wp_nav_menu_items', 'ac_add_registration_link', 10, 2);

/*
* Handling Upgrade Ajax Request
* FIX: Added logging, validation, and better error handling
*/
function handle_plan_upgrade() {
    global $wpdb;

    // FIX: Log request start with user info
    $user_id = get_current_user_id();
    error_log("=== PLAN UPGRADE REQUEST START ===");
    error_log("User ID: " . $user_id);
    error_log("Request payload: " . print_r($_POST, true));

    // FIX: Validate required parameters
    if (!isset($_POST['api_key']) || !isset($_POST['new_plan'])) {
        $error_msg = __('Missing required parameters.', 'betheme');
        error_log("PLAN UPGRADE ERROR: " . $error_msg);
        wp_send_json_error($error_msg);
        wp_die();
    }

    $api_key = sanitize_text_field($_POST['api_key']);
    $subscription_id = isset($_POST['subscription_id']) ? sanitize_text_field($_POST['subscription_id']) : '';
    $new_plan = sanitize_text_field($_POST['new_plan']);
    
    // FIX: Normalize plan name first (handles legacy values), then validate
    // Only two plans supported: Freebie Plan and Premium Plan
    if (!function_exists('ac_normalize_plan')) {
        // Fallback if function not loaded
        function ac_normalize_plan($label) {
            $s = strtolower(trim((string)$label));
            if ($s === '' || $s === 'free' || $s === 'free plan' || $s === 'freebie' || $s === 'freebie plan') {
                return 'Freebie Plan';
            }
            return 'Premium Plan'; // All other plans map to Premium
        }
    }
    $new_plan = ac_normalize_plan($new_plan);
    $valid_plans = array('Freebie Plan', 'Premium Plan');
    if (!in_array($new_plan, $valid_plans)) {
        $error_msg = __('Invalid plan selected.', 'betheme');
        error_log("PLAN UPGRADE ERROR: Invalid plan - " . $new_plan);
        wp_send_json_error($error_msg);
        wp_die();
    }
    
    // FIX: Check if user is logged in before accessing user data
    if (!is_user_logged_in()) {
        $error_msg = __('You must be logged in to perform this action.', 'betheme');
        error_log("PLAN UPGRADE ERROR: User not logged in");
        wp_send_json_error($error_msg);
        wp_die();
    }
    
    $current_user_email = wp_get_current_user()->user_email;
    error_log("User Email: " . $current_user_email);
    error_log("API Key: " . substr($api_key, 0, 10) . '...'); // Log partial key for security
    error_log("New Plan: " . $new_plan);
    error_log("Subscription ID: " . $subscription_id);

    // FIX: Check if the api_key field is empty
    if (empty($api_key)) {
        $error_msg = __('This API key isn\'t activated yet.', 'betheme');
        error_log("PLAN UPGRADE ERROR: Empty API key");
        wp_send_json_error($error_msg);
        wp_die();
    }

    // FIX: Save the api_key to a post meta field (you need to determine the post ID where to store this)
    $post_id = 10; // Adjust this as needed
    update_post_meta($post_id, '_api_key_meta', $api_key);

    $table_name = $wpdb->prefix . 'api_settings';

    // FIX: Check if table exists before querying
    if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") !== $table_name) {
        $error_msg = __('Database table does not exist.', 'betheme');
        error_log("PLAN UPGRADE ERROR: Table does not exist - " . $table_name);
        wp_send_json_error($error_msg);
        wp_die();
    }

    // FIX: Check current subscription status before allowing upgrade
    $current_subscription = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$table_name} WHERE activation_key = %s AND email = %s",
        $api_key,
        $current_user_email
    ));

    if (!$current_subscription) {
        $error_msg = __('API key not found in database.', 'betheme');
        error_log("PLAN UPGRADE ERROR: API key not found");
        wp_send_json_error($error_msg);
        wp_die();
    }

    // FIX: Check if already on the same plan
    if ($current_subscription->product === $new_plan) {
        $error_msg = __('You are already on this plan.', 'betheme');
        error_log("PLAN UPGRADE ERROR: Already on plan " . $new_plan);
        wp_send_json_error($error_msg);
        wp_die();
    }

    // FIX: Update the upgrade status to 1 and store the target plan for later processing
    error_log("Attempting upgrade database update:");
    error_log("  - Table: " . $table_name);
    error_log("  - SET: upgrade_status=1, product='" . $new_plan . "'");
    error_log("  - WHERE: activation_key='" . substr($api_key, 0, 10) . "...', email='" . $current_user_email . "'");
    
    $updated = $wpdb->update(
        $table_name,
        array(
            'upgrade_status' => 1,
            'product' => $new_plan  // FIX: Store target plan immediately
        ),
        array('activation_key' => $api_key, 'email' => $current_user_email),
        array('%d', '%s'),
        array('%s', '%s')
    );

    if ($updated === false) {
        $error_msg = __('Failed to update upgrade status.', 'betheme');
        error_log("PLAN UPGRADE ERROR: Database update failed.");
        error_log("Last error: " . $wpdb->last_error);
        error_log("Last query: " . $wpdb->last_query);
        wp_send_json_error($error_msg);
    } else {
        error_log("PLAN UPGRADE SUCCESS: Updated " . $updated . " row(s) - Plan set to: " . $new_plan);
        error_log("Upgrade status: 1, Product: " . $new_plan);
        error_log("=== PLAN UPGRADE REQUEST END ===");
        wp_send_json_success(__('Upgrade status updated successfully. Redirecting to checkout...', 'betheme'));
    }

    wp_die();
}
add_action('wp_ajax_handle_plan_upgrade', 'handle_plan_upgrade');

/**
 * Handling Downgrade Ajax Request
 * FIXED: Now cancels Stripe subscription when downgrading to free plan
 * FIX: Added logging, validation, and better error handling
 */
function handle_plan_downgrade() {
    global $wpdb;

    // FIX: Log request start with user info
    $user_id = get_current_user_id();
    error_log("=== PLAN DOWNGRADE REQUEST START ===");
    error_log("User ID: " . $user_id);
    error_log("Request payload: " . print_r($_POST, true));

    // FIX: Validate required parameters - subscription_id is optional for downgrades
    if (!isset($_POST['api_key']) || !isset($_POST['new_plan'])) {
        $error_msg = __('Missing required parameters (api_key or new_plan).', 'betheme');
        error_log("PLAN DOWNGRADE ERROR: " . $error_msg);
        wp_send_json_error($error_msg);
        wp_die();
    }

    $api_key = sanitize_text_field($_POST['api_key']);
    // FIX: subscription_id is optional - only needed for cancelling subscriptions
    $subscription_id = isset($_POST['subscription_id']) ? sanitize_text_field($_POST['subscription_id']) : '';
    $new_plan = sanitize_text_field($_POST['new_plan']);
    
    // FIX: Normalize plan name first (handles legacy values), then validate
    // Only two plans supported: Freebie Plan and Premium Plan
    if (!function_exists('ac_normalize_plan')) {
        // Fallback if function not loaded
        function ac_normalize_plan($label) {
            $s = strtolower(trim((string)$label));
            if ($s === '' || $s === 'free' || $s === 'free plan' || $s === 'freebie' || $s === 'freebie plan') {
                return 'Freebie Plan';
            }
            return 'Premium Plan'; // All other plans map to Premium
        }
    }
    $new_plan = ac_normalize_plan($new_plan);
    $valid_plans = array('Freebie Plan', 'Premium Plan');
    if (!in_array($new_plan, $valid_plans)) {
        $error_msg = __('Invalid plan selected.', 'betheme');
        error_log("PLAN DOWNGRADE ERROR: Invalid plan - " . $new_plan);
        wp_send_json_error($error_msg);
        wp_die();
    }
    
    // FIX: Check if user is logged in before accessing user data
    if (!is_user_logged_in()) {
        $error_msg = __('You must be logged in to perform this action.', 'betheme');
        error_log("PLAN DOWNGRADE ERROR: User not logged in");
        wp_send_json_error($error_msg);
        wp_die();
    }
    
    $current_user_email = wp_get_current_user()->user_email;
    error_log("User Email: " . $current_user_email);
    error_log("API Key: " . substr($api_key, 0, 10) . '...'); // Log partial key for security
    error_log("New Plan: " . $new_plan);
    error_log("Subscription ID: " . $subscription_id);

    // FIX: Check if the api_key field is empty
    if (empty($api_key)) {
        $error_msg = __('This API key isn\'t activated yet.', 'betheme');
        error_log("PLAN DOWNGRADE ERROR: Empty API key");
        wp_send_json_error($error_msg);
        wp_die();
    }

    $updated = false; // Default value
    $table_name = $wpdb->prefix . 'api_settings';

    // FIX: Check if table exists before querying
    if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") !== $table_name) {
        $error_msg = __('Database table does not exist.', 'betheme');
        error_log("PLAN DOWNGRADE ERROR: Table does not exist - " . $table_name);
        wp_send_json_error($error_msg);
        wp_die();
    }

    // FIX: Normalize plan name first, then handle Freebie Plan
    $new_plan = ac_normalize_plan($new_plan);
    if ($new_plan === 'Freebie Plan') {
        // FIX: Cancel the Stripe subscription before updating to free plan (only if subscription_id is provided)
        if (!empty($subscription_id)) {
            // Try to find subscription by ID first
            $edd_subscription = null;
            
            // If subscription_id is numeric, try to get by ID
            if (is_numeric($subscription_id)) {
                $edd_subscription = new EDD_Subscription($subscription_id);
            } else {
                // If not numeric, it might be a profile_id (Stripe subscription ID)
                // Try to find subscription by profile_id
                $subscription_by_profile = $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM {$wpdb->prefix}edd_subscriptions WHERE profile_id = %s LIMIT 1",
                    $subscription_id
                ));
                
                if ($subscription_by_profile) {
                    $edd_subscription = new EDD_Subscription($subscription_by_profile);
                }
            }

            if ($edd_subscription && $edd_subscription->id > 0) {
                $allowed_statuses = array('active', 'trialling');

                if (in_array($edd_subscription->status, $allowed_statuses)) {
                    // Log the cancellation attempt
                    error_log("Downgrade to Free: Cancelling subscription ID: " . $edd_subscription->id
                        . ", profile_id: " . $edd_subscription->profile_id
                        . ", status: " . $edd_subscription->status);

                    // Cancel the subscription (this will cancel in Stripe as well)
                    $cancelled = $edd_subscription->cancel();

                    if ($cancelled) {
                        error_log("Successfully cancelled subscription ID: " . $edd_subscription->id);
                    } else {
                        error_log("Failed to cancel subscription ID: " . $edd_subscription->id);
                        // FIX: Don't fail the entire downgrade if cancellation fails - log and continue
                        error_log("WARNING: Subscription cancellation failed, but continuing with plan downgrade");
                    }
                } else {
                    error_log("Subscription ID " . $edd_subscription->id . " is in status '"
                        . $edd_subscription->status . "' and cannot be cancelled. Continuing with plan downgrade.");
                }
            } else {
                error_log("Could not find EDD subscription with ID/profile: " . $subscription_id . ". Continuing with plan downgrade.");
            }
        } else {
            error_log("No subscription_id provided for downgrade to Freebie Plan. Proceeding with plan update only.");
        }

        // Update the database to reflect the free plan
        $frequency = 1;
        $credits = 1;
        $updated = $wpdb->update(
            $table_name,
            array(
                'product' => $new_plan,
                'frequency' => $frequency,
                'credits' => $credits,
                'upgrade_status' => 0
            ),
            array(
                'activation_key' => $api_key,
                'email' => $current_user_email
            ),
            array('%s', '%d', '%d', '%d'),
            array('%s', '%s')
        );
    } else {
        // FIX: For downgrades to Premium Plan (only paid plan)
        error_log("=== DOWNGRADE TO PREMIUM PLAN BRANCH ===");
        error_log("Target plan: " . $new_plan);
        
        // Check if user is already on this plan
        $current_plan = $wpdb->get_var($wpdb->prepare(
            "SELECT product FROM {$table_name} WHERE activation_key = %s AND email = %s",
            $api_key,
            $current_user_email
        ));
        
        error_log("Current plan from DB: " . ($current_plan ? $current_plan : 'NULL'));
        error_log("API Key (first 10 chars): " . substr($api_key, 0, 10));
        error_log("User Email: " . $current_user_email);
        
        if ($current_plan === $new_plan) {
            $error_msg = __('You are already on this plan.', 'betheme');
            error_log("PLAN DOWNGRADE ERROR: Already on plan " . $new_plan);
            wp_send_json_error($error_msg);
            wp_die();
        }
        
        // FIX: Verify the row exists before updating
        $row_exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} WHERE activation_key = %s AND email = %s",
            $api_key,
            $current_user_email
        ));
        
        error_log("Row exists check: " . ($row_exists > 0 ? 'YES (' . $row_exists . ' rows)' : 'NO'));
        
        if ($row_exists == 0) {
            $error_msg = __('API key not found for this user.', 'betheme');
            error_log("PLAN DOWNGRADE ERROR: No matching row found for api_key and email");
            wp_send_json_error($error_msg);
            wp_die();
        }
        
        // Save the api_key to a post meta field for checkout
        $post_id = 10;
        $meta_updated = update_post_meta($post_id, '_api_key_meta', $api_key);
        error_log("Post meta updated (post_id=" . $post_id . "): " . ($meta_updated ? 'YES' : 'NO (may already exist)'));

        // FIX: Update the plan immediately and set upgrade status to 1 for checkout redirect
        error_log("Attempting database update with:");
        error_log("  - Table: " . $table_name);
        error_log("  - SET: product='" . $new_plan . "', upgrade_status=1");
        error_log("  - WHERE: activation_key='" . substr($api_key, 0, 10) . "...', email='" . $current_user_email . "'");
        
        $updated = $wpdb->update(
            $table_name,
            array(
                'product' => $new_plan,  // FIX: Update plan immediately
                'upgrade_status' => 1
            ),
            array('activation_key' => $api_key, 'email' => $current_user_email),
            array('%s', '%d'),
            array('%s', '%s')
        );
        
        error_log("Database update result: " . ($updated === false ? 'FAILED' : 'SUCCESS (' . $updated . ' rows updated)'));
        if ($updated === false) {
            error_log("Database error: " . $wpdb->last_error);
            error_log("Last query: " . $wpdb->last_query);
        }
        
        error_log("PLAN DOWNGRADE: Updated plan to " . $new_plan . " for paid plan downgrade");
    }

    // FIX: Log result and provide detailed error messages
    error_log("Final update result check - updated value: " . var_export($updated, true));
    error_log("Updated type: " . gettype($updated));
    
    if ($updated === false) {
        $error_msg = __('Failed to update plan. Please try again.', 'betheme');
        error_log("PLAN DOWNGRADE ERROR: Database update failed.");
        error_log("Last error: " . $wpdb->last_error);
        error_log("Last query: " . $wpdb->last_query);
        error_log("Table name: " . $table_name);
        error_log("API Key (first 10): " . substr($api_key, 0, 10));
        error_log("Email: " . $current_user_email);
        error_log("=== PLAN DOWNGRADE REQUEST END (FAILED) ===");
        wp_send_json_error($error_msg);
    } else {
        error_log("PLAN DOWNGRADE SUCCESS: Updated " . $updated . " row(s)");
        error_log("New plan: " . $new_plan);
        error_log("Upgrade status set to: " . ($new_plan === 'Freebie Plan' ? '0' : '1'));
        error_log("=== PLAN DOWNGRADE REQUEST END (SUCCESS) ===");
        wp_send_json_success(__('Plan downgraded successfully.', 'betheme'));
    }

    wp_die();
}
add_action('wp_ajax_handle_plan_downgrade', 'handle_plan_downgrade');


/**
 * Handles subscription updates and old subscription cancellations on upgrade/downgrade.
 * FIX: Updated to match live site logic using edd_order_id join
 */
function handle_subscription_changes($new_subscription_id, $args) {

    global $wpdb;

    // --- Input Validation ---
    if (empty($new_subscription_id) || !is_numeric($new_subscription_id)) {
        error_log('Invalid new subscription ID provided.');
        return;
    }
    if (empty($args['customer_id']) || !is_numeric($args['customer_id'])) {
        error_log('Invalid customer ID provided.');
        return;
    }
    if (empty($args['parent_payment_id']) || !is_numeric($args['parent_payment_id'])) {
        error_log('Invalid parent payment ID.');
        // FIX: Return early if parent_payment_id is invalid
        return;
    }

    $customer_id = $args['customer_id'];
    $new_order_id = $args['parent_payment_id'];  // ID of the *new* payment

    error_log("=== handle_subscription_changes START ===");
    error_log("New Subscription ID: " . $new_subscription_id);
    error_log("Customer ID: " . $customer_id);
    error_log("Parent Payment ID: " . $new_order_id);

    // --- Get Customer and Email ---
    $customer = edd_get_customer($customer_id);
    if (!$customer) {
        error_log("Customer with ID $customer_id not found.");
        return;
    }
    $customer_email = $customer->email;
    error_log("Customer Email: " . $customer_email);

    // --- FIX: Get Activation Key - Try multiple methods ---
    $activation_key = null;
    $old_subscription_id = null;

    // METHOD 1: Get api_key directly from edd_orders table (most reliable for new purchases)
    if (!empty($new_order_id)) {
        $api_key_from_order = $wpdb->get_var($wpdb->prepare(
            "SELECT api_key FROM {$wpdb->prefix}edd_orders WHERE id = %d",
            $new_order_id
        ));
        
        if ($api_key_from_order) {
            $activation_key = $api_key_from_order;
            error_log("METHOD 1 SUCCESS: Got activation_key from edd_orders table: " . substr($activation_key, 0, 10) . '...');
        } else {
            error_log("METHOD 1 FAILED: No api_key found in edd_orders for order ID: " . $new_order_id);
        }
    }

    // METHOD 2: Fallback to post_meta
    if (!$activation_key) {
        $post_id = 10;
        if (metadata_exists('post', $post_id, '_api_key_meta')) {
            $activation_key = get_post_meta($post_id, '_api_key_meta', true);
            if ($activation_key) {
                error_log("METHOD 2 SUCCESS: Got activation_key from post_meta (post_id=" . $post_id . "): " . substr($activation_key, 0, 10) . '...');
            } else {
                error_log("METHOD 2 FAILED: Post meta exists but is empty");
            }
        } else {
            error_log("METHOD 2 FAILED: Post meta _api_key_meta does not exist for post_id=" . $post_id);
        }
    }

    // METHOD 3: Try join method (for upgrades/downgrades where edd_order_id is set)
    if (!$activation_key && !empty($new_order_id)) {
        $old_subscription_data = $wpdb->get_row($wpdb->prepare(
            "SELECT a.activation_key, a.edd_subscription_id as subscription_id
            FROM {$wpdb->prefix}api_settings a
            INNER JOIN {$wpdb->prefix}edd_orders o ON a.edd_order_id = o.ID
            WHERE o.ID = %d
            ORDER BY a.id DESC
            LIMIT 1",
            $new_order_id
        ));
        
        if ($old_subscription_data && $old_subscription_data->activation_key) {
            $activation_key = $old_subscription_data->activation_key;
            $old_subscription_id = $old_subscription_data->subscription_id;
            error_log("METHOD 3 SUCCESS: Got activation_key from join method: " . substr($activation_key, 0, 10) . '...');
            error_log("Old subscription_id: " . ($old_subscription_id ? $old_subscription_id : 'NULL'));
        } else {
            error_log("METHOD 3 FAILED: Join method returned no results");
        }
    }

    // METHOD 4: Try to find by customer email (last resort)
    if (!$activation_key) {
        $activation_key_by_email = $wpdb->get_var($wpdb->prepare(
            "SELECT activation_key FROM {$wpdb->prefix}api_settings WHERE email = %s ORDER BY id DESC LIMIT 1",
            $customer_email
        ));
        
        if ($activation_key_by_email) {
            $activation_key = $activation_key_by_email;
            error_log("METHOD 4 SUCCESS: Got activation_key by customer email: " . substr($activation_key, 0, 10) . '...');
        } else {
            error_log("METHOD 4 FAILED: No activation_key found for email: " . $customer_email);
        }
    }

    if (!$activation_key) {
        error_log("CRITICAL: Could not find activation_key using any method. Cannot update plan.");
        error_log("=== handle_subscription_changes END (NO ACTIVATION KEY) ===");
        return;
    }

    error_log("FINAL: Using activation_key: " . substr($activation_key, 0, 10) . '...');

    // --- 2. Update API Settings with the New Subscription ID and Plan ---
    error_log("=== UPDATING API SETTINGS ===");
    
    // Get the new subscription to determine the plan
    $new_subscription = new EDD_Subscription($new_subscription_id);
    if (!$new_subscription || $new_subscription->id == 0) {
        error_log("ERROR: Could not retrieve subscription object for ID: " . $new_subscription_id);
        error_log("=== handle_subscription_changes END (SUBSCRIPTION NOT FOUND) ===");
        return;
    }
    
    $download_id = $new_subscription->product_id;
    error_log("Subscription product_id (download_id): " . $download_id);
    
    // Map download IDs to plan names - ONLY Premium Plan (download_id 249)
    // All paid plans (including legacy 1305, 247) map to Premium Plan
    $new_plan_name = 'Premium Plan'; // All paid subscriptions are Premium Plan
    error_log("Mapped plan name: " . $new_plan_name);
    
    // Verify the row exists before updating
    $row_exists = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}api_settings WHERE activation_key = %s",
        $activation_key
    ));
    
    error_log("Row exists check for activation_key: " . ($row_exists > 0 ? 'YES (' . $row_exists . ' rows)' : 'NO'));
    
    if ($row_exists == 0) {
        error_log("WARNING: No row found for activation_key. Plan update will be skipped.");
        error_log("=== handle_subscription_changes END (NO ROW FOUND) ===");
        return;
    }
    
    // Update subscription ID
    $result = $wpdb->update(
        "{$wpdb->prefix}api_settings",
        array('edd_subscription_id' => $new_subscription_id),
        array('activation_key' => $activation_key),
        array('%d'),
        array('%s')
    );

    if (false === $result) {
        error_log("WARNING: Failed to update subscription ID: " . $wpdb->last_error);
        error_log("Last query: " . $wpdb->last_query);
    } else {
        error_log("SUCCESS: Updated subscription ID to " . $new_subscription_id . " (rows: " . $result . ")");
    }
    
    // FIX: Update the plan and reset upgrade_status
    error_log("Attempting plan update:");
    error_log("  - Table: {$wpdb->prefix}api_settings");
    error_log("  - SET: product='" . $new_plan_name . "', upgrade_status=0");
    error_log("  - WHERE: activation_key='" . substr($activation_key, 0, 10) . "...'");
    
    $plan_updated = $wpdb->update(
        "{$wpdb->prefix}api_settings",
        array(
            'product' => $new_plan_name,
            'upgrade_status' => 0  // Reset upgrade status after successful purchase
        ),
        array('activation_key' => $activation_key),
        array('%s', '%d'),
        array('%s')
    );
    
    error_log("Plan update result: " . ($plan_updated === false ? 'FAILED' : 'SUCCESS (' . $plan_updated . ' rows updated)'));
    
    if ($plan_updated === false) {
        error_log("CRITICAL ERROR: Failed to update plan in api_settings!");
        error_log("Last error: " . $wpdb->last_error);
        error_log("Last query: " . $wpdb->last_query);
    } else {
        error_log("PLAN UPDATE SUCCESS: Updated plan to '" . $new_plan_name . "' for activation_key: " . substr($activation_key, 0, 10) . '...');
        error_log("Upgrade status reset to: 0");
        
        // FIX: Clean up post_meta after successful plan update
        $post_id = 10;
        if (metadata_exists('post', $post_id, '_api_key_meta')) {
            $stored_api_key = get_post_meta($post_id, '_api_key_meta', true);
            // Only delete if it matches the current api_key (to avoid deleting other users' keys)
            if ($stored_api_key === $activation_key) {
                delete_post_meta($post_id, '_api_key_meta');
                error_log("Cleaned up post_meta _api_key_meta after successful plan update in handle_subscription_changes");
            }
        }
    }

    // --- 3. Cancel the Old Subscription (if found) ---
    //  There should be no old_subscription_id in case of new subscription plans
    //  i.e. neither upgrade nor downgrade of an existing activation_key
    if ($old_subscription_id && class_exists('EDD_Recurring_Subscriber')) {
        $subscriber = new EDD_Recurring_Subscriber($customer_email);

        if ($subscriber->id && $subscriber->get_subscription($old_subscription_id)) {

            $old_subscription = $subscriber->get_subscription($old_subscription_id);

            //Check the subscription status.
            $allowed_statuses = ['active', 'trialling', 'pending'];
            if (in_array($old_subscription->status, $allowed_statuses)) {
                // Log the status BEFORE attempting to cancel
                error_log("Cancelling old subscription with edd_subscriptions.id = " . $old_subscription->id
                    . ", profile_id = " . $old_subscription->profile_id
                    . ", status = " . $old_subscription->status);
                $old_subscription->cancel();
            } else {
                error_log("old Subscription with edd_subscriptions.id = " . $old_subscription->id
                    . ", profile_id = " . $old_subscription->profile_id
                    . ", is in status '" . $old_subscription->status . "' and cannot be cancelled directly.");
                // Handle other statuses appropriately
                if ($old_subscription->status === 'expired') {
                    error_log("old Subscription with edd_subscriptions.id = " . $old_subscription->id . " is already expired. No action needed.");
                } elseif ($old_subscription->status === 'cancelled') {
                    error_log("old Subscription with edd_subscriptions.id = " . $old_subscription->id . " is already cancelled. No action needed.");
                }
                // todo
                //  ... add other status checks as needed ...
            }

        } else {
            error_log("Could not find or access old subscription with edd_subscriptions.id: " . $old_subscription_id);
        }
    } else {
        if (!$old_subscription_id) {
            error_log("Old subscription edd_subscriptions.id: '" . $old_subscription_id . "' not found, no cancellation attempted."
                . "With parent_payment_id: " . $args['parent_payment_id'] . "and customer_id: '" . $args['customer_id']);
        }
        if (!class_exists('EDD_Recurring_Subscriber')) {
            error_log('EDD_Recurring_Subscriber class does not exist.');
        }
    }
}

add_action('edd_subscription_post_create', 'handle_subscription_changes', 20, 2);


/**
 * Clear cart
 * FIX: Added logging and error handling
 */
function clear_edd_cart() {
    // FIX: Log request start
    $user_id = get_current_user_id();
    error_log("=== CLEAR CART REQUEST START ===");
    error_log("User ID: " . $user_id);

    // FIX: Check if user is logged in
    if (!is_user_logged_in()) {
        $error_msg = __('You must be logged in to perform this action.', 'betheme');
        error_log("CLEAR CART ERROR: User not logged in");
        wp_send_json_error($error_msg);
        wp_die();
    }

    // FIX: Check if EDD function exists
    if (!function_exists('edd_empty_cart')) {
        $error_msg = __('EDD cart function not available.', 'betheme');
        error_log("CLEAR CART ERROR: edd_empty_cart function not found");
        wp_send_json_error($error_msg);
        wp_die();
    }

    // Clear the EDD cart
    edd_empty_cart();

    error_log("CLEAR CART SUCCESS: Cart cleared");
    error_log("=== CLEAR CART REQUEST END ===");

    // Return a success response
    wp_send_json_success('Cart has been cleared successfully.');
    wp_die();
}
// Add action for logged-in users
add_action('wp_ajax_clear_cart', 'clear_edd_cart');

// Add action for not-logged-in users (if applicable)
add_action('wp_ajax_nopriv_clear_cart', 'clear_edd_cart');


/**
 * To update {verification_url} in User Verification email template on EDD
 */
function custom_edd_user_verification_base_url( $url ) {
    // Set the base URL to the dashboard page instead of the purchase history page
    $url = 'https://devautocontent.com/dashboard';

    return $url;
}

// Hook into the filter to modify the base URL for the account verification process
add_filter( 'edd_user_verification_base_url', 'custom_edd_user_verification_base_url' );

/**
 * To hide the WordPress admin bar for subscribers
 */
function hide_admin_bar_for_subscribers() {
    if (current_user_can('subscriber')) {
        show_admin_bar(false);
        add_filter('body_class', 'add_wpadminbar_hidden_class');
    }
}
add_action('after_setup_theme', 'hide_admin_bar_for_subscribers');

function add_wpadminbar_hidden_class($classes) {
    $classes[] = 'wpadminbar-hidden';
    return $classes;
}

/**
 * Capture API Key Field on Checkout
 * EDIT - required for handle_plan_upgrade() and handle_plan_upgrade()
 * FIX: Enhanced with plan update logic for direct payment completion
 */
function edd_store_api_key_in_order_on_payment($payment_id) {
    global $wpdb;

    error_log("=== edd_store_api_key_in_order_on_payment START ===");
    error_log("Payment ID: " . $payment_id);

    // Define the post ID from where to retrieve the meta data
    $post_id = 10; // Adjust this to match where you stored the meta data

    // Check if the post meta '_api_key_meta' exists
    if (metadata_exists('post', $post_id, '_api_key_meta')) {
        // Retrieve the API key meta data
        $api_key = get_post_meta($post_id, '_api_key_meta', true);

        // Proceed only if the API key data is not empty
        if (!empty($api_key)) {
            error_log("Found API key in post_meta: " . substr($api_key, 0, 10) . '...');
            
            // Update the `edd_orders` table with the retrieved API key value
            $table_name = $wpdb->prefix . 'edd_orders';

            $updated = $wpdb->update(
                $table_name,
                array('api_key' => $api_key),         // Data to update
                array('id' => $payment_id),           // Where clause (match payment ID)
                array('%s'),                          // Data format (string)
                array('%d')                           // Where format (integer)
            );

            // Check if the update was successful
            if ($updated === false) {
                error_log("No rows updated for payment ID: " . $payment_id);
            } else {
                error_log("SUCCESS: Updated edd_orders with api_key for payment ID: " . $payment_id);
                // FIX: Don't delete post_meta immediately - keep it until payment completes
                // This ensures update_plan_after_payment_completion can access it if needed
                // The post_meta will be cleaned up after successful plan update
                // delete_post_meta($post_id, '_api_key_meta'); // REMOVED - keep for fallback
            }
        } else {
            error_log('API key meta is empty for post ID: ' . $post_id);
        }
    } else {
        error_log('API key meta not found for post ID: ' . $post_id);
    }
}

add_action('edd_insert_payment', 'edd_store_api_key_in_order_on_payment');

/**
 * FIX: Update plan after payment completion (fallback for non-subscription purchases)
 * This ensures the plan is updated even if subscription creation hook doesn't fire
 */
function update_plan_after_payment_completion($payment_id, $payment_data = array()) {
    global $wpdb;
    
    error_log("=== update_plan_after_payment_completion START ===");
    error_log("Payment ID: " . $payment_id);
    
    // Get payment object
    $payment = edd_get_payment($payment_id);
    if (!$payment) {
        error_log("Payment not found for ID: " . $payment_id);
        return;
    }
    
    // Only process if payment is complete
    if ($payment->status !== 'complete' && $payment->status !== 'publish') {
        error_log("Payment status is not complete: " . $payment->status);
        return;
    }
    
    // Get API key from edd_orders table
    $api_key = $wpdb->get_var($wpdb->prepare(
        "SELECT api_key FROM {$wpdb->prefix}edd_orders WHERE id = %d",
        $payment_id
    ));
    
    if (!$api_key) {
        error_log("No API key found in edd_orders for payment ID: " . $payment_id);
        // Try post_meta as fallback
        $post_id = 10;
        if (metadata_exists('post', $post_id, '_api_key_meta')) {
            $api_key = get_post_meta($post_id, '_api_key_meta', true);
            error_log("Got API key from post_meta fallback: " . ($api_key ? substr($api_key, 0, 10) . '...' : 'NULL'));
        }
    } else {
        error_log("Got API key from edd_orders: " . substr($api_key, 0, 10) . '...');
    }
    
    if (!$api_key) {
        error_log("CRITICAL: No API key found. Cannot update plan.");
        error_log("=== update_plan_after_payment_completion END (NO API KEY) ===");
        return;
    }
    
    // Get download IDs from payment
    $download_ids = $payment->downloads;
    if (empty($download_ids)) {
        error_log("No downloads found in payment");
        error_log("=== update_plan_after_payment_completion END (NO DOWNLOADS) ===");
        return;
    }
    
    // Get the first download ID (assuming single product purchase)
    $download_id = isset($download_ids[0]['id']) ? $download_ids[0]['id'] : null;
    if (!$download_id) {
        error_log("Could not extract download_id from payment");
        error_log("=== update_plan_after_payment_completion END (NO DOWNLOAD ID) ===");
        return;
    }
    
    error_log("Download ID: " . $download_id);
    
    // Map download IDs to plan names - ONLY Premium Plan (download_id 249)
    // All paid plans (including legacy 1305, 247) map to Premium Plan
    if (empty($download_id)) {
        error_log("Download ID is empty. Skipping plan update.");
        error_log("=== update_plan_after_payment_completion END (NO DOWNLOAD ID) ===");
        return;
    }
    
    // All paid plans are Premium Plan
    $new_plan_name = 'Premium Plan';
    if ($download_id != 249) {
        error_log("Download ID " . $download_id . " mapped to Premium Plan (legacy paid plan)");
    }
    
    error_log("Mapped plan name: " . $new_plan_name);
    
    // Update the plan in api_settings table
    $table_name = $wpdb->prefix . 'api_settings';
    
    // Verify row exists
    $row_exists = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$table_name} WHERE activation_key = %s",
        $api_key
    ));
    
    if ($row_exists == 0) {
        error_log("WARNING: No row found for activation_key. Plan update will be skipped.");
        error_log("=== update_plan_after_payment_completion END (NO ROW FOUND) ===");
        return;
    }
    
    error_log("Attempting plan update:");
    error_log("  - Table: {$table_name}");
    error_log("  - SET: product='" . $new_plan_name . "', upgrade_status=0");
    error_log("  - WHERE: activation_key='" . substr($api_key, 0, 10) . "...'");
    
    $plan_updated = $wpdb->update(
        $table_name,
        array(
            'product' => $new_plan_name,
            'upgrade_status' => 0  // Reset upgrade status after successful purchase
        ),
        array('activation_key' => $api_key),
        array('%s', '%d'),
        array('%s')
    );
    
    error_log("Plan update result: " . ($plan_updated === false ? 'FAILED' : 'SUCCESS (' . $plan_updated . ' rows updated)'));
    
    if ($plan_updated === false) {
        error_log("CRITICAL ERROR: Failed to update plan in api_settings!");
        error_log("Last error: " . $wpdb->last_error);
        error_log("Last query: " . $wpdb->last_query);
    } else {
        error_log("PLAN UPDATE SUCCESS: Updated plan to '" . $new_plan_name . "' for activation_key: " . substr($api_key, 0, 10) . '...');
        
        // FIX: Clean up post_meta after successful plan update
        $post_id = 10;
        if (metadata_exists('post', $post_id, '_api_key_meta')) {
            $stored_api_key = get_post_meta($post_id, '_api_key_meta', true);
            // Only delete if it matches the current api_key (to avoid deleting other users' keys)
            if ($stored_api_key === $api_key) {
                delete_post_meta($post_id, '_api_key_meta');
                error_log("Cleaned up post_meta _api_key_meta after successful plan update");
            }
        }
    }
    
    error_log("=== update_plan_after_payment_completion END ===");
}
// FIX: Use priority 5 to run BEFORE redirect (priority 20)
add_action('edd_complete_purchase', 'update_plan_after_payment_completion', 5, 2);

/**
 * FIX: Redirect to dashboard after successful payment completion
 * This ensures users are redirected to dashboard instead of checkout after purchase
 */
function redirect_to_dashboard_after_payment($payment_id, $new_status = '', $old_status = '') {
    // FIX: Validate payment_id before creating object
    if (empty($payment_id) || !is_numeric($payment_id)) {
        error_log("Invalid payment_id in redirect_to_dashboard_after_payment: " . $payment_id);
        return;
    }
    
    // FIX: Don't redirect during checkout processing - only redirect on actual completion
    // Check if we're in the middle of checkout form submission
    if (isset($_POST['edd_action']) && $_POST['edd_action'] === 'purchase') {
        error_log("CHECKOUT IN PROGRESS: Skipping redirect during checkout form submission");
        return;
    }
    
    // FIX: For edd_update_payment_status hook, only redirect if status changed TO complete/publish
    if (did_action('edd_update_payment_status')) {
        // Only redirect if new status is complete/publish AND old status was NOT complete/publish
        if ($new_status !== 'publish' && $new_status !== 'complete') {
            error_log("Payment ID " . $payment_id . " status changed to '" . $new_status . "', not redirecting");
            return;
        }
        if ($old_status === 'publish' || $old_status === 'complete') {
            error_log("Payment ID " . $payment_id . " was already complete, not redirecting again");
            return;
        }
    }
    
    // Only redirect if payment is completed/publish status
    $payment = new EDD_Payment($payment_id);
    
    // FIX: Check if payment object is valid
    if (!$payment || !$payment->ID) {
        error_log("Invalid payment object for payment_id: " . $payment_id);
        return;
    }
    
    // Check if payment is complete
    if ($payment->status === 'publish' || $payment->status === 'complete') {
        // FIX: Don't redirect if we're already on a payment confirmation page
        if (isset($_GET['payment-confirmation']) || isset($_GET['payment_key'])) {
            error_log("Already on payment confirmation page, not redirecting");
            return;
        }
        
        // FIX: Check if we're in admin or AJAX context (don't redirect in those cases)
        if (is_admin() || (defined('DOING_AJAX') && DOING_AJAX)) {
            error_log("In admin or AJAX context, not redirecting");
            return;
        }
        
        // Log the redirect for debugging
        error_log("PAYMENT COMPLETE: Redirecting payment ID " . $payment_id . " to dashboard");
        
        // Redirect to dashboard with success message
        $redirect_url = add_query_arg('payment', 'success', home_url('/dashboard'));
        wp_safe_redirect($redirect_url);
        exit;
    } else {
        error_log("Payment ID " . $payment_id . " status is '" . $payment->status . "', not redirecting");
    }
}
// Hook into payment completion - use priority 20 to run after other payment processing
// FIX: Only hook to edd_complete_purchase to avoid premature redirects during checkout
// edd_complete_purchase only fires when payment is actually complete, not during processing
add_action('edd_complete_purchase', 'redirect_to_dashboard_after_payment', 20);
// FIX: Removed edd_update_payment_status hook to prevent redirects during checkout processing
// If needed, we can add it back with more careful status checking, but for now it causes issues

/**
 * FIX: Prevent redirect to checkout if cart is empty
 * Hook into template redirect to check if user is on checkout with empty cart
 * IMPORTANT: Don't redirect if user is adding items to cart via URL parameters
 */
function prevent_empty_cart_checkout_redirect() {
    // FIX: Don't interfere if user is adding items to cart via URL
    if (isset($_GET['edd_action']) && $_GET['edd_action'] === 'add_to_cart') {
        error_log("CHECKOUT: User is adding item to cart, skipping redirect check");
        return; // Let EDD handle adding the item to cart
    }
    
    // FIX: Don't interfere during checkout form submission
    if (isset($_POST['edd_action']) && $_POST['edd_action'] === 'purchase') {
        error_log("CHECKOUT: Checkout form is being submitted, skipping redirect check");
        return; // Let EDD process the checkout
    }
    
    // FIX: Don't interfere with payment processing callbacks
    if (isset($_GET['payment-confirmation']) || isset($_GET['payment_key']) || isset($_GET['edd-listener'])) {
        error_log("CHECKOUT: Payment confirmation or callback, skipping redirect check");
        return;
    }
    
    // Check if we're on the checkout page
    if (function_exists('edd_is_checkout') && edd_is_checkout()) {
        // Check if cart is empty
        if (function_exists('edd_get_cart_contents') && empty(edd_get_cart_contents())) {
            // Only redirect if this is not a payment confirmation page
            if (!isset($_GET['payment-confirmation']) && !isset($_GET['payment_key'])) {
                error_log("EMPTY CART CHECKOUT: Redirecting to dashboard - cart is empty");
                wp_safe_redirect(home_url('/dashboard'));
                exit;
            }
        }
    }
}
add_action('template_redirect', 'prevent_empty_cart_checkout_redirect', 5);

// Remove the default EDD verification function
remove_action( 'edd_verify_user', 'edd_process_user_account_verification' );

/**
 * Redefine the function with your custom logic
 */
function custom_edd_process_user_account_verification() {

    if ( empty( $_GET['token'] ) ) {
        return false;
    }

    if ( empty( $_GET['user_id'] ) ) {
        return false;
    }

    if ( empty( $_GET['ttl'] ) ) {
        return false;
    }

    $parts = parse_url( add_query_arg( array() ) );
    wp_parse_str( $parts['query'], $query_args );
    $url = add_query_arg( $query_args, untrailingslashit( edd_get_user_verification_page() ) );

    if ( ! edd_validate_user_verification_token( $url ) ) {

        do_action( 'edd_invalid_user_verification_token' );

        wp_die( __( 'Invalid verification token provided.', 'easy-digital-downloads' ), __( 'Error', 'easy-digital-downloads' ), array( 'response' => 403 ) );
    }

    // Mark the user as verified
    edd_set_user_to_verified( absint( $_GET['user_id'] ) );

    // Action for token validation
    do_action( 'edd_user_verification_token_validated', absint( $_GET['user_id'] ) );

    $redirect = apply_filters(
        'edd_user_account_verified_redirect',
        add_query_arg( 'edd-verify-success', '1', edd_get_user_verification_page() )
    );

    edd_redirect( $redirect );
}
add_action( 'edd_verify_user', 'custom_edd_process_user_account_verification' );

function handle_verification( $user_id ) {
    // Update user meta to set email_verified to true
    $update_success = update_user_meta( $user_id, 'email_verified', 'true' );

    // If user meta update is successful, redirect to the dashboard page
    if ( $update_success ) {
        delete_user_meta( $user_id, '_edd_pending_verification', '1' );
        wp_redirect( home_url( '/email-verified' ) ); // Change '/dashboard' to the correct dashboard page slug if needed
        exit;
    } else {
        error_log('Failed to update email_verified meta for user ID: ' . $user_id);
    }
}
add_action( 'edd_user_verification_token_validated', 'handle_verification' );

function custom_cron_intervals($schedules) {
    // Add a 1-minute interval
    $schedules['every_minute'] = array(
        'interval' => 60, // 60 seconds = 1 minute
        'display'  => __('Every Minute')
    );
    return $schedules;
}
add_filter('cron_schedules', 'custom_cron_intervals');

function custom_excerpt_more($more) {
    return '... <a class="read-more" href="' . get_permalink() . '">Read More</a>';
}
add_filter('excerpt_more', 'custom_excerpt_more', 999);


// Delete the associated featured image when a post is deleted
function delete_post_featured_image( $post_id ) {
    // Check if the post has a featured image
    $featured_image_id = get_post_thumbnail_id( $post_id );

    // If there's a featured image, delete it
    if ( $featured_image_id ) {
        wp_delete_attachment( $featured_image_id, true );
    }
}
add_action( 'before_delete_post', 'delete_post_featured_image' );
