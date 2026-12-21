<?php

namespace Sprint\Migration;

use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;

class SeedComfortAndPositions20261215162922 extends Version
{
    protected $author = 'admin';

    protected $description = 'Наполнение категорий комфорта и должностей';

    protected $moduleVersion = '6.0.6';

    public function up()
    {
        Loader::includeModule('iblock');
        $helper = $this->getHelperManager();

        $comfortIblock = IblockTable::getRow([
            'filter' => ['=CODE' => 'comfort_categories'],
            'select' => ['ID'],
        ]);

        $positionsIblock = IblockTable::getRow([
            'filter' => ['=CODE' => 'positions'],
            'select' => ['ID'],
        ]);

        if (!$comfortIblock || !$positionsIblock) {
            throw new \Exception('Не найдены инфоблоки comfort_categories или positions');
        }

        $comfortIblockId = (int)$comfortIblock['ID'];
        $positionsIblockId = (int)$positionsIblock['ID'];

        // Защита от повторного наката: если элементы уже есть в справочниках — выходим
        $hasCategories = ElementTable::getCount(['=IBLOCK_ID' => $comfortIblockId]) > 0;
        $hasPositions = ElementTable::getCount(['=IBLOCK_ID' => $positionsIblockId]) > 0;

        if ($hasCategories && $hasPositions) {
            $this->outSuccess('Справочники уже заполнены, повторный запуск пропущен.');
            return true;
        }

        // 1. Создаём категории комфорта (saveElement защищает от дублей по CODE)
        $categories = [
            'FIRST' => ['NAME' => 'Бизнес', 'CODE' => 'first', 'SORT' => 100],
            'SECOND' => ['NAME' => 'Комфорт', 'CODE' => 'second', 'SORT' => 200],
            'THIRD' => ['NAME' => 'Стандарт', 'CODE' => 'third', 'SORT' => 300],
        ];

        $categoryIds = [];
        foreach ($categories as $key => $data) {
            $categoryIds[$key] = $helper->Iblock()->saveElementByCode(
                $comfortIblockId,
                [
                    'NAME' => $data['NAME'],
                    'CODE' => $data['CODE'],
                    'SORT' => $data['SORT'],
                    'ACTIVE' => 'Y',
                ]
            );
        }

        // 2. Создаём должности и привязываем к ним категории комфорта (одна или несколько)
        $positions = [
            [
                'NAME' => 'Менеджер',
                'CODE' => 'manager',
                'CATEGORIES' => [$categoryIds['THIRD']],
            ],
            [
                'NAME' => 'Руководитель отдела',
                'CODE' => 'head_of_department',
                'CATEGORIES' => [$categoryIds['SECOND'], $categoryIds['THIRD']],
            ],
            [
                'NAME' => 'Генеральный директор',
                'CODE' => 'ceo',
                'CATEGORIES' => [$categoryIds['FIRST'], $categoryIds['SECOND'], $categoryIds['THIRD']],
            ],
        ];

        foreach ($positions as $pos) {
            $helper->Iblock()->saveElementByCode(
                $positionsIblockId,
                [
                    'NAME' => $pos['NAME'],
                    'CODE' => $pos['CODE'],
                    'ACTIVE' => 'Y',
                ],
                [
                    'ALLOWED_CATEGORIES' => $pos['CATEGORIES'],
                ]
            );
        }

        $this->outSuccess('Категории комфорта и должности успешно созданы.');
    }

    public function down()
    {
        Loader::includeModule('iblock');
        $helper = $this->getHelperManager();

        $iblocks = IblockTable::getList([
            'filter' => ['=CODE' => ['comfort_categories', 'positions']],
            'select' => ['ID'],
        ])->fetchAll();

        foreach ($iblocks as $iblock) {
            $elements = ElementTable::getList([
                'filter' => ['=IBLOCK_ID' => $iblock['ID']],
                'select' => ['ID'],
            ])->fetchAll();

            foreach ($elements as $el) {
                $helper->Iblock()->deleteElement($el['ID']);
            }
        }
    }
}
