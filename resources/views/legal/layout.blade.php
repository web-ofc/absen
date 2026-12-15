<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Haadhir</title>
    <style>
        :root { --navy:#0F1E46; --text:#1F2937; --muted:#6B7280; --line:#E5E7EB; --bg:#F8FAFC; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: Poppins, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
               color:var(--text); background:var(--bg); line-height:1.65; }
        header { background:var(--navy); color:#fff; padding:28px 20px 24px; }
        header h1 { margin:0; font-size:22px; font-weight:800; }
        header p { margin:6px 0 0; color:#BFDBFE; font-size:14px; }
        main { max-width:760px; margin:0 auto; padding:20px 20px 48px; }
        section { background:#fff; border:1px solid var(--line); border-radius:16px; padding:18px 20px; margin-bottom:14px; }
        h2 { font-size:16px; margin:0 0 8px; font-weight:800; }
        p, li { font-size:14.5px; }
        ul { padding-left:20px; margin:6px 0; }
        .muted { color:var(--muted); font-size:13px; }
        a { color:#2563EB; }
    </style>
</head>
<body>
<header>
    <h1>@yield('title')</h1>
    <p>Aplikasi Haadhir oleh Kandias · Berlaku sejak @yield('effective')</p>
</header>
<main>
    @yield('content')
    <p class="muted">Pertanyaan tentang dokumen ini? Hubungi kami di
        <a href="mailto:kronodevops@gmail.com">kronodevops@gmail.com</a>.</p>
</main>
</body>
</html>
