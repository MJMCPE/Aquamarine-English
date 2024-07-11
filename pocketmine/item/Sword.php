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

class Sword extends TieredTool{

  public function getBlockToolType() : int{
    return Tool::TYPE_SWORD;
  }

  public function getAttackPoints() : int{
    return self::getBaseDamageFromTier($this->tier);
  }

  public function getBlockToolHarvestLevel() : int{
    return 1;
  }

  public function getMiningEfficiency(Block $block) : float{
    return parent::getMiningEfficiency($block) * 1.5; //swords break any block 1.5x faster than hand
  }

  protected function getBaseMiningEfficiency() : float{
    return 10;
  }

  public function isSword(): int{
		return $this->tier;
	}
}
