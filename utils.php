<?php
function isChromium(): bool
{
    // Client Hints: Chromium browsers send this over HTTPS (and on localhost)
    $hints = $_SERVER['HTTP_SEC_CH_UA'] ?? '';
    if (str_contains($hints, '"Chromium"')) {
        return true;
    }

    // Fallback: the User-Agent string (e.g. plain HTTP or some in-app webviews)
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    return str_contains($ua, 'Chrome/') || str_contains($ua, 'Chromium/');
}

// Tell caches that the page differs by browser
header('Vary: Sec-CH-UA, User-Agent');
