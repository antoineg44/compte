<?php

declare(strict_types=1);

/*
| Durée de vie des sessions : 2 jours.
| À inclure avant session_set_cookie_params() / session_start().
*/

const SESSION_DUREE = 60 * 60 * 24 * 2;

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'; // Configuration PHP des sessions 

ini_set('session.gc_maxlifetime', (string) SESSION_DUREE);
ini_set('session.cookie_lifetime', (string) SESSION_DUREE); // Configuration du cookie 

session_set_cookie_params([
    'lifetime' => SESSION_DUREE,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]); // Démarrage de la session 

if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
