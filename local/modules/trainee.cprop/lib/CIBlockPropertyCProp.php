<?php
require_once __DIR__ . '/CPropTrait.php';
use \Bitrix\Main\Localization\Loc;

class CIBlockPropertyCProp
{
    use CPropTrait;

    public static function GetUserTypeDescription()
    {
        return array(
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'C',
            'DESCRIPTION' => Loc::getMessage('IEX_CPROP_DESC'),
            'GetPropertyFieldHtml' => array(__CLASS__,  'GetPropertyFieldHtml'),
            'ConvertToDB' => array(__CLASS__, 'ConvertToDB'),
            'ConvertFromDB' => array(__CLASS__,  'ConvertFromDB'),
            'GetSettingsHTML' => array(__CLASS__, 'GetSettingsHTML'),
            'PrepareSettings' => array(__CLASS__, 'PrepareUserSettings'),
            'GetLength' => array(__CLASS__, 'GetLength'),
            'GetPublicViewHTML' => array(__CLASS__, 'GetPublicViewHTML')
        );
    }

    //ДОБАВЛЕН ВЫЗОВ ОТРИСВКИ showHtml, переписан с учетом обзей функции buildEditForm, которая находится в трейте
    public static function GetPropertyFieldHtml($arProperty, $value, $strHTMLControlName)
    {
        if (!empty($arProperty['USER_TYPE_SETTINGS'])) {
            $arFields = self::prepareSetting($arProperty['USER_TYPE_SETTINGS']);
        } else {
            return '<span>' . Loc::getMessage('IEX_CPROP_ERROR_INCORRECT_SETTINGS') . '</span>';
        }

        $isMultiple = ($arProperty['MULTIPLE'] === 'Y');
        return self::buildEditForm($arFields, $isMultiple, $value, $strHTMLControlName);
    }


    public static function GetPublicViewHTML($arProperty, $value, $strHTMLControlName)
    {
        return $value;
    }

    //ПЕРЕПИСАНА С ИСПОЛЬЗОВАНИЕМ ОБЩЕй функции buildSettingsTable, которая сидит в трейте
    public static function GetSettingsHTML($arProperty, $strHTMLControlName, &$arPropertyFields)
    {
        $settingsTitle = Loc::getMessage('IEX_CPROP_SETTINGS_TITLE');

        $arPropertyFields = [
            'USER_TYPE_SETTINGS_TITLE' => $settingsTitle,
            'HIDE' => ['ROW_COUNT', 'COL_COUNT', 'DEFAULT_VALUE', 'SEARCHABLE', 'SMART_FILTER', 'WITH_DESCRIPTION', 'FILTRABLE', 'MULTIPLE_CNT', 'IS_REQUIRED'],
            'SET' => [
                'MULTIPLE_CNT' => 1,
                'SMART_FILTER' => 'N',
                'FILTRABLE' => 'N',
            ],
        ];

        $arSetting = self::prepareSetting($arProperty['USER_TYPE_SETTINGS']);
        return self::buildSettingsTable($strHTMLControlName['NAME'], $arSetting);
    }

    public static function PrepareUserSettings($arProperty)
    {
        $result = [];
        if(!empty($arProperty['USER_TYPE_SETTINGS'])){
            foreach ($arProperty['USER_TYPE_SETTINGS'] as $code => $value) {
                $result[$code] = $value;
            }
        }
        return $result;
    }

    public static function GetLength($arProperty, $arValue)
    {
        $arFields = self::prepareSetting(unserialize($arProperty['USER_TYPE_SETTINGS']));

        $result = false;
        foreach($arValue['VALUE'] as $code => $value){
            if($arFields[$code]['TYPE'] === 'file'){
                if(!empty($value['name']) || (!empty($value['OLD']) && empty($value['DEL']))){
                    $result = true;
                    break;
                }
            }
            else{
                if(!empty($value)){
                    $result = true;
                    break;
                }
            }
        }
        return $result;
    }

    //УПРОСТИЛИ с помощью двух функций prepareSetting, encodeValueToJson которые в трейте
    public static function ConvertToDB($arProperty, $arValue)
    {
        $arFields = self::prepareSetting($arProperty['USER_TYPE_SETTINGS']);

        foreach ($arValue['VALUE'] as $code => $value) {
            if ($arFields[$code]['TYPE'] === 'file') {
                $arValue['VALUE'][$code] = self::prepareFileToDB($value);
            }
        }

        $encoded = self::encodeValueToJson($arValue['VALUE']);

        if ($encoded !== '') {
            return ['VALUE' => $encoded];
        }

        return ['VALUE' => '', 'DESCRIPTION' => ''];
    }


    //УПРОСТИЛИ с помощью decodeValueFromJson, которая в трейте
    public static function ConvertFromDB($arProperty, $arValue)
    {
        $arValue['VALUE'] = self::decodeValueFromJson($arValue['VALUE']);
        return $arValue;
    }

    //Internals

    //Удалены функции showString, showFile, showFile, showTextarea, showHtml, showDate, showBindElement (перенесены в трейт)

    //showCss, showJs перенесены в трейт

    //showCssForSetting, showJsForSetting перенесены в трейт

     //Удалена функция prepareSetting, getOptionList (перенесена в трейт)

    private static function prepareFileToDB($arValue)
    {
        $result = false;

        if(!empty($arValue['DEL']) && $arValue['DEL'] === 'Y' && !empty($arValue['OLD'])){
            CFile::Delete($arValue['OLD']);
        }
        else if(!empty($arValue['OLD'])){
            $result = $arValue['OLD'];
        }
        else if(!empty($arValue['name'])){
            $result = CFile::SaveFile($arValue, 'vote');
        }

        return $result;
    }

    //Удалена функция getExtension (перенесенав трейт)





}