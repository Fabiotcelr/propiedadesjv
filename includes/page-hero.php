<?php
/**
 * Hero de páginas internas.
 * Variables: $heroTitle, $heroSubtitle (opc.), $heroEyebrow (opc.), $heroBreadcrumb (opc. array de ['label','href'?])
 */
$heroSubtitle = $heroSubtitle ?? '';
$heroEyebrow = $heroEyebrow ?? '';
$heroBreadcrumb = $heroBreadcrumb ?? [];
$heroWide = !empty($heroWide);
?>
<section class="page-hero<?= $heroWide ? ' page-hero--wide' : '' ?>">
    <div class="page-hero__pattern" aria-hidden="true"></div>
    <div class="page-hero__glow" aria-hidden="true"></div>
    <div class="container page-hero__inner">
        <?php if ($heroBreadcrumb !== []): ?>
            <nav class="page-hero__breadcrumb" aria-label="Miga de pan">
                <?php foreach ($heroBreadcrumb as $i => $crumb):
                    $isLast = $i === count($heroBreadcrumb) - 1;
                    if (!$isLast && !empty($crumb['href'])): ?>
                        <a href="<?= e($crumb['href']) ?>"><?= e($crumb['label']) ?></a>
                        <span class="page-hero__breadcrumb-sep" aria-hidden="true">/</span>
                    <?php else: ?>
                        <span<?= $isLast ? ' aria-current="page"' : '' ?>><?= e($crumb['label']) ?></span>
                    <?php endif;
                endforeach; ?>
            </nav>
        <?php endif; ?>
        <div class="page-hero__title-wrap">
            <span class="page-hero__accent-line" aria-hidden="true"></span>
            <div class="page-hero__content">
                <?php if ($heroEyebrow !== ''): ?>
                    <p class="page-hero__eyebrow"><?= e($heroEyebrow) ?></p>
                <?php endif; ?>
                <h1><?= e($heroTitle) ?></h1>
                <?php if ($heroSubtitle !== ''): ?>
                    <p class="page-hero__sub"><?= e($heroSubtitle) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
