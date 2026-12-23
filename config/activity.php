<?php

declare(strict_types=1);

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
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $agentUtilisateur = strtolower(
            (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')
        );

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

        $appareil = match (true) {
            str_contains($agentUtilisateur, 'ipad'),
            str_contains($agentUtilisateur, 'tablet'),
            (
                str_contains($agentUtilisateur, 'android')
                && !str_contains($agentUtilisateur, 'mobile')
            ),
            (
                str_contains($agentUtilisateur, 'macintosh')
                && str_contains($agentUtilisateur, 'mobile/')
            ) => 'Tablette',
            str_contains($agentUtilisateur, 'mobile'),
            str_contains($agentUtilisateur, 'iphone'),
            str_contains($agentUtilisateur, 'ipod'),
            str_contains($agentUtilisateur, 'windows phone'),
            str_contains($agentUtilisateur, 'android') => 'Téléphone',
            preg_match('/(?:windows|macintosh|mac os|x11|linux)/', $agentUtilisateur) === 1
                => 'Ordinateur',
            default => 'Inconnu',
        };

        $details['_client'] = [
            'navigateur' => $navigateur,
            'appareil' => $appareil,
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
