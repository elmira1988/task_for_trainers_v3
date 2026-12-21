<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Application;
use Bitrix\Main\Config\Configuration;
use Arhitector\Yandex\Disk;

class CustomYandexDiskComponent extends CBitrixComponent
{
    public function onPrepareComponentParams($arParams): array
    {
        $folder = trim((string)($arParams['BASE_FOLDER'] ?? '/bitrix_test'));
        $arParams['BASE_FOLDER'] = '/' . trim($folder, '/');

        return $arParams;
    }

    public function executeComponent(): void
    {
        global $APPLICATION;

        // Получаем токен
        $config = Configuration::getValue('yandex_disk');
        $token = trim((string)($config['oauth_token'] ?? ''));

        // Получаем параметры Get запроса
        $request = Application::getInstance()->getContext()->getRequest();

        // Передаём данные о текущей и родительской папках в шаблон
        $subDir = trim((string)$request->getQuery('dir'), '/');
        $subDir = str_replace(['..', '\\'], '', $subDir);
        $currentPath = $this->arParams['BASE_FOLDER'] . ($subDir !== '' ? '/' . $subDir : '');

        $this->arResult['CURRENT_SUBDIR'] = $subDir;
        $this->arResult['CURRENT_PATH'] = $currentPath;
        $this->arResult['CURRENT_DIR_NAME'] = $subDir !== '' ? basename($subDir) : trim($this->arParams['BASE_FOLDER'], '/');

        $parentDir = dirname($subDir);
        $this->arResult['PARENT_SUBDIR'] = ($parentDir === '.' || $parentDir === '/') ? '' : $parentDir;

        $disk = new Disk($token);

        // Прямое скачивание файла с серверов Яндекса
        if ($request->getQuery('action') === 'download') {
            $fileName = basename((string)$request->getQuery('file'));
            if ($fileName !== '') {
                $resource = $disk->getResource($currentPath . '/' . $fileName);
                if ($resource->has() && $resource->isFile()) {
                    LocalRedirect($resource->getLink(), true);
                }
            }
        }

        // Обработка POST-действий (Create, Update, Delete)
        $this->handlePostActions($disk, $currentPath, $subDir);

        // Чтение содержимого текущей папки (Read)
        $folder = $disk->getResource($currentPath);
        $this->arResult['ITEMS'] = [];
        $this->arResult['FOLDERS'] = [''];

        foreach ($folder->items as $item) {
            $itemSubPath = ($subDir !== '' ? $subDir . '/' : '') . $item->name;

            if (!$item->isFile()) {
                $this->arResult['FOLDERS'][] = $itemSubPath;
            }

            $modifiedFormatted = '—';
            if (!empty($item->modified)) {
                $dt = new \DateTime((string)$item->modified);
                $dt->setTimezone(new \DateTimeZone(date_default_timezone_get() ?: 'Asia/Yekaterinburg'));
                $modifiedFormatted = $dt->format('d.m.Y H:i');
            }

            $this->arResult['ITEMS'][] = [
                'NAME' => $item->name,
                'IS_FILE' => $item->isFile(),
                'MODIFIED' => $modifiedFormatted,
                'SIZE' => $item->isFile() ? \CFile::FormatSize((float)$item->size) : '—',
                'DOWNLOAD_LINK' => $item->isFile() ? $APPLICATION->GetCurPage(false) . '?' . http_build_query([
                        'dir' => $subDir,
                        'action' => 'download',
                        'file' => $item->name,
                    ]) : '',
                'SUB_PATH' => $itemSubPath,
            ];
        }

        $this->includeComponentTemplate();
    }

    private function handlePostActions(Disk $disk, string $currentPath, string $subDir): void
    {
        global $APPLICATION;
        $request = Application::getInstance()->getContext()->getRequest();

        // Проверка типа запроса и CSRF
        if (!$request->isPost() || !check_bitrix_sessid()) {
            return;
        }

        //читается команда (upload, create_folder, move или delete), сохраняется адрес текущей открытой папки
        $action = (string)$request->getPost('action');
        $redirectUrl = $APPLICATION->GetCurPage(false) . ($subDir !== '' ? '?dir=' . urlencode($subDir) : '');

        if ($action === 'upload') {
            $file = $request->getFileList()->get('upload_file');
            if ($file && (int)$file['error'] === UPLOAD_ERR_OK) {
                $safeName = basename((string)$file['name']);
                $disk->getResource($currentPath . '/' . $safeName)->upload($file['tmp_name'], true);
            }
            LocalRedirect($redirectUrl);
        }

        if ($action === 'create_folder') {
            $folderName = basename(trim((string)$request->getPost('folder_name')));
            if ($folderName !== '') {
                $newFolder = $disk->getResource($currentPath . '/' . $folderName);
                if (!$newFolder->has()) {
                    $newFolder->create();
                }
            }
            LocalRedirect($redirectUrl);
        }

        // Перемещение и переименование
        if ($action === 'move') {
            $itemName = basename((string)$request->getPost('item_name'));
            $targetSubDir = trim((string)$request->getPost('target_dir'), '/');
            $targetSubDir = str_replace(['..', '\\'], '', $targetSubDir);
            $newName = basename(trim((string)$request->getPost('new_name')));

            if ($itemName !== '' && $newName !== '') {
                $fromPath = $currentPath . '/' . $itemName;
                $toFolder = $this->arParams['BASE_FOLDER'] . ($targetSubDir !== '' ? '/' . $targetSubDir : '');
                $toPath = $toFolder . '/' . $newName;

                if ($fromPath !== $toPath) {
                    $disk->getResource($fromPath)->move($toPath, true);
                }
            }
            LocalRedirect($redirectUrl);
        }

        if ($action === 'delete') {
            $itemName = basename((string)$request->getPost('item_name'));
            if ($itemName !== '') {
                $resource = $disk->getResource($currentPath . '/' . $itemName);
                if ($resource->has()) {
                    $resource->delete(true);
                }
            }
            LocalRedirect($redirectUrl);
        }
    }
}
