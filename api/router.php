<?php
// Router for PHP built-in server
if (preg_match('/\.(?:png|jpg|jpeg|gif|css|js|ico|svg)$/', $_SERVER["REQUEST_URI"])) {
    return false;
}

require_once __DIR__ . '/index.php';
