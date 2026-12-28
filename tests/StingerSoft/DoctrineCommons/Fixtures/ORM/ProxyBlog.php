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
namespace StingerSoft\DoctrineCommons\Fixtures\ORM;

use Doctrine\Persistence\Proxy;

class ProxyBlog implements Proxy {

	public function __load(): void {
	}

	public function __isInitialized(): bool {
		return false;
	}

	public function getId(): ?int {
		return 0;
	}
}
