<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dokumentfreigabe | Valola</title>
    <style>body{display:grid;min-height:100vh;margin:0;place-items:center;background:#f7f6f2;color:#28251d;font:16px/1.5 Inter,system-ui,sans-serif}.share{width:min(100% - 2rem,32rem);padding:2rem;border:1px solid #d4d1ca;border-radius:1rem;background:#fff;box-shadow:0 12px 32px rgb(40 37 29 / .12)}h1{margin:0 0 .5rem;font-size:1.5rem}.meta{margin-bottom:1.5rem;color:#7a7974}.button{display:inline-block;padding:.7rem 1rem;border:0;border-radius:.5rem;background:#01696f;color:#fff;font:inherit;font-weight:600;cursor:pointer}</style>
</head>
<body>
    <main class="share">
        <h1>Dokumentfreigabe</h1>
        <p class="meta">{{ $link->document->original_name }} · {{ number_format($link->document->file_size / 1024, 1, ',', '.') }} KB</p>
        <p>Dieser Link kann einmal verwendet werden und ist bis {{ $link->expires_at->format('d.m.Y H:i') }} gültig.</p>
        <form method="POST" action="{{ route('documents.share.consume', $token) }}">@csrf<button class="button" type="submit">Dokument herunterladen</button></form>
    </main>
</body>
</html>
