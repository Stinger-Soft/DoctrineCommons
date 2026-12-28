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

namespace StingerSoft\DoctrineCommons\DQL;

use PHPUnit\Framework\Attributes\DataProvider;
use StingerSoft\DoctrineCommons\AbstractORMTestCase;
use StingerSoft\DoctrineCommons\Fixtures\ORM\Blog;
use StingerSoft\DoctrineCommons\Fixtures\ORM\IconifiedBlog;
use StingerSoft\DoctrineCommons\Fixtures\ORM\SoftdeletableCategory;
use StingerSoft\DoctrineCommons\Fixtures\ORM\Tag;

class FunctionsTest extends AbstractORMTestCase {

	/** @var int[] */
	private array $tagIds = array();

	protected function setUp(): void {
		$config = $this->createEntityManager()->getConfiguration();
		$config->addCustomNumericFunction('SIZEIN', SizeIn::class);
		$config->addCustomStringFunction('TYPE', Type::class);
		$config->addCustomStringFunction('FIRST', FirstFunction::class);
		$config->addCustomStringFunction('REPLACE', ReplaceFunction::class);

		$tags = array(new Tag(), new Tag(), new Tag());
		array_map($this->em->persist(...), $tags);
		$category = new SoftdeletableCategory();
		$category->setTitle('category');
		$this->em->persist($category);

		$first = (new Blog())->addTag($tags[0])->addTag($tags[1])->setCategory($category);
		$first->setTitle('first');
		$this->em->persist($first);
		$second = (new IconifiedBlog())->addTag($tags[2])->setCategory($category);
		$second->setTitle('second');
		$this->em->persist($second);
		$this->em->flush();
		$this->tagIds = array_map(static fn(Tag $tag) => $tag->getId(), $tags);
	}

	protected function getUsedEntityFixtures(): array {
		return array(Blog::class, IconifiedBlog::class, SoftdeletableCategory::class, Tag::class);
	}

	private function fetchColumn(string $dql, array $parameters = array()): array {
		return $this->em->createQuery($dql)->setParameters($parameters)->getSingleColumnResult();
	}

	public static function provideInLists(): iterable {
		yield 'literals' => array('(1, 3)', array());
		yield 'named parameters' => array('(:a, :b)', array('a' => 1, 'b' => 3));
		yield 'positional parameters' => array('(?1, ?2)', array(1 => 1, 2 => 3));
	}

	#[DataProvider('provideInLists')]
	public function testSizeIn(string $list, array $parameters): void {
		$this->assertSame(array(1, 2, 3), $this->tagIds);
		$dql = 'SELECT b.title FROM ' . Blog::class . ' b WHERE SIZEIN(b.tags, ' . $list . ') = 1 ORDER BY b.title';
		$this->assertSame(array('first', 'second'), $this->fetchColumn($dql, $parameters));
	}

	public function testSizeInCountsOnlyListedValues(): void {
		$dql = 'SELECT b.title FROM ' . Blog::class . ' b WHERE SIZEIN(b.tags, (1, 2)) = ';
		$this->assertSame(array('first'), $this->fetchColumn($dql . '2'));
		$this->assertSame(array('second'), $this->fetchColumn($dql . '0'));
	}

	public function testSizeInOnInverseSide(): void {
		$dql = 'SELECT t.id FROM ' . Tag::class . ' t WHERE SIZEIN(t.blogs, (:blog)) = 1 ORDER BY t.id';
		$blog = $this->em->getRepository(Blog::class)->findOneBy(array('title' => 'first'));
		$this->assertSame(array(1, 2), $this->fetchColumn($dql, array('blog' => $blog->getId())));
	}

	public function testType(): void {
		$dql = 'SELECT TYPE(b) FROM ' . Blog::class . ' b ORDER BY b.title';
		$this->assertSame(array('blog', 'iconifiedblog'), $this->fetchColumn($dql));
	}

	public function testFirst(): void {
		$dql = 'SELECT FIRST(SELECT b.title FROM ' . Blog::class . ' b WHERE b.category = c ORDER BY b.title DESC) FROM ' . SoftdeletableCategory::class . ' c';
		$this->assertSame(array('second'), $this->fetchColumn($dql));
	}

	public function testReplace(): void {
		$dql = "SELECT REPLACE(b.title, 'first', :new) FROM " . Blog::class . ' b ORDER BY b.title';
		$this->assertSame(array('1st', 'second'), $this->fetchColumn($dql, array('new' => '1st')));
	}
}
