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
use pocketmine\entity\behavior\{AngerBehavior, StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior};

class Silverfish extends Hostile {
	const NETWORK_ID = self::SILVERFISH;

	public float $width = 0.4;
	public float $height = 0.3;

	public function getName(): string{
		return "Silverfish";
	}

	public function initEntity(){
		$this->addBehavior(new AngerBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
    $this->setMaxHealth(8);
		parent::initEntity();
	}

  public function getDamage(): int{
    return 1;
  }

  public function getMaxAttackDistance(): float{
    return 1.5;
  }

  public function getMaxArgDistance(): int{
    return 25;
  }

  public function getDrops(): array{
		return [];
	}

  public function getXpDropAmount(): int{
    return 5;
  }
}
