<?php
// ============================================================
//  SSLCommerz Sandbox Configuration
//  Sign up free at: https://developer.sslcommerz.com/
//  Then replace the credentials below with your sandbox keys
// ============================================================

define('SSLCZ_STORE_ID',   'homel69dcaf9444539');
define('SSLCZ_STORE_PASS', 'homel69dcaf9444539@ssl');           // your sandbox store password
define('SSLCZ_IS_SANDBOX', true);               // true = sandbox, false = live

define('SSLCZ_API_URL', SSLCZ_IS_SANDBOX
    ? 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
    : 'https://securepay.sslcommerz.com/gwprocess/v4/api.php'
);
define('SSLCZ_VALIDATE_URL', SSLCZ_IS_SANDBOX
    ? 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php'
    : 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php'
);

// Base URL of your site (no trailing slash)
define('SITE_BASE_URL', 'http://localhost/realestate');

// Booking fee (fixed amount per appointment)
define('BOOKING_FEE', 500.00);   // ৳500 booking fee
