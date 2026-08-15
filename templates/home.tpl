{if $sections|@count == 0}
    <p class="empty-state">No published categories yet.</p>
{else}
    {foreach from=$sections item=section}
        <section class="category-section">
            <div class="category-section__head">
                <h2 class="category-section__title">{$section.category.name}</h2>
                <a class="category-section__all" href="/category/{$section.category.slug|escape:'url'}">View All</a>
            </div>
            <div class="article-grid">
                {foreach from=$section.articles item=article}
                    {include file='partials/article_card.tpl' article=$article}
                {/foreach}
            </div>
        </section>
    {/foreach}
{/if}
