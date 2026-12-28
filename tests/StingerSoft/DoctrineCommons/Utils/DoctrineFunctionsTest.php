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

use Doctrine\Persistence\Proxy;
use PHPUnit\Framework\Attributes\RequiresPhp;
use StingerSoft\DoctrineCommons\AbstractORMTestCase;
use StingerSoft\DoctrineCommons\Fixtures\ORM\SoftdeletableCategory;
use StingerSoft\DoctrineCommons\Fixtures\ORM\Blog;
use StingerSoft\DoctrineCommons\Fixtures\ORM\IconifiedBlog;
use Symfony\Component\HttpKernel\KernelInterface;
use StingerSoft\TestBundle\StingerSoftTestBundle;
use StingerSoft\DoctrineCommons\Fixtures\ORM\BlogInterface;
use StingerSoft\DoctrineCommons\Fixtures\ORM\Tag;
use StingerSoft\DoctrineCommons\Fixtures\ORM\BlogWithNiceConstructor;
use StingerSoft\DoctrineCommons\Fixtures\ORM\ProxyBlog;

class DoctrineFunctionsTest extends AbstractORMTestCase {

	protected function setUp(): void {
		$this->createEntityManager();
	}

	protected function getDoctrineService(?KernelInterface $kernel = null): DoctrineFunctions {
		return new DoctrineFunctions($this->createRegistry(), $this->createTranslator(), $kernel);
	}

	protected function mockKernel(array $bundles = array()): KernelInterface {
		$kernel = $this->createStub(KernelInterface::class);
		$kernel->method('getBundles')->willReturn($bundles);
		return $kernel;
	}

	private function loadCategoryThroughBlog(): SoftdeletableCategory {
		$category = new SoftdeletableCategory();
		$category->setTitle('NotDeleted');
		$this->em->persist($category);
		$blog = new Blog();
		$blog->setTitle('blog1');
		$blog->setCategory($category);
		$this->em->persist($blog);
		$this->em->flush();
		$this->em->clear();

		$category = $this->em->getRepository(Blog::class)->findOneBy(array('title' => 'blog1'))->getCategory();
		$this->assertTrue($this->em->isUninitializedObject($category));
		return $category;
	}

	public function testUnproxifyGeneratedProxy(): void {
		$this->createEntityManager(false);
		$category = $this->loadCategoryThroughBlog();
		$this->assertInstanceOf(Proxy::class, $category);

		$real = $this->getDoctrineService()->unproxifyFilter($category);
		$this->assertSame(SoftdeletableCategory::class, get_class($real));
		$this->assertSame('NotDeleted', $real->getTitle());
	}

	#[RequiresPhp('>= 8.4')]
	public function testUnproxifyNativeLazyObject(): void {
		$real = $this->getDoctrineService()->unproxifyFilter($this->loadCategoryThroughBlog());
		$this->assertSame(SoftdeletableCategory::class, get_class($real));
		$this->assertSame('NotDeleted', $real->getTitle());
	}

	public function testUnproxifyOtherValues(): void {
		$blog = new Blog();
		$this->assertSame($blog, $this->getDoctrineService()->unproxifyFilter($blog));
		$this->assertNull($this->getDoctrineService()->unproxifyFilter(new ProxyBlog()));
		$this->assertNull($this->getDoctrineService()->unproxifyFilter('string'));
	}

	protected function getUsedEntityFixtures(): array {
		return array(
			Blog::class,
			IconifiedBlog::class,
			SoftdeletableCategory::class,
			Tag::class
		);
	}

	public function testGetEntityIcon(): void {
		$blog = new Blog();

		$blogIcon = $this->getDoctrineService()->getEntityIcon($blog);
		$this->assertNull($blogIcon);
		$blogIcon = $this->getDoctrineService()->getEntityIcon(get_class($blog));
		$this->assertNull($blogIcon);
		$blogIcon = $this->getDoctrineService()->getEntityIcon($blog, "purpose");
		$this->assertNull($blogIcon);
		$blogIcon = $this->getDoctrineService()->getEntityIcon(get_class($blog), "purpose");
		$this->assertNull($blogIcon);

		$iconBlog = new IconifiedBlog();
		$iconBlogIcon = $this->getDoctrineService()->getEntityIcon($iconBlog);
		$this->assertNotNull($iconBlogIcon);
		$this->assertEquals($iconBlogIcon, 'icon');
		$iconBlogIcon = $this->getDoctrineService()->getEntityIcon(get_class($iconBlog));
		$this->assertNotNull($iconBlogIcon);
		$this->assertEquals($iconBlogIcon, 'icon');
		$iconBlogIcon = $this->getDoctrineService()->getEntityIcon($iconBlog, "purpose");
		$this->assertNotNull($iconBlogIcon);
		$this->assertEquals($iconBlogIcon, 'purpose');
		$iconBlogIcon = $this->getDoctrineService()->getEntityIcon(get_class($iconBlog), "purpose");
		$this->assertNotNull($iconBlogIcon);
		$this->assertEquals($iconBlogIcon, 'purpose');
	}

	public function testGetBundleNameWOKernel(): void {
		$this->expectException(\InvalidArgumentException::class);
		$this->getDoctrineService()->getBundleName('Test');
	}

	public function testGetBundleNameUnkownEntity(): void {
		$name = $this->getDoctrineService($this->mockKernel())->getBundleName('Test');
		$this->assertNull($name);
	}

	public function testGetBundleName(): void {
		$bundles = array(
			'StingerSoftTestBundle' => StingerSoftTestBundle::class
		);
		$name = $this->getDoctrineService($this->mockKernel($bundles))->getBundleName('StingerSoft\\TestBundle\\Entity\\Test');
		$this->assertEquals('StingerSoftTestBundle', $name);
	}

	public function testGetBundleNameForObject(): void {
		$bundles = array(
			'StingerSoftTestBundle' => StingerSoftTestBundle::class
		);
		$name = $this->getDoctrineService($this->mockKernel($bundles))->getBundleName(new Blog());
		$this->assertNull($name);
	}

	public function testGetEntitiesByParent(): void {
		$this->assertEmpty($this->getDoctrineService()->getEntitiesByParent(SoftdeletableCategory::class));
		$this->assertContains(IconifiedBlog::class, $this->getDoctrineService()->getEntitiesByParent(Blog::class));
	}

	public function testGetEntitiesByInterface(): void {
		$result = $this->getDoctrineService()->getEntitiesByInterface(BlogInterface::class);
		$this->assertContains(IconifiedBlog::class, $result);
		$this->assertContains(Blog::class, $result);
	}

	public function testGetEntitiesByParentPrefixed(): void {
		$bundles = array(
			'StingerSoftTestBundle' => StingerSoftTestBundle::class
		);
		$this->assertEmpty($this->getDoctrineService($this->mockKernel($bundles))->getEntitiesByParent(SoftdeletableCategory::class, true));
		$result = $this->getDoctrineService($this->mockKernel($bundles))->getEntitiesByParent(Blog::class, true);
		$this->assertNotEmpty($result);
		$this->assertArrayHasKey('', $result);
		$result = $result[''];
		$this->assertCount(1, $result);
		$this->assertArrayHasKey(IconifiedBlog::class, $result);
		$this->assertEquals('Blog with Icon', $result[IconifiedBlog::class]);
	}

	public function testGetEntitiesByInterfacePrefixed(): void {
		$bundles = array(
			'StingerSoftTestBundle' => StingerSoftTestBundle::class
		);
		$result = $this->getDoctrineService($this->mockKernel($bundles))->getEntitiesByInterface(BlogInterface::class, true);
		$this->assertNotEmpty($result);
		$this->assertArrayHasKey('', $result);
		$result = $result[''];

		$this->assertCount(2, $result);
		$this->assertArrayHasKey(IconifiedBlog::class, $result);
		$this->assertEquals('Blog with Icon', $result[IconifiedBlog::class]);
		$this->assertArrayHasKey(Blog::class, $result);
		$this->assertEquals('Blog', $result[Blog::class]);
	}

	public function testGetHumanReadableEntityName(): void {
		$name = $this->getDoctrineService()->getHumanReadableEntityName(Blog::class);
		$this->assertEquals('Blog', $name);

		$name = $this->getDoctrineService()->getHumanReadableEntityName(IconifiedBlog::class);
		$this->assertEquals('Blog with Icon', $name);

		$name = $this->getDoctrineService()->getHumanReadableEntityName(SoftdeletableCategory::class);
		$this->assertEquals('DeleteableCategory', $name);

		$name = $this->getDoctrineService()->getHumanReadableEntityName(BlogInterface::class);
		$this->assertEquals('BlogInterface', $name);

		$name = $this->getDoctrineService()->getHumanReadableEntityName(23);
		$this->assertNull($name);

		$name = $this->getDoctrineService()->getHumanReadableEntityName(BlogWithNiceConstructor::class);
		$this->assertEquals('BlogWithNiceConstructor', $name);
	}
}
