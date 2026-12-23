<?php

declare(strict_types=1);
/*
 * This file is part of coisa/doctrine.
 *
 * (c) Felipe Sayão Lobato Abreu <github@felipeabreu.com.br>
 *
 * This source file is subject to the Apache v2.0 license that is bundled
 * with this source code in the file LICENSE.
 */
namespace CoiSA\Doctrine\Tests;

use CoiSA\Doctrine\Common\ConfigProvider as CommonConfigProvider;
use CoiSA\Doctrine\DBAL\ConfigProvider as DbalConfigProvider;
use CoiSA\Doctrine\DBAL\ConnectionFactory;
use CoiSA\Doctrine\DBAL\Migrations\ConfigProvider as MigrationsConfigProvider;
use CoiSA\Doctrine\DBAL\Migrations\Configuration\ConfigurationFactory;
use CoiSA\Doctrine\PDO\ConfigProvider as PdoConfigProvider;
use CoiSA\Doctrine\PDO\PDOFactory;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Migrations\Configuration\Configuration;
use PDO;
use PHPUnit\Framework\TestCase;

final class ConfigBootstrapTest extends TestCase
{
    public function testBundledBootstrapMapsAllFourProvidersWithoutOpeningAConnection(): void
    {
        foreach ([PdoConfigProvider::class, CommonConfigProvider::class,
            DbalConfigProvider::class, MigrationsConfigProvider::class] as $provider) {
            self::assertTrue(\class_exists($provider));
        }
        $root         = \dirname(__DIR__);
        $config       = require $root . '/config/config.php';
        $dependencies = $config['dependencies'];
        self::assertSame(PDOFactory::class, $dependencies['factories'][PDO::class]);
        self::assertSame(EventManager::class, $dependencies['invokables'][EventManager::class]);
        self::assertSame(ConnectionFactory::class, $dependencies['factories'][Connection::class]);
        self::assertSame(ConfigurationFactory::class, $dependencies['factories'][Configuration::class]);

        $container = require $root . '/config/container.php';
        $settings  = [PDO::class => ['dsn' => 'sqlite::memory:', 'username' => null, 'passwd' => null]];
        $container->setAllowOverride(true);
        $container->setService('config', $settings);
        $container->setAllowOverride(false);
        self::assertSame($settings, $container->get('config'));
        foreach ([PDO::class, EventManager::class, Connection::class, Configuration::class] as $service) {
            self::assertTrue($container->has($service));
        }
    }
}
