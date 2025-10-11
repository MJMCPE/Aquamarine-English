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

namespace pocketmine\entity\hostile;

use pocketmine\entity\Animal;
use pocketmine\item\Item as ItemItem;
use pocketmine\entity\behavior\{StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior, PanicBehavior};

class Guardian extends Animal {
	public const int NETWORK_ID = self::GUARDIAN;

	public float $width = 0.95;
	public float $height = 0;

	public float $gravity = 0;

	public function getName(): string{
		return "Guardian";
	}

	public function initEntity(): void{
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		$this->setMaxHealth(30);
		parent::initEntity();
	}

	public function getDamage(): int{
		return 0;
	}

	public function getMaxAttackDistance(): float{
		return 0;
	}

	public function getMaxArgDistance(): int{
		return 0;
	}

	public function getDrops(): array{
		return [
			ItemItem::get(ItemItem::PRISMARINE_SHARD, 0, mt_rand(1, 2)),
			ItemItem::get(ItemItem::RAW_FISH, 0, mt_rand(0, 1))
		];;
	}

	public function getXpDropAmount(): int{
		return 10;
	}
}
