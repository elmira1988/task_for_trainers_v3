<?php

use \Bitrix\Main\Localization\Loc,
    \Bitrix\Main\EventManager;

Loc::loadMessages(__FILE__);

class trainee_cprop extends CModule
{
    var $MODULE_ID  = 'trainee.cprop';

    function __construct()
    {
        $arModuleVersion = array();
        include __DIR__ . '/version.php';

        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = Loc::getMessage('IEX_CPROP_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('IEX_CPROP_MODULE_DESC');

        $this->PARTNER_NAME = Loc::getMessage('IEX_CPROP_PARTNER_NAME');
        $this->PARTNER_URI = 'https://phpdev.org';

        $this->FILE_PREFIX = 'cprop';
        $this->MODULE_FOLDER = str_replace('.', '_', $this->MODULE_ID);
        $this->FOLDER = 'local';

        $this->INSTALL_PATH_FROM = '/' . $this->FOLDER . '/modules/' . $this->MODULE_ID;
    }
    function isVersionD7()
    {
        return true;
    }

    function DoInstall()
    {
        global $APPLICATION;
        if($this->isVersionD7())
        {
            $this->InstallDB();
            $this->InstallEvents();
            $this->InstallFiles();

            \Bitrix\Main\ModuleManager::registerModule($this->MODULE_ID);
        }
        else
        {
            $APPLICATION->ThrowException(Loc::getMessage('IEX_CPROP_INSTALL_ERROR_VERSION'));
        }
    }

    function DoUninstall()
    {
        \Bitrix\Main\ModuleManager::unRegisterModule($this->MODULE_ID);

        $this->UnInstallFiles();
        $this->UnInstallEvents();
        $this->UnInstallDB();
    }

    function InstallDB()
    {
        return true;
    }

    function UnInstallDB()
    {
        return true;
    }
    function installFiles()
    {
        return true;
    }
    function uninstallFiles()
    {
        return true;
    }

    function getEvents()
    {
        return [
            [
                'FROM_MODULE' => 'iblock',
                'EVENT' => 'OnIBlockPropertyBuildList',
                'TO_CLASS' => 'CIBlockPropertyCProp',
                'TO_METHOD' => 'GetUserTypeDescription',
            ],
            [
                'FROM_MODULE' => 'main',
                'EVENT' => 'OnUserTypeBuildList',
                'TO_CLASS' => 'CUserTypeCProp',
                'TO_METHOD' => 'GetUserTypeDescription',
            ],
            [
                'FROM_MODULE' => 'main',
                'EVENT' => 'OnUserTypeBuildList',
                'TO_CLASS' => 'CUserTypeUserId',
                'TO_METHOD' => 'GetUserTypeDescription',
            ],
        ];
    }

    function InstallEvents()
    {
        $eventManager = EventManager::getInstance();

        $arEvents = $this->getEvents();
        foreach ($arEvents as $arEvent) {
            $eventManager->registerEventHandler(
                $arEvent['FROM_MODULE'],
                $arEvent['EVENT'],
                $this->MODULE_ID,
                $arEvent['TO_CLASS'] ?? 'CIBlockPropertyCProp',
                $arEvent['TO_METHOD']
            );
        }

        return true;
    }

    function UnInstallEvents()
    {
        $eventManager = EventManager::getInstance();

        $arEvents = $this->getEvents();
        foreach ($arEvents as $arEvent) {
            $eventManager->unregisterEventHandler(
                $arEvent['FROM_MODULE'],
                $arEvent['EVENT'],
                $this->MODULE_ID,
                $arEvent['TO_CLASS'] ?? 'CIBlockPropertyCProp',
                $arEvent['TO_METHOD']
            );
        }

        return true;
    }
}