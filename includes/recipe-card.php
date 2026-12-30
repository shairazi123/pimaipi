<?php
/** Kad resepi boleh guna semula. Diperlukan: $cardRecipe */
$cardTotal = recipe_total_minutes($cardRecipe);
$cardAvg = rating_avg($cardRecipe);
$cardCatColor = $cardRecipe['category_color'] ?? '#C2410C';
?>
<article class="recipe-card">
    <a class="recipe-card-media" href="<?= url('resepi/' . $cardRecipe['slug']) ?>" aria-label="<?= e($cardRecipe['title']) ?>">
        <img src="<?= e(recipe_img($cardRecipe)) ?>" alt="<?= e($cardRecipe['title']) ?>" loading="lazy" width="640" height="480">
        <div class="recipe-card-badges">
            <?php if (!empty($cardRecipe['category_name'])): ?>
                <span class="cat-pill" style="color: <?= e($cardCatColor) ?>"><?= e($cardRecipe['category_icon'] ?? '') ?> <?= e($cardRecipe['category_name']) ?></span>
            <?php endif; ?>
            <?php if (($cardRecipe['source'] ?? '') === 'ai'): ?>
                <span class="badge-ai"><?= icon('sparkles', 'icon-xs') ?> AI</span>
            <?php endif; ?>
        </div>
    </a>
    <div class="recipe-card-body">
        <h3><a href="<?= url('resepi/' . $cardRecipe['slug']) ?>"><?= e($cardRecipe['title']) ?></a></h3>
        <p><?= e($cardRecipe['excerpt']) ?></p>
        <div class="recipe-card-meta">
            <span><?= icon('clock', 'icon-xs') ?> <?= e(format_minutes($cardTotal)) ?></span>
            <span class="meta-dot" aria-hidden="true"></span>
            <span><?= icon('users', 'icon-xs') ?> <?= (int) $cardRecipe['servings'] ?> hidangan</span>
            <?php if ($cardAvg > 0): ?>
                <span class="meta-dot" aria-hidden="true"></span>
                <span><?= stars_html($cardAvg, (int) $cardRecipe['rating_count']) ?></span>
            <?php endif; ?>
        </div>
    </div>
</article>
