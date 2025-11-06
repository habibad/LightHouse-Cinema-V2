<?php
/**
 * Quick Test Script to Verify Square Refund Implementation
 * Add this temporarily to test Square refund functionality
 * File: test-square-refund.php (create in theme root)
 */

// Test Square refund for a specific booking
function test_square_refund_for_booking($booking_id) {
    global $cinema_booking_manager;
    
    $booking = $cinema_booking_manager->get_booking($booking_id);
    
    if (!$booking) {
        echo "Booking not found\n";
        return;
    }
    
    echo "=== Testing Square Refund ===\n";
    echo "Booking ID: " . $booking->id . "\n";
    echo "Booking Reference: " . $booking->booking_reference . "\n";
    echo "Payment Method: " . $booking->payment_method . "\n";
    echo "Square Payment ID: " . $booking->square_payment_id . "\n";
    echo "Total Amount: $" . $booking->total_amount . "\n";
    echo "Amount in Cents: " . round($booking->total_amount * 100) . "\n";
    echo "Payment Status: " . $booking->payment_status . "\n";
    echo "Booking Status: " . $booking->booking_status . "\n";
    echo "\n";
    
    if ($booking->payment_method !== 'square') {
        echo "ERROR: Not a Square payment\n";
        return;
    }
    
    if (empty($booking->square_payment_id)) {
        echo "ERROR: No Square payment ID found\n";
        return;
    }
    
    // Attempt refund
    echo "Attempting refund...\n";
    $result = $cinema_booking_manager->cancel_booking($booking_id, 'Test refund');
    
    if (is_wp_error($result)) {
        echo "ERROR: " . $result->get_error_message() . "\n";
    } else {
        echo "SUCCESS: Refund processed\n";
        print_r($result);
    }
}

/**
 * Admin page to test Square refunds
 */
function add_square_refund_test_page() {
    add_submenu_page(
        'tools.php',
        'Test Square Refund',
        'Test Square Refund',
        'manage_options',
        'test-square-refund',
        'render_square_refund_test_page'
    );
}
add_action('admin_menu', 'add_square_refund_test_page');

function render_square_refund_test_page() {
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }
    
    echo '<div class="wrap">';
    echo '<h1>Test Square Refund</h1>';
    
    // Handle form submission
    if (isset($_POST['test_refund']) && isset($_POST['booking_id'])) {
        check_admin_referer('test_square_refund');
        $booking_id = intval($_POST['booking_id']);
        echo '<div class="notice notice-info"><pre>';
        test_square_refund_for_booking($booking_id);
        echo '</pre></div>';
    }
    
    // Get recent Square bookings
    global $wpdb;
    $bookings_table = $wpdb->prefix . 'cinema_bookings';
    $square_bookings = $wpdb->get_results("
        SELECT id, booking_reference, customer_name, total_amount, 
               payment_status, booking_status, square_payment_id
        FROM $bookings_table
        WHERE payment_method = 'square'
        AND payment_status = 'paid'
        ORDER BY created_at DESC
        LIMIT 20
    ");
    
    echo '<h2>Recent Square Bookings</h2>';
    
    if (empty($square_bookings)) {
        echo '<p>No paid Square bookings found.</p>';
    } else {
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr>';
        echo '<th>ID</th>';
        echo '<th>Reference</th>';
        echo '<th>Customer</th>';
        echo '<th>Amount</th>';
        echo '<th>Payment Status</th>';
        echo '<th>Booking Status</th>';
        echo '<th>Square Payment ID</th>';
        echo '<th>Action</th>';
        echo '</tr></thead><tbody>';
        
        foreach ($square_bookings as $booking) {
            echo '<tr>';
            echo '<td>' . $booking->id . '</td>';
            echo '<td>' . $booking->booking_reference . '</td>';
            echo '<td>' . $booking->customer_name . '</td>';
            echo '<td>$' . number_format($booking->total_amount, 2) . '</td>';
            echo '<td>' . $booking->payment_status . '</td>';
            echo '<td>' . $booking->booking_status . '</td>';
            echo '<td>' . substr($booking->square_payment_id, 0, 20) . '...</td>';
            echo '<td>';
            
            if ($booking->booking_status !== 'cancelled') {
                echo '<form method="post" style="display: inline;">';
                wp_nonce_field('test_square_refund');
                echo '<input type="hidden" name="booking_id" value="' . $booking->id . '">';
                echo '<button type="submit" name="test_refund" class="button button-primary" onclick="return confirm(\'Test refund for booking #' . $booking->id . '?\')">Test Refund</button>';
                echo '</form>';
            } else {
                echo '<em>Already cancelled</em>';
            }
            
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
    }
    
    echo '<hr>';
    echo '<h2>Manual Test</h2>';
    echo '<form method="post">';
    wp_nonce_field('test_square_refund');
    echo '<p>';
    echo '<label>Booking ID: <input type="number" name="booking_id" required></label>';
    echo ' <button type="submit" name="test_refund" class="button button-primary">Test Refund</button>';
    echo '</p>';
    echo '</form>';
    
    echo '<hr>';
    echo '<h2>Square Configuration</h2>';
    echo '<table class="form-table">';
    echo '<tr><th>Environment</th><td>' . SQUARE_ENVIRONMENT . '</td></tr>';
    echo '<tr><th>Application ID</th><td>' . substr(SQUARE_APPLICATION_ID, 0, 20) . '...</td></tr>';
    echo '<tr><th>Location ID</th><td>' . SQUARE_LOCATION_ID . '</td></tr>';
    echo '<tr><th>Access Token</th><td>' . (strlen(SQUARE_ACCESS_TOKEN) > 0 ? 'Configured (' . strlen(SQUARE_ACCESS_TOKEN) . ' chars)' : 'Not set') . '</td></tr>';
    echo '</table>';
    
    echo '</div>';
}