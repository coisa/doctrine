<?php declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use CoiSA\Doctrine\Common\ConfigProvider as CommonConfigProvider;
use CoiSA\Doctrine\DBAL\ConfigProvider as DbalConfigProvider;
use CoiSA\Doctrine\DBAL\Migrations\ConfigProvider as MigrationsConfigProvider;
use CoiSA\Doctrine\PDO\ConfigProvider as PdoConfigProvider;
use Zend\ConfigAggregator\ConfigAggregator;
use Zend\ConfigAggregator\PhpFileProvider;

$aggregator = new ConfigAggregator(
    [
        new PhpFileProvider('config/autoload/{{,*.}global,{,*.}local}.php'),
        # PDO
        PdoConfigProvider::class,
        # EventManager
        CommonConfigProvider::class,
        # DBAL
        DbalConfigProvider::class,
        # DBAL Migrations
        MigrationsConfigProvider::class,
    ]
);

return $aggregator->getMergedConfig();
