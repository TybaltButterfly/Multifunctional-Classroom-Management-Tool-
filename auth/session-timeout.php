<?php

// Inactivity limit (5 minutes)
$INACTIVITY_LIMIT = 300; // seconds

if (isset($_SESSION['LAST_ACTIVITY'])) {
    $inactiveTime = time() - $_SESSION['LAST_ACTIVITY'];

    if ($inactiveTime > $INACTIVITY_LIMIT) {
        session_unset();
        session_destroy();
        session_start();
        session_regenerate_id(true);

        header('Location: login.php?timeout=1');
        exit();
    }
}

$_SESSION['LAST_ACTIVITY'] = time();
