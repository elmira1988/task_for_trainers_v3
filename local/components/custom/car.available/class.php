<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Context;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

class CarAvailableComponent extends \CBitrixComponent
{
    public function onPrepareComponentParams($arParams): array
    {
        $arParams['CARS_IBLOCK_API_CODE'] = trim((string)($arParams['CARS_IBLOCK_API_CODE'] ?? 'Cars'));
        $arParams['POSITIONS_IBLOCK_API_CODE'] = trim((string)($arParams['POSITIONS_IBLOCK_API_CODE'] ?? 'Positions'));
        $arParams['COMFORT_IBLOCK_API_CODE'] = trim((string)($arParams['COMFORT_IBLOCK_API_CODE'] ?? 'ComfortCategories'));
        $arParams['BOOKINGS_HL_NAME'] = trim((string)($arParams['BOOKINGS_HL_NAME'] ?? 'CarBookings'));

        return $arParams;
    }

    public function executeComponent(): array
    {
        // данные текущей сессии
        global $USER;

        $this->arResult = [
            'DATE_FROM' => '',
            'DATE_TO' => '',
            'USER_INFO' => null,
            'ITEMS' => [],
            'ERRORS' => [],
        ];

        try {
            if (!Loader::includeModule('iblock') || !Loader::includeModule('highloadblock')) {
                throw new \RuntimeException('Не удалось подключить модули iblock или highloadblock.');
            }

            $userId = is_object($USER) ? (int)$USER->GetID() : 0;
            if ($userId <= 0) {
                $this->arResult['ERRORS'][] = 'Для подбора служебного автомобиля необходимо авторизоваться.';
                return $this->arResult;
            }

            // 1. Получаем данные сотрудника, его должности и разрешённые категории комфорта
            $userAccess = $this->getUserAccessData($userId);
            $this->arResult['USER_INFO'] = $userAccess['USER_INFO'];
            $allowedCategoryIds = $userAccess['ALLOWED_CATEGORY_IDS'];

            // 2. Читаем и валидируем GET-параметры интервала поездки
            $request = Context::getCurrent()->getRequest();
            $rawDateFrom = trim((string)$request->getQuery('date_from'));
            $rawDateTo = trim((string)$request->getQuery('date_to'));

            $this->arResult['DATE_FROM'] = $rawDateFrom;
            $this->arResult['DATE_TO'] = $rawDateTo;

            if ($rawDateFrom === '' || $rawDateTo === '') {
                $this->arResult['ERRORS'][] = 'Выберите интервал поездки и нажмите «Найти свободные авто»';
                return $this->arResult;
            }

            $dateFrom = $this->parseDateTime($rawDateFrom);
            $dateTo = $this->parseDateTime($rawDateTo);

            if (!$dateFrom || !$dateTo) {
                $this->arResult['ERRORS'][] = 'Некорректный формат даты. Ожидается DD.MM.YYYY HH:MI:SS или YYYY-MM-DDTHH:MI.';
                return $this->arResult;
            }

            if ($dateFrom->getTimestamp() >= $dateTo->getTimestamp()) {
                $this->arResult['ERRORS'][] = 'Время окончания поездки должно быть позже времени начала.';
                return $this->arResult;
            }

            if (empty($allowedCategoryIds)) {
                return $this->arResult;
            }

            // 3. Получаем ID автомобилей, занятых на пересекающийся интервал времени
            $busyCarIds = $this->getBusyCarIds($dateFrom, $dateTo);

            // 4. Выбираем свободные автомобили разрешённых категорий
            $this->arResult['ITEMS'] = $this->getAvailableCars($allowedCategoryIds, $busyCarIds);
        } catch (\Throwable $e) {
            $this->arResult['ERRORS'][] = $e->getMessage();
        }

        return $this->arResult;
    }

    private function getUserAccessData(int $userId): array
    {
        // 1. Получаем профиль сотрудника и множественное поле должностей (UF_POSITION) из b_user
        //  ORM-класс UserTable входит в главный модуль (Bitrix\Main)
        $user = UserTable::getRow([
            'select' => ['ID', 'LOGIN', 'NAME', 'LAST_NAME', 'SECOND_NAME', 'UF_POSITION'],
            'filter' => ['=ID' => $userId],
        ]);

        // Склеиваем ФИО из непустых частей (Фамилия Имя Отчество)
        $fullName = trim(implode(' ', array_filter([
            $user['LAST_NAME'] ?? '',
            $user['NAME'] ?? '',
            $user['SECOND_NAME'] ?? '',
        ])));

        // Приводим UF_POSITION к чистому массиву целых положительных ID должностей
        $positionIds = array_filter(array_map('intval', (array)($user['UF_POSITION'] ?? [])));
        $positionNames = [];
        $allowedCategoryIds = [];

        // 2. По должностям сотрудника получаем их названия и ID разрешённых категорий комфорта
        if (!empty($positionIds)) {
            // Инфоблок «Должности», ядру нужно сначала сгенерировать в памяти его ORM-класс
            $positionsClass = $this->getIblockDataClass($this->arParams['POSITIONS_IBLOCK_API_CODE']);

            // Т.к. ALLOWED_CATEGORIES множественное, ORM вернёт по строке на каждую связку «должность — категория»
            $positionRows = $positionsClass::getList([
                'select' => [
                    'ID',
                    'NAME',
                    'ALLOWED_CATEGORY_ID' => 'ALLOWED_CATEGORIES.VALUE',
                ],
                'filter' => [
                    '=ID' => $positionIds,
                    '=ACTIVE' => 'Y',
                ],
            ])->fetchAll();// вычитываем в двумерный массив

            foreach ($positionRows as $row) {
                // Сохраняем по ключу ID, чтобы при множественном свойстве не дублировать название должности
                $positionNames[$row['ID']] = $row['NAME'];

                // Сохраняем ID категории по ключу для автоматической дедупликации при совмещении должностей
                $catId = (int)$row['ALLOWED_CATEGORY_ID'];
                if ($catId > 0) {
                    $allowedCategoryIds[$catId] = $catId;
                }
            }
        }

        // 3. Получаем названия разрешённых категорий комфорта, отсортированные по уровню (SORT ASC)
        $categoryNames = [];
        if (!empty($allowedCategoryIds)) {
            // Компилируем ORM-класс для справочника категорий комфорта
            $comfortClass = $this->getIblockDataClass($this->arParams['COMFORT_IBLOCK_API_CODE']);

            $catRows = $comfortClass::getList([
                'select' => ['ID', 'NAME'],
                'filter' => [
                    '=ID' => array_values($allowedCategoryIds),
                    '=ACTIVE' => 'Y',
                ],
                'order' => ['SORT' => 'ASC'],
            ])->fetchAll();

            foreach ($catRows as $cat) {
                $categoryNames[] = $cat['NAME'];
            }
        }

        // 4. Возвращаем данные для интерфейса (USER_INFO) и список ID категорий для фильтрации авто
        return [
            'USER_INFO' => [
                'ID' => $userId,
                'LOGIN' => $user['LOGIN'] ?? '',
                'FULL_NAME' => $fullName ?: ($user['LOGIN'] ?? ''),
                'POSITIONS' => array_values($positionNames),
                'ALLOWED_CATEGORIES' => $categoryNames,
            ],
            'ALLOWED_CATEGORY_IDS' => array_values($allowedCategoryIds),
        ];
    }

    private function getBusyCarIds(DateTime $dateFrom, DateTime $dateTo): array
    {
        $hlblock = HighloadBlockTable::getRow([
            'filter' => ['=NAME' => $this->arParams['BOOKINGS_HL_NAME']],
        ]);

        if (!$hlblock) {
            throw new \RuntimeException('Highload-блок бронирований не найден.');
        }

        $bookingDataClass = HighloadBlockTable::compileEntity($hlblock)->getDataClass();

        // Условие пересечения интервалов: ExistingFrom < RequestedTo AND ExistingTo > RequestedFrom
        // Existing (from — to) — существующая бронь в БД; Requested (FROM — TO) — запрос сотрудника.
        // Во всех 4 случаях пересечения (внутри, зацепила начало, зацепила конец, поглотила целиком):
        // ExistingFrom левее RequestedTo (<) и ExistingTo правее RequestedFrom (>).
        $rows = $bookingDataClass::getList([
            'select' => ['UF_CAR_ID'],
            'filter' => [
                '<UF_DATE_FROM' => $dateTo, // чужая поездка началась ДО окончания нашей
                '>UF_DATE_TO' => $dateFrom,  // и закончилась ПОСЛЕ начала нашей
            ],
        ])->fetchAll();

        $busyIds = [];// ID занятых машин
        foreach ($rows as $row) {
            $carId = (int)$row['UF_CAR_ID'];
            if ($carId > 0) {
                $busyIds[$carId] = $carId;
            }
        }

        return array_values($busyIds);
    }

    private function getAvailableCars(array $allowedCategoryIds, array $busyCarIds): array
    {
        //  скомпилированный класс инфоблока автомобилей
        $carsClass = $this->getIblockDataClass($this->arParams['CARS_IBLOCK_API_CODE']);

        $filter = [
            '=ACTIVE' => 'Y', //берем только активные машины
            '=COMFORT_CATEGORY.VALUE' => $allowedCategoryIds, // отбираются машины, чья категория комфорта входит в список разрешённых для сотрудника
        ];

        if (!empty($busyCarIds)) {
            // Модификатор означает NOT IN (...) («исключить все ID из массива»).
            // Если занятые машины есть, они отсекаются прямо на уровне SQL-запроса.
            $filter['!@ID'] = $busyCarIds;

        }

        $carCollection = $carsClass::getList([
            'select' => [
                'ID',
                'NAME',
                'STATE_NUMBER',
                'COMFORT_CATEGORY.ELEMENT', // сразу подтягиваем объект категории комфорта
                'DRIVER',
            ],
            'filter' => $filter,
            'order' => ['SORT' => 'ASC', 'NAME' => 'ASC'],
        ])->fetchCollection(); // вернёт объект-коллекцию, внутри которой лежат объекты автомобилей

        if ($carCollection->count() === 0) {
            return [];
        }

        // если бы мы запрашивали ФИО водителя внутри цикла по машинам, то для 10 машин ушло бы 10 отдельных запросов в базу
        //Вместо этого мы делаем один общий запрос в UserTable
        $driverIds = [];
        foreach ($carCollection as $car) {
            $driverId = (int)$car->getDriver()?->getValue();
            if ($driverId > 0) {
                $driverIds[$driverId] = $driverId;
            }
        }

        // Получаем данные закреплённых водителей пакетом
        $driversMap = [];
        if (!empty($driverIds)) {
            $userRows = UserTable::getList([
                'select' => ['ID', 'LOGIN', 'NAME', 'LAST_NAME', 'SECOND_NAME', 'PERSONAL_PHONE', 'WORK_PHONE'],
                'filter' => ['=ID' => array_values($driverIds)],
            ])->fetchAll();

            foreach ($userRows as $u) {
                $driverFullName = trim(implode(' ', array_filter([
                    $u['LAST_NAME'] ?? '',
                    $u['NAME'] ?? '',
                    $u['SECOND_NAME'] ?? '',
                ])));

                $driversMap[(int)$u['ID']] = [
                    'ID' => (int)$u['ID'],
                    'FULL_NAME' => $driverFullName ?: $u['LOGIN'],
                    'PHONE' => $u['PERSONAL_PHONE'] ?: ($u['WORK_PHONE'] ?: ''),
                ];
            }
        }

        $result = [];
        foreach ($carCollection as $car) {
            $categoryElement = $car->getComfortCategory()?->getElement();
            $driverId = (int)$car->getDriver()?->getValue();

            $result[] = [
                'ID' => $car->getId(),
                'MODEL' => $car->getName(),
                'STATE_NUMBER' => (string)$car->getStateNumber()?->getValue(),
                'COMFORT_CATEGORY' => $categoryElement ? [
                    'ID' => $categoryElement->getId(),
                    'NAME' => $categoryElement->getName(),
                    'SORT' => (int)$categoryElement->getSort(),
                ] : null,
                'DRIVER' => $driversMap[$driverId] ?? null,
            ];
        }

        return $result;
    }

    private function getIblockDataClass(string $apiCode): string
    {
        if ($apiCode === '') {
            throw new \RuntimeException('Не указан API_CODE инфоблока.');
        }

        // Компиляция сущности ядром
        $entity = IblockTable::compileEntity($apiCode);
        if (!$entity) {
            throw new \RuntimeException("Не удалось скомпилировать сущность инфоблока по API_CODE: {$apiCode}");
        }

        // возвращает строку с полным именем сгенерированного класса
        return $entity->getDataClass();
    }

    private function parseDateTime(string $value): ?DateTime
    {
        $formats = [
            'd.m.Y H:i:s',
            'd.m.Y H:i',
            'Y-m-d\TH:i:s',
            'Y-m-d\TH:i',
            'Y-m-d H:i:s',
            'Y-m-d H:i',
        ];

        foreach ($formats as $format) {
            $phpDate = \DateTimeImmutable::createFromFormat('!' . $format, $value);
            if ($phpDate !== false) {
                $errors = \DateTimeImmutable::getLastErrors();
                if (empty($errors['warning_count']) && empty($errors['error_count'])) {
                    return DateTime::createFromPhp(\DateTime::createFromImmutable($phpDate));
                }
            }
        }

        return null;
    }
}