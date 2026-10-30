<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — Valola</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app-main.css'])
</head>
<body>
    <main style="width:min(100% - 2rem,70rem);margin:0 auto;padding:var(--space-10) 0 var(--space-16)">
        <a href="{{ route('home') }}" class="btn btn-secondary btn-sm" style="margin-bottom:var(--space-8)">{{ __('shared.legal_back') }}</a>
        <h1 style="font-size:var(--text-2xl);margin-bottom:var(--space-8)">{{ $title }}</h1>
        <div class="card" style="padding:var(--space-6)">
            <div class="itrk-legaltext" data-itrk-legaltext-url="{{ $legalTextUrl }}"></div>
        </div>
    </main>
    <script src="https://www.it-recht-kanzlei.de/js/itrk-legaltext.js"></script>
</body>
</html>
