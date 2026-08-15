<section class="category-page">
    <header class="category-page__header">
        <h1>{$category.name}</h1>
        <p class="category-page__description">{$category.description}</p>
    </header>

    <div class="sort-bar">
        <span class="sort-bar__label">Sort by:</span>
        <a class="sort-bar__link{if $sort == 'published_at'} is-active{/if}"
           href="/category/{$category.slug|escape:'url'}?sort=published_at&amp;order=desc">Date</a>
        <a class="sort-bar__link{if $sort == 'views'} is-active{/if}"
           href="/category/{$category.slug|escape:'url'}?sort=views&amp;order=desc">Views</a>
    </div>

    {if $articles|@count == 0}
        <p class="empty-state">No articles in this category.</p>
    {else}
        <div class="article-grid">
            {foreach from=$articles item=article}
                {include file='partials/article_card.tpl' article=$article}
            {/foreach}
        </div>
    {/if}

    {if $total_pages > 1}
        <nav class="pagination" aria-label="Pagination">
            {if $page > 1}
                <a class="pagination__link"
                   href="/category/{$category.slug|escape:'url'}?sort={$sort|escape:'url'}&amp;order={$order|escape:'url'}&amp;page={$page-1}">Previous</a>
            {/if}
            <span class="pagination__status">Page {$page} of {$total_pages}</span>
            {if $page < $total_pages}
                <a class="pagination__link"
                   href="/category/{$category.slug|escape:'url'}?sort={$sort|escape:'url'}&amp;order={$order|escape:'url'}&amp;page={$page+1}">Next</a>
            {/if}
        </nav>
    {/if}
</section>
