<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$page_title|default:'Blogy.'}</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <header class="site-header">
        <div class="site-header__inner">
            <a class="brand" href="/">Blogy.</a>
        </div>
    </header>

    <main class="site-main">
        {include file=$content_template}
    </main>

    <footer class="site-footer">
        <p>Copyright &copy; {$smarty.now|date_format:"%Y"}. All Rights Reserved.</p>
    </footer>
</body>
</html>
