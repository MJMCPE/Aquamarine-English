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
 * @link https://vk.com/maruselplay
 * @link https://github.com/MaruselPlay
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\entity\Entity;

class Pickaxe extends TieredTool{

	public function getBlockToolType() : int{
		return self::TYPE_PICKAXE;
	}

	public function getBlockToolHarvestLevel() : int{
		return $this->tier;
	}

	public function getAttackPoints() : int{
		return self::getBaseDamageFromTier($this->tier) - 2;
	}

	public function isPickaxe() {
		return $this->tier;
	}
}
