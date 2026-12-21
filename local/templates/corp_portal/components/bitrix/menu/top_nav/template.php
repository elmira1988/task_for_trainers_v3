<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (empty($arResult)) {
    return;
}
?>
<ul class="top-menu">
    <?php foreach ($arResult as $item): ?>
        <?php if ($item['PERMISSION'] <= 'D') continue; ?>
        <li>
            <a href="<?= htmlspecialcharsbx($item['LINK']) ?>"
               class="top-menu__link <?= $item['SELECTED'] ? 'top-menu__link--active' : '' ?>">
                <?= htmlspecialcharsbx($item['TEXT']) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
