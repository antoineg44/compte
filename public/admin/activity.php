<?php

declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
require_once dirname(__DIR__, 2) . '/config/activity.php';

$recherche = trim((string) ($_GET['q'] ?? ''));

if (strlen($recherche) > 255) {
    $recherche = substr($recherche, 0, 255);
}

try {
    $sql = 'SELECT
                a.id,
                a.utilisateur_id,
                u.identifiant,
                a.action,
                a.adresse_ip,
                a.details,
                a.date_creation
            FROM journal_activite a
            LEFT JOIN utilisateurs u
                ON u.id = a.utilisateur_id';

    if ($recherche !== '') {
        $sql .= '
            WHERE u.identifiant LIKE :recherche_identifiant
               OR u.email LIKE :recherche_email';
    }

    $sql .= '
        ORDER BY a.id DESC';

    $requete = $pdo->prepare($sql);

    if ($recherche !== '') {
        $motif = '%' . $recherche . '%';
        $requete->execute([
            'recherche_identifiant' => $motif,
            'recherche_email' => $motif,
        ]);
    } else {
        $requete->execute();
    }

    $activites = $requete->fetchAll();
} catch (PDOException $e) {
    error_log(
        'Erreur de chargement du journal d’activité : '
        . $e->getMessage()
    );

    http_response_code(500);
    exit('Impossible de charger le journal d’activité.');
}

function formaterDateActivite(?string $date): string
{
    if ($date === null || $date === '') {
        return 'Date inconnue';
    }

    try {
        return (new DateTimeImmutable($date))->format('d/m/Y à H:i');
    } catch (Throwable $e) {
        return $date;
    }
}

function libelleActivitePage(string $action): string
{
    return match ($action) {
        'connexion_reussie' => 'Connexion réussie',
        'connexion_echouee' => 'Connexion échouée',
        'connexion_service' => 'Connexion au service',
        'utilisateur_modifie' => 'Utilisateur modifié',
        'utilisateur_supprime' => 'Utilisateur supprimé',
        'role_modifie' => 'Rôle modifié',
        default => $action,
    };
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration | Journal d'activité</title>
    <style>
        * {
            box-sizing: border-box;
        }

        :root {
            --fond: #f3f5f9;
            --blanc: #ffffff;
            --texte: #172033;
            --texte-secondaire: #6b7280;
            --bordure: #e5e7eb;
            --primaire: #315bea;
            --primaire-hover: #2448c5;
            --navigation: #172033;
        }

        body {
            margin: 0;
            background: var(--fond);
            color: var(--texte);
            font-family: Arial, Helvetica, sans-serif;
        }

        a {
            color: inherit;
        }

        .entete {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            padding: 20px 5%;
            background: var(--navigation);
            color: white;
        }

        .logo {
            font-size: 20px;
            font-weight: 700;
            text-decoration: none;
        }

        .navigation {
            display: flex;
            align-items: center;
            gap: 22px;
            flex-wrap: wrap;
        }

        .navigation a {
            color: #e5e7eb;
            font-size: 14px;
            text-decoration: none;
        }

        .navigation a:hover {
            color: white;
            text-decoration: underline;
        }

        main {
            width: min(1300px, 94%);
            margin: 35px auto 60px;
        }

        .titre-page {
            margin-bottom: 8px;
            font-size: 30px;
        }

        .description {
            margin-top: 0;
            margin-bottom: 30px;
            color: var(--texte-secondaire);
            line-height: 1.6;
        }

        .section {
            padding: 25px;
            background: var(--blanc);
            border: 1px solid var(--bordure);
            border-radius: 14px;
        }

        .recherche {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            margin-bottom: 22px;
        }

        .champ-recherche {
            flex: 1;
            min-width: 0;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid var(--bordure);
            border-radius: 8px;
            color: var(--texte);
            font: inherit;
        }

        .bouton {
            display: inline-block;
            padding: 11px 15px;
            border: 0;
            border-radius: 8px;
            background: var(--primaire);
            color: white;
            font-size: 13px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
        }

        .bouton:hover {
            background: var(--primaire-hover);
        }

        .bouton-secondaire {
            background: #e5e7eb;
            color: #374151;
        }

        .bouton-secondaire:hover {
            background: #d1d5db;
        }

        .resume {
            margin: 0 0 12px;
            color: var(--texte-secondaire);
            font-size: 13px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th,
        td {
            padding: 15px 12px;
            border-bottom: 1px solid var(--bordure);
            font-size: 13px;
            overflow-wrap: anywhere;
            vertical-align: top;
        }

        th {
            background: #f8fafc;
            color: var(--texte-secondaire);
            font-weight: 600;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .details {
            color: var(--texte-secondaire);
            line-height: 1.5;
        }

        .date {
            white-space: nowrap;
            color: var(--texte-secondaire);
        }

        .vide {
            padding: 20px 0;
            color: var(--texte-secondaire);
            font-size: 14px;
        }

        @media (max-width: 650px) {
            .entete {
                align-items: flex-start;
                flex-direction: column;
            }

            .navigation {
                gap: 14px;
            }

            main {
                margin-top: 25px;
            }

            .titre-page {
                font-size: 25px;
            }

            .section {
                padding: 17px;
            }

            .recherche {
                align-items: stretch;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <header class="entete">
        <a class="logo" href="index.php">Administration</a>
        <?php require __DIR__ . '/_navigation.php'; ?>
    </header>

    <main>
        <h1 class="titre-page">Journal d'activité</h1>
        <p class="description">
            Consulte toutes les activités enregistrées et filtre-les par identifiant ou adresse e-mail.
        </p>

        <section class="section" aria-label="Historique des activités">
            <form class="recherche" method="get" action="activity.php">
                <div class="champ-recherche">
                    <label for="q">Rechercher un utilisateur</label>
                    <input
                        id="q"
                        name="q"
                        type="search"
                        value="<?= e($recherche) ?>"
                        placeholder="Identifiant ou adresse e-mail..."
                    >
                </div>
                <button class="bouton" type="submit">Rechercher</button>
                <?php if ($recherche !== ''): ?>
                    <a class="bouton bouton-secondaire" href="activity.php">Effacer</a>
                <?php endif; ?>
            </form>

            <p class="resume">
                <?= count($activites) ?>
                activité(s)<?= $recherche !== '' ? ' correspondant à la recherche.' : ' au total.' ?>
            </p>

            <?php if ($activites === []): ?>
                <p class="vide">
                    <?= $recherche !== ''
                        ? 'Aucune activité trouvée pour cet utilisateur.'
                        : 'Aucune activité enregistrée.' ?>
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Utilisateur</th>
                                <th>Activité</th>
                                <th>Service</th>
                                <th>Adresse IP</th>
                                <th>Système d’exploitation</th>
                                <th>Navigateur</th>
                                <th>Langue</th>
                                <th>Appareil</th>
                                <th>Modèle</th>
                                <th>Détails</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activites as $activite):
                                $details = $activite['details'] ?? null;
                                $detailsJson = is_string($details)
                                    ? json_decode($details, true)
                                    : null;
                                $client = is_array($detailsJson)
                                    && is_array($detailsJson['_client'] ?? null)
                                    ? $detailsJson['_client']
                                    : [];
                                $service = is_array($detailsJson)
                                    && is_string($detailsJson['_service'] ?? null)
                                    ? $detailsJson['_service']
                                    : null;

                                if (is_array($detailsJson)) {
                                    unset(
                                        $detailsJson['_client'],
                                        $detailsJson['_service']
                                    );
                                    $detailsAffiches = $detailsJson === []
                                        ? ''
                                        : (json_encode(
                                            $detailsJson,
                                            JSON_UNESCAPED_UNICODE
                                                | JSON_UNESCAPED_SLASHES
                                                | JSON_INVALID_UTF8_SUBSTITUTE
                                        ) ?: '');
                                } else {
                                    $detailsAffiches = is_string($details)
                                        ? $details
                                        : '';
                                }
                            ?>
                                <tr>
                                    <td class="date">
                                        <time><?= e(formaterDateActivite((string) $activite['date_creation'])) ?></time>
                                    </td>
                                    <td>
                                        <?php if ($activite['identifiant'] !== null): ?>
                                            <?= e((string) $activite['identifiant']) ?>
                                            <span class="details">(#<?= (int) $activite['utilisateur_id'] ?>)</span>
                                        <?php elseif ($activite['utilisateur_id'] !== null): ?>
                                            Utilisateur supprimé
                                            <span class="details">(#<?= (int) $activite['utilisateur_id'] ?>)</span>
                                        <?php else: ?>
                                            Aucun utilisateur associé
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e(libelleActivitePage((string) $activite['action'])) ?></td>
                                    <td><?= e($service ?? '—') ?></td>
                                    <td>
                                        <?= e((string) ($activite['adresse_ip'] ?? 'Adresse inconnue')) ?>
                                    </td>
                                    <td>
                                        <?= e((string) ($client['systeme'] ?? 'Non enregistré')) ?>
                                    </td>
                                    <td>
                                        <?php if (isset($client['navigateur'])): ?>
                                            <?= e((string) $client['navigateur']) ?>
                                            <?php if (($client['version_navigateur'] ?? '') !== 'Inconnue'): ?>
                                                <?= e(' ' . (string) $client['version_navigateur']) ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            Non enregistré
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= e((string) ($client['langue'] ?? 'Non enregistré')) ?>
                                    </td>
                                    <td>
                                        <?= e((string) ($client['appareil'] ?? 'Non enregistré')) ?>
                                    </td>
                                    <td>
                                        <?= e((string) ($client['modele'] ?? 'Non enregistré')) ?>
                                    </td>
                                    <td class="details">
                                        <?php if ($detailsAffiches !== ''): ?>
                                            <?= e($detailsAffiches) ?>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>

</html>
