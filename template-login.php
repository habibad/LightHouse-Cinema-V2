<?php
/*
Template Name: Login
*/

// Redirect if already logged in
if (is_user_logged_in()) {
    wp_redirect(home_url('/movies'));
    exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php bloginfo('name'); ?></title>
    <?php wp_head(); ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .auth-container {
            width: 100%;
            max-width: 450px;
            padding: 20px;
        }
        
        .auth-box {
            background: white;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .auth-logo {
            font-size: 36px;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 10px;
            text-transform: lowercase;
        }
        
        .auth-header p {
            color: #666;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            font-size: 14px;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            color: #666;
        }
        
        .checkbox-label input[type="checkbox"] {
            cursor: pointer;
        }
        
        .forgot-link {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .forgot-link:hover {
            text-decoration: underline;
        }
        
        .btn {
            width: 100%;
            padding: 14px;
            font-size: 16px;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        
        .auth-footer {
            text-align: center;
            margin-top: 24px;
            font-size: 14px;
            color: #666;
        }
        
        .auth-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .auth-footer a:hover {
            text-decoration: underline;
        }
        
        /* Notifications */
        .notifications-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
            max-width: 400px;
        }
        
        .notification {
            background: white;
            padding: 16px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transform: translateX(400px);
            opacity: 0;
            transition: all 0.3s ease;
        }
        
        .notification.notification-show {
            transform: translateX(0);
            opacity: 1;
        }
        
        .notification.notification-hide {
            transform: translateX(400px);
            opacity: 0;
        }
        
        .notification.error {
            border-left: 4px solid #dc3545;
        }
        
        .notification.success {
            border-left: 4px solid #28a745;
        }
        
        .notification-message {
            flex: 1;
            font-size: 14px;
        }
        
        .notification-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            padding: 0;
            margin-left: 10px;
            color: #999;
        }
        
        .back-home {
            display: inline-block;
            color: white;
            text-decoration: none;
            margin-bottom: 20px;
            font-size: 14px;
            opacity: 0.9;
        }
        
        .back-home:hover {
            opacity: 1;
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="auth-container">
    <a href="<?php echo home_url('/'); ?>" class="back-home">← Back to Home</a>
    
    <div class="auth-box">
        <div class="auth-header">
            <img src="<?php echo get_stylesheet_directory_uri(); ?>/assets/logo.png" alt="logo">
            <p>Sign in to book your tickets</p>
        </div>
        
        <form id="login-form" class="auth-form">
            <div class="form-group">
                <label for="username">Username or Email</label>
                <input type="text" id="username" name="username" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            
            <div class="form-options">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember" id="remember">
                    <span>Remember me</span>
                </label>
                <a href="<?php echo home_url('/forgot-password'); ?>" class="forgot-link">Forgot Password?</a>
            </div>
            
            <input type="hidden" name="redirect_to" value="<?php echo esc_attr($_GET['redirect_to'] ?? home_url('/movies')); ?>">
            
            <button type="submit" class="btn btn-primary" id="login-btn">
                Sign In
            </button>
            
            <div class="auth-footer">
                <p>Don't have an account? <a href="<?php echo home_url('/register'); ?>">Sign Up</a></p>
            </div>
        </form>
    </div>
</div>


<script>
jQuery(document).ready(function($) {
    'use strict';
    
    // Restore form data if available
    try {
        const savedData = JSON.parse(sessionStorage.getItem('login_form_data') || '{}');
        if (savedData.username) {
            $('#username').val(savedData.username);
            if (savedData.remember) {
                $('#remember').prop('checked', true);
            }
        }
    } catch(e) {}
    
    // Save form data as user types
    $('#username, #password').on('input', function() {
        try {
            sessionStorage.setItem('login_form_data', JSON.stringify({
                username: $('#username').val(),
                remember: $('#remember').is(':checked')
            }));
        } catch(e) {}
    });
    
    // Clear password field on page load for security
    $('#password').val('');
    
    // Login Form
    $('#login-form').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $btn = $('#login-btn');
        const $username = $('#username');
        const $password = $('#password');
        const btnText = $btn.text();
        
        // Basic validation
        if (!$username.val().trim()) {
            showNotification('Please enter your username or email', 'error');
            $username.focus();
            return;
        }
        
        if (!$password.val()) {
            showNotification('Please enter your password', 'error');
            $password.focus();
            return;
        }
        
        // Disable form and show loading state
        $btn.prop('disabled', true).text('Signing in...');
        $form.find('input').prop('disabled', true);
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: {
                action: 'cinema_user_login',
                nonce: '<?php echo wp_create_nonce('cinema_nonce'); ?>',
                username: $username.val().trim(),
                password: $password.val(),
                remember: $('#remember').is(':checked'),
                redirect_to: $('input[name="redirect_to"]').val()
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message || 'Login successful!', 'success');
                    
                    // Clear any stored form data
                    try {
                        sessionStorage.removeItem('login_form_data');
                        localStorage.removeItem('cinema_temp_booking');
                        localStorage.removeItem('cinema_booking_backup');
                    } catch(e) {}
                    
                    // Get the redirect URL, fallback to movies page if not set
                    const redirectUrl = response.data.redirect_url || '<?php echo home_url('/movies'); ?>';
                    
                    // Redirect after success message with forced reload
                    setTimeout(() => {
                        window.location.replace(redirectUrl);
                    }, 1000);
                } else {
                    const errorMsg = response.data && response.data.message ? 
                        response.data.message : 
                        'Login failed. Please check your credentials.';
                    
                    showNotification(errorMsg, 'error');
                    
                    // Re-enable form
                    $btn.prop('disabled', false).text(btnText);
                    $form.find('input').prop('disabled', false);
                    $password.val('').focus();
                }
            },
            error: function(xhr, status, error) {
                console.error('Login Error:', {xhr, status, error});
                
                let errorMessage = 'An error occurred. Please try again.';
                
                // Try to get more specific error message
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response && response.data && response.data.message) {
                        errorMessage = response.data.message;
                    }
                } catch(e) {}
                
                showNotification(errorMessage, 'error');
                
                // Re-enable form
                $btn.prop('disabled', false).text(btnText);
                $form.find('input').prop('disabled', false);
            }
        });
    });
    
    // Notification function
    function showNotification(message, type = 'error') {
        const notification = `
            <div class="notification ${type}">
                <span class="notification-message">${message}</span>
                <button class="notification-close">&times;</button>
            </div>
        `;
        
        if (!$('.notifications-container').length) {
            $('body').append('<div class="notifications-container"></div>');
        }
        
        const $notification = $(notification);
        $('.notifications-container').append($notification);
        
        setTimeout(() => $notification.addClass('notification-show'), 10);
        
        setTimeout(() => {
            $notification.removeClass('notification-show').addClass('notification-hide');
            setTimeout(() => $notification.remove(), 300);
        }, 5000);
        
        $notification.find('.notification-close').on('click', function() {
            $notification.removeClass('notification-show').addClass('notification-hide');
            setTimeout(() => $notification.remove(), 300);
        });
    }
});
</script>

<?php wp_footer(); ?>
</body>
</html>