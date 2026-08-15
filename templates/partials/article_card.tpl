<article class="article-card">
    <a class="article-card__media" href="/article/{$article.slug|escape:'url'}">
        <img src="{$article.image}" alt="{$article.title}" loading="lazy">
    </a>
    <h3 class="article-card__title">
        <a href="/article/{$article.slug|escape:'url'}">{$article.title}</a>
    </h3>
    <p class="article-card__date">{$article.published_at|date_format:"%B %e, %Y"}</p>
    <p class="article-card__excerpt">{$article.description|truncate:140:"..."}</p>
    <a class="article-card__more" href="/article/{$article.slug|escape:'url'}">Continue Reading</a>
</article>
