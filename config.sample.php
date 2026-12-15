<?php
// Copy this file to config.php and fill it in. Never upload config.php to GitHub.
return [
    'site_url'    => 'https://yourdomain.com',   // your real address, no slash at the end
    'db_dsn'      => 'mysql:host=localhost;dbname=studenthub;charset=utf8mb4',
    'db_user'     => '',   // from your hosting control panel
    'db_pass'     => '',
    'setup_key'   => '',   // make up a long secret; needed once by /setup
    'app_key'     => '',   // another long random secret; signs download links
    'paystack_secret' => '',   // sk_test_... first, sk_live_... only after testing
    'resend_key'      => '',
    'mail_from'       => 'Student Hub <onboarding@resend.dev>',
];
