<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Installation fermée · DEAL TO DEAL</title>
<style>
body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f3f5fa; color: #0b1f4b; margin: 0; padding: 24px; }
main { max-width: 560px; margin: 40px auto; background: #fff; border: 1px solid #d9dee8; border-radius: 12px; padding: 24px; }
h1 { font-size: 20px; margin: 0 0 8px; }
p { font-size: 14px; color: #3b4558; line-height: 1.5; }
a { color: #1450C8; font-weight: 700; }
</style>
</head>
<body>
<main>
@if ($ok)
    <h1>Page d'installation fermée</h1>
    <p>La ligne INSTALL_TOKEN du fichier .env est vide : cette adresse ne marche plus.</p>
    <p>À la prochaine mise à jour, le script de décompression crée une nouvelle adresse d'installation.</p>
@else
    <h1>La page n'a pas pu être fermée</h1>
    <p>Le fichier .env n'a pas pu être modifié (ligne INSTALL_TOKEN introuvable ou fichier en lecture seule). Videz la ligne INSTALL_TOKEN à la main.</p>
@endif
<p><a href="/">Aller sur le site</a></p>
</main>
</body>
</html>
