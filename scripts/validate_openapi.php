<?php
/**
 * Script de validation du contrat OpenAPI 3.0 en CI/CD
 * Vérifie que :
 * 1. docs/openapi.yaml existe et contient la section paths valide
 * 2. Chaque endpoint documenté correspond à un fichier réel dans le dépôt
 * 3. Les routes REST v1 obligatoires sont bien documentées
 */

$specPath = __DIR__ . '/../docs/openapi.yaml';
if (!file_exists($specPath)) {
    fwrite(STDERR, "ERREUR: Fichier docs/openapi.yaml introuvable.\n");
    exit(1);
}

$content = file_get_contents($specPath);
if (strpos($content, 'openapi: 3.0') === false) {
    fwrite(STDERR, "ERREUR: Version OpenAPI 3.0 non détectée.\n");
    exit(1);
}

preg_match_all('/^\s{2}(\/[^\s:]+):/m', $content, $matches);
$documentedPaths = $matches[1] ?? [];

if (empty($documentedPaths)) {
    fwrite(STDERR, "ERREUR: Aucune route documentée dans docs/openapi.yaml.\n");
    exit(1);
}

$requiredPaths = [
    '/health.php',
    '/api/v1/auth.php',
    '/api/v1/practitioners.php',
    '/api/v1/slots.php',
    '/api/v1/appointments.php'
];

foreach ($requiredPaths as $req) {
    if (!in_array($req, $documentedPaths, true)) {
        fwrite(STDERR, "ERREUR: Route obligatoire manquante dans OpenAPI : {$req}\n");
        exit(1);
    }
}

$rootDir = realpath(__DIR__ . '/..');
foreach ($documentedPaths as $path) {
    $file = $rootDir . str_replace('/', DIRECTORY_SEPARATOR, $path);
    if (!file_exists($file)) {
        fwrite(STDERR, "ERREUR: Endpoint OpenAPI sans implémentation locale : {$path}\n");
        exit(1);
    }
}

echo "OK: Contrat OpenAPI 3.0 valide (" . count($documentedPaths) . " endpoints vérifiés et synchronisés).\n";
exit(0);
