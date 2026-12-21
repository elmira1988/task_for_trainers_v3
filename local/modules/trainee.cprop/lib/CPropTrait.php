<?php
use Bitrix\Main\Localization\Loc;
trait CPropTrait
{
    private static $showedCss = false;
    private static $showedJs = false;
    private static function prepareSetting($arSetting)
    {
        $arResult = [];

        foreach ($arSetting as $key => $value) {
            if (strstr($key, '_TITLE') !== false) {
                $code = str_replace('_TITLE', '', $key);
                $arResult[$code]['TITLE'] = $value;
            } else if (strstr($key, '_SORT') !== false) {
                $code = str_replace('_SORT', '', $key);
                $arResult[$code]['SORT'] = $value;
            } else if (strstr($key, '_TYPE') !== false) {
                $code = str_replace('_TYPE', '', $key);
                $arResult[$code]['TYPE'] = $value;
            }
        }

        if (!function_exists('cmp')) {
            function cmp($a, $b)
            {
                if ($a['SORT'] == $b['SORT']) {
                    return 0;
                }
                return ($a['SORT'] < $b['SORT']) ? -1 : 1;
            }
        }

        uasort($arResult, 'cmp');

        return $arResult;
    }

    private static function showCssForSetting()
    {
        if(!self::$showedCss) {
            self::$showedCss = true;
            ?>
            <style>
                .many-fields-table {margin: 0 auto; /*display: inline;*/}
                .mf-setting-title td {text-align: center!important; border-bottom: unset!important;}
                .many-fields-table td {text-align: center;}
                .many-fields-table > input, .many-fields-table > select{width: 90%!important;}
                .inp-sort{text-align: center;}
                .inp-type{min-width: 125px;}
            </style>
            <?
        }
    }


    private static function showJsForSetting($inputName)
    {
        ?>
        <script>
            function addNewRows() {
                var table = document.getElementById('many-fields-table');
                if (!table) return;

                var tr = document.createElement('tr');
                tr.setAttribute('valign', 'top');
                tr.innerHTML =
                    '<td><input type="text" class="inp-code" size="20"></td>' +
                    '<td><input type="text" class="inp-title" size="35"></td>' +
                    '<td><input type="text" class="inp-sort" size="5" value="500"></td>' +
                    '<td><select class="inp-type"><?=self::getOptionList()?></select></td>';
                table.appendChild(tr);
            }

            document.addEventListener('change', function (e) {
                if (!e.target || !e.target.classList.contains('inp-code')) return;

                var code = e.target.value.trim();
                var tr = e.target.closest('tr');
                var titleInput = tr.querySelector('input.inp-title');
                var sortInput = tr.querySelector('input.inp-sort');
                var typeSelect = tr.querySelector('select.inp-type');

                if (code.length <= 0) {
                    titleInput.removeAttribute('name');
                    sortInput.removeAttribute('name');
                    typeSelect.removeAttribute('name');
                } else {
                    titleInput.setAttribute('name', '<?=$inputName?>[' + code + '_TITLE]');
                    sortInput.setAttribute('name', '<?=$inputName?>[' + code + '_SORT]');
                    typeSelect.setAttribute('name', '<?=$inputName?>[' + code + '_TYPE]');
                }
            });

            document.addEventListener('input', function (e) {
                if (!e.target || !e.target.classList.contains('inp-sort')) return;
                e.target.value = e.target.value.replace(/[^0-9]/gim, '');
            });
        </script>
        <?
    }

    private static function buildSettingsTable(string $inputName, array $arSetting): string
    {
        $btnAdd = Loc::getMessage('IEX_CPROP_SETTING_BTN_ADD');

        self::showJsForSetting($inputName);
        self::showCssForSetting();

        $result = '<tr><td colspan="2" align="center">
            <table id="many-fields-table" class="many-fields-table internal">        
                <tr valign="top" class="heading mf-setting-title">
                   <td>XML_ID</td>
                   <td>' . Loc::getMessage('IEX_CPROP_SETTING_FIELD_TITLE') . '</td>
                   <td>' . Loc::getMessage('IEX_CPROP_SETTING_FIELD_SORT') . '</td>
                   <td>' . Loc::getMessage('IEX_CPROP_SETTING_FIELD_TYPE') . '</td>
                </tr>';

        if (!empty($arSetting)) {
            foreach ($arSetting as $code => $arItem) {
                $result .= '
                       <tr valign="top">
                           <td><input type="text" class="inp-code" size="20" value="' . $code . '"></td>
                           <td><input type="text" class="inp-title" size="35" name="' . $inputName . '[' . $code . '_TITLE]" value="' . $arItem['TITLE'] . '"></td>
                           <td><input type="text" class="inp-sort" size="5" name="' . $inputName . '[' . $code . '_SORT]" value="' . $arItem['SORT'] . '"></td>
                           <td>
                                <select class="inp-type" name="' . $inputName . '[' . $code . '_TYPE]">
                                    ' . self::getOptionList($arItem['TYPE']) . '
                                </select>                        
                           </td>
                       </tr>';
            }
        }

        $result .= '
               <tr valign="top">
                    <td><input type="text" class="inp-code" size="20"></td>
                    <td><input type="text" class="inp-title" size="35"></td>
                    <td><input type="text" class="inp-sort" size="5" value="500"></td>
                    <td>
                        <select class="inp-type"> ' . self::getOptionList() . '</select>                        
                    </td>
               </tr>
             </table>   
                
                <tr>
                    <td colspan="2" style="text-align: center;">
                        <input type="button" value="' . $btnAdd . '" onclick="addNewRows()">
                    </td>
                </tr>
                </td></tr>';

        return $result;
    }

    private static function buildEditForm(array $arFields, bool $isMultiple, array $value, array $strHTMLControlName): string
    {
        $hideText = Loc::getMessage('IEX_CPROP_HIDE_TEXT');
        $clearText = Loc::getMessage('IEX_CPROP_CLEAR_TEXT');

        self::showCss();
        self::showJs();

        $result = '<div class="mf-gray"><a class="cl mf-toggle">' . $hideText . '</a>';
        if ($isMultiple) {
            $result .= ' | <a class="cl mf-delete">' . $clearText . '</a>';
        }
        $result .= '</div>';
        $result .= '<table class="mf-fields-list active">';

        foreach ($arFields as $code => $arItem) {
            if ($arItem['TYPE'] === 'string') {
                $result .= self::showString($code, $arItem['TITLE'], $value, $strHTMLControlName);
            } elseif ($arItem['TYPE'] === 'file') {
                $result .= self::showFile($code, $arItem['TITLE'], $value, $strHTMLControlName);
            } elseif ($arItem['TYPE'] === 'text') {
                $result .= self::showTextarea($code, $arItem['TITLE'], $value, $strHTMLControlName);
            } elseif ($arItem['TYPE'] === 'date') {
                $result .= self::showDate($code, $arItem['TITLE'], $value, $strHTMLControlName);
            } elseif ($arItem['TYPE'] === 'element') {
                $result .= self::showBindElement($code, $arItem['TITLE'], $value, $strHTMLControlName);
            } elseif ($arItem['TYPE'] === 'html') {
                $result .= self::showHtml($code, $arItem['TITLE'], $value, $strHTMLControlName);
            }
        }

        $result .= '</table>';

        return $result;
    }

    //ВНЕСЕНЫ ПРАВКИ! Добавлен новый пункт HTML-редактор
    private static function getOptionList($selected = 'string')
    {
        $result = '';
        $arOption = [
            'string' => Loc::getMessage('IEX_CPROP_FIELD_TYPE_STRING'),
            'file' => Loc::getMessage('IEX_CPROP_FIELD_TYPE_FILE'),
            'text' => Loc::getMessage('IEX_CPROP_FIELD_TYPE_TEXT'),
            'date' => Loc::getMessage('IEX_CPROP_FIELD_TYPE_DATE'),
            'element' => Loc::getMessage('IEX_CPROP_FIELD_TYPE_ELEMENT'),
            'html' => Loc::getMessage('IEX_CPROP_FIELD_TYPE_HTML'),
        ];

        foreach ($arOption as $code => $name){
            $s = '';
            if($code === $selected){
                $s = 'selected';
            }

            $result .= '<option value="'.$code.'" '.$s.'>'.$name.'</option>';
        }

        return $result;
    }

    private static function showString($code, $title, $arValue, $strHTMLControlName)
    {
        $result = '';

        $v = !empty($arValue['VALUE'][$code]) ? $arValue['VALUE'][$code] : '';
        $result .= '<tr>
                    <td align="right">'.$title.': </td>
                    <td><input type="text" value="'.$v.'" name="'.$strHTMLControlName['VALUE'].'['.$code.']"/></td>
                </tr>';

        return $result;
    }

    private static function showFile($code, $title, $arValue, $strHTMLControlName)
    {
        $result = '';

        if(!empty($arValue['VALUE'][$code]) && !is_array($arValue['VALUE'][$code])){
            $fileId = $arValue['VALUE'][$code];
        }
        else if(!empty($arValue['VALUE'][$code]['OLD'])){
            $fileId = $arValue['VALUE'][$code]['OLD'];
        }
        else{
            $fileId = '';
        }

        if(!empty($fileId))
        {
            $arPicture = CFile::GetByID($fileId)->Fetch();
            if($arPicture)
            {
                $strImageStorePath = COption::GetOptionString('main', 'upload_dir', 'upload');
                $sImagePath = '/'.$strImageStorePath.'/'.$arPicture['SUBDIR'].'/'.$arPicture['FILE_NAME'];
                $fileType = self::getExtension($sImagePath);

                if(in_array($fileType, ['png', 'jpg', 'jpeg', 'gif'])){
                    $content = '<img src="'.$sImagePath.'">';
                }
                else{
                    $content = '<div class="mf-file-name">'.$arPicture['FILE_NAME'].'</div>';
                }

                $result = '<tr>
                        <td align="right" valign="top">'.$title.': </td>
                        <td>
                            <table class="mf-img-table">
                                <tr>
                                    <td>'.$content.'<br>
                                        <div>
                                            <label><input name="'.$strHTMLControlName['VALUE'].'['.$code.'][DEL]" value="Y" type="checkbox"> '. Loc::getMessage("IEX_CPROP_FILE_DELETE") . '</label>
                                            <input name="'.$strHTMLControlName['VALUE'].'['.$code.'][OLD]" value="'.$fileId.'" type="hidden">
                                        </div>
                                    </td>
                                </tr>
                            </table>                      
                        </td>
                    </tr>';
            }
        }
        else{
            $result .= '<tr>
                    <td align="right">'.$title.': </td>
                    <td><input type="file" value="" name="'.$strHTMLControlName['VALUE'].'['.$code.']"/></td>
                </tr>';
        }

        return $result;
    }

    public static function showTextarea($code, $title, $arValue, $strHTMLControlName)
    {
        $result = '';

        $v = !empty($arValue['VALUE'][$code]) ? $arValue['VALUE'][$code] : '';
        $result .= '<tr>
                    <td align="right" valign="top">'.$title.': </td>
                    <td><textarea rows="8" name="'.$strHTMLControlName['VALUE'].'['.$code.']">'.$v.'</textarea></td>
                </tr>';

        return $result;
    }

    //ДОБАВЛЕНА НОВАЯ ФУНКЦИЯ ДЛЯ ОТОБРАЖЕНИЯ HTML-редактора
    public static function showHtml($code, $title, $arValue, $strHTMLControlName)
    {
        $result = '';
        $v = !empty($arValue['VALUE'][$code]) ? $arValue['VALUE'][$code] : '';

        $inputName = $strHTMLControlName['VALUE'] . '[' . $code . ']';
        $editorId = preg_replace('/[\[\]]/i', '_', $inputName);

        //включает буферизацию вывода: всё, что дальше будет выводиться на экран (echo), записывается в оперативную память, а не отправляется сразу в браузер.
        ob_start();

        //подключает системный модуль «Управление структурой», в котором находится класс CFileMan
        if (\Bitrix\Main\Loader::includeModule('fileman')) {
            \CFileMan::AddHTMLEditorFrame(
                $editorId,// ID и имя поля редактора.
                $v,//текст, который сразу подгрузится внутрь окна редактирования
                $editorId . '_TYPE',//имя скрытого поля для переключателя режимов («Текст» / «HTML» / «Визуальный редактор»).
                'html',//какой режим открыть по умолчанию
                [
                    'height' => 200,
                    'width' => '100%',
                ]
            );
        } else {
            echo '<textarea rows="8" name="' . $inputName . '">' . $v . '</textarea>';
        }
        $editorHtml = ob_get_clean();

        // Возвращаем реальный name с квадратными скобками для корректного сохранения массива свойства
        $editorHtml = str_replace('name="' . $editorId . '"', 'name="' . $inputName . '"', $editorHtml);

        $result .= '<tr>
                    <td align="right" valign="top">' . $title . ': </td>
                    <td>' . $editorHtml . '</td>
                </tr>';

        return $result;
    }

    public static function showDate($code, $title, $arValue, $strHTMLControlName)
    {
        $result = '';

        $v = !empty($arValue['VALUE'][$code]) ? $arValue['VALUE'][$code] : '';
        $result .= '<tr>
                        <td align="right" valign="top">'.$title.': </td>
                        <td>
                            <table>
                                <tr>
                                    <td style="padding: 0;">
                                        <div class="adm-input-wrap adm-input-wrap-calendar">
                                            <input class="adm-input adm-input-calendar" type="text" name="'.$strHTMLControlName['VALUE'].'['.$code.']" size="23" value="'.$v.'">
                                            <span class="adm-calendar-icon"
                                                  onclick="BX.calendar({node: this, field:\''.$strHTMLControlName['VALUE'].'['.$code.']\', form: \'\', bTime: true, bHideTime: false});"></span>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>';

        return $result;
    }

    public static function showBindElement($code, $title, $arValue, $strHTMLControlName)
    {
        $result = '';

        $v = !empty($arValue['VALUE'][$code]) ? $arValue['VALUE'][$code] : '';

        $elUrl = '';
        if(!empty($v)){
            \Bitrix\Main\Loader::includeModule('iblock');
            $arElem = \CIBlockElement::GetList([], ['ID' => $v],false, ['nPageSize' => 1], ['ID', 'IBLOCK_ID', 'IBLOCK_TYPE_ID', 'NAME'])->Fetch();
            if(!empty($arElem)){
                $elUrl .= '<a target="_blank" href="/bitrix/admin/iblock_element_edit.php?IBLOCK_ID='.$arElem['IBLOCK_ID'].'&ID='.$arElem['ID'].'&type='.$arElem['IBLOCK_TYPE_ID'].'">'.$arElem['NAME'].'</a>';
            }
        }

        $result .= '<tr>
                    <td align="right">'.$title.': </td>
                    <td>
                        <input name="'.$strHTMLControlName['VALUE'].'['.$code.']" id="'.$strHTMLControlName['VALUE'].'['.$code.']" value="'.$v.'" size="8" type="text" class="mf-inp-bind-elem">
                        <input type="button" value="..." onClick="jsUtils.OpenWindow(\'/bitrix/admin/iblock_element_search.php?lang=ru&IBLOCK_ID=0&n='.$strHTMLControlName['VALUE'].'&k='.$code.'\', 900, 700);">&nbsp;
                        <span>'.$elUrl.'</span>
                    </td>
                </tr>';

        return $result;
    }

    private static function getExtension($filePath)
    {
        return array_pop(explode('.', $filePath));
    }

    private static function showCss()
    {
        if(!self::$showedCss) {
            self::$showedCss = true;
            ?>
            <style>
                .cl {cursor: pointer;}
                .mf-gray {color: #797777;}
                .mf-fields-list {display: none; padding-top: 10px; margin-bottom: 10px!important; margin-left: -300px!important; border-bottom: 1px #e0e8ea solid!important;}
                .mf-fields-list.active {display: block;}
                .mf-fields-list td {padding-bottom: 5px;}
                .mf-fields-list td:first-child {width: 300px; color: #616060;}
                .mf-fields-list td:last-child {padding-left: 5px;}
                .mf-fields-list input[type="text"] {width: 350px!important;}
                .mf-fields-list textarea {min-width: 350px; max-width: 650px; color: #000;}
                .mf-fields-list img {max-height: 150px; margin: 5px 0;}
                .mf-img-table {background-color: #e0e8e9; color: #616060; width: 100%;}
                .mf-fields-list input[type="text"].adm-input-calendar {width: 170px!important;}
                .mf-file-name {word-break: break-word; padding: 5px 5px 0 0; color: #101010;}
                .mf-fields-list input[type="text"].mf-inp-bind-elem {width: unset!important;}
            </style>
            <?
        }
    }

    private static function showJs()
    {
        $showText = Loc::getMessage('IEX_CPROP_SHOW_TEXT');
        $hideText = Loc::getMessage('IEX_CPROP_HIDE_TEXT');

        if(!self::$showedJs) {
            self::$showedJs = true;
            ?>
            <script>
                document.addEventListener('click', function (e) {
                    // Кнопка "Свернуть / Развернуть"
                    var toggleBtn = e.target.closest('a.mf-toggle');
                    if (toggleBtn) {
                        e.preventDefault();
                        var tr = toggleBtn.closest('tr');
                        var table = tr ? tr.querySelector('table.mf-fields-list') : null;
                        if (table) {
                            table.classList.toggle('active');
                            toggleBtn.textContent = table.classList.contains('active') ? '<?=$hideText?>' : '<?=$showText?>';
                        }
                    }

                    // Кнопка "Очистить"
                    var deleteBtn = e.target.closest('a.mf-delete');
                    if (deleteBtn) {
                        e.preventDefault();
                        var tr = deleteBtn.closest('tr');
                        if (!tr) return;

                        tr.querySelectorAll('input[type="text"]').forEach(function (item) {
                            item.value = '';
                        });

                        tr.querySelectorAll('textarea').forEach(function (item) {
                            item.value = '';
                            item.textContent = '';
                        });

                        tr.querySelectorAll('input[type="checkbox"]').forEach(function (item) {
                            item.checked = true;
                        });

                        tr.style.display = 'none';
                    }
                });
            </script>
            <?
        }
    }

    /**
     * Упаковка массива подполей в JSON (если заполнено хотя бы одно поле)
     */
    private static function encodeValueToJson(array $value): string
    {
        $isEmpty = true;
        foreach ($value as $val) {
            if (!empty($val)) {
                $isEmpty = false;
                break;
            }
        }

        return $isEmpty ? '' : (string)json_encode($value, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Распаковка JSON-строки обратно в массив при чтении из БД
     */
    private static function decodeValueFromJson($value)
    {
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return $value;
    }

}
