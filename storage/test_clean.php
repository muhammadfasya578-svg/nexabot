<?php
require __DIR__ . '/../vendor/autoload.php';

$content = "Kakak mau dibantu tebus emas yang masih digadaikan atau mau jual emas langsung ya? 🙏";

echo "Original: " . $content . "\n";

$res = App\Services\AI\AIResponseService::cleanResponseContent($content);

echo "Cleaned: '" . $res . "'\n";
