<?php
$httpHost = $_SERVER['HTTP_HOST'] ?? '';
$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';

$isLocal = (strpos($httpHost, 'localhost') !== false) || 
           (strpos($httpHost, '127.0.0.1') !== false) ||
           ($remoteAddr === '127.0.0.1' || $remoteAddr === '::1');

if ($isLocal) {
    return [
        'host' => 'localhost',
        'user' => 'root',
        'pass' => '',
        'db'   => 'bd_gestaosummer', 
        'debug' => true
    ];
} else {
    return [
        'host' => 'localhost',
        'user' => 'root',
        'pass' => '',
        'db'   => 'bd_gestaosummer',
        'debug' => false
    ];
}