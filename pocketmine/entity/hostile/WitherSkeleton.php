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

class WitherSkeleton extends Hostile {
	const NETWORK_ID = self::WITHER_SKELETON;

	public float $width = 0.3;
	public float $height = 0;

	public function getName(): string{
		return "Wither Skeleton";
	}

	public function initEntity(){
		$this->setMaxHealth(20);
		parent::initEntity();
	}

  public function getDrops(): array{
		return [
			ItemItem::get(ItemItem::COAL, 0, mt_rand(0, 1)),
			ItemItem::get(ItemItem::BONE, 0, mt_rand(0, 2))
		];
	}

  public function getXpDropAmount(): int{
    return 5;
  }
}
