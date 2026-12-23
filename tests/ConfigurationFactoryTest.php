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

use CoiSA\Doctrine\DBAL\Migrations\Configuration\ConfigurationFactory;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Migrations\Configuration\Configuration;
use Doctrine\DBAL\Migrations\Finder\MigrationFinderInterface;
use Doctrine\DBAL\Migrations\MigrationException;
use Doctrine\DBAL\Migrations\OutputWriter;
use Doctrine\DBAL\Migrations\QueryWriter;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use TypeError;

final class ConfigurationFactoryTest extends TestCase
{
    public function testAppliesOptionsAndPreservesCollaboratorsWithoutConnecting(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::never())->method('connect');
        $output = new OutputWriter();
        $query  = $this->createMock(QueryWriter::class);
        $finder = $this->createMock(MigrationFinderInterface::class);
        $finder->expects(self::once())->method('findMigrations')
            ->with('synthetic-migrations', 'SyntheticMigrations')->willReturn([]);
        $settings = [
            'name'                 => 'Synthetic migrations',
            'table_name'           => 'synthetic_versions',
            'column_name'          => 'synthetic_version',
            'migrations_namespace' => 'SyntheticMigrations',
            'migrations_directory' => 'synthetic-migrations',
            'migrations'           => [],
            'custom_template'      => 'synthetic-template',
        ];
        $config = (new ConfigurationFactory())($this->container([
            Connection::class               => $connection,
            OutputWriter::class             => $output,
            QueryWriter::class              => $query,
            MigrationFinderInterface::class => $finder,
            'config'                        => [Configuration::class => $settings],
        ]));

        self::assertSame('Synthetic migrations', $config->getName());
        self::assertSame('synthetic_versions', $config->getMigrationsTableName());
        self::assertSame('synthetic_version', $config->getMigrationsColumnName());
        self::assertSame('SyntheticMigrations', $config->getMigrationsNamespace());
        self::assertSame('synthetic-migrations', $config->getMigrationsDirectory());
        self::assertSame('synthetic-template', $config->getCustomTemplate());
        self::assertSame([], $config->getMigrations());
        self::assertSame($connection, $config->getConnection());
        self::assertSame($output, $config->getOutputWriter());
        self::assertSame($query, $config->getQueryWriter());
    }

    public function testEmptyArrayAndMissingSettingsKeepDefaults(): void
    {
        foreach ([[], ['config' => []], ['config' => [Configuration::class => []]]] as $settings) {
            $connection = $this->createMock(Connection::class);
            $connection->expects(self::never())->method('connect');
            $settings[Connection::class] = $connection;
            $config                      = (new ConfigurationFactory())($this->container($settings));
            self::assertSame($connection, $config->getConnection());
            self::assertSame('doctrine_migration_versions', $config->getMigrationsTableName());
        }
    }

    public function testUnknownConfigurationKeyIsRejected(): void
    {
        $this->expectException(MigrationException::class);
        (new ConfigurationFactory())($this->container([
            Connection::class => $this->createMock(Connection::class),
            'config'          => [Configuration::class => ['unknown' => true]],
        ]));
    }

    public function testNonArrayConfigurationIsRejected(): void
    {
        $this->expectException(TypeError::class);
        (new ConfigurationFactory())($this->container([
            Connection::class => $this->createMock(Connection::class),
            'config'          => [Configuration::class => 'invalid'],
        ]));
    }

    private function container(array $services): ContainerInterface
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturnCallback(static function ($id) use ($services): bool {
            return \array_key_exists($id, $services);
        });
        $container->method('get')->willReturnCallback(static function ($id) use ($services) {
            return $services[$id];
        });

        return $container;
    }
}
