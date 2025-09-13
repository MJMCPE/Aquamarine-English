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

namespace pocketmine\entity\passive;

use pocketmine\entity\FlyingAnimal;
use pocketmine\level\Level;
use pocketmine\nbt\tag\{CompoundTag, ByteTag};

class Bat extends FlyingPassive {

	public const int NETWORK_ID = self::BAT;

	const DATA_IS_RESTING = 16;

	public float $width = 0.6;
	public float $height = 0.6;

	public float $flySpeed = 0.8;
	public int $switchDirectionTicks = 100;

	public function getName() : string{
		return "Bat";
	}

	public function initEntity(): void{
		$this->setMaxHealth(6);
		parent::initEntity();

		if(!isset($this->namedtag->isResting)){
			$this->namedtag->isResting = new ByteTag("isResting", 0);
		}
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_RESTING, $this->isResting());
	}

	public function isResting(): int{
 		return (int) $this->namedtag["isResting"];
 	}

	public function setResting(bool $resting): void{
		$this->namedtag->isResting = new ByteTag("isResting", (int) $resting);
	}

	public function onUpdate(int $currentTick): bool{
		if($this->age > 20 * 60 * 10){
			$this->kill();
		}
		return parent::onUpdate($currentTick);
	}
}
