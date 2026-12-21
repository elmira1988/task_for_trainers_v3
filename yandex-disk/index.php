<?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");

/** @var CMain $APPLICATION */
$APPLICATION->SetTitle("Title");

$APPLICATION->SetTitle("Яндекс Диск");
?><?$APPLICATION->IncludeComponent(
	"custom:yandex.disk",
	"",
	Array(
		"BASE_FOLDER" => "/bitrix_test"
	)
);?><?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>