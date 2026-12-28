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

namespace StingerSoft\DoctrineCommons\Services;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\ManyToManyOwningSideMapping;
use PHPUnit\Framework\TestCase;

class TablePrefixServiceTest extends TestCase {

	private TablePrefixService $prefixService;

	protected function setUp(): void {
		$this->prefixService = new TablePrefixService();
	}

	public function testSubscribedEvents(): void {
		$this->assertContains('loadClassMetadata', $this->prefixService->getSubscribedEvents());
	}

	public function testPrefixesTableAndJoinTables(): void {
		$cm = $this->createMetadata('User');
		$this->load($cm);
		$this->assertSame('platform_user', $cm->getTableName());
		$this->assertSame('platform_user_group', $this->getJoinTableName($cm));
	}

	public function testInheritedJoinTableIsPrefixedOnce(): void {
		$parent = $this->createMetadata('User');
		$this->load($parent);
		$child = $this->createMetadata('Admin');
		// The ORM clones the mapping of the parent, but both share the join table
		$child->associationMappings['groups'] = clone $parent->associationMappings['groups'];
		$this->load($child);
		$this->assertSame('platform_admin', $child->getTableName());
		$this->assertSame('platform_user_group', $this->getJoinTableName($child));
	}

	public function testSingleTableInheritanceKeepsTableOfRoot(): void {
		$cm = $this->createMetadata('Admin');
		$cm->setInheritanceType(ClassMetadata::INHERITANCE_TYPE_SINGLE_TABLE);
		$cm->rootEntityName = 'StingerSoft\PlatformBundle\Entity\User';
		$this->load($cm);
		$this->assertSame('admin', $cm->getTableName());
		$this->assertSame('user_group', $this->getJoinTableName($cm));
	}

	public function testNamespaceWithoutBundle(): void {
		$cm = $this->createMetadata('User');
		$cm->namespace = 'Test';
		$this->load($cm);
		$this->assertSame('user', $cm->getTableName());
		$this->assertSame('user_group', $this->getJoinTableName($cm));
	}

	public function testSqliteIndexesContainTheTableName(): void {
		$cm = $this->createMetadata('User');
		$cm->table['indexes'] = array('name' => array('columns' => array('name')));
		$this->load($cm, DriverManager::getConnection(array('driver' => 'pdo_sqlite', 'memory' => true))->getDatabasePlatform());
		$this->assertSame(array('platform_platform_user_name' => array('columns' => array('name'))), $cm->table['indexes']);
	}

	private function createMetadata(string $name): ClassMetadata {
		$cm = new ClassMetadata('StingerSoft\PlatformBundle\Entity\\' . $name);
		$cm->namespace = 'StingerSoft\PlatformBundle\Entity';
		$cm->setPrimaryTable(array('name' => strtolower($name)));
		$cm->mapManyToMany(array(
			'fieldName'    => 'groups',
			'targetEntity' => 'StingerSoft\PlatformBundle\Entity\Group',
			'joinTable'    => array('name' => 'user_group')
		));
		return $cm;
	}

	private function getJoinTableName(ClassMetadata $cm): string {
		$mapping = $cm->associationMappings['groups'];
		$this->assertInstanceOf(ManyToManyOwningSideMapping::class, $mapping);
		return $mapping->joinTable->name;
	}

	private function load(ClassMetadata $cm, AbstractPlatform $platform = new MySQLPlatform()): void {
		$connection = $this->createStub(Connection::class);
		$connection->method('getDatabasePlatform')->willReturn($platform);
		$em = $this->createStub(EntityManagerInterface::class);
		$em->method('getConnection')->willReturn($connection);
		$this->prefixService->loadClassMetadata(new LoadClassMetadataEventArgs($cm, $em));
	}
}
