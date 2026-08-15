<article class="article-page">
    <header class="article-page__header">
        <h1>{$article.title}</h1>
        <p class="article-page__meta">
            <time datetime="{$article.published_at}">{$article.published_at|date_format:"%B %e, %Y"}</time>
            <span aria-hidden="true"> · </span>
            <span>{$article.views} views</span>
        </p>
        {if $article.categories|@count > 0}
            <ul class="article-page__categories">
                {foreach from=$article.categories item=cat}
                    <li><a href="/category/{$cat.slug|escape:'url'}">{$cat.name}</a></li>
                {/foreach}
            </ul>
        {/if}
    </header>

    <div class="article-page__cover">
        <img src="{$article.image}" alt="{$article.title}">
    </div>

    <p class="article-page__lead">{$article.description}</p>
    <div class="article-page__body">{$article.body|escape:'html'|nl2br nofilter}</div>
</article>

{if $related|@count > 0}
    <section class="related-section">
        <h2 class="related-section__title">Related articles</h2>
        <div class="article-grid">
            {foreach from=$related item=article}
                {include file='partials/article_card.tpl' article=$article}
            {/foreach}
        </div>
    </section>
{/if}
