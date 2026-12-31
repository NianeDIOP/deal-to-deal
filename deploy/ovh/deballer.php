<?php
// Décompresse deal.zip dans le dossier « deal », puis se supprime. Usage unique.
// Les deux fichiers sont envoyés dans deal/public, qui est la racine du site.
// Si la page d'installation a été fermée (INSTALL_TOKEN vide), un nouveau jeton est créé
// et la nouvelle adresse d'installation est affichée.
@set_time_limit(600);
header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex');
$zipFile = __DIR__ . '/deal.zip';
$target = dirname(__DIR__);
if (!is_file($zipFile)) { exit("deal.zip est introuvable dans " . __DIR__ . "\n"); }
if (!class_exists('ZipArchive')) { exit("L'extension PHP zip manque sur l'hébergement.\n"); }
$zip = new ZipArchive();
if ($zip->open($zipFile) !== true) { exit("Impossible d'ouvrir deal.zip (envoi incomplet ?). Renvoyez-le.\n"); }
// Le .env déjà en ligne est gardé (mises à jour suivantes).
$envFile = $target . '/.env';
$keepEnv = is_file($envFile);
$count = 0;
for ($i = 0; $i < $zip->numFiles; $i++) {
    $name = $zip->getNameIndex($i);
    if (str_contains($name, '..')) { continue; }
    if ($name === '.env' && $keepEnv) { continue; }
    $dest = $target . '/' . $name;
    if (str_ends_with($name, '/')) { @mkdir($dest, 0755, true); continue; }
    @mkdir(dirname($dest), 0755, true);
    if (file_put_contents($dest, $zip->getFromIndex($i)) === false) { exit("Échec d'écriture : $name\n"); }
    $count++;
}
$zip->close();
foreach (['storage', 'storage/framework', 'storage/framework/cache', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache', 'public/storage'] as $d) {
    @mkdir($target . '/' . $d, 0755, true);
}
// La page de test du début ne sert plus.
$test = $target . '/index.php';
if (is_file($test) && str_contains((string) file_get_contents($test), 'Test DEAL TO DEAL')) { @unlink($test); }

// Fichiers retirés du site (remplacés par une page qui se règle depuis l'administration).
foreach (['public/robots.txt'] as $old) { if (is_file($target . '/' . $old)) { @unlink($target . '/' . $old); } }

// Jeton d'installation : un nouveau si la page a été fermée.
$env = (string) @file_get_contents($envFile);
$token = preg_match('/^INSTALL_TOKEN=([A-Za-z0-9]*)\s*$/m', $env, $m) ? $m[1] : '';
$newToken = false;
if (strlen($token) < 32) {
    $token = bin2hex(random_bytes(24));
    $env = preg_match('/^INSTALL_TOKEN=.*$/m', $env)
        ? preg_replace('/^INSTALL_TOKEN=.*$/m', 'INSTALL_TOKEN=' . $token, $env)
        : rtrim($env) . "\nINSTALL_TOKEN=" . $token . "\n";
    if (file_put_contents($envFile, $env) !== false) {
        $newToken = true;
        // La configuration en cache garde l'ancien jeton : on l'efface, l'installation la refait.
        @unlink($target . '/bootstrap/cache/config.php');
    }
}

// Envois juste après la réponse au visiteur (pas de programme permanent sur l'hébergement Web).
$env = (string) @file_get_contents($envFile);
if (preg_match('/^QUEUE_CONNECTION=sync\s*$/m', $env)) {
    if (file_put_contents($envFile, preg_replace('/^QUEUE_CONNECTION=sync\s*$/m', 'QUEUE_CONNECTION=deferred', $env)) !== false) {
        @unlink($target . '/bootstrap/cache/config.php');
        echo "Envois passés en arrière-plan (QUEUE_CONNECTION=deferred).\n";
    }
}

@unlink($zipFile);
@unlink(__FILE__);
echo "Terminé : $count fichiers décompressés dans " . $target . "\n";
echo $keepEnv ? "Le .env déjà en ligne a été gardé.\n" : "Le .env de l'archive a été installé.\n";
echo ($newToken ? "Nouvelle adresse d'installation" : "Adresse d'installation") . " : https://2deal.sn/installation/" . $token . "\n";
echo "Ouvrez-la, cliquez sur « Lancer », puis sur « Fermer la page d'installation ».\n";
