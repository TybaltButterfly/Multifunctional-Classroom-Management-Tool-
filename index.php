<?php
require_once 'config/production.php';
// Root index file - redirect to home page (matching Next.js app/page.tsx)
header('Location: home.php');
exit();
?>