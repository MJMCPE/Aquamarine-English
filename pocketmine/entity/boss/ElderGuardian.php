<?php

/**
 *
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * @author - MaruselPlay
 * @link https://github.com/MaruselPlay/Aquamarine-Private
 * VK - https://vk.com/maruselplay
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\entity\boss;

use pocketmine\entity\Animal;
use pocketmine\entity\behavior\{
		LookAtPlayerBehavior, PanicBehavior, RandomLookaroundBehavior, StrollBehavior
};
use pocketmine\entity\Entity;
use pocketmine\item\Item as ItemItem;

class ElderGuardian extends Animal {
	public const int NETWORK_ID = self::ELDER_GUARDIAN;

	public float $width = 1.45;
	public float $height = 0;

	public float $drag = 0.2;
	public float $gravity = 0.3;

	public function getName() : string{
		return "Elder Guardian";
	}

	public function initEntity(): void{
		$this->addBehavior(new PanicBehavior($this, 0.25, 2.0));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		$this->setMaxHealth(80);
		$this->setGenericFlag(Entity::DATA_FLAG_ELDER, true);
		parent::initEntity();
	}

	public function getDrops(): array{
		return [
			ItemItem::get(ItemItem::PRISMARINE_CRYSTALS, 0, mt_rand(0, 1)),
			ItemItem::get(ItemItem::PRISMARINE_SHARD, 0, mt_rand(0, 2))
		];
	}

	public function getXpDropAmount(): int{
		return 10;
	}
}
