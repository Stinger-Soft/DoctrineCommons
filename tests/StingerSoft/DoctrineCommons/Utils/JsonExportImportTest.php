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

namespace StingerSoft\DoctrineCommons\Utils;

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use StingerSoft\DoctrineCommons\AbstractORMTestCase;

class JsonExportImportTest extends AbstractORMTestCase {

	private string $file;

	protected function setUp(): void {
		$this->file = tempnam(sys_get_temp_dir(), 'stinger');
	}

	protected function tearDown(): void {
		unlink($this->file);
	}

	protected function getUsedEntityFixtures(): array {
		return array();
	}

	private static function createDatabase(): Connection {
		$connection = self::createConnection();
		$connection->executeStatement('CREATE TABLE test_table (column_1 VARCHAR(20), column_2 VARCHAR(20))');
		$connection->executeStatement('CREATE TABLE test_table_2 (id INTEGER PRIMARY KEY, column_1 VARCHAR(20))');
		return $connection;
	}

	public function testExport(): void {
		$connection = self::createDatabase();
		$connection->insert('test_table', array('column_1' => 'data_1_0', 'column_2' => 'data_2_0'));
		$connection->insert('test_table', array('column_1' => 'data_1_1', 'column_2' => 'data_2_1'));
		$connection->insert('test_table_2', array('id' => 7, 'column_1' => 'data'));

		$calls = array();
		$exporter = new JsonExporter($connection);
		$exporter->addListener(static function(string $table, int $tableNum, int $tableCount, int $rowNum, int $rowCount) use (&$calls) {
			$calls[] = array($table, $rowNum, $rowCount);
		});
		$this->assertSame(3, $exporter->exportToFilename($this->file));

		$this->assertSame(array(
			'test_table'   => array(
				array('column_1' => 'data_1_0', 'column_2' => 'data_2_0'),
				array('column_1' => 'data_1_1', 'column_2' => 'data_2_1')
			),
			'test_table_2' => array(
				array('id' => 7, 'column_1' => 'data')
			)
		), json_decode(file_get_contents($this->file), true));
		$this->assertContains(array('test_table', 2, 2), $calls);
	}

	/**
	 * @return iterable<string, array{class-string<JsonImporter>}>
	 */
	public static function provideImporters(): iterable {
		yield 'json' => array(JsonImporter::class);
		yield 'stream' => array(JsonStreamImporter::class);
	}

	#[DataProvider('provideImporters')]
	public function testImportWritesAllRows(string $importerClass): void {
		file_put_contents($this->file, json_encode(array(
			'TEST_TABLE_2' => array(array('id' => 7, 'column_1' => 'data')),
			'unknown'      => array(array('id' => 1))
		)));
		$connection = self::createDatabase();
		(new $importerClass($connection))->import($this->file);
		$this->assertEquals(array(array('id' => 7, 'column_1' => 'data')), $connection->fetchAllAssociative('SELECT * FROM test_table_2'));
	}
}
