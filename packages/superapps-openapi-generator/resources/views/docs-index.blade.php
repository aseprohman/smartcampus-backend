<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} - Docs</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f7f8fa; color: #111827; }
        .wrap { max-width: 960px; margin: 0 auto; padding: 48px 24px; }
        h1 { margin: 0 0 12px; font-size: 32px; }
        p { margin: 0 0 24px; color: #4b5563; }
        ul { list-style: none; padding: 0; margin: 0; display: grid; gap: 12px; }
        a { display: block; padding: 16px 18px; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; color: #111827; text-decoration: none; }
        a:hover { border-color: #cbd5e1; background: #f8fafc; }
        .empty { padding: 18px; background: #fff; border: 1px dashed #d1d5db; border-radius: 12px; color: #6b7280; }
        .meta { font-size: 13px; color: #6b7280; margin-top: 4px; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>{{ $title }}</h1>
    <p>Pilih modul yang dokumentasi OpenAPI-nya sudah tersedia.</p>

    @if ($modules === [])
        <div class="empty">Belum ada file OpenAPI yang tersedia di output docs.</div>
    @else
        <ul>
            @foreach ($modules as $module)
                <li>
                    <a href="{{ rtrim($docsPrefix, '/') . '/' . $module['slug'] }}">
                        <div>{{ $module['name'] }}</div>
                        <div class="meta">{{ $module['slug'] }}</div>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
</body>
</html>
