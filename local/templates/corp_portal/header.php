<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

// Глобальный объект текущего пользователя
global $USER;

// Обработка выхода из любой страницы портала
if (isset($_GET['logout']) && $_GET['logout'] === 'yes' && is_object($USER)) {
    $USER->Logout();// завершает текущую сессию пользователя и очищает
    LocalRedirect($APPLICATION->GetCurPage(false)); // перенаправляет на ту же страницу, но уже без параметра ?logout=yes
}

$isAuthorized = is_object($USER) && $USER->IsAuthorized();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php $APPLICATION->ShowTitle(); ?> — Only.Portal</title>

    <?php $APPLICATION->ShowHead();// подключает мета-теги, системные скрипты ядра, стили компонентов и файлы стилей шаблона ?>
</head>

<body>
<?php $APPLICATION->ShowPanel(); // «Эрмитаж» / чёрную панель управления?>

<header class="topbar">
    <div class="topbar__inner">
        <a href="/cars/index.php" class="topbar__logo">
            Only <span style="font-weight: 400; color: #64748b;">· Портал сотрудника</span>
        </a>

        <?php if ($isAuthorized): ?>
            <?php
            $APPLICATION->IncludeComponent(
                'bitrix:menu',
                'top_nav',
                [
                    'ROOT_MENU_TYPE' => 'corp_top',
                    'MAX_LEVEL' => '1',
                    'USE_EXT' => 'N',
                    'ALLOW_MULTI_SELECT' => 'N',
                    'MENU_CACHE_TYPE' => 'N',
                ],
                false
            );
            ?>

            <div class="topbar__actions">
                <?php
                $lastName = trim((string)$USER->GetLastName());
                $firstName = trim((string)$USER->GetFirstName());
                $secondName = trim((string)$USER->GetSecondName());

                $shortName = $lastName;
                if ($firstName !== '') {
                    $shortName .= ' ' . mb_substr($firstName, 0, 1) . '.';
                }
                if ($secondName !== '') {
                    $shortName .= ' ' . mb_substr($secondName, 0, 1) . '.';
                }
                if (trim($shortName) === '') {
                    $shortName = (string)$USER->GetLogin();
                }
                ?>
                <span class="topbar__user"><?= htmlspecialcharsbx(trim($shortName)) ?></span>
                <a href="?logout=yes" class="btn btn--outline">Выход</a>
            </div>

        <?php endif; ?>
    </div>
</header>

<main class="container">
    <?php
    // Берем точную дату окончания демо-лицензии из ядра Битрикс (если константа определена)
    if (defined('TRIAL_EXPIRE_DATE') && TRIAL_EXPIRE_DATE > 0) {
        $expireDate = FormatDate('d.m.Y H:i', TRIAL_EXPIRE_DATE);
    } else {
        // Запасной вариант: 30 дней от даты установки (21.12.2026 -> 20.01.2027)
        $expireDate = '20.01.2027';
    }
    ?>
    <div style="background-color: #fff3cd; color: #856404; border-bottom: 1px solid #ffeeba; padding: 10px 16px; text-align: center; font-size: 14px;">
        <strong>Внимание:</strong> демонстрационный стенд работает на пробной лицензии «1С-Битрикс» и прекратит работу <strong><?= $expireDate ?></strong>.
    </div>


    <?php if (!$isAuthorized): ?>
        <div class="card" style="max-width: 480px; margin: 40px auto;">
            <h1 style="margin: 0 0 8px 0; font-size: 20px; line-height: 1.3;">Вход в Only.Portal</h1>
            <p style="margin: 0 0 20px 0; color: #475569; font-size: 14px; line-height: 1.5;">
                Внутренний сервис бронирования транспорта и рабочих файлов для сотрудников Only.
            </p>



            <div class="alert alert--info" style="margin-bottom: 16px; font-size: 13px; line-height: 1.5;">
                <strong>Тестовые сотрудники (пароль <code>EmployeePass123!</code>):</strong><br>
                • <code>emp_manager</code> — Менеджер (Стандарт)<br>
                • <code>emp_head</code> — Руководитель отдела (Комфорт, Стандарт)<br>
                • <code>emp_ceo</code> — Гендиректор (Бизнес, Комфорт, Стандарт)<br><br>
                <strong>Штатный водитель (пароль <code>DriverPass123!</code>):</strong><br>
                • <code>driver_ivanov</code> — Водитель (группа <code>DRIVERS</code>, без прав бронирования)
            </div>


            <?php
            $APPLICATION->IncludeComponent(
                'bitrix:system.auth.form',
                '',
                [
                    'REGISTER_URL' => '',
                    'FORGOT_PASSWORD_URL' => '',
                    'PROFILE_URL' => '',
                    'SHOW_ERRORS' => 'Y',
                    'SHOW_AUTH_SERVICES' => 'N',
                ],
                false
            );
            ?>

        </div>
        <?php
        require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php');
        die();
        ?>
    <?php endif; ?>

    <h1 class="page-title"><?php $APPLICATION->ShowTitle(false); ?></h1>
