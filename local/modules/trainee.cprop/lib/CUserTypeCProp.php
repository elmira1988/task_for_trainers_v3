<?php
require_once __DIR__ . '/CPropTrait.php';
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UserField\Types\StringType;

Loc::loadMessages(__DIR__ . '/CIBlockPropertyCProp.php');


class CUserTypeCProp extends StringType
{
    use CPropTrait;
    public static function GetUserTypeDescription(): array
    {
        /*
        file_put_contents(
            $_SERVER['DOCUMENT_ROOT'] . '/upload/uf_event.log',
            date('H:i:s') . ' — Сработало OnUserTypeBuildList на странице: ' . ($_SERVER['REQUEST_URI'] ?? '') . "\n",
            FILE_APPEND
        );
        */
        return [
            'USER_TYPE_ID' => 'cprop',
            'CLASS_NAME' => __CLASS__,
            'DESCRIPTION' => 'Комплексное свойство',
            'BASE_TYPE' => \CUserTypeManager::BASE_TYPE_STRING,
        ];
    }

    /**
     * Подготовка и сохранение настроек состава подполей (через метод из трейта)
     */
    public static function PrepareSettings(array $userField): array
    {
        $rawFields = $userField['SETTINGS']['FIELDS'] ?? [];
        return [
            'FIELDS' => is_array($rawFields) ? self::prepareSetting($rawFields) : [],
        ];
    }

    /**
     * @param $userField
     * @param array|null $additionalParameters
     * @param $varsFromForm
     * @return string
     *
     * формирует готовую HTML-таблицу конструктора подполей (вместе со стилями и JS) для админки Битрикса
     */
    public static function renderSettings($userField, ?array $additionalParameters, $varsFromForm): string
    {
        $inputName = ($additionalParameters['NAME'] ?? 'SETTINGS') . '[FIELDS]';
        $arSetting = $userField['SETTINGS']['FIELDS'] ?? [];

        return self::buildSettingsTable($inputName, is_array($arSetting) ? $arSetting : []);
    }

    public static function renderEditForm(array $userField, ?array $additionalParameters): string
    {
        $arFields = $userField['SETTINGS']['FIELDS'] ?? [];
        if (empty($arFields) || !is_array($arFields)) {
            return '<span>' . Loc::getMessage('IEX_CPROP_ERROR_INCORRECT_SETTINGS') . '</span>';
        }

        $rawValue = $additionalParameters['VALUE'] ?? [];
        if (is_string($rawValue) && $rawValue !== '') {
            $decoded = json_decode($rawValue, true);
            $rawValue = is_array($decoded) ? $decoded : [];
        }

        $fieldName = $additionalParameters['NAME'] ?? $userField['FIELD_NAME'];
        $value = ['VALUE' => is_array($rawValue) ? $rawValue : []];
        $strHTMLControlName = ['VALUE' => $fieldName . '_DATA'];
        $isMultiple = (($userField['MULTIPLE'] ?? 'N') === 'Y');

        $html = '<input type="hidden" name="' . $fieldName . '" value="1">';
        $html .= self::buildEditForm($arFields, $isMultiple, $value, $strHTMLControlName);

        return $html;
    }



    /**
     * Обработка файлов и упаковка массива подполей в JSON перед записью в БД
     */
    public static function onBeforeSave(array $userField, $value)
    {
        $fieldName = $userField['FIELD_NAME'];
        $dataKey = $fieldName . '_DATA';

        if (isset($_POST[$dataKey]) && is_array($_POST[$dataKey])) {
            $value = $_POST[$dataKey];
        } elseif (is_string($value) && $value !== '') {
            // Если передали уже готовый JSON программно (например, из сидера через ORM)
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $value;
            }
        }

        if (!is_array($value)) {
            return '';
        }

        $fields = $userField['SETTINGS']['FIELDS'] ?? [];

        foreach ($fields as $code => $arItem) {
            if ($arItem['TYPE'] === 'file') {
                if (!empty($value[$code]['DEL']) && $value[$code]['DEL'] === 'Y') {
                    if (!empty($value[$code]['OLD'])) {
                        \CFile::Delete((int)$value[$code]['OLD']);
                    }
                    $value[$code] = '';
                    continue;
                }

                if (!empty($_FILES[$dataKey]['name'][$code])) {
                    $arFile = [
                        'name' => $_FILES[$dataKey]['name'][$code],
                        'type' => $_FILES[$dataKey]['type'][$code],
                        'tmp_name' => $_FILES[$dataKey]['tmp_name'][$code],
                        'error' => $_FILES[$dataKey]['error'][$code],
                        'size' => $_FILES[$dataKey]['size'][$code],
                        'MODULE_ID' => 'trainee.cprop',
                    ];
                    $fileId = \CFile::SaveFile($arFile, 'trainee.cprop');
                    $value[$code] = $fileId ?: '';
                } elseif (!empty($value[$code]['OLD'])) {
                    $value[$code] = (int)$value[$code]['OLD'];
                } else {
                    $value[$code] = '';
                }
            }
        }

        return self::encodeValueToJson($value);
    }


    /**
     * Распаковка JSON-строки обратно в массив при чтении из БД
     */
    public static function onAfterFetch(array $userField, array $fetched)
    {
        return self::decodeValueFromJson($fetched['VALUE'] ?? '');
    }


    public static function renderAdminListView(array $userField, ?array $additionalParameters): string
    {
        $rawValue = (string)($additionalParameters['VALUE'] ?? '');
        if ($rawValue === '') {
            return '&nbsp;';
        }

        $data = json_decode(htmlspecialcharsback($rawValue), true);
        if (!is_array($data)) {
            return htmlspecialcharsbx($rawValue);
        }

        $fields = $userField['SETTINGS']['FIELDS'] ?? [];
        $lines = [];

        foreach ($fields as $code => $arItem) {
            if (!empty($data[$code])) {
                $title = htmlspecialcharsbx($arItem['TITLE'] ?? $code);
                $val = strip_tags((string)$data[$code]);
                $lines[] = "<b>{$title}:</b> " . htmlspecialcharsbx($val);
            }
        }

        return $lines ? implode('<br>', $lines) : '&nbsp;';
    }

}
