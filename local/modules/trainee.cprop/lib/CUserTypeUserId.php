<?php

use Bitrix\Main\UserField\Types\IntegerType;
use Bitrix\Main\UserTable;

class CUserTypeUserId extends IntegerType
{
    // Ядро вызывает этот метод через событие OnUserTypeBuildList каждый раз, когда системе нужно узнать, какие типы пользовательских полей существуют
    public static function GetUserTypeDescription(): array
    {
        return [
            'USER_TYPE_ID' => 'custom_user_id',
            'CLASS_NAME' => __CLASS__,
            'DESCRIPTION' => 'Привязка к пользователю',
            'BASE_TYPE' => \CUserTypeManager::BASE_TYPE_INT,
        ];
    }

    // Отрисовка формы в админке
    public static function renderEditForm(array $userField, ?array $additionalParameters): string
    {
        $fieldName = $additionalParameters['NAME'] ?? $userField['FIELD_NAME'];
        $currentValue = (int)($additionalParameters['VALUE'] ?? 0);

        $users = UserTable::getList([
            'select' => ['ID', 'LOGIN', 'NAME', 'LAST_NAME'],
            'filter' => ['=ACTIVE' => 'Y'],
            'order' => ['LAST_NAME' => 'ASC', 'ID' => 'ASC'],
        ])->fetchAll();

        $html = '<select name="' . htmlspecialcharsbx($fieldName) . '">';
        $html .= '<option value="">(не выбран)</option>';

        foreach ($users as $user) {
            $id = (int)$user['ID'];
            $fullName = trim($user['LAST_NAME'] . ' ' . $user['NAME']);
            $label = sprintf('[%d] %s (%s)', $id, $fullName ?: $user['LOGIN'], $user['LOGIN']);
            $selected = ($id === $currentValue) ? ' selected' : '';
            $html .= '<option value="' . $id . '"' . $selected . '>' . htmlspecialcharsbx($label) . '</option>';
        }

        $html .= '</select>';

        return $html;
    }

    // Отрисовка ячейки в таблице списка
    public static function renderAdminListView(array $userField, ?array $additionalParameters): string
    {
        $userId = (int)($additionalParameters['VALUE'] ?? 0);
        if ($userId <= 0) {
            return '&nbsp;';
        }

        $user = UserTable::getRow([
            'select' => ['ID', 'LOGIN', 'NAME', 'LAST_NAME'],
            'filter' => ['=ID' => $userId],
        ]);

        if (!$user) {
            return '[' . $userId . '] Пользователь не найден';
        }

        $fullName = trim($user['LAST_NAME'] . ' ' . $user['NAME']);
        return sprintf('[%d] %s', $userId, htmlspecialcharsbx($fullName ?: $user['LOGIN']));
    }
}
