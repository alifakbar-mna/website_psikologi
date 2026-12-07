<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>
        @yield('title', 'Permintaan tidak dapat diproses')
        · Case Management System
    </title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            background: #f6f8f5;
            color: #334155;
            font-family: system-ui, sans-serif;
        }

        main {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border: 1px solid #fecdd3;
            border-radius: 20px;
            padding: 28px;
        }

        small {
            color: #be123c;
            font-weight: 700;
        }

        h1 {
            font-size: 22px;
            margin: 12px 0;
        }

        p {
            font-size: 14px;
            line-height: 1.7;
        }

        a {
            display: inline-block;
            margin-top: 12px;
            padding: 12px 18px;
            border-radius: 12px;
            background: #4a6b5d;
            color: white;
            text-decoration: none;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <main role="alert">
        <small>Kesalahan @yield('code')</small>

        <h1>
            @yield('title', 'Permintaan tidak dapat diproses')
        </h1>

        <p>
            @yield('message', 'Silakan kembali dan coba lagi.')
        </p>

        <a href="{{ url('/') }}">
            Kembali ke aplikasi
        </a>
    </main>
</body>
</html>