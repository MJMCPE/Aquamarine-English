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

use pocketmine\entity\Entity;
use pocketmine\entity\Monster;
use pocketmine\nbt\tag\IntTag;
use pocketmine\item\Item as ItemItem;
use pocketmine\entity\behavior\{StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior, PanicBehavior};

class Shulker extends Hostile {
	public const int NETWORK_ID = self::SHULKER;

	public float $width = 0.5;
	public float $height = 0;

	public function getName(): string{
		return "Shulker";
	}

	public function initEntity(): void{
		$this->addBehavior(new PanicBehavior($this, 0.25, 2.0));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		$this->setMaxHealth(30);

		if(!isset($this->namedtag->Variant)){
			$this->namedtag->Variant = new IntTag("Variant", 10);
		}
		$this->setDataProperty(Entity::DATA_VARIANT, Entity::DATA_TYPE_INT, (int) $this->namedtag["Variant"]);
		parent::initEntity();
	}

	public function getDrops(): array{
		return [
			ItemItem::get(ItemItem::SHULKER_SHELL, 0, mt_rand(0, 1))
		];
	}

	public function getXpDropAmount(): int{
		return 5;
	}
}
