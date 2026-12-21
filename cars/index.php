<?php
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php');

$APPLICATION->SetTitle('Подбор служебного автомобиля');


// Значения по умолчанию (завтра с 10:00 до 12:00 — интервал с тестовыми бронями из сидера)
$tomorrowIso = date('Y-m-d', strtotime('+1 day'));
$defaultFrom = $tomorrowIso . 'T10:00';
$defaultTo = $tomorrowIso . 'T12:00';

$dateFromInput = isset($_GET['date_from']) && $_GET['date_from'] !== '' ? (string)$_GET['date_from'] : $defaultFrom;
$dateToInput = isset($_GET['date_to']) && $_GET['date_to'] !== '' ? (string)$_GET['date_to'] : $defaultTo;

// Вызываем компонент подбора доступных автомобилей
$result = $APPLICATION->IncludeComponent(
    'custom:car.available',
    '',
    [
        'CARS_IBLOCK_CODE' => 'cars',
        'POSITIONS_IBLOCK_CODE' => 'positions',
        'COMFORT_IBLOCK_CODE' => 'comfort_categories',
        'BOOKINGS_HL_NAME' => 'CarBookings',
    ],
    false
);

$userInfo = $result['USER_INFO'] ?? null;
$items = $result['ITEMS'] ?? [];
$errors = $result['ERRORS'] ?? [];
?>

<?php //Информация о пользователе ?>
<?php if ($userInfo): ?>
    <div class="user-panel user-panel--split">
        <div class="user-panel__left">
            <div class="user-panel__header">
                <span class="user-panel__name"><?= htmlspecialcharsbx($userInfo['FULL_NAME']) ?></span>
                <span class="user-panel__login">(<?= htmlspecialcharsbx($userInfo['LOGIN']) ?>)</span>
            </div>
            <div class="user-panel__meta">
                <span class="user-panel__label">Должность:</span>
                <strong><?= !empty($userInfo['POSITIONS']) ? htmlspecialcharsbx(implode(', ', $userInfo['POSITIONS'])) : 'не назначена' ?></strong>
            </div>
        </div>

        <div class="user-panel__right">
            <span class="user-panel__label">Доступные категории:</span>
            <div class="badge-list" style="margin: 0;">
                <?php if (!empty($userInfo['ALLOWED_CATEGORIES'])): ?>
                    <?php foreach ($userInfo['ALLOWED_CATEGORIES'] as $catName): ?>
                        <span class="badge"><?= htmlspecialcharsbx($catName) ?></span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="badge badge--gray">Нет доступных категорий</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>


<?php //Форма для отображения доступных машин и брони ?>
<div class="card">
    <form method="GET" action="/cars/" class="filter-form">
        <div class="form-group">
            <label for="date_from">Начало поездки</label>
            <input type="datetime-local"
                   id="date_from"
                   name="date_from"
                   class="form-control"
                   value="<?= htmlspecialcharsbx($dateFromInput) ?>"
                   required>
        </div>

        <div class="form-group">
            <label for="date_to">Окончание поездки</label>
            <input type="datetime-local"
                   id="date_to"
                   name="date_to"
                   class="form-control"
                   value="<?= htmlspecialcharsbx($dateToInput) ?>"
                   required>
        </div>

        <button type="submit" class="btn btn--primary">Найти свободные авто</button>
    </form>
    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $error): ?>
            <div class="alert alert--warning"><?= htmlspecialcharsbx($error) ?></div>
        <?php endforeach; ?>
    <?php elseif ($userInfo && empty($userInfo['ALLOWED_CATEGORIES'])): ?>
        <div class="alert alert--info">
            Для вашей учётной записи не настроены доступные категории комфорта служебного транспорта.
        </div>
    <?php elseif (empty($items)): ?>
        <div class="alert alert--info">
            На выбранный интервал времени свободных автомобилей доступных вам категорий не найдено.
        </div>
    <?php else: ?>
        <table class="cars-table">
            <thead>
            <tr>
                <th>Модель автомобиля</th>
                <th>Госномер</th>
                <th>Категория комфорта</th>
                <th>Закреплённый водитель</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $car): ?>
                <tr>
                    <td><strong><?= htmlspecialcharsbx($car['MODEL']) ?></strong></td>
                    <td><span class="car-number"><?= htmlspecialcharsbx($car['STATE_NUMBER']) ?></span></td>
                    <td>
                            <span class="badge">
                                <?= htmlspecialcharsbx($car['COMFORT_CATEGORY']['NAME'] ?? '—') ?>
                            </span>
                    </td>
                    <td>
                        <?php if (!empty($car['DRIVER'])): ?>
                            <div><?= htmlspecialcharsbx($car['DRIVER']['FULL_NAME']) ?></div>
                            <?php if ($car['DRIVER']['PHONE'] !== ''): ?>
                                <span class="driver-phone"><?= htmlspecialcharsbx($car['DRIVER']['PHONE']) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color: #94a3b8;">Не назначен</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php');
