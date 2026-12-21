<?php

namespace Sprint\Migration;


class ExportDriversGroup20261215171223 extends Version
{
    protected $author = 'admin';

    protected $description = 'Экспорт группы пользователей Водители (DRIVERS)
Миграция групп пользователей
Группы:
[-][DRIVERS] Водители[/]';

    protected $moduleVersion = '6.0.6';

    /**
     * @throws Exceptions\HelperException
     * @return bool|void
     */
    public function up()
    {
        $helper = $this->getHelperManager();

        $helper->UserGroup()->saveGroup('DRIVERS',array (
  'ACTIVE' => 'Y',
  'C_SORT' => '100',
  'ANONYMOUS' => 'N',
  'NAME' => 'Водители',
  'DESCRIPTION' => 'Штатные водители',
  'SECURITY_POLICY' => 
  array (
  ),
));
    }

}
