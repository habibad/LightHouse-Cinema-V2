<?php
/**
 * Cinema Booking Manager - FIXED Square Refund Support
 */

class Cinema_Booking_Manager {
    
    private $bookings_table;
    private $seats_table;
    private $locks_table;
    
    public function __construct() {
        global $wpdb;
        $this->bookings_table = $wpdb->prefix . 'cinema_bookings';
        $this->seats_table = $wpdb->prefix . 'cinema_seats';
        $this->locks_table = $wpdb->prefix . 'cinema_seat_locks';
    }
    
    /**
     * Cancel booking - COMPLETELY FIXED with Square Refund Support
     */
    public function cancel_booking($booking_id, $reason = '') {
    global $wpdb;
    
    error_log('=== Cinema Cancel Booking Started ===');
    error_log('Booking ID: ' . $booking_id);
    error_log('Reason: ' . $reason);
    
    $booking = $this->get_booking($booking_id);
    
    if (!$booking) {
        error_log('✗ Booking not found');
        return new WP_Error('not_found', 'Booking not found');
    }
    
    error_log('Booking found - Status: ' . $booking->booking_status);
    error_log('Payment Status: ' . $booking->payment_status);
    error_log('Payment Method: ' . ($booking->payment_method ?? 'none'));
    
    // Check if already cancelled
    if ($booking->booking_status === 'cancelled') {
        error_log('✗ Booking already cancelled');
        return new WP_Error('already_cancelled', 'Booking already cancelled');
    }
    
    // Check if cancellation is allowed (at least 2 hours before showtime)
    $show_datetime = strtotime($booking->show_date . ' ' . $booking->show_time);
    $hours_until_show = ($show_datetime - time()) / 3600;
    
    error_log('Hours until show: ' . $hours_until_show);
    
    if ($hours_until_show < 2) {
        error_log('✗ Too late to cancel (less than 2 hours)');
        return new WP_Error('too_late', 'Bookings can only be cancelled at least 2 hours before showtime');
    }
    
    // Update booking status first
    error_log('Updating booking status to cancelled...');
    $updated = $wpdb->update(
        $this->bookings_table,
        array(
            'booking_status' => 'cancelled',
            'cancellation_reason' => $reason,
            'cancelled_at' => current_time('mysql')
        ),
        array('id' => $booking_id)
    );
    
    if (!$updated) {
        error_log('✗ Failed to update booking status');
        return new WP_Error('update_failed', 'Failed to cancel booking');
    }
    
    error_log('✓ Booking status updated to cancelled');
    
    // Process refund if payment was made
    if ($booking->payment_status === 'paid') {
        error_log('Payment was made, processing refund...');
        
        $refund_result = null;
        
        // STRIPE REFUND
        if ($booking->payment_method === 'stripe' && !empty($booking->stripe_payment_intent)) {
            error_log('Processing Stripe refund...');
            $refund_result = $this->process_stripe_refund($booking);
        }
        // SQUARE REFUND - FIXED (using elseif instead of if)
        elseif ($booking->payment_method === 'square' && !empty($booking->square_payment_id)) {
            error_log('Processing Square refund...');
            error_log('Square Payment ID: ' . $booking->square_payment_id);
            error_log('Total Amount: $' . $booking->total_amount);
            
            // Get Square payment instance
            global $cinema_square_payment;
            
            // Ensure Square payment class is loaded
            if (!isset($cinema_square_payment) || !is_object($cinema_square_payment)) {
                error_log('Initializing Cinema_Square_Payment class...');
                require_once get_stylesheet_directory() . '/includes/class-cinema-square-payment.php';
                $cinema_square_payment = new Cinema_Square_Payment();
            }
            
            // CRITICAL FIX: Convert amount to cents as INTEGER (Square doesn't accept floats)
            $amount_cents = (int) round(floatval($booking->total_amount) * 100);
            error_log('Amount in cents (integer): ' . $amount_cents);
            
            // Validate amount
            if ($amount_cents <= 0) {
                error_log('✗ ERROR: Invalid refund amount (must be positive integer in cents)');
                return array(
                    'success' => false, 
                    'message' => 'Invalid refund amount. Please contact support.'
                );
            }
            
            // Call Square refund method (passing null for full refund as per your API)
            $refund_result = $cinema_square_payment->process_refund(
                $booking->square_payment_id,
                null, // null = full refund (API will use the original payment amount)
                'Customer cancellation - Booking #' . $booking->booking_reference
            );
            
            error_log('Square refund result: ' . print_r($refund_result, true));
        }
        
        // Log refund result and update database
        if ($refund_result) {
            if (isset($refund_result['success']) && $refund_result['success']) {
                error_log('✓ Refund processed successfully');
                
                // Update payment status to refunded
                $wpdb->update(
                    $this->bookings_table,
                    array('payment_status' => 'refunded'),
                    array('id' => $booking_id)
                );
                
                return array(
                    'success' => true, 
                    'message' => 'Booking cancelled and refund processed successfully. Funds will be returned within 5-10 business days.'
                );
            } else {
                $error_message = $refund_result['error'] ?? $refund_result['message'] ?? 'Unknown error';
                error_log('✗ Refund processing failed: ' . $error_message);
                
                // Still mark as cancelled but note refund issue
                return array(
                    'success' => true, 
                    'message' => 'Booking cancelled. Refund processing encountered an issue: ' . $error_message . '. Please contact support if refund is not received within 24 hours.'
                );
            }
        } else {
            error_log('✗ No refund result returned');
        }
    } else {
        error_log('No payment to refund (payment status: ' . $booking->payment_status . ')');
    }
    
    error_log('✓ Booking cancelled (no refund required or refund pending)');
    return array('success' => true, 'message' => 'Booking cancelled successfully');
}
    
    /**
     * Process Stripe refund
     */
    private function process_stripe_refund($booking) {
        try {
            error_log('=== Stripe Refund Process ===');
            error_log('Payment Intent: ' . $booking->stripe_payment_intent);
            
            require_once get_stylesheet_directory() . '/includes/vendor/autoload.php';
            \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);
            
            $refund = \Stripe\Refund::create([
                'payment_intent' => $booking->stripe_payment_intent,
                'reason' => 'requested_by_customer'
            ]);
            
            error_log('✓ Stripe refund created: ' . $refund->id);
            
            global $wpdb;
            $wpdb->update(
                $this->bookings_table,
                array('payment_status' => 'refunded'),
                array('id' => $booking->id)
            );
            
            return array('success' => true, 'refund_id' => $refund->id);
            
        } catch (Exception $e) {
            error_log('✗ Stripe refund failed: ' . $e->getMessage());
            return array('success' => false, 'error' => $e->getMessage());
        }
    }
    
    // ... REST OF THE CLASS METHODS (unchanged)
    
    public function generate_booking_reference() {
        $reference = 'CIN-' . strtoupper(substr(uniqid(), -8));
        
        global $wpdb;
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$this->bookings_table} WHERE booking_reference = %s",
            $reference
        ));
        
        if ($exists) {
            return $this->generate_booking_reference();
        }
        
        return $reference;
    }
    
    public function create_booking($data) {
        global $wpdb;
        
        if (empty($data['showtime_id']) || empty($data['seats']) || empty($data['customer_email'])) {
            return new WP_Error('invalid_data', 'Missing required booking information');
        }
        
        $wpdb->query('START TRANSACTION');
        
        try {
            $booking_reference = $this->generate_booking_reference();
            
            $post_type = get_post_type($data['showtime_id']);
            if ($post_type === 'event_showtimes') {
                $show_date = get_post_meta($data['showtime_id'], '_event_showtime_date', true);
                $show_time = get_post_meta($data['showtime_id'], '_event_showtime_time', true);
                $screen_number = get_post_meta($data['showtime_id'], '_event_showtime_screen', true);
            } else {
                $show_date = get_post_meta($data['showtime_id'], '_showtime_date', true);
                $show_time = get_post_meta($data['showtime_id'], '_showtime_time', true);
                $screen_number = get_post_meta($data['showtime_id'], '_showtime_screen', true);
            }
            $screen_number = $screen_number ? intval($screen_number) : 1;
            
            $total_amount = 0;
            foreach ($data['seats'] as $seat) {
                $total_amount += floatval($seat['price']);
            }
            
            $booking_fee = count($data['seats']) * 2.25;
            $discount_amount = isset($data['discount_amount']) ? floatval($data['discount_amount']) : 0;
            $final_amount = $total_amount + $booking_fee - $discount_amount;
            
            $booking_type = isset($data['booking_type']) ? $data['booking_type'] : 'movie';
            $event_id = isset($data['event_id']) ? intval($data['event_id']) : null;

            $booking_data = array(
                'booking_reference' => $booking_reference,
                'showtime_id' => $data['showtime_id'],
                'booking_type' => $booking_type,
                'event_id' => $event_id,
                'screen_number' => $screen_number,
                'user_id' => get_current_user_id(),
                'customer_email' => sanitize_email($data['customer_email']),
                'customer_name' => sanitize_text_field($data['customer_name']),
                'customer_phone' => sanitize_text_field($data['customer_phone'] ?? ''),
                'show_date' => $show_date,
                'show_time' => $show_time,
                'total_amount' => $final_amount,
                'booking_fee' => $booking_fee,
                'discount_amount' => $discount_amount,
                'booking_status' => 'pending',
                'payment_status' => 'pending'
            );
            
            $inserted = $wpdb->insert($this->bookings_table, $booking_data);
            
            if (!$inserted) {
                throw new Exception('Failed to create booking');
            }
            
            $booking_id = $wpdb->insert_id;
            
            foreach ($data['seats'] as $seat) {
                $seat_data = array(
                    'booking_id' => $booking_id,
                    'screen_number' => $screen_number,
                    'seat_number' => $seat['number'],
                    'seat_row' => substr($seat['number'], 0, 1),
                    'seat_column' => substr($seat['number'], 1),
                    'seat_type' => $seat['type'] ?? 'regular',
                    'ticket_type' => $seat['ticket_type'] ?? 'adult',
                    'price' => $seat['price']
                );
                
                $wpdb->insert($this->seats_table, $seat_data);
            }
            
            $this->release_seat_locks($data['showtime_id'], session_id());
            
            $wpdb->query('COMMIT');
            
            return array(
                'success' => true,
                'booking_id' => $booking_id,
                'booking_reference' => $booking_reference,
                'total_amount' => $final_amount
            );
            
        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('booking_failed', $e->getMessage());
        }
    }
    
    public function get_booking($identifier) {
        global $wpdb;
        
        if (is_numeric($identifier)) {
            $booking = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$this->bookings_table} WHERE id = %d",
                $identifier
            ));
        } else {
            $booking = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$this->bookings_table} WHERE booking_reference = %s",
                $identifier
            ));
        }
        
        if (!$booking) {
            return null;
        }
        
        $booking->seats = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$this->seats_table} WHERE booking_id = %d",
            $booking->id
        ));
        
        $st_post_type = get_post_type($booking->showtime_id);
        if ($st_post_type === 'event_showtimes') {
            $booking->event_id = get_post_meta($booking->showtime_id, '_event_showtime_event_id', true);
            $booking->event_title = $booking->event_id ? get_the_title($booking->event_id) : '';
            $booking->screen_number = get_post_meta($booking->showtime_id, '_event_showtime_screen', true);
        } else {
            $booking->movie_id = get_post_meta($booking->showtime_id, '_showtime_movie_id', true);
            $booking->movie_title = $booking->movie_id ? get_the_title($booking->movie_id) : '';
            $booking->screen_number = get_post_meta($booking->showtime_id, '_showtime_screen', true);
        }
        
        return $booking;
    }
    
    public function update_booking_status($booking_id, $status, $payment_data = array()) {
        global $wpdb;
        
        $update_data = array('booking_status' => $status);
        
        if (!empty($payment_data)) {
            $update_data = array_merge($update_data, array(
                'payment_status' => $payment_data['payment_status'] ?? 'paid',
                'payment_method' => $payment_data['payment_method'] ?? 'stripe',
                'stripe_payment_intent' => $payment_data['payment_intent_id'] ?? '',
                'stripe_charge_id' => $payment_data['charge_id'] ?? '',
                'square_payment_id' => $payment_data['payment_id'] ?? '',
                'receipt_url' => $payment_data['receipt_url'] ?? ''
            ));
        }
        
        return $wpdb->update(
            $this->bookings_table,
            $update_data,
            array('id' => $booking_id)
        );
    }
    
    public function lock_seats($showtime_id, $seat_numbers, $session_id = null) {
        global $wpdb;
        
        if (!$session_id) {
            $session_id = session_id();
        }
        
        $expires_at = date('Y-m-d H:i:s', strtotime('+2 minutes'));
        
        foreach ($seat_numbers as $seat_number) {
            $existing_lock = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$this->locks_table} 
                WHERE showtime_id = %d AND seat_number = %s AND expires_at > NOW()",
                $showtime_id, $seat_number
            ));
            
            if ($existing_lock && $existing_lock->session_id !== $session_id) {
                return new WP_Error('seat_locked', "Seat {$seat_number} is currently being selected by another user");
            }
            
            $wpdb->replace(
                $this->locks_table,
                array(
                    'showtime_id' => $showtime_id,
                    'seat_number' => $seat_number,
                    'session_id' => $session_id,
                    'expires_at' => $expires_at
                )
            );
        }
        
        return true;
    }
    
    public function release_seat_locks($showtime_id, $session_id) {
        global $wpdb;
        
        return $wpdb->delete(
            $this->locks_table,
            array(
                'showtime_id' => $showtime_id,
                'session_id' => $session_id
            )
        );
    }
    
    public function clean_expired_locks() {
        global $wpdb;
        
        return $wpdb->query(
            "DELETE FROM {$this->locks_table} WHERE expires_at < NOW()"
        );
    }
    
    public function get_available_seats($showtime_id) {
        global $wpdb;
        
        $booked_seats = $wpdb->get_col($wpdb->prepare(
            "SELECT s.seat_number FROM {$this->seats_table} s
            INNER JOIN {$this->bookings_table} b ON s.booking_id = b.id
            WHERE b.showtime_id = %d AND b.booking_status IN ('confirmed', 'pending')",
            $showtime_id
        ));
        
        $locked_seats = $wpdb->get_col($wpdb->prepare(
            "SELECT seat_number FROM {$this->locks_table}
            WHERE showtime_id = %d AND expires_at > NOW() AND session_id != %s",
            $showtime_id, session_id()
        ));
        
        return array(
            'booked' => $booked_seats,
            'locked' => $locked_seats,
            'unavailable' => array_merge($booked_seats, $locked_seats)
        );
    }
    
    public function get_user_bookings($user_id, $status = null) {
        global $wpdb;
        
        $where = $wpdb->prepare("user_id = %d", $user_id);
        
        if ($status) {
            $where .= $wpdb->prepare(" AND booking_status = %s", $status);
        }
        
        $bookings = $wpdb->get_results(
            "SELECT * FROM {$this->bookings_table} WHERE {$where} ORDER BY created_at DESC"
        );
        
        foreach ($bookings as &$booking) {
            $booking->seats = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$this->seats_table} WHERE booking_id = %d",
                $booking->id
            ));
            
            $booking->movie_id = get_post_meta($booking->showtime_id, '_showtime_movie_id', true);
            $booking->movie_title = get_the_title($booking->movie_id);
        }
        
        return $bookings;
    }
}

$GLOBALS['cinema_booking_manager'] = new Cinema_Booking_Manager();