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

use pocketmine\entity\FlyingAnimal;
use pocketmine\item\Item as ItemItem;

class Wither extends FlyingAnimal {
	const NETWORK_ID = self::WITHER;

	public float $width = 0.72;
	public float $height = 0;

	public function getName(): string{
		return "Wither";
	}

	public function initEntity(){
		$this->setMaxHealth(300);
		parent::initEntity();
	}

	//TODO: Add Spawn Moment and Dead

  public function getDrops(): array{
		return [ItemItem::get(ItemItem::NETHER_STAR, 0, 1)];
	}

	public function getXpDropAmount(): int{
    return 50;
  }
}
