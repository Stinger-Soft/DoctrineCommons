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
#[ORM\InheritanceType('JOINED')]
class Blog implements BlogInterface {

	#[ORM\Id]
	#[ORM\Column(type: "integer")]
	#[ORM\GeneratedValue(strategy: 'IDENTITY')]
	private ?int $id = null;

	#[ORM\Column(name: "title", type: "string", length: 128)]
	private ?string $title = null;

	#[ORM\ManyToOne(targetEntity:SoftdeletableCategory::class, inversedBy:"blogs")]
	#[ORM\JoinColumn(name:"category_id", referencedColumnName:"id")]
	private ?SoftdeletableCategory $category = null;

	#[ORM\ManyToMany(targetEntity: Tag::class, inversedBy: "blogs")]
	#[ORM\JoinTable(name: "blog_tag")]
	private Collection $tags;

	public function __construct() {
		$this->tags = new ArrayCollection();
	}

	public function getId(): ?int {
		return $this->id;
	}

	public function setTitle(?string $title): void {
		$this->title = $title;
	}

	public function getTitle(): ?string {
		return $this->title;
	}

	public function getCategory(): ?SoftdeletableCategory {
		return $this->category;
	}

	public function setCategory(?SoftdeletableCategory $category): self {
		$this->category = $category;
		return $this;
	}

	public function addTag(Tag $tag): self {
		$this->tags->add($tag);
		return $this;
	}
}
