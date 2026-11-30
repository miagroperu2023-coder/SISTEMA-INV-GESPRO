<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $sede->nombre }} — Catálogo</title>
    <meta property="og:title" content="{{ $sede->nombre }} — Catálogo">
    <meta property="og:description" content="Mira lo que tenemos disponible y consúltanos por WhatsApp.">
    @if ($portada)
        <meta property="og:image" content="{{ $portada->url }}">
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f5f6f8; }
        .no-scrollbar { scrollbar-width: none; -ms-overflow-style: none; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .prod-card { border-radius: 12px; overflow: hidden; background: #fff; cursor: pointer; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .prod-img { width: 100%; aspect-ratio: 4 / 5; object-fit: cover; background: #e9edf3; display: block; }
        .clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    </style>
    @livewireStyles
</head>
<body>
    <livewire:catalogo.lista :sede-id="$sede->id" />
    @livewireScripts
</body>
</html>