<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

// В параметры вынесены API_CODE 3 инфоблоков и имя HL-блока, чтобы избежать хардкода ID
// и работать напрямую через D7 ORM (IblockTable::compileEntity / HighloadBlockTable::compileEntity).
// Пятая сущность (сотрудники и водители) хранится в системной таблице b_user (UserTable).

$arComponentParameters = [
    'PARAMETERS' => [
        'CARS_IBLOCK_API_CODE' => [
            'PARENT' => 'BASE',
            'NAME' => 'Символьный код API ИБ "Автомобили"',
            'TYPE' => 'STRING',
            'DEFAULT' => 'Cars',
        ],
        'POSITIONS_IBLOCK_API_CODE' => [
            'PARENT' => 'BASE',
            'NAME' => 'Символьный код API ИБ "Должности"',
            'TYPE' => 'STRING',
            'DEFAULT' => 'Positions',
        ],
        'COMFORT_IBLOCK_API_CODE' => [
            'PARENT' => 'BASE',
            'NAME' => 'Символьный код API ИБ "Категории комфорта"',
            'TYPE' => 'STRING',
            'DEFAULT' => 'ComfortCategories',
        ],
        'BOOKINGS_HL_NAME' => [
            'PARENT' => 'BASE',
            'NAME' => 'Название Highload-блока бронирований',
            'TYPE' => 'STRING',
            'DEFAULT' => 'CarBookings',
        ],
    ],
];
