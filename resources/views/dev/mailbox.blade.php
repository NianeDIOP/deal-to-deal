<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>E-mails de test</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font: 14px/1.5 Montserrat, Arial, sans-serif; color: #101828; background: #f2f4f8; display: grid; grid-template-columns: 360px 1fr; height: 100vh; }
        nav { overflow: auto; background: #fff; border-right: 1px solid #e4e7ec; }
        h1 { font-size: 16px; margin: 0; padding: 16px; } h1 small { display: block; font-weight: 400; color: #667085; font-size: 12px; }
        nav a { display: block; padding: 12px 16px; border-top: 1px solid #e4e7ec; color: inherit; text-decoration: none; }
        nav a:hover, nav a:focus { background: #f3f6fd; } nav b { display: block; } nav span { color: #667085; font-size: 12px; overflow-wrap: anywhere; }
        iframe { width: 100%; height: 100%; border: 0; }
        @media (max-width: 700px) { body { grid-template-columns: 1fr; grid-template-rows: 40vh 60vh; } }
    </style>
</head>
<body>
<nav>
    <h1>E-mails de test <small>Copies gardées sur ce PC. Actualisez la page pour voir les nouveaux.</small></h1>
    @forelse ($emails as $email)
        <a href="/emails-test/{{ $email['id'] }}" target="apercu"><b>{{ $email['subject'] }}</b><span>{{ $email['to'] }} · {{ \Illuminate\Support\Carbon::parse($email['at'])->format('d/m H:i') }}</span></a>
    @empty
        <h1><small>Aucun e-mail pour l'instant. Passez une commande pour en voir un.</small></h1>
    @endforelse
</nav>
<iframe name="apercu" title="Aperçu de l'e-mail" @if ($emails) src="/emails-test/{{ $emails[0]['id'] }}" @endif></iframe>
</body>
</html>
