<?php
/* Template Name: Autocontent Dashboard */

// Ensure the user is allowed to access the dashboard
// if (!current_user_can('manage_options')) {
//     wp_die(__('You do not have sufficient permissions to access this page.'));
// }

/**
 * Plan Normalization Function
 * Maps all plan variants to ONLY two plans: "Freebie Plan" or "Premium Plan"
 * 
 * Rules:
 * - free, freebie, empty string → Freebie Plan
 * - premium, ultimate, excellent, premium_* → Premium Plan
 * - NEVER silently defaults Premium → Freebie
 */
function ac_normalize_plan($label) {
    $s = strtolower(trim((string)$label));
    
    // Freebie Plan variants
    if ($s === '' || 
        $s === 'free' || 
        $s === 'free plan' || 
        $s === 'freebie' || 
        $s === 'freebie plan') {
        return 'Freebie Plan';
    }
    
    // Premium Plan variants (all paid plans map to Premium)
    if ($s === 'premium' || 
        $s === 'premium plan' || 
        strpos($s, 'premium') === 0 ||  // premium_monthly, premium_yearly, etc.
        $s === 'ultimate' || 
        $s === 'ultimate plan' ||
        $s === 'excellent' || 
        $s === 'excellent plan' ||
        $s === 'starter' || 
        $s === 'starter plan' ||
        $s === 'pro' || 
        $s === 'pro plan') {
        return 'Premium Plan';
    }
    
    // Default: If unknown, return Freebie Plan (but log for debugging)
    error_log("WARNING: Unknown plan label normalized to Freebie Plan: " . $label);
    return 'Freebie Plan';
}

// Include the custom header template
get_template_part("dashboard-header");

// Check if the user is logged in
if (is_user_logged_in()) {
    $user = wp_get_current_user(); // Get the current logged-in user's data
    $avatar_url = get_avatar_url($user->ID); // Get the user's avatar URL

    // if (isset($_GET['update_success']) && $_GET['update_success'] == 'true') {
    //     echo '<div class="notice notice-success">Plan updated successfully!</div>';
    // } elseif (isset($_GET['update_success']) && $_GET['update_success'] == 'false') {
    //     echo '<div class="notice notice-error">There was an error updating the plan. Please try again.</div>';
    // }
    ?>

    <!-- Dashboard Header with Logo in Center, Search Box, Welcome Message, and User Avatar -->
    <div class="main">
        <header class="dashboard-header">
            <div class="dashboard-header-left">
                <h1>Welcome, <?php echo esc_html($user->user_login); ?>!</h1>
            </div>

            <div class="dashboard-header-right">
                <div class="user-avatar">
                    <img src="<?php echo esc_url($avatar_url); ?>" alt="User Avatar">
                </div>
                <div class="user-name">
                    <p><?php echo esc_html($user->user_login); ?></p>
                </div>
            </div>
        </header>

        <div class="dashboard-wrapper">
            <!-- Sidebar with navigation buttons -->
            <div class="dashboard-sidebar"  style="text-align: left;">
                <div>
                    <!-- Display Logo -->
                    <div class="dashboard-logo">
                        <a href="<?php echo home_url(); ?>">
                            <img src="<?php echo get_stylesheet_directory_uri(); ?>/logo-retina.png" alt="Logo">
                        </a>
                    </div>
                    <!-- Navigation Buttons -->
                    <nav class="dashboard-tabs">
                        <!--<a href="" class="button dashboard-btn"><i class="fas fa-home"></i> Home</a>-->
                        <a href="#dashboard" class="button dashboard-btn tab-link active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                        <a href="#website" class="button dashboard-btn tab-link"><i class="fas fa-globe"></i> API Keys</a>
                        <a href="#plan" class="button dashboard-btn tab-link"><i class="fas fa-calendar-alt"></i> Plans</a>
                        <a href="#order-history" class="button dashboard-btn tab-link"><i class="fas fa-history"></i> Order History</a>
                        <a href="#account" class="button dashboard-btn tab-link"><i class="fas fa-user"></i> Account</a>
                        <!-- <a href="#profile" class="button dashboard-btn tab-link"><i class="fas fa-id-card"></i>Profile</a>-->
                        <?php
                        if (current_user_can('superadmin')) {
                            echo '<a href="#superadmin" class="button dashboard-btn tab-link"><i class="fas fa-users"></i> Autocontent Users</a>';
                        }
                        ?>
                    </nav>
                </div>
                <!-- Logout Button -->
                <button class="button dashboard-btn btn-logout" onclick="window.location.href='<?php echo wp_logout_url(home_url()); ?>'">Log
                    Out</button>

            </div>

            <div class="dashboard-content">
                <?php
                // FIX: Check if payment was successful
                if (isset($_GET['payment']) && $_GET['payment'] === 'success') : ?>
                    <div id="ac-confirmation-message" class="ac-confirmation-message" style="background-color: #4CAF50; color: white; padding: 15px; margin-bottom: 20px; border-radius: 5px;">
                        <strong>Payment Successful!</strong> Your plan has been updated. Please refresh the page to see your new plan status.
                    </div>
                <?php endif;
                
                // Check if account is verified
                if (isset($_GET['edd-verify-success']) && $_GET['edd-verify-success'] === 1) : ?>
                    <div id="ac-confirmation-message" class="ac-confirmation-message">
                        Your account is now verified.
                    </div>
                <?php endif; ?>

                <div id="autocontent-message" class="autocontent-notice" style="display:none;"></div>

                <!-- Dashboard Tab -->
                <div id="dashboard" class="tab-pane">
                    <div class="grid">
                        <div class="grid-container">
                            <!-- Account Information Block -->
                            <div class="grid-item">
                                <h4>Your Account Information</h4>
                                <?php $useremail = $user->user_email; ?>
                                <p><span style ="font-size: 18px; font-weight: bold; ">Email address:</span>
                                <br />
                                <?php echo esc_html($useremail); ?></p>
                                <a href="<?php echo esc_url(wp_lostpassword_url(home_url())); ?>"><button style="padding:6px;background-color:#0076b2;border-color:#0076b2;color:#fff;">Reset Password</button></a>
                            </div>
                        </div>

                        <div class="grid-container">
                            <!-- User Plans Block -->
                            <div class="grid-item">
                                <h4>Subscription Plans</h4>

                                <table class="plans-table">

                                    <thead>
                                    <tr>
                                        <th><?php esc_html_e('Plans', 'betheme'); ?></th>
                                        <th><?php esc_html_e('Price', 'betheme'); ?></th>
                                        <th><?php esc_html_e('Post Frequency', 'betheme'); ?></th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr>
                                        <td style="color: #0076B2;">
                                            <a href="https://wordpress.org/plugins/autocontent/#installation" target="_blank">Freebie</a>
                                        </td>
                                        <!--<td style="color: #0076B2;">Free</td>-->
                                        <td>$0/mo</td>
                                        <td>Monthly</td>
                                    </tr>

                                    <tr>
                                        <td style="color: #0076B2;">
                                            <a href="/checkout/?edd_action=add_to_cart&download_id=249">Premium</a>
                                        </td>
                                        <td>$25/mo</td>
                                        <td>Daily</td>
                                    </tr>

                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="grid">
                        <div class="grid-container">
                            <!-- Websites and API Keys Block -->
                            <div class="grid-item">
                                <h4>Your API Keys</h4>
                                <?php
                                // Get the current user's email
                                $current_user_email = wp_get_current_user()->user_email;

                                global $wpdb;

                                $table_name = $wpdb->prefix . 'api_settings';

                                // Check if the table exists
                                if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") !== $table_name) {
                                    echo '<div class="notice notice-error is-dismissible">
                                                <p>' . esc_html__('The ac_api_settings table does not exist in the database.', 'betheme') . '</p>
                                            </div>';
                                } else {
                                // Handle plan update
                                if (isset($_POST['action']) && $_POST['action'] === 'update_plan') {
                                    // Fetch api_key instead of website
                                    $api_key = sanitize_text_field($_POST['api_key']);
                                    $new_plan = sanitize_text_field($_POST['new_plan']);

                                    // Update the row where api_key matches instead of domain
                                    $updated = $wpdb->update(
                                        $table_name,
                                        array('product' => $new_plan),
                                        array('activation_key' => $api_key, 'email' => $current_user_email), // Changed 'domain' to 'activation_key'
                                        array('%s'),
                                        array('%s', '%s')
                                    );

                                    if ($updated !== false) {
                                        wp_send_json_success(__('Plan updated successfully.', 'betheme'));
                                    } else {
                                        wp_send_json_error(__('Failed to update plan.', 'betheme'));
                                    }
                                }

                                // Fetch data from the ac_api_settings table for the current user's email
                                // FIX: Added logging to verify what plan is being read from database
                                error_log("=== DASHBOARD PLAN FETCH ===");
                                error_log("Fetching plans for email: " . $current_user_email);
                                
                                $results = $wpdb->get_results(
                                    $wpdb->prepare(
                                    "SELECT domain AS website, activation_key AS api_key, product AS plan,
                                            edd_subscription_id as subscription_id, is_active, upgrade_status
                                            FROM {$table_name} 
                                            WHERE email = %s",
                                        $current_user_email
                                    )
                                );
                                
                                // FIX: Log what was fetched
                                if ($results) {
                                    foreach ($results as $row) {
                                        error_log("Dashboard fetched - API Key: " . substr($row->api_key, 0, 10) . '..., Plan: ' . $row->plan . ', Upgrade Status: ' . $row->upgrade_status);
                                    }
                                } else {
                                    error_log("Dashboard fetched: No results for email: " . $current_user_email);
                                }
                                ?>
                                <table class="api-table">
                                    <thead>
                                    <tr>
                                        <th><?php esc_html_e('API Key', 'betheme'); ?></th>
                                        <th><?php esc_html_e('Website', 'betheme'); ?></th>
                                        <th><?php esc_html_e('Plan', 'betheme'); ?></th>
                                        <th><?php esc_html_e('Status *', 'betheme'); ?></th>
                                        <th><?php esc_html_e('Actions', 'betheme'); ?></th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    // Check if there are any results
                                    if ($results) {
                                        // Loop through each result and display in table
                                        foreach ($results as $row) {
                                            $apiKey = $row->api_key ?? ''; // Null Coalescing
                                            $apiKeyLength = strlen($apiKey);
                                            if ($apiKeyLength >= 4) {
                                                $hidden_api_key = str_repeat('*', $apiKeyLength - 4) . substr($apiKey, -4);
                                            } else {
                                                $hidden_api_key = $apiKey;
                                            }
                                            $status = '';

                                            if ($row->upgrade_status === '1') {
                                                $status = 'Upgrading*';
                                            } elseif ($row->is_active) {
                                                $status = esc_html__('Active', 'betheme');
                                            } else {
                                                $status = esc_html__('Inactive', 'betheme');
                                            }

                                            // FIX: Use ac_normalize_plan function (from working original)
                                            $normalized_plan = ac_normalize_plan($row->plan);

                                            echo '<tr data-api-key="' . esc_attr($row->api_key) . '">
                                                        <td class="api-key-cell">
                                                            <div class="api-key-actions">
                                                                <button class="btn-eye" onclick="toggleAPIKey(this)">👁️</button>
                                                                <button class="btn-copy" onclick="copyAPIKey(this)">📋</button>
                                                            </div>
                                                            <span class="api-key-star">' . esc_html($hidden_api_key) . '</span>
                                                            <span class="api-key">' . esc_html($row->api_key) . '</span>
                                                        </td>
                                                        <td><a href="' . esc_url($row->website) . '" target="_blank">' . esc_html($row->website) . '</a></td>
                                                        <td>' . esc_html($normalized_plan) . '</td>
                                                        <td>' . $status . '</td>
                                                        <td class="plan-cell">
                                                            <select class="plan-select" data-api-key="' . esc_attr($row->api_key) . '">
                                                                <option value="Freebie Plan"' . selected($normalized_plan, 'Freebie Plan', false) . '>Freebie Plan</option>
                                                                <option value="Premium Plan"' . selected($normalized_plan, 'Premium Plan', false) . '>Premium Plan</option>
                                                            </select>
                                                            <button class="button button_theme update-plan-button" data-api-key="' . esc_attr($row->api_key) . '" subscription-id="' . esc_attr($row->subscription_id) . '" data-current-plan="' . esc_attr($normalized_plan) . '">' . esc_html__('Update', 'betheme') . '</button>
                                                        </td>
                                                    </tr>';
                                        }
                                    } else {
                                        // If no results, show a message with the Upgrade button
                                        echo '<tr>
                                                    <td colspan="5" style="text-align:center;">
                                                        ' . esc_html__('No websites found.', 'betheme') . '<br><br>
                                                        <a href="' . esc_url(home_url('/dashboard#plan')) . '" class="button button_theme">Purchase Now</a>
                                                    </td>
                                                </tr>';
                                    }
                                    ?>
                                    </tbody>
                                </table>
                                <center><span style="display:inline;"><strong>*</strong> Your status will say 'Inactive' until you verify your activation key in the plugin. Additionally, your status will remain in 'Upgrading' status until you complete your upgrade.</span></center>
                                <center><span style="display:inline;"><a href="https://wordpress.org/plugins/autocontent/#installation" target="_blank">Installation Instructions</a></span></center>
                                <?php } // End else block for table check ?>

                            </div>
                        </div>
                    </div>

                    <div class="grid">
                        <div class="grid-container">
                            <!-- Order History Block -->
                            <div class="grid-item">
                                <h4>Your Order History</h4>
                                <?php

                                // Fetch payments associated with the user
                                $payments_args = array(
                                    'user'    => get_current_user_id(),
                                    'status'  => array( 'publish', 'revoked', 'refunded' ),
                                    'number'  => '',
                                );

                                $payments = edd_get_payments( $payments_args );

                                if ( ! empty( $payments ) ) :
                                    ?>
                                    <table class="ac-order-history">
                                        <thead>
                                        <tr>
                                            <th><?php esc_html_e( 'Order ID', 'betheme' ); ?></th>
                                            <th><?php esc_html_e( 'Date', 'betheme' ); ?></th>
                                            <th><?php esc_html_e( 'Total', 'betheme' ); ?></th>
                                            <th><?php esc_html_e( 'Status', 'betheme' ); ?></th>
                                            <th><?php esc_html_e( 'Details', 'betheme' ); ?></th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ( $payments as $payment ) :
                                            // Build the order details URL
                                            $order_details_url = add_query_arg( array(
                                                'id'    => $payment->ID,
                                                'order' => $payment->key,
                                            ), 'https://autocontent.com/checkout/receipt/' );
                                            ?>
                                            <tr>
                                                <td><?php echo esc_html( $payment->ID ); ?></td>
                                                <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $payment->date ) ) ); ?></td>
                                                <td><?php echo edd_currency_filter( edd_format_amount( $payment->total ) ); ?></td>
                                                <td><?php echo esc_html( edd_get_payment_status( $payment, true ) ); ?></td>
                                                <td>
                                                    <a href="<?php echo esc_url( $order_details_url ); ?>">
                                                        <?php esc_html_e( 'View Details', 'betheme' ); ?>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else : ?>
                                    <p><?php esc_html_e( 'You have no orders yet.', 'betheme' ); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Websites and API Keys Block -->
                <div id="website" class="tab-pane">
                    <div class="grid">
                        <div class="grid-container">
                            <!-- Websites and API Keys Block -->
                            <div class="grid-item">
                                <h4>Your API Keys</h4>
                                <?php
                                // Get the current user's email
                                $current_user_email = wp_get_current_user()->user_email;

                                global $wpdb;

                                $table_name = $wpdb->prefix . 'api_settings';

                                // Check if the table exists
                                if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") !== $table_name) {
                                    echo '<div class="notice notice-error is-dismissible">
                                                <p>' . esc_html__('The ac_api_settings table does not exist in the database.', 'betheme') . '</p>
                                            </div>';
                                } else {
                                // Handle plan update
                                if (isset($_POST['action']) && $_POST['action'] === 'update_plan') {
                                    // Fetch api_key instead of website
                                    $api_key = sanitize_text_field($_POST['api_key']);
                                    $new_plan = sanitize_text_field($_POST['new_plan']);

                                    // Update the row where api_key matches instead of domain
                                    $updated = $wpdb->update(
                                        $table_name,
                                        array('product' => $new_plan),
                                        array('activation_key' => $api_key, 'email' => $current_user_email), // Changed 'domain' to 'activation_key'
                                        array('%s'),
                                        array('%s', '%s')
                                    );

                                    if ($updated !== false) {
                                        wp_send_json_success(__('Plan updated successfully.', 'betheme'));
                                    } else {
                                        wp_send_json_error(__('Failed to update plan.', 'betheme'));
                                    }
                                }

                                // Fetch data from the ac_api_settings table for the current user's email
                                // FIX: Added logging to verify what plan is being read from database
                                error_log("=== DASHBOARD PLAN FETCH (Website Tab) ===");
                                error_log("Fetching plans for email: " . $current_user_email);
                                
                                $results = $wpdb->get_results(
                                    $wpdb->prepare(
                                        "SELECT domain AS website, activation_key AS api_key, product AS plan,
                                            edd_subscription_id as subscription_id, is_active, upgrade_status
                                            FROM {$table_name} 
                                            WHERE email = %s",
                                        $current_user_email
                                    )
                                );
                                
                                // FIX: Log what was fetched
                                if ($results) {
                                    foreach ($results as $row) {
                                        error_log("Dashboard fetched (Website Tab) - API Key: " . substr($row->api_key, 0, 10) . '..., Plan: ' . $row->plan . ', Upgrade Status: ' . $row->upgrade_status);
                                    }
                                } else {
                                    error_log("Dashboard fetched (Website Tab): No results for email: " . $current_user_email);
                                }
                                ?>
                                <table class="api-table">
                                    <thead>
                                    <tr>
                                        <th><?php esc_html_e('API Key', 'betheme'); ?></th>
                                        <th><?php esc_html_e('Website', 'betheme'); ?></th>
                                        <th><?php esc_html_e('Plan', 'betheme'); ?></th>
                                        <th><?php esc_html_e('Status', 'betheme'); ?></th>
                                        <th><?php esc_html_e('Actions', 'betheme'); ?></th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    // Check if there are any results
                                    if ($results) {
                                        // Loop through each result and display in table
                                        foreach ($results as $row) {
                                            $apiKey = $row->api_key ?? ''; // Null Coalescing
                                            $apiKeyLength = strlen($apiKey);
                                            if ($apiKeyLength >= 4) {
                                                $hidden_api_key = str_repeat('*', $apiKeyLength - 4) . substr($apiKey, -4);
                                            } else {
                                                $hidden_api_key = $apiKey;
                                            }
                                            $status = '';

                                            if ($row->upgrade_status === '1') {
                                                $status = 'Upgrading*';
                                            } elseif ($row->is_active) {
                                                $status = esc_html__('Active', 'betheme');
                                            } else {
                                                $status = esc_html__('Inactive', 'betheme');
                                            }

                                            // FIX: Use ac_normalize_plan function (from working original)
                                            $normalized_plan = ac_normalize_plan($row->plan);

                                            echo '<tr data-api-key="' . esc_attr($row->api_key) . '">
                                                        <td class="api-key-cell">
                                                            <div class="api-key-actions">
                                                                <button class="btn-eye" onclick="toggleAPIKey(this)">👁️</button>
                                                                <button class="btn-copy" onclick="copyAPIKey(this)">📋</button>
                                                            </div>
                                                            <span class="api-key-star">' . esc_html($hidden_api_key) . '</span>
                                                            <span class="api-key">' . esc_html($row->api_key) . '</span>
                                                        </td>
                                                        <td><a href="' . esc_url($row->website) . '" target="_blank">' . esc_html($row->website) . '</a></td>
                                                        <td>' . esc_html($normalized_plan) . '</td>
                                                        <td>' . $status . '</td>
                                                        <td class="plan-cell">
                                                            <select class="plan-select" data-api-key="' . esc_attr($row->api_key) . '">
                                                                <option value="Freebie Plan"' . selected($normalized_plan, 'Freebie Plan', false) . '>Freebie Plan</option>
                                                                <option value="Premium Plan"' . selected($normalized_plan, 'Premium Plan', false) . '>Premium Plan</option>
                                                            </select>
                                                            <button class="button button_theme update-plan-button" data-api-key="' . esc_attr($row->api_key) . '" subscription-id="' . esc_attr($row->subscription_id) . '" data-current-plan="' . esc_attr($normalized_plan) . '">' . esc_html__('Update', 'betheme') . '</button>
                                                        </td>
                                                    </tr>';
                                        }
                                    } else {
                                        // If no results, show a message with the Upgrade button
                                        echo '<tr>
                                                    <td colspan="5" style="text-align:center;">
                                                        ' . esc_html__('No websites found.', 'betheme') . '<br><br>
                                                        <a href="' . esc_url(home_url('/dashboard#plan')) . '" class="button button_theme">Purchase Now</a>
                                                    </td>
                                                </tr>';
                                    }
                                    ?>
                                    </tbody>
                                </table>
                                <center><span style="display:inline;"><strong>*</strong> Your status will say 'Inactive' until you verify your activation key in the plugin. Additionally, your status will remain in 'Upgrading' status until you complete your upgrade.</span></center>
                                <center><span style="display:inline;"><a href="https://wordpress.org/plugins/autocontent/#installation" target="_blank">Installation Instructions</a></span></center>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- User Plans Block -->
                <div id="plan" class="tab-pane">
                    <div class="grid">
                        <div class="grid-container">
                            <div class="grid-item">
                                <h4>Subscription Plans</h4>
                                <div class="ac-plans-section">

                                    <!-- Freebie Plan -->
                                    <div class="ac-plan-card">
                                        <div class="ac-plan-header">
                                            <h3>Freebie Plan</h3>
                                            <p class="ac-plan-price">$0<span style="font-size: 12px; font-weight: normal;">/mo.</span></p>
                                        </div>
                                        <div class="ac-plan-body">
                                            <ul class="ac-plan-description">
                                                <li>A new article posted <strong>MONTHLY</strong></li>
                                                <li><strong>Unique image</strong> with every post</li>
                                                <li><strong>One</strong> 500 word article/mo</li>
                                                <li><strong>Three</strong> WriteNow* Credit</li>
                                                <li><strong>Guaranteed</strong> unique content</li>
                                                <li><strong>Automatically</strong> posted</li>
                                            </ul>
                                        </div>
                                        <div class="ac-plan-footer">
                                            <a href="https://wordpress.org/plugins/autocontent/#installation" target="_blank" class="button button_theme">Download Now</a>
                                        </div>
                                    </div>
                                    
                                    <!-- Premium Plan -->
                                    <div class="ac-plan-card">
                                        <div class="ac-plan-header">
                                            <h3>Premium Plan</h3>
                                            <p class="ac-plan-price">$25<span style="font-size: 12px; font-weight: normal;">/mo.</span></p>
                                        </div>
                                        <div class="ac-plan-body">
                                            <ul class="ac-plan-description">
                                                <li>A new article posted <strong>DAILY</strong></li>
                                                <li><strong>Unique image</strong> with every post</li>
                                                <li><strong>Thirty</strong> 500 word articles/mo</li>
                                                <li><strong>Twenty</strong> WriteNow* Credits</li>
                                                <li><strong>Guaranteed</strong> unique content</li>
                                                <li><strong>Automatically</strong> posted</li>
                                            </ul>
                                        </div>
                                        <div class="ac-plan-footer">
                                            <a href="/checkout/?edd_action=add_to_cart&download_id=249" class="button button_theme">Purchase</a>
                                        </div>
                                    </div>

                                </div>
                                <br />
                                <div style="text-align: center;">
                                    <span style="display:inline;">
                                        <strong>*</strong>WriteNow Credits: Allow you to generate a post on-demand.
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order History Block -->
                <div id="order-history" class="tab-pane">
                    <div class="grid">
                        <div class="grid-container">
                            <!-- Order History Block -->
                            <div class="grid-item">
                                <h4>Your Order History</h4>
                                <?php

                                // Fetch payments associated with the user
                                $payments_args = array(
                                    'user'    => get_current_user_id(),
                                    'status'  => array( 'publish', 'revoked', 'refunded' ),
                                    'number'  => '',
                                );

                                // Debugging: Inspect the arguments (commented out for production)
                                // error_log("Dashboard Debugging: Inspect the arguments: " . print_r($payments_args, true));

                                $payments = edd_get_payments( $payments_args );

                                if ( ! empty( $payments ) ) :
                                    ?>
                                    <div class="ac-order-cards">

                                        <?php foreach ( $payments as $payment ) :
                                            // Build the order details URL
                                            $order_details_url = add_query_arg( array(
                                                'id'    => $payment->ID,
                                                'order' => $payment->key,
                                            ), 'https://autocontent.com/checkout/receipt/' );
                                            ?>
                                            <div class="ac-order-card">

                                                <!-- Card Header -->
                                                <div class="ac-order-card-header">
                                                    <span class="ac-order-id">Order ID:</span> <b><?php echo esc_html( $payment->ID ); ?></b>
                                                    <span class="ac-order-status"><?php echo esc_html( edd_get_payment_status( $payment, true ) ); ?></span>
                                                </div>

                                                <!-- Card Body -->
                                                <div class="ac-order-card-body">
                                                    <p><span class="ac-order-date-label">Date:</span> <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $payment->date ) ) ); ?></p>
                                                    <p><span class="ac-order-total-label">Total:</span> <b><?php echo edd_currency_filter( edd_format_amount( $payment->total ) ); ?></b></p>
                                                </div>

                                                <!-- Card Footer -->
                                                <div class="ac-order-card-footer">
                                                    <a href="<?php echo esc_url( $order_details_url ); ?>">
                                                        <?php esc_html_e( 'View Details', 'betheme' ); ?>
                                                    </a>
                                                </div>

                                            </div>
                                        <?php endforeach; ?>

                                    </div>
                                <?php else : ?>
                                    <p><?php esc_html_e( 'You have no orders yet.', 'betheme' ); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="superadmin" class="tab-pane">
                    <div class="grid">
                        <div class="grid-container">
                            <!-- Manage Users Block -->
                            <div class="grid-item">
                                <h4>Manage Autocontent Users</h4>
                                <?php
                                // Get the current SuperAdmin ID
                                $current_user_id = get_current_user_id();

                                // Fetch all users excluding the current SuperAdmin
                                $users = get_users(array(
                                    'exclude' => array($current_user_id)
                                ));

                                if ( ! empty( $users ) ) :
                                    ?>
                                    <table class="ac-users-table">
                                        <thead>
                                        <tr>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Actions</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ( $users as $user ) : ?>
                                            <tr>
                                                <td><?php echo esc_html( $user->user_login ); ?></td>
                                                <td><?php echo esc_html( $user->user_email ); ?></td>
                                                <td>
                                                    <a href="<?php echo esc_url( add_query_arg( array( 'action' => 'terminate', 'user' => $user->ID ) ) ); ?>" class="ac-user-terminate-link">
                                                        <?php esc_html_e( 'Terminate', 'betheme' ); ?>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else : ?>
                                    <p><?php esc_html_e( 'No users found.', 'betheme' ); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Account Information Block -->
                <div id="account" class="tab-pane">
                    <div class="grid">
                        <div class="grid-container">
                            <div class="grid-item">
                                <div class="ac-account-section">
                                    <h4>Your Account Information</h4>

                                    <!-- Avatar Section -->
                                    <div class="ac-avatar-section">
                                        <img src="<?php echo esc_url( get_avatar_url( $user->ID ) ); ?>" alt="User Avatar" class="ac-avatar">
                                        <!--<a href="<?php echo esc_url(site_url('/wp-admin/profile.php')); ?>" class="ac-change-profile-link">Change Profile</a>-->
                                    </div>

                                    <!-- User Information Section -->
                                    <div class="ac-user-info">
                                        <p><b>Email:</b> <?php echo esc_html($useremail); ?></p>
                                        <center><a href="<?php echo esc_url(wp_lostpassword_url(home_url())); ?>">Reset Your Password</a></center>
                                    </div>
                                </div>


                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <script type="text/javascript">
        var ajaxurl = "<?php echo admin_url('admin-ajax.php'); ?>";
    </script>

    <script>
        function copyAPIKey(button) {
            const apiKeyCell = button.closest('.api-key-cell');
            const apiKey = apiKeyCell.querySelector('.api-key').textContent;

            navigator.clipboard.writeText(apiKey).then(function() {
                // Change the button text to a check icon (✔️) after successful copy
                button.textContent = '✔️';
                button.title = 'Copied'; // Update tooltip to "Copied"

                // Optionally, change it back to the original "Copy" button (📋) after a few seconds
                setTimeout(() => {
                    button.textContent = '📋';
                    button.title = 'Click to copy the API Key'; // Reset tooltip
                }, 3000);
            }).catch(function(err) {
                alert('Failed to copy API Key');
            });
        }

        function toggleAPIKey(button) {
            const apiKeyCell = button.parentElement.parentElement;
            const apiKeySpan = apiKeyCell.querySelector('.api-key');
            const apiKeyStar = apiKeyCell.querySelector('.api-key-star');

            if (apiKeyCell.classList.contains('show-api')) {
                // Hide the API key and update the icon and tooltip
                apiKeyCell.classList.remove('show-api');
                button.textContent = '👁️'; // Normal eye icon for visible state
                button.title = 'View the full API Key'; // Tooltip for viewing the API Key
            } else {
                // Show the API key and update the icon and tooltip
                apiKeyCell.classList.add('show-api');
                button.textContent = '🙈'; // Crossed-eye icon for hidden state
                button.title = 'Hide the API Key'; // Tooltip for hiding the API Key
            }
        }

        // Optionally, set the initial tooltip for the "Copy" button
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.btn-copy').forEach(function(button) {
                button.title = 'Click to copy the API Key'; // Initial tooltip
            });

            document.querySelectorAll('.btn-eye').forEach(function(button) {
                button.title = 'Click to view the API Key'; // Initial tooltip for eye button
            });
        });

        // JavaScript for tab functionality
        document.querySelectorAll('.tab-link').forEach(tab => {
            tab.addEventListener('click', function(e) {
                e.preventDefault();

                // Remove active class from all tabs and hide all tab panes
                document.querySelectorAll('.tab-link').forEach(link => link.classList.remove('active'));
                document.querySelectorAll('.tab-pane').forEach(pane => pane.style.display = 'none');

                // Activate the clicked tab
                this.classList.add('active');

                // Show the corresponding tab pane
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.style.display = 'block';
                }

                // Update the URL hash without scrolling the page
                history.pushState(null, null, this.getAttribute('href'));
            });
        });

        // Initial tab setup
        document.addEventListener('DOMContentLoaded', function() {
            // Get the current fragment from the URL
            let hash = window.location.hash;

            // If there's a hash, find the corresponding tab and activate it
            if (hash) {
                let activeTab = document.querySelector(`.tab-link[href="${hash}"]`);
                if (activeTab) {
                    activeTab.click(); // Trigger the click event on the correct tab
                } else {
                    // If no valid hash, trigger click on the default active tab
                    document.querySelector('.tab-link.active').click();
                }
            } else {
                // If no hash, trigger click on the default active tab
                document.querySelector('.tab-link.active').click();
            }
        });

        function showSpinner() {
            const spinnerImageUrl = "<?php echo get_stylesheet_directory_uri() . '/processing_3.gif'; ?>";
            const spinnerHtml = `
                <div id="spinner-container" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 9999; display: flex; flex-direction: column; justify-content: center; align-items: center; color: white; text-align: center;">
                    <img src="${spinnerImageUrl}" alt="Loading..." style="width: 100px; height: 100px; margin-bottom: 20px;">
                    <span style="font-size: 18px; font-weight: bold;">Redirecting you to Checkout page...</span>
                </div>
            `;

            document.body.insertAdjacentHTML("beforeend", spinnerHtml);
        }


        function hideSpinner() {
            const spinnerContainer = document.getElementById("spinner-container");
            if (spinnerContainer) {
                spinnerContainer.remove();
            }
        }

// Manage plans - FIX: Using simpler working logic from original
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.update-plan-button').forEach(function(button) {
                button.addEventListener('click', function() {
                    const apiKey = button.getAttribute('data-api-key');
                    const subscriptionId = button.getAttribute('subscription-id');
                    // FIX: Changed to 'let' because we need to reassign after trimming
                    let newPlan = button.previousElementSibling.value;          // from <select>
                    let currentPlan = button.getAttribute('data-current-plan'); // from data-current-plan
                    
                    // FIX: Normalize plan names (trim whitespace and handle variations)
                    console.log('Before trim - newPlan:', newPlan, 'currentPlan:', currentPlan);
                    newPlan = newPlan.trim();
                    currentPlan = currentPlan ? currentPlan.trim() : '';
                    console.log('After trim - newPlan:', newPlan, 'currentPlan:', currentPlan);
                
                    // Simplified plan values - ONLY two plans supported
                    const planValues = {
                        'Freebie Plan': 1,
                        'Premium Plan': 2,
                        // Legacy aliases for backward compatibility (normalized by PHP)
                        'Free Plan': 1,
                        'Starter Plan': 2,
                        'Pro Plan': 2,
                        'Ultimate Plan': 2,
                        'Excellent Plan': 2
                    };
                
                    // Determine checkout URL - only Premium Plan requires checkout
                    function getCheckoutUrl(plan) {
                      // All paid plans (Premium, Ultimate, Excellent, Starter, Pro) map to Premium checkout
                      if (plan === 'Premium Plan' || 
                          plan === 'Ultimate Plan' || 
                          plan === 'Excellent Plan' || 
                          plan === 'Starter Plan' || 
                          plan === 'Pro Plan') {
                        return '/checkout/?edd_action=add_to_cart&download_id=249';
                      }
                      return ''; // Freebie Plan (no checkout needed)
                    }
                
                    // If plan labels are identical, nothing to do
                    if (newPlan === currentPlan) {
                      displayMessage('No changes to your plan.', 'error');
                      return;
                    }
                
                    // Guard: unknown labels → fail gracefully
                    if (!(newPlan in planValues) || !(currentPlan in planValues)) {
                      displayMessage('Unknown plan selection. Please refresh and try again.', 'error');
                      return;
                    }
                
                    const newVal = planValues[newPlan];
                    const curVal = planValues[currentPlan];
                
                    if (newVal > curVal) {
                      // UPGRADE
                      const checkoutUrl = getCheckoutUrl(newPlan);
                      if (!checkoutUrl) {
                        displayMessage('Unable to start checkout for this plan.', 'error');
                        return;
                      }
                
                      // Append the api_key so your checkout knows which key is upgrading
                      const finalUrl = checkoutUrl + `&api_key=${encodeURIComponent(apiKey)}`;

                                    clearCart()
                                        .then(() => handle_plan_upgrade(apiKey, subscriptionId, newPlan))
                                        .then(() => {
                          showSpinner();                    // show only when we're actually redirecting
                          window.location.href = finalUrl;  // redirect to EDD checkout
                                        })
                        .catch(err => {
                                            hideSpinner();
                          displayMessage(err.message || String(err), 'error');
                        });
                
                    } else if (newVal < curVal) {
                      // DOWNGRADE
                      console.log('DOWNGRADE DETECTED:', {
                        newPlan: newPlan,
                        newVal: newVal,
                        currentPlan: currentPlan,
                        curVal: curVal,
                        apiKey: apiKey ? apiKey.substring(0, 10) + '...' : 'missing',
                        subscriptionId: subscriptionId || 'not provided'
                      });
                      
                                handle_plan_downgrade(apiKey, subscriptionId, newPlan)
                        .then((response) => {
                          console.log('Downgrade response received:', response);
                                        displayMessage('Plan downgraded successfully.', 'success');
                          // For downgrades we don't need checkout; just refresh to reflect the change
                          setTimeout(() => location.reload(), 1200);
                        })
                        .catch(err => {
                          console.error('Downgrade error caught:', err);
                          displayMessage(err.message || String(err), 'error');
                        });
                    }
                });
            });

            function handle_plan_upgrade(apiKey, subscriptionId, newPlan) {
                return fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: new URLSearchParams({
                        'action': 'handle_plan_upgrade',
                        'api_key': apiKey,
                        'subscription_id': subscriptionId,
                        'new_plan': newPlan
                    })
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            console.log('Plan upgrade status updated.');
                            return; // Resolve promise implicitly
                        } else {
                            throw new Error('Failed to update plan upgrade status: ' + data.data);
                        }
                    });
            }

            function clearCart() {
                return fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: new URLSearchParams({
                        'action': 'clear_cart'
                    })
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            return; // Resolve promise implicitly
                        } else {
                            throw new Error('Failed to clear cart: ' + data.data);
                        }
                    });
            }

            function handle_plan_downgrade(apiKey, subscriptionId, newPlan) {
                // FIX: Debug logging before making request
                console.log('handle_plan_downgrade called with:', {
                    apiKey: apiKey ? apiKey.substring(0, 10) + '...' : 'missing',
                    subscriptionId: subscriptionId || 'not provided',
                    newPlan: newPlan,
                    ajaxurl: ajaxurl
                });
                
                return fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: new URLSearchParams({
                        'action': 'handle_plan_downgrade',
                        'api_key': apiKey,
                        'subscription_id': subscriptionId || '',
                        'new_plan': newPlan
                    })
                })
                    .then(response => {
                        // FIX: Check response status before parsing
                        console.log('Downgrade response status:', response.status, response.statusText);
                        if (!response.ok) {
                            return response.text().then(text => {
                                console.error('Downgrade error response:', text);
                                throw new Error('Network response was not ok: ' + response.status + ' - ' + text);
                            });
                        }
                        return response.json();
                    })
                    .then(data => {
                        // FIX: Debug logging for response
                        console.log('Downgrade response data:', data);
                        
                        if (!data.success) {
                            const errorMsg = data.data || 'Failed to handle plan downgrade.';
                            console.error('Downgrade failed:', errorMsg, data);
                            throw new Error(errorMsg);
                        }
                        // FIX: Return data for success case
                        return data;
                    })
                    .catch(error => {
                        console.error('Plan downgrade fetch error:', error);
                        throw error;
                    });
            }
        });

        // Automatically remove the confirmation message after 3 seconds
        setTimeout(function() {
            var message = document.getElementById('ac-confirmation-message');
            if (message) {
                message.style.display = 'none';
            }
        }, 5000); // 5 seconds

        // Utility function to display messages on the page
        function displayMessage(message, type) {
            const messageContainer = document.getElementById('autocontent-message');
            // Add the message text
            messageContainer.textContent = message;

            // Remove previous 'success' or 'error' class if present
            messageContainer.classList.remove('success', 'error');

            // Add the new class ('success' or 'error') for styling
            messageContainer.classList.add(type);

            // Make the message visible
            messageContainer.style.display = 'block';

            // Hide the message after 5 seconds
            setTimeout(() => {
                messageContainer.style.display = 'none';
            }, 5000);
        }

    </script>

    <?php
    get_template_part("dashboard-footer");
} }else {
    // Redirect to login page if the user is not logged in
    wp_redirect(wp_login_url());
    exit;
}
?>
