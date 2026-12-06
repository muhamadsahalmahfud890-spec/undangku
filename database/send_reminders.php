<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/App.php';

use Core\App;
use Services\NotificationService;

App::boot(dirname(__DIR__));

$result = (new NotificationService())->sendExpiryReminders();
echo sprintf(
    "Pengingat masa aktif selesai: 7-hari=%d, 3-hari=%d\n",
    $result['sent_7d'],
    $result['sent_3d']
);
