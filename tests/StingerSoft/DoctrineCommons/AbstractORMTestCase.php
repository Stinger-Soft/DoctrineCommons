<?php
declare(strict_types=1);

/*
 * This file is part of the Stinger Doctrine-Commons package.
 *
 * (c) Oliver Kotte <oliver.kotte@stinger-soft.net>
 * (c) Florian Meyer <florian.meyer@stinger-soft.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace StingerSoft\DoctrineCommons;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Provides an entity manager on an sqlite database in memory
 */
abstract class AbstractORMTestCase extends TestCase {

	protected EntityManager $em;

	/**
	 * Get a list of used fixture classes
	 *
	 * @return class-string[]
	 */
	abstract protected function getUsedEntityFixtures(): array;

	protected static function createConnection(): Connection {
		return DriverManager::getConnection(array(
			'driver' => 'pdo_sqlite',
			'memory' => true
		));
	}

	protected function createEntityManager(bool $nativeLazyObjects = PHP_VERSION_ID >= 80400): EntityManager {
		$config = new Configuration();
		$config->setMetadataDriverImpl(new AttributeDriver(array(__DIR__ . '/Fixtures')));
		$config->setProxyDir(sys_get_temp_dir() . '/stinger-doctrine-commons');
		$config->setProxyNamespace('Proxy');
		$config->setAutoGenerateProxyClasses(true);
		if($nativeLazyObjects) {
			$config->enableNativeLazyObjects(true);
		}
		$this->em = new EntityManager(self::createConnection(), $config);
		$schemaTool = new SchemaTool($this->em);
		$schemaTool->createSchema(array_map($this->em->getClassMetadata(...), $this->getUsedEntityFixtures()));
		return $this->em;
	}

	protected function createRegistry(): ManagerRegistry {
		$registry = $this->createStub(ManagerRegistry::class);
		$registry->method('getManagerForClass')->willReturn($this->em);
		$registry->method('getManager')->willReturn($this->em);
		return $registry;
	}

	protected function createTranslator(): TranslatorInterface {
		$translator = $this->createStub(TranslatorInterface::class);
		$translator->method('trans')->willReturnArgument(0);
		return $translator;
	}
}
