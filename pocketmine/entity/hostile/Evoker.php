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

use pocketmine\entity\Monster;
use pocketmine\item\Item as ItemItem;

class Evoker extends Hostile {
	const NETWORK_ID = self::EVOCATION_ILLAGER;

	public float $width = 0.6;
	public float $height = 0;

	public function getName(): string{
		return "Evoker";
	}

	public function initEntity(){
		$this->setMaxHealth(24);
		parent::initEntity();
	}

  public function getDrops(): array{
		return [
			ItemItem::get(ItemItem::EMERALD, 0, mt_rand(0, 1)),
			ItemItem::get(ItemItem::TOTEM, 0, 1)
		];;
	}

  public function getXpDropAmount(): int{
    return 10;
  }
}
