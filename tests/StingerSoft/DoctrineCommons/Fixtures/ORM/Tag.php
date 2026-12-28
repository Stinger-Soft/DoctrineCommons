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

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Tag {

	#[ORM\Id]
	#[ORM\Column(type: "integer")]
	#[ORM\GeneratedValue(strategy: 'IDENTITY')]
	private ?int $id = null;

	#[ORM\ManyToMany(targetEntity: Blog::class, mappedBy: "tags")]
	private Collection $blogs;

	public function __construct() {
		$this->blogs = new ArrayCollection();
	}

	public function getId(): ?int {
		return $this->id;
	}
}
