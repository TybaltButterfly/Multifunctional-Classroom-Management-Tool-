<?php
// Production config for ngrok deployment
$isProduction = isset($_SERVER['HTTP_HOST']) && (strpos($_SERVER['HTTP_HOST'], 'ngrok.io') !== false || strpos($_SERVER['HTTP_HOST'], 'ngrok-free.dev') !== false);

if ($isProduction) {
    // Set secure session settings for ngrok
    ini_set('session.cookie_httponly', 1);
}
?>