<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>حدث خطأ مؤقت | صالون هيرلاين</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Tajawal', sans-serif; background: #FAF8F5; color: #211C18; margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
        .card { background: #fff; border: 1px solid rgba(194,158,109,0.3); border-radius: 28px; padding: 40px 28px; max-width: 460px; width: 100%; text-align: center; box-shadow: 0 18px 40px rgba(33,28,24,0.06); }
        .code { font-size: 64px; font-weight: 900; color: #C29E6D; line-height: 1; margin: 0 0 12px; }
        h1 { font-size: 22px; font-weight: 900; margin: 0 0 10px; }
        p { font-size: 14px; color: #6B6258; margin: 0 0 24px; line-height: 1.7; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 11px 22px; border-radius: 999px; text-decoration: none; font-size: 14px; font-weight: 700; transition: 0.2s; }
        .btn-primary { background: #C29E6D; color: #fff; }
        .btn-primary:hover { background: #A88454; }
    </style>
</head>
<body>
    <main class="card">
        <p class="code">500</p>
        <h1>حدث خطأ غير متوقع</h1>
        <p>نعتذر عن هذا الخلل المؤقت. يرجى المحاولة مرة أخرى بعد قليل أو العودة للصفحة الرئيسية.</p>
        <div class="actions">
            <a href="{{ url('/') }}" class="btn btn-primary">العودة للصفحة الرئيسية</a>
        </div>
    </main>
</body>
</html>
