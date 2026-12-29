<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Access forbidden</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; background: #f3f6fb; color: #10214d; font: 16px/1.6 system-ui, sans-serif; }
        main { width: min(100%, 38rem); padding: clamp(1.5rem, 5vw, 3rem); border: 1px solid #d8e1f0; border-radius: 1.25rem; background: #fff; box-shadow: 0 20px 60px #10214d18; text-align: center; }
        .code { margin: 0; color: #2563eb; font-size: clamp(3rem, 12vw, 5rem); font-weight: 800; line-height: 1; }
        h1 { margin: 1rem 0 .5rem; font-size: clamp(1.35rem, 4vw, 1.8rem); }
        p { margin: .5rem 0 1.5rem; color: #5c6a83; }
        a { display: inline-flex; min-height: 2.75rem; align-items: center; justify-content: center; padding: .65rem 1rem; border-radius: .65rem; background: #2563eb; color: white; font-weight: 650; text-decoration: none; }
    </style>
</head>
<body>
<main>
    <p class="code">403</p>
    <h1>Forbidden</h1>
    <p>The web app you have attempted to reach has blocked your access. This admin area is restricted to authorized administrators.</p>
    <a href="{{ route('landing') }}">Return to home</a>
</main>
</body>
</html>
