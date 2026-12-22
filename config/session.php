<?php

declare(strict_types=1);

/*
| Durée de vie des sessions : 2 jours.
| À inclure avant session_set_cookie_params() / session_start().
*/

const SESSION_DUREE = 60 * 60 * 24 * 2;

ini_set('session.gc_maxlifetime', (string) SESSION_DUREE);
