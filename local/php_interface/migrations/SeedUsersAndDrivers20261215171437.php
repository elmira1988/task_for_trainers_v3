<?php

namespace Sprint\Migration;

use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\GroupTable;
use Bitrix\Main\Loader;
use Bitrix\Main\UserTable;
use CUser;

class SeedUsersAndDrivers20261215171437 extends Version
{
    protected $author = 'admin';

    protected $description = 'Наполнение водителей и тестовых сотрудников';

    protected $moduleVersion = '6.0.6';

    private array $testLogins = [
        'driver_ivanov',
        'driver_petrov',
        'driver_sidorov',
        'driver_smirnov',
        'emp_manager',
        'emp_head',
        'emp_ceo',
    ];

    public function up()
    {
        Loader::includeModule('iblock');

        // 1. Получаем ID группы "Водители" (DRIVERS)
        $driverGroup = GroupTable::getRow([
            'filter' => ['=STRING_ID' => 'DRIVERS'],
            'select' => ['ID'],
        ]);

        if (!$driverGroup) {
            throw new \Exception('Группа пользователей с STRING_ID = DRIVERS не найдена');
        }
        $driverGroupId = (int)$driverGroup['ID'];

        // 2. Получаем ID должностей из справочника positions по их символьным кодам
        $positionsIblock = IblockTable::getRow([
            'filter' => ['=CODE' => 'positions'],
            'select' => ['ID'],
        ]);

        $positionIds = [];
        if ($positionsIblock) {
            $posElements = ElementTable::getList([
                'filter' => ['=IBLOCK_ID' => $positionsIblock['ID']],
                'select' => ['ID', 'CODE', 'NAME'],
            ])->fetchAll();

            foreach ($posElements as $el) {
                $positionIds[$el['CODE']] = (int)$el['ID'];
            }
        }

        // 3. Создаём 4 штатных водителей
        $drivers = [
            [
                'LOGIN' => 'driver_ivanov',
                'NAME' => 'Алексей',
                'LAST_NAME' => 'Иванов',
                'SECOND_NAME' => 'Сергеевич',
                'EMAIL' => 'driver_ivanov@company.local',
                'PERSONAL_MOBILE' => '+7 (917) 111-22-33',
            ],
            [
                'LOGIN' => 'driver_petrov',
                'NAME' => 'Дмитрий',
                'LAST_NAME' => 'Петров',
                'SECOND_NAME' => 'Николаевич',
                'EMAIL' => 'driver_petrov@company.local',
                'PERSONAL_MOBILE' => '+7 (917) 222-33-44',
            ],
            [
                'LOGIN' => 'driver_sidorov',
                'NAME' => 'Михаил',
                'LAST_NAME' => 'Сидоров',
                'SECOND_NAME' => 'Андреевич',
                'EMAIL' => 'driver_sidorov@company.local',
                'PERSONAL_MOBILE' => '+7 (917) 333-44-55',
            ],
            [
                'LOGIN' => 'driver_smirnov',
                'NAME' => 'Евгений',
                'LAST_NAME' => 'Смирнов',
                'SECOND_NAME' => 'Владимирович',
                'EMAIL' => 'driver_smirnov@company.local',
                'PERSONAL_MOBILE' => '+7 (917) 444-55-66',
            ],
        ];

        $userObj = new CUser();

        foreach ($drivers as $driver) {
            if ($this->userExists($driver['LOGIN'])) {
                continue;
            }

            $userId = $userObj->Add([
                'LOGIN' => $driver['LOGIN'],
                'NAME' => $driver['NAME'],
                'LAST_NAME' => $driver['LAST_NAME'],
                'SECOND_NAME' => $driver['SECOND_NAME'],
                'EMAIL' => $driver['EMAIL'],
                'PERSONAL_MOBILE' => $driver['PERSONAL_MOBILE'],
                'WORK_POSITION' => 'Водитель',
                'ACTIVE' => 'Y',
                'PASSWORD' => 'DriverPass123!',
                'CONFIRM_PASSWORD' => 'DriverPass123!',
                'GROUP_ID' => [2, $driverGroupId],
            ]);

            if (!$userId) {
                throw new \Exception('Ошибка создания водителя ' . $driver['LOGIN'] . ': ' . $userObj->LAST_ERROR);
            }
        }

        // 4. Создаём 3 тестовых сотрудников с разными должностями
        $employees = [
            [
                'LOGIN' => 'emp_manager',
                'NAME' => 'Анна',
                'LAST_NAME' => 'Кузнецова',
                'SECOND_NAME' => 'Олеговна',
                'EMAIL' => 'emp_manager@company.local',
                'WORK_POSITION' => 'Менеджер',
                'UF_POSITION' => isset($positionIds['manager']) ? [$positionIds['manager']] : [],
            ],
            [
                'LOGIN' => 'emp_head',
                'NAME' => 'Сергей',
                'LAST_NAME' => 'Волков',
                'SECOND_NAME' => 'Игоревич',
                'EMAIL' => 'emp_head@company.local',
                'WORK_POSITION' => 'Руководитель отдела',
                'UF_POSITION' => isset($positionIds['head_of_department']) ? [$positionIds['head_of_department']] : [],
            ],
            [
                'LOGIN' => 'emp_ceo',
                'NAME' => 'Виктор',
                'LAST_NAME' => 'Морозов',
                'SECOND_NAME' => 'Александрович',
                'EMAIL' => 'emp_ceo@company.local',
                'WORK_POSITION' => 'Генеральный директор',
                'UF_POSITION' => isset($positionIds['ceo']) ? [$positionIds['ceo']] : [],
            ],
        ];

        foreach ($employees as $emp) {
            if ($this->userExists($emp['LOGIN'])) {
                continue;
            }

            $userId = $userObj->Add([
                'LOGIN' => $emp['LOGIN'],
                'NAME' => $emp['NAME'],
                'LAST_NAME' => $emp['LAST_NAME'],
                'SECOND_NAME' => $emp['SECOND_NAME'],
                'EMAIL' => $emp['EMAIL'],
                'WORK_POSITION' => $emp['WORK_POSITION'],
                'UF_POSITION' => $emp['UF_POSITION'],
                'ACTIVE' => 'Y',
                'PASSWORD' => 'EmployeePass123!',
                'CONFIRM_PASSWORD' => 'EmployeePass123!',
                'GROUP_ID' => array(2),
            ]);

            if (!$userId) {
                throw new \Exception('Ошибка создания сотрудника ' . $emp['LOGIN'] . ': ' . $userObj->LAST_ERROR);
            }
        }

        $this->outSuccess('Водители и тестовые сотрудники успешно созданы.');
    }

    public function down()
    {
        $users = UserTable::getList([
            'filter' => ['=LOGIN' => $this->testLogins],
            'select' => ['ID'],
        ])->fetchAll();

        foreach ($users as $user) {
            CUser::Delete($user['ID']);
        }
    }

    private function userExists(string $login): bool
    {
        return (bool)UserTable::getRow([
            'filter' => ['=LOGIN' => $login],
            'select' => ['ID'],
        ]);
    }
}
