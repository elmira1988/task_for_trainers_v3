<?php

namespace Sprint\Migration;

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

class SeedCarBookings20261216073609 extends Version
{
    protected $author = 'admin';

    protected $description = 'Наполнение тестовых бронирований автомобилей';

    protected $moduleVersion = '6.0.6';

    public function up()
    {
        Loader::includeModule('iblock');
        Loader::includeModule('highloadblock');

        // 1. Компилируем ORM-сущность для Highload-блока CarBookings
        $hlblock = HighloadBlockTable::getRow([
            'filter' => ['=NAME' => 'CarBookings'],
        ]);

        if (!$hlblock) {
            throw new \Exception('Highload-блок CarBookings не найден');
        }

        $entity = HighloadBlockTable::compileEntity($hlblock);
        $bookingClass = $entity->getDataClass();

        // Защита от повторного запуска
        if ($bookingClass::getCount() > 0) {
            $this->outSuccess('Highload-блок CarBookings уже заполнен, повторный запуск пропущен.');
            return true;
        }

        // 2. Получаем ID автомобилей по их символьным кодам
        $carsIblock = IblockTable::getRow([
            'filter' => ['=CODE' => 'cars'],
            'select' => ['ID'],
        ]);

        if (!$carsIblock) {
            throw new \Exception('Инфоблок cars не найден');
        }

        $cars = ElementTable::getList([
            'filter' => ['=IBLOCK_ID' => $carsIblock['ID']],
            'select' => ['ID', 'CODE'],
        ])->fetchAll();

        $carIds = [];
        foreach ($cars as $car) {
            $carIds[$car['CODE']] = (int)$car['ID'];
        }

        // 3. Получаем ID тестовых сотрудников по логинам
        $employees = UserTable::getList([
            'filter' => ['=LOGIN' => ['emp_manager', 'emp_head', 'emp_ceo']],
            'select' => ['ID', 'LOGIN'],
        ])->fetchAll();

        $userIds = [];
        foreach ($employees as $emp) {
            $userIds[$emp['LOGIN']] = (int)$emp['ID'];
        }

        // 4. Формируем тестовые поездки на завтрашний день (для удобной проверки пересечений)
        $tomorrow = date('d.m.Y', strtotime('+1 day'));

        $bookings = [
            [
                // Занята Toyota Camry с 10:00 до 12:00
                'UF_CAR_ID' => $carIds['toyota_camry'] ?? null,
                'UF_USER_ID' => $userIds['emp_head'] ?? null,
                'UF_DATE_FROM' => new DateTime($tomorrow . ' 10:00:00', 'd.m.Y H:i:s'),
                'UF_DATE_TO' => new DateTime($tomorrow . ' 12:00:00', 'd.m.Y H:i:s'),
                'UF_ROUTE_DETAILS' => json_encode([
                    'FROM_ADDRESS' => 'Центральный офис, ул. Ленина, 10',
                    'TO_ADDRESS' => 'Аэропорт, Терминал 1',
                    'DRIVER_COMMENT' => '<p>Встреча делегации у VIP-выхода, табличка <b>ООО Вектор</b>.</p>',
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                // Занята Kia K5 с 09:00 до 14:00 (останется свободной Hyundai Solaris 3-й категории)
                'UF_CAR_ID' => $carIds['kia_k5'] ?? null,
                'UF_USER_ID' => $userIds['emp_manager'] ?? null,
                'UF_DATE_FROM' => new DateTime($tomorrow . ' 09:00:00', 'd.m.Y H:i:s'),
                'UF_DATE_TO' => new DateTime($tomorrow . ' 14:00:00', 'd.m.Y H:i:s'),
                'UF_ROUTE_DETAILS' => json_encode([
                    'FROM_ADDRESS' => 'БЦ «Кристалл», пр. Октября, 45',
                    'TO_ADDRESS' => 'Налоговая инспекция №4',
                    'DRIVER_COMMENT' => '<p>Подача ко входу со двора, ожидание 40 минут.</p>',
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                // Занят Mercedes-Benz E-Class вечером с 16:00 до 19:00 (днём свободен)
                'UF_CAR_ID' => $carIds['mercedes_e_class'] ?? null,
                'UF_USER_ID' => $userIds['emp_ceo'] ?? null,
                'UF_DATE_FROM' => new DateTime($tomorrow . ' 16:00:00', 'd.m.Y H:i:s'),
                'UF_DATE_TO' => new DateTime($tomorrow . ' 19:00:00', 'd.m.Y H:i:s'),
                'UF_ROUTE_DETAILS' => json_encode([
                    'FROM_ADDRESS' => 'Центральный офис, ул. Ленина, 10',
                    'TO_ADDRESS' => 'Конгресс-холл',
                    'DRIVER_COMMENT' => '<p>Деловой ужин, без ожидания.</p>',
                ], JSON_UNESCAPED_UNICODE),
            ],
        ];

        foreach ($bookings as $booking) {
            if (!$booking['UF_CAR_ID'] || !$booking['UF_USER_ID']) {
                throw new \Exception('Не найден автомобиль или сотрудник для создания тестового бронирования');
            }

            $result = $bookingClass::add($booking);
            if (!$result->isSuccess()) {
                throw new \Exception('Ошибка создания бронирования: ' . implode(', ', $result->getErrorMessages()));
            }
        }

        $this->outSuccess('Тестовые бронирования в CarBookings успешно созданы.');
    }

    public function down()
    {
        Loader::includeModule('highloadblock');

        $hlblock = HighloadBlockTable::getRow([
            'filter' => ['=NAME' => 'CarBookings'],
        ]);

        if ($hlblock) {
            $entity = HighloadBlockTable::compileEntity($hlblock);
            $bookingClass = $entity->getDataClass();

            $rows = $bookingClass::getList(['select' => ['ID']])->fetchAll();
            foreach ($rows as $row) {
                $bookingClass::delete($row['ID']);
            }
        }
    }
}
