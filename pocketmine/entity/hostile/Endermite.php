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
use pocketmine\entity\behavior\{AngerBehavior, StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior, PanicBehavior};

class Endermite extends Hostile {
	const NETWORK_ID = self::ENDERMITE;

	public float $width = 0.4;
	public float $height = 0.3;

	public function getName(): string{
		return "Endermite";
	}

	public function initEntity(){
		$this->addBehavior(new AngerBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
    $this->setMaxHealth(8);
		parent::initEntity();
	}

  public function getDamage(): int{
    return match($this->getLevel()->getServer()->getDifficulty()){
      1 => 2,
      2 => 2,
      3 => 3,
      default => 0
    };
  }

  public function getMaxAttackDistance(): float{
    return 1.5;
  }

  public function getMaxArgDistance(): int{
    return 16;
  }

  public function getXpDropAmount(): int{
    return 3;
  }
}
