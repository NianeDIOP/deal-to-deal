<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Installation · {{ config('app.name') }}</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f3f5fa; color: #0b1f4b; margin: 0; padding: 24px; }
        main { max-width: 720px; margin: 0 auto; }
        h1 { font-size: 24px; margin: 0 0 4px; } h2 { font-size: 17px; margin: 0 0 12px; }
        .card { background: #fff; border: 1px solid #d9dee8; border-radius: 12px; padding: 20px; margin-top: 16px; }
        .muted { color: #5b6475; font-size: 13px; }
        ul { list-style: none; padding: 0; margin: 0; } li { padding: 7px 0; border-bottom: 1px solid #eef1f6; font-size: 14px; }
        li:last-child { border: 0; }
        .ok::before { content: "●"; color: #0f7a3d; margin-right: 8px; } .ko::before { content: "●"; color: #c62828; margin-right: 8px; }
        pre { white-space: pre-wrap; font-size: 12px; background: #f6f7fb; padding: 8px; border-radius: 6px; margin: 6px 0 0; }
        button { background: #0b1f4b; color: #fff; border: 0; border-radius: 8px; padding: 11px 18px; font-weight: 700; font-size: 14px; cursor: pointer; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #c9d0dd; border-radius: 8px; font-size: 14px; }
        .error { color: #c62828; font-size: 12px; margin-top: 4px; }
        .success { background: #eaf7ef; border-color: #0f7a3d; }
        .warn { background: #fff8e6; border-color: #f2b705; font-size: 13px; }
    </style>
</head>
<body>
<main>
    <h1>Installation de {{ config('app.name') }}</h1>
    <p class="muted">Page réservée à l'équipe technique. Ne partagez jamais son adresse.</p>

    <div class="card">
        <h2>Vérifications</h2>
        <ul>
            @foreach ($checks as $c)
                <li class="{{ $c['ok'] ? 'ok' : 'ko' }}"><strong>{{ $c['label'] }}</strong> · {{ $c['value'] }}</li>
            @endforeach
        </ul>
    </div>

    @if ($steps)
        <div class="card {{ collect($steps)->every('ok') ? 'success' : '' }}">
            <h2>{{ collect($steps)->every('ok') ? 'Installation terminée' : 'Une étape a échoué' }}</h2>
            <ul>
                @foreach ($steps as $s)
                    <li class="{{ $s['ok'] ? 'ok' : 'ko' }}"><strong>{{ $s['label'] }}</strong>@if ($s['out'])<pre>{{ $s['out'] }}</pre>@endif</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <h2>Installer ou mettre à jour</h2>
        <p class="muted">À lancer après chaque envoi de fichiers : met la base à jour, prépare le dossier des photos et met le site en cache. Sans risque si on le relance.</p>
        <form method="post" action="/installation/{{ $token }}"><button>Lancer</button></form>
    </div>

    @isset($created)
        <div class="card success">
            <h2>Super administrateur créé</h2>
            <p>Connectez-vous avec <strong>{{ $created }}</strong> : <a href="/connexion">ouvrir la page de connexion</a>.</p>
            <p class="muted">Ensuite, dans l'administration, ouvrez « État du serveur » puis « Paramètres du site ».</p>
        </div>
    @endisset

    @if ($needsAdmin)
        @isset($fieldErrors['general'])<p class="error" style="font-size:14px">{{ $fieldErrors['general'][0] }}</p>@endisset
        <form class="card" method="post" action="/installation/{{ $token }}/admin">
            <h2>Premier super administrateur</h2>
            <p class="muted">Ce formulaire disparaît dès qu'un compte administrateur existe. Les autres membres de l'équipe s'ajoutent ensuite depuis « Paramètres du site ».</p>
            @foreach ([['name', 'Nom complet', 'text', 'name'], ['email', 'Adresse e-mail', 'email', 'email'], ['phone', 'Téléphone (facultatif, pour se connecter avec)', 'tel', 'tel']] as [$f, $l, $t, $a])
                <label for="{{ $f }}">{{ $l }}</label>
                <input id="{{ $f }}" name="{{ $f }}" type="{{ $t }}" autocomplete="{{ $a }}" value="{{ $old[$f] ?? '' }}" @if ($f !== 'phone') required @endif>
                @isset($fieldErrors[$f])<p class="error">{{ $fieldErrors[$f][0] }}</p>@endisset
            @endforeach
            <label for="password">Mot de passe (12 caractères au moins)</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required>
            @isset($fieldErrors['password'])<p class="error">{{ $fieldErrors['password'][0] }}</p>@endisset
            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            <p style="margin-top:16px"><button>Créer le compte</button></p>
        </form>
    @endif

    <div class="card warn">
        <h2>Fermer cette page</h2>
        <p>Une fois le site vérifié, fermez cette page : son adresse ne marchera plus. À la prochaine mise à jour, le script de décompression crée une nouvelle adresse.</p>
        <form method="post" action="/installation/{{ $token }}/fermer"><button>Fermer la page d'installation</button></form>
    </div>
</main>
</body>
</html>
