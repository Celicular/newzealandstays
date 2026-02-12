<?php
/**
 * Mail Configuration - Book Holiday Rentals
 * PHPMailer SMTP Settings for roud.org Webmail
 * 
 * LOAD THIS FILE in your main config to configure email system
 */

// ====================================
// SMTP Configuration from Environment
// ====================================

return [
    'driver' => getenv('MAIL_DRIVER') ?: 'phpmailer',
    
    // SMTP Host Configuration
    'host' => getenv('MAIL_HOST') ?: 'mail.roud.org',
    'port' => intval(getenv('MAIL_PORT') ?: 587),
    'encryption' => getenv('MAIL_ENCRYPTION') ?: 'tls',  // 'tls' or 'ssl'
    
    // SMTP Authentication
    'username' => getenv('MAIL_USERNAME') ?: '',
    'password' => getenv('MAIL_PASSWORD') ?: '',
    
    // Email Addresses (roud.org webmail aliases)
    'from' => [
        'noreply' => [
            'email' => 'noreply@roud.org',
            'name' => 'Book Holiday Rentals'
        ],
        'support' => [
            'email' => 'support@roud.org',
            'name' => 'Book Holiday Rentals Support'
        ],
        'admin' => [
            'email' => 'admin@roud.org',
            'name' => 'Book Holiday Rentals Admin'
        ]
    ],
    
    'reply_to' => 'support@roud.org',
    'admin_email' => 'admin@roud.org',
    
    // Debug Settings
    'debug' => intval(getenv('MAIL_DEBUG') ?: 0),  // 0=off, 1=commands, 2=commands+response, 3=commands+response+connection
    'timeout' => 10,  // seconds
    'keep_alive' => true,  // keep SMTP connection open
    
    // Database Logging (optional)
    'log_to_database' => true,
    'log_table' => 'emails_log',
    
    // Application Settings
    'app_name' => 'Book Holiday Rentals',
    'app_url' => 'https://bookholidayrentals.com',
    'app_domain' => 'roud.org',
];
?>
