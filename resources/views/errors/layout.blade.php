{{--
    Error pages. Everything is inline on purpose: they must still show when the database, the built
    assets or the settings are the thing that failed. Only the picture is a file, and it may be missing.
--}}
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, follow">
    <title>@yield('title') | WebApp Bắc Ninh</title>
    <link rel="icon" type="image/svg+xml" href="/images/favicon.svg">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            display: grid;
            place-items: center;
            min-height: 100vh;
            min-height: 100svh;
            padding: 2rem 1.5rem;
            background: radial-gradient(45% 60% at 78% 45%, rgba(42, 143, 152, .34), transparent 100%), #071519;
            color: #b9c7c9;
            font-family: 'Roboto Variable', Roboto, 'Segoe UI', Arial, sans-serif;
            line-height: 1.6;
        }
        main { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); align-items: center; gap: 3rem; width: min(100%, 62rem); }
        .brand { display: inline-block; margin-bottom: 2.5rem; color: #fff; font-size: 1.05rem; font-weight: 800; text-decoration: none; }
        .code { color: #f7b500; font-size: 1.1rem; font-weight: 700; }
        h1 { margin: .4rem 0 .9rem; color: #fff; font-size: clamp(1.9rem, 5vw, 3.1rem); letter-spacing: -.03em; line-height: 1.15; text-wrap: balance; }
        p { max-width: 30rem; font-size: 1.1rem; }
        .button {
            display: inline-block;
            margin-top: 1.9rem;
            padding: .95rem 1.6rem;
            border-radius: .6rem;
            background: #f7b500;
            color: #071519;
            font-weight: 700;
            text-decoration: none;
        }
        .button:hover { background: #ffc62b; }
        a:focus-visible { outline: 3px solid #f7b500; outline-offset: 4px; }
        img { display: block; width: min(100%, 24rem); height: auto; margin-inline: auto; filter: drop-shadow(0 1.75rem 1.75rem rgba(0, 0, 0, .45)); }

        @media (max-width: 800px) {
            main { grid-template-columns: minmax(0, 1fr); gap: 1.5rem; }
            .brand { margin-bottom: 1.75rem; }
            img { order: -1; width: min(58vw, 34vh); margin-inline: 0; }
        }
    </style>
</head>
<body>
    <main>
        <div>
            <a class="brand" href="/">WEBAPP BẮC NINH</a>
            <div class="code">Lỗi @yield('code')</div>
            <h1>@yield('heading')</h1>
            <p>@yield('message')</p>
            <a class="button" href="@yield('action-url', '/')">@yield('action', 'Quay về trang chủ')</a>
        </div>
        <img src="/images/objects/dien-thoai-ban.webp" alt="" width="720" height="720" onerror="this.remove()">
    </main>
</body>
</html>
