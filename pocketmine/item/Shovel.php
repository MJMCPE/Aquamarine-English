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

class Shovel extends TieredTool{

  public function getBlockToolType() : int{
    return Tool::TYPE_SHOVEL;
  }

  public function getBlockToolHarvestLevel() : int{
    return $this->tier;
  }

  public function getAttackPoints() : int{
    return self::getBaseDamageFromTier($this->tier) - 3;
  }

  public function isShovel() {
  	return $this->tier;
  }
}
