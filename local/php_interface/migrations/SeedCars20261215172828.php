<?php

namespace Sprint\Migration;

use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\UserTable;

class SeedCars20261215172828 extends Version
{
    protected $author = 'admin';

    protected $description = 'Наполнение инфоблока Автомобили';

    protected $moduleVersion = '6.0.6';

    public function up()
    {
        Loader::includeModule('iblock');
        $helper = $this->getHelperManager();

        // 1. Получаем ID инфоблоков cars и comfort_categories
        $carsIblock = IblockTable::getRow([
            'filter' => ['=CODE' => 'cars'],
            'select' => ['ID'],
        ]);

        $comfortIblock = IblockTable::getRow([
            'filter' => ['=CODE' => 'comfort_categories'],
            'select' => ['ID'],
        ]);

        if (!$carsIblock || !$comfortIblock) {
            throw new \Exception('Не найдены инфоблоки cars или comfort_categories');
        }

        $carsIblockId = (int)$carsIblock['ID'];

        // Защита от повторного запуска
        if (ElementTable::getCount(['=IBLOCK_ID' => $carsIblockId]) > 0) {
            $this->outSuccess('Инфоблок Автомобили уже заполнен, повторный запуск пропущен.');
            return true;
        }

        // 2. Собираем ID категорий комфорта по символьным кодам (first, second, third)
        $categories = ElementTable::getList([
            'filter' => ['=IBLOCK_ID' => $comfortIblock['ID']],
            'select' => ['ID', 'CODE'],
        ])->fetchAll();

        $categoryIds = [];
        foreach ($categories as $cat) {
            $categoryIds[$cat['CODE']] = (int)$cat['ID'];
        }

        // 3. Собираем ID водителей по логинам
        $driverLogins = ['driver_ivanov', 'driver_petrov', 'driver_sidorov', 'driver_smirnov'];
        $drivers = UserTable::getList([
            'filter' => ['=LOGIN' => $driverLogins],
            'select' => ['ID', 'LOGIN'],
        ])->fetchAll();

        $driverIds = [];
        foreach ($drivers as $drv) {
            $driverIds[$drv['LOGIN']] = (int)$drv['ID'];
        }

        // 4. Создаём 4 автомобиля (у каждого свой водитель и категория комфорта)
        $cars = [
            [
                'NAME' => 'Mercedes-Benz E-Class',
                'CODE' => 'mercedes_e_class',
                'STATE_NUMBER' => 'А001АА 102',
                'COMFORT_CATEGORY' => $categoryIds['first'] ?? null,
                'DRIVER' => $driverIds['driver_ivanov'] ?? null,
            ],
            [
                'NAME' => 'Toyota Camry',
                'CODE' => 'toyota_camry',
                'STATE_NUMBER' => 'В234КМ 102',
                'COMFORT_CATEGORY' => $categoryIds['second'] ?? null,
                'DRIVER' => $driverIds['driver_petrov'] ?? null,
            ],
            [
                'NAME' => 'Kia K5',
                'CODE' => 'kia_k5',
                'STATE_NUMBER' => 'Е567МН 102',
                'COMFORT_CATEGORY' => $categoryIds['third'] ?? null,
                'DRIVER' => $driverIds['driver_sidorov'] ?? null,
            ],
            [
                'NAME' => 'Hyundai Solaris',
                'CODE' => 'hyundai_solaris',
                'STATE_NUMBER' => 'К890ОР 102',
                'COMFORT_CATEGORY' => $categoryIds['third'] ?? null,
                'DRIVER' => $driverIds['driver_smirnov'] ?? null,
            ],
        ];

        foreach ($cars as $car) {
            if (!$car['COMFORT_CATEGORY'] || !$car['DRIVER']) {
                throw new \Exception('Не найдена категория комфорта или водитель для ' . $car['NAME']);
            }

            $helper->Iblock()->saveElementByCode(
                $carsIblockId,
                [
                    'NAME' => $car['NAME'],
                    'CODE' => $car['CODE'],
                    'ACTIVE' => 'Y',
                ],
                [
                    'STATE_NUMBER' => $car['STATE_NUMBER'],
                    'COMFORT_CATEGORY' => $car['COMFORT_CATEGORY'],
                    'DRIVER' => $car['DRIVER'],
                ]
            );
        }

        $this->outSuccess('Автомобили успешно созданы и привязаны к водителям.');
    }

    public function down()
    {
        Loader::includeModule('iblock');
        $helper = $this->getHelperManager();

        $carsIblock = IblockTable::getRow([
            'filter' => ['=CODE' => 'cars'],
            'select' => ['ID'],
        ]);

        if ($carsIblock) {
            $elements = ElementTable::getList([
                'filter' => ['=IBLOCK_ID' => $carsIblock['ID']],
                'select' => ['ID'],
            ])->fetchAll();

            foreach ($elements as $el) {
                $helper->Iblock()->deleteElement($el['ID']);
            }
        }
    }
}
