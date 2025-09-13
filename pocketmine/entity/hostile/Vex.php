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
use pocketmine\entity\behavior\{FlyBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior};

class Vex extends Hostile {
	public const int NETWORK_ID = self::VEX;

	public float $width = 0.6;
	public float $height = 0;

	protected float $gravity = 0.08;

	public function getName(): string{
		return "Vex";
	}

	public function initEntity(): void{
		$this->addBehavior(new FlyBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		$this->setMaxHealth(14);
		parent::initEntity();
	}

	public function getXpDropAmount(): int{
		return 3;
	}
}
