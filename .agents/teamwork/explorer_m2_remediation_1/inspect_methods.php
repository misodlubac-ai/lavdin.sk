<?php
declare(strict_types=1);

$rf = new ReflectionClass('App\Services\SuperAdmin\SuperAdminDebug');
echo "Class: " . $rf->getName() . "\n";
echo "Methods count: " . count($rf->getMethods()) . "\n";
foreach ($rf->getMethods() as $m) {
    echo " - " . $m->getName() . "\n";
}

$rfU = new ReflectionClass('App\Services\SuperAdmin\SuperAdminUsers');
echo "\nClass: " . $rfU->getName() . "\n";
echo "Methods count: " . count($rfU->getMethods()) . "\n";
foreach ($rfU->getMethods() as $m) {
    echo " - " . $m->getName() . "\n";
}
