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

use pocketmine\entity\FlyingAnimal;
use pocketmine\entity\behavior\{AngerBehavior, StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior, PanicBehavior};

class Ghast extends Hostile {
	const NETWORK_ID = self::GHAST;

	public float $width = 4;
	public float $height = 4;

	public float $gravity = 0;
	public float $drag = 0.15;

	public function getName(): string{
		return "Ghast";
	}

	public function initEntity(){
		$this->addBehavior(new AngerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
    $this->setMaxHealth(10);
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

  public function getXpDropAmount(): int{
    return 5;
  }
}
