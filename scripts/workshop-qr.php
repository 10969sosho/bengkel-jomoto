<?php

use App\Services\OcbcPaymentService;
use App\Services\WorkshopQr;
use Illuminate\Contracts\Console\Kernel;

if (PHP_SAPI !== 'cli') {
    exit;
}
$notify = ($argv[1] ?? '') === 'notify';
$base = $notify ? dirname(__DIR__) : dirname(__DIR__, 2).'/jomotocenter.com';
chdir($base);
require $base.'/vendor/autoload.php';
$app = require $base.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$data = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
if ($notify) {
    echo app(WorkshopQr::class)->notify($data);
} else {
    echo json_encode(app(OcbcPaymentService::class)->workshopQr($data), JSON_THROW_ON_ERROR);
}
