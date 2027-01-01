<?php
require_once __DIR__ . '/includes/customer-auth.php';
customer_logout();
header('Location: customer-login');
exit;
