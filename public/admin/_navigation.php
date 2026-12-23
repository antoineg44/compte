<?php

$pageAdminNavigation = basename(
    (string) ($_SERVER['SCRIPT_NAME'] ?? '')
);

$pageAdminActive = match ($pageAdminNavigation) {
    'index.php' => 'index.php',
    'activity.php' => 'activity.php',
    'utilisateurs.php',
    'modifier-utilisateur.php',
    'liens-sso.php' => 'utilisateurs.php',
    'services.php' => 'services.php',
    'acces-services.php' => 'acces-services.php',
    default => '',
};

?>
<nav class="navigation" aria-label="Navigation principale">
    <a href="index.php" <?= $pageAdminActive === 'index.php' ? 'aria-current="page"' : '' ?>>
        Tableau de bord
    </a>
    <a href="activity.php" <?= $pageAdminActive === 'activity.php' ? 'aria-current="page"' : '' ?>>
        Journal d'activité
    </a>
    <a href="utilisateurs.php" <?= $pageAdminActive === 'utilisateurs.php' ? 'aria-current="page"' : '' ?>>
        Utilisateurs
    </a>
    <a href="services.php" <?= $pageAdminActive === 'services.php' ? 'aria-current="page"' : '' ?>>
        Services
    </a>
    <a href="acces-services.php" <?= $pageAdminActive === 'acces-services.php' ? 'aria-current="page"' : '' ?>>
        Accès aux services
    </a>
    <a href="../index.php">
        Mon espace
    </a>
</nav>
