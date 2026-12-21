<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
/** @var array $arParams */
/** @var array $arResult */
global $APPLICATION;
$isEditMode = $APPLICATION->GetShowIncludeAreas() && ($_GET['bitrix_include_areas'] ?? '') === 'Y';
$curPage = $APPLICATION->GetCurPage(false);
?>

<div class="yd-app">
    <div class="yd-header">
        <div class="yd-header-nav">
            <?php if ($arResult['CURRENT_SUBDIR'] !== ''): ?>
                <?php
                $backUrl = $arResult['PARENT_SUBDIR'] !== ''
                    ? $curPage . '?dir=' . urlencode($arResult['PARENT_SUBDIR'])
                    : $curPage;
                ?>
                <a class="yd-back-btn" href="<?= htmlspecialcharsbx($backUrl) ?>" title="На уровень выше">←</a>
            <?php endif; ?>
            <h3 class="yd-title"><?= htmlspecialcharsbx($arResult['CURRENT_DIR_NAME']) ?></h3>
        </div>
    </div>

    <?php if (!$isEditMode): ?>
        <div class="yd-toolbar">
            <form method="POST" enctype="multipart/form-data" class="yd-inline-action">
                <?= bitrix_sessid_post() ?>
                <input type="hidden" name="action" value="upload">
                <label class="yd-btn yd-btn-upload">
                    <span>⬆</span>
                    <span>Загрузить</span>
                    <input type="file" name="upload_file" class="yd-hidden-file" onchange="this.form.submit()" required>
                </label>
            </form>

            <button type="button" class="yd-btn yd-btn-new-folder" onclick="ydOpenFolderModal()">
                <span>📁</span>
                <span>Новая папка</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if (empty($arResult['ITEMS'])): ?>
        <div class="yd-empty">В этой папке пока пусто. Загрузите файл или создайте каталог.</div>
    <?php else: ?>
        <div class="yd-table-wrap">
            <table class="yd-table">
                <thead>
                <tr>
                    <th>Файл / Папка</th>
                    <th>Изменён</th>
                    <th>Размер</th>
                    <th class="yd-right">Действия</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($arResult['ITEMS'] as $item): ?>
                    <tr>
                        <td>
                            <?php if ($item['IS_FILE']): ?>
                                <span class="yd-file-name">📄 <?= htmlspecialcharsbx($item['NAME']) ?></span>
                            <?php else: ?>
                                <a href="<?= htmlspecialcharsbx($curPage . '?dir=' . urlencode($item['SUB_PATH'])) ?>" class="yd-folder-link">
                                    📁 <?= htmlspecialcharsbx($item['NAME']) ?>
                                </a>
                            <?php endif; ?>
                        </td>
                        <td class="yd-date-cell"><?= htmlspecialcharsbx($item['MODIFIED']) ?></td>
                        <td class="yd-size-cell"><?= htmlspecialcharsbx($item['SIZE']) ?></td>
                        <td>
                            <div class="yd-actions-group">
                                <?php if ($item['IS_FILE']): ?>
                                    <a href="<?= htmlspecialcharsbx($item['DOWNLOAD_LINK']) ?>" class="yd-btn yd-btn-download" title="Скачать файл">⬇</a>
                                <?php endif; ?>

                                <?php if (!$isEditMode): ?>
                                    <button type="button"
                                            class="yd-btn yd-btn-edit"
                                            title="Переименовать"
                                            data-name="<?= htmlspecialcharsbx($item['NAME']) ?>"
                                            onclick="ydOpenRenameModal(this)">✎</button>

                                    <button type="button"
                                            class="yd-btn yd-btn-edit"
                                            title="Переместить"
                                            data-name="<?= htmlspecialcharsbx($item['NAME']) ?>"
                                            data-subpath="<?= htmlspecialcharsbx($item['SUB_PATH']) ?>"
                                            onclick="ydOpenMoveModal(this)">⇄</button>

                                    <form method="POST" onsubmit="return confirm('Удалить «<?= htmlspecialcharsbx($item['NAME']) ?>» безвозвратно?')">
                                        <?= bitrix_sessid_post() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="item_name" value="<?= htmlspecialcharsbx($item['NAME']) ?>">
                                        <button type="submit" class="yd-btn yd-btn-danger" title="Удалить">🗑</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <!-- Модальное окно создания папки -->
    <div id="yd-folder-modal" class="yd-modal-backdrop" onclick="if (event.target === this) ydCloseModals()">
        <div class="yd-modal-box">
            <div class="yd-modal-header">
                <h4>Создать папку</h4>
                <button type="button" class="yd-modal-close" onclick="ydCloseModals()">✕</button>
            </div>
            <form method="POST">
                <?= bitrix_sessid_post() ?>
                <input type="hidden" name="action" value="create_folder">
                <input type="text" id="yd-folder-input" name="folder_name" class="yd-modal-input" value="Новая папка" placeholder="Название папки" required>
                <div class="yd-modal-footer">
                    <button type="button" class="yd-btn yd-btn-cancel" onclick="ydCloseModals()">Отмена</button>
                    <button type="submit" class="yd-btn yd-btn-upload">Создать</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Модальное окно переименования -->
    <div id="yd-rename-modal" class="yd-modal-backdrop" onclick="if (event.target === this) ydCloseModals()">
        <div class="yd-modal-box">
            <div class="yd-modal-header">
                <h4>Переименовать</h4>
                <button type="button" class="yd-modal-close" onclick="ydCloseModals()">✕</button>
            </div>
            <form method="POST">
                <?= bitrix_sessid_post() ?>
                <input type="hidden" name="action" value="move">
                <input type="hidden" id="yd-rename-old-name" name="item_name" value="">
                <input type="hidden" name="target_dir" value="<?= htmlspecialcharsbx($arResult['CURRENT_SUBDIR']) ?>">

                <input type="text" id="yd-rename-new-name" name="new_name" class="yd-modal-input" required>

                <div class="yd-modal-footer">
                    <button type="button" class="yd-btn yd-btn-cancel" onclick="ydCloseModals()">Отмена</button>
                    <button type="submit" class="yd-btn yd-btn-upload">Сохранить</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Модальное окно перемещения -->
    <div id="yd-move-modal" class="yd-modal-backdrop" onclick="if (event.target === this) ydCloseModals()">
        <div class="yd-modal-box">
            <div class="yd-modal-header">
                <h4>Переместить «<span id="yd-move-title-name"></span>»</h4>
                <button type="button" class="yd-modal-close" onclick="ydCloseModals()">✕</button>
            </div>
            <form method="POST">
                <?= bitrix_sessid_post() ?>
                <input type="hidden" name="action" value="move">
                <input type="hidden" id="yd-move-old-name" name="item_name" value="">
                <input type="hidden" id="yd-move-new-name" name="new_name" value="">

                <label class="yd-modal-label">Выберите папку назначения:</label>
                <select id="yd-move-target-dir" name="target_dir" class="yd-modal-select">
                    <option value="">В корень (<?= htmlspecialcharsbx($arParams['BASE_FOLDER']) ?>)</option>
                    <?php foreach ($arResult['FOLDERS'] as $folderOption): ?>
                        <?php if ($folderOption !== ''): ?>
                            <option value="<?= htmlspecialcharsbx($folderOption) ?>">
                                /<?= htmlspecialcharsbx($folderOption) ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>

                <div class="yd-modal-footer">
                    <button type="button" class="yd-btn yd-btn-cancel" onclick="ydCloseModals()">Отмена</button>
                    <button type="submit" class="yd-btn yd-btn-upload">Переместить</button>
                </div>
            </form>
        </div>
    </div>
</div>
