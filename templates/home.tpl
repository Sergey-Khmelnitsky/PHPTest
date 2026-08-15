<section class="bootstrap-status">
    <h1>Каркас приложения готов</h1>
    <p>
        Smarty и роутер работают.
        {if $db_ok}
            <span class="ok">{$db_message}</span>
        {else}
            <span class="fail">{$db_message}</span>
        {/if}
    </p>
    <ul>
        <li><a href="/">/</a> — главная (stub)</li>
        <li><a href="/category/php">/category/php</a> — категория (stub)</li>
        <li><a href="/article/singleton-only-article">/article/singleton-only-article</a> — статья (stub)</li>
    </ul>
</section>
