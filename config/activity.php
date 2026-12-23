<?php

declare(strict_types=1);

function typeAppareilDepuisAgentUtilisateur(string $agentUtilisateur): string
{
    $agentNormalise = strtolower($agentUtilisateur);

    if (str_contains($agentNormalise, 'ipad')) {
        return 'iPad';
    }

    if (str_contains($agentNormalise, 'iphone')) {
        return 'iPhone';
    }

    if (str_contains($agentNormalise, 'ipod')) {
        return 'iPod touch';
    }

    $estAndroid = str_contains($agentNormalise, 'android');
    $estTablette = str_contains($agentNormalise, 'tablet')
        || ($estAndroid && !str_contains($agentNormalise, 'mobile'))
        || (
            str_contains($agentNormalise, 'macintosh')
            && str_contains($agentNormalise, 'mobile/')
        );

    if ($estAndroid) {
        return $estTablette ? 'Tablette Android' : 'Téléphone Android';
    }

    if (str_contains($agentNormalise, 'windows phone')) {
        return 'Téléphone Windows';
    }

    if (str_contains($agentNormalise, 'cros')) {
        return 'Chromebook';
    }

    if (str_contains($agentNormalise, 'windows')) {
        return 'Ordinateur Windows';
    }

    if (
        str_contains($agentNormalise, 'macintosh')
        || str_contains($agentNormalise, 'mac os')
    ) {
        return 'Mac';
    }

    if (
        str_contains($agentNormalise, 'x11')
        || str_contains($agentNormalise, 'linux')
    ) {
        return 'Ordinateur Linux';
    }

    return 'Inconnu';
}

function modeleAppareilDepuisAgentUtilisateur(
    string $agentUtilisateur,
    ?string $modeleClientHint
): ?string {
    $modele = trim(
        (string) $modeleClientHint,
        " \t\n\r\0\x0B\"'"
    );

    if ($modele === '' && preg_match(
        '/\b(sm-[a-z0-9]+|pixel\s+[a-z0-9]+|oneplus\s+[a-z0-9]+|redmi\s+[a-z0-9]+)\b/i',
        $agentUtilisateur,
        $correspondance
    ) === 1) {
        $modele = $correspondance[1];
    }

    $modele = preg_replace('/[\x00-\x1F\x7F]/', '', $modele) ?? '';

    if ($modele === '' || strlen($modele) > 80) {
        return null;
    }

    return preg_match('/^sm-/i', $modele) === 1
        ? strtoupper($modele)
        : ucwords(strtolower($modele));
}

function systemeDepuisAgentUtilisateur(
    string $agentUtilisateur,
    ?string $plateformeClientHint,
    ?string $versionPlateformeClientHint
): string {
    $agentNormalise = strtolower($agentUtilisateur);
    $plateforme = strtolower(trim(
        (string) $plateformeClientHint,
        " \t\n\r\0\x0B\"'"
    ));
    $versionPlateforme = trim(
        (string) $versionPlateformeClientHint,
        " \t\n\r\0\x0B\"'"
    );
    $versionValide = preg_match(
        '/\A\d+(?:\.\d+){0,3}\z/',
        $versionPlateforme
    ) === 1;

    $nomPlateforme = match ($plateforme) {
        'android' => 'Android',
        'macos', 'mac os' => 'macOS',
        'ios', 'ipados' => 'iOS',
        'chrome os', 'chromeos' => 'ChromeOS',
        'linux' => 'Linux',
        default => '',
    };

    if (
        $nomPlateforme !== ''
        && $versionValide
        && in_array($nomPlateforme, ['Android', 'macOS', 'iOS'], true)
    ) {
        return $nomPlateforme . ' ' . $versionPlateforme;
    }

    if ($plateforme === 'windows' && $versionValide) {
        $versionMajeure = (int) explode('.', $versionPlateforme)[0];

        if ($versionMajeure >= 13) {
            return 'Windows 11';
        }

        if ($versionMajeure === 10) {
            return 'Windows 10';
        }
    }

    if ($nomPlateforme !== '' && $nomPlateforme !== 'Linux') {
        return $nomPlateforme;
    }

    if (preg_match(
        '/windows phone(?: os)?\s+([\d.]+)/i',
        $agentUtilisateur,
        $correspondance
    ) === 1) {
        return 'Windows Phone ' . $correspondance[1];
    }

    if (preg_match(
        '/windows nt ([\d.]+)/i',
        $agentUtilisateur,
        $correspondance
    ) === 1) {
        return match ($correspondance[1]) {
            '10.0' => 'Windows 10/11',
            '6.3' => 'Windows 8.1',
            '6.2' => 'Windows 8',
            '6.1' => 'Windows 7',
            '6.0' => 'Windows Vista',
            '5.1', '5.2' => 'Windows XP',
            default => 'Windows ' . $correspondance[1],
        };
    }

    if (preg_match(
        '/android\s+([\d.]+)/i',
        $agentUtilisateur,
        $correspondance
    ) === 1) {
        return 'Android ' . $correspondance[1];
    }

    if (preg_match(
        '/(?:iphone\s+os|cpu\s+os)\s+([\d_]+)/i',
        $agentUtilisateur,
        $correspondance
    ) === 1) {
        return 'iOS ' . str_replace('_', '.', $correspondance[1]);
    }

    if (str_contains($agentNormalise, 'macintosh')
        || str_contains($agentNormalise, 'mac os')) {
        return 'macOS';
    }

    if (str_contains($agentNormalise, 'cros')) {
        return 'ChromeOS';
    }

    if (str_contains($agentNormalise, 'linux')) {
        return 'Linux';
    }

    return 'Inconnu';
}

function languePrefereeDepuisEntete(string $enteteLangues): ?string
{
    $meilleureLangue = null;
    $meilleureQualite = 0.0;

    foreach (explode(',', $enteteLangues) as $preference) {
        $parties = explode(';', trim($preference), 2);
        $langue = trim($parties[0]);

        if (
            $langue === '*'
            || preg_match(
                '/\A[a-zA-Z]{1,8}(?:-[a-zA-Z0-9]{1,8})*\z/',
                $langue
            ) !== 1
        ) {
            continue;
        }

        $qualite = 1.0;
        if (
            isset($parties[1])
            && preg_match('/\bq=([01](?:\.\d{1,3})?)/i', $parties[1], $match) === 1
        ) {
            $qualite = min(1.0, max(0.0, (float) $match[1]));
        }

        if ($qualite > $meilleureQualite) {
            $meilleureLangue = $langue;
            $meilleureQualite = $qualite;
        }
    }

    return $meilleureLangue;
}

function versionNavigateurDepuisAgentUtilisateur(
    string $agentUtilisateur
): ?string {
    $motifs = [
        '/(?:edg|edga|edgios)\/([\d.]+)/i',
        '/(?:opr|opera)\/([\d.]+)/i',
        '/samsungbrowser\/([\d.]+)/i',
        '/(?:firefox|fxios)\/([\d.]+)/i',
        '/(?:chrome|crios)\/([\d.]+)/i',
        '/version\/([\d.]+).*safari\//i',
        '/msie\s+([\d.]+)/i',
        '/rv:([\d.]+).*trident/i',
    ];

    foreach ($motifs as $motif) {
        if (preg_match($motif, $agentUtilisateur, $correspondance) === 1) {
            return $correspondance[1];
        }
    }

    return null;
}

/**
 * Enregistre une activité dans le journal.
 *
 * Les détails doivent être des données non sensibles.
 * Ne jamais enregistrer de mot de passe, de secret 2FA
 * ou de jeton de session.
 */
function enregistrerActivite(
    PDO $pdo,
    string $action,
    ?int $utilisateurId = null,
    array $details = []
): void {
    try {
        $isHttps = isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off';

        if ($isHttps && !headers_sent()) {
            // Ces indices facultatifs seront transmis aux prochaines requêtes HTTPS.
            header(
                'Accept-CH: Sec-CH-UA-Model, Sec-CH-UA-Platform-Version'
            );
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $agentUtilisateurBrut =
            (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        $agentUtilisateur = strtolower($agentUtilisateurBrut);

        $navigateur = match (true) {
            preg_match('/(?:edg|edga|edgios)\//', $agentUtilisateur) === 1
                => 'Microsoft Edge',
            preg_match('/(?:opr|opera)\//', $agentUtilisateur) === 1
                => 'Opera',
            preg_match('/samsungbrowser\//', $agentUtilisateur) === 1
                => 'Samsung Internet',
            preg_match('/(?:firefox|fxios)\//', $agentUtilisateur) === 1
                => 'Firefox',
            preg_match('/(?:chrome|crios)\//', $agentUtilisateur) === 1
                => 'Google Chrome',
            preg_match('/safari\//', $agentUtilisateur) === 1
                => 'Safari',
            preg_match('/(?:msie |trident\/)/', $agentUtilisateur) === 1
                => 'Internet Explorer',
            default => 'Inconnu',
        };

        $appareil = typeAppareilDepuisAgentUtilisateur(
            $agentUtilisateurBrut
        );

        $details['_client'] = [
            'navigateur' => $navigateur,
            'version_navigateur' => versionNavigateurDepuisAgentUtilisateur(
                $agentUtilisateurBrut
            ) ?? 'Inconnue',
            'systeme' => systemeDepuisAgentUtilisateur(
                $agentUtilisateurBrut,
                $_SERVER['HTTP_SEC_CH_UA_PLATFORM'] ?? null,
                $_SERVER['HTTP_SEC_CH_UA_PLATFORM_VERSION'] ?? null
            ),
            'langue' => languePrefereeDepuisEntete(
                (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')
            ) ?? 'Inconnue',
            'appareil' => $appareil,
            'modele' => modeleAppareilDepuisAgentUtilisateur(
                $agentUtilisateurBrut,
                $_SERVER['HTTP_SEC_CH_UA_MODEL'] ?? null
            ) ?? 'Non communiqué',
        ];

        $requete = $pdo->prepare(
            'INSERT INTO journal_activite
                (utilisateur_id, action, details, adresse_ip)
             VALUES
                (:utilisateur_id, :action, :details, :adresse_ip)'
        );

        $requete->execute([
            'utilisateur_id' => $utilisateurId,
            'action' => $action,
            'details' => json_encode(
                $details,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ),
            'adresse_ip' => $ip,
        ]);
    } catch (Throwable $e) {
        // Le journal ne doit pas exposer de détails internes
        // ni afficher de données sensibles au visiteur.
        error_log(
            'Impossible d’enregistrer une activité : '
            . $e->getMessage()
        );
    }
}
