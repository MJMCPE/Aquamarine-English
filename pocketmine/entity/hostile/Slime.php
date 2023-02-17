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
use pocketmine\level\Level;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\entity\behavior\{StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior, PanicBehavior};

class Slime extends Hostile {
	const NETWORK_ID = self::SLIME;

	const SIZE_TINY = 0;
	const SIZE_SMALL = 1;
	const SIZE_BIG = 3;

	const DATA_SLIME_SIZE = 16;

	public float $width = 0.3;
	public float $height = 0;

	public float $drag = 0.2;
	public float $gravity = 0.3;

	private int $slimeSize = 1;

	public function getName(): string{
		return "Slime";
	}

	public function initEntity(){
		$this->addBehavior(new PanicBehavior($this, 0.25, 2.0));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		parent::initEntity();

		if(!isset($this->namedtag->Size)){
			$this->setSlimeSize();
      $this->namedtag->Size = new IntTag("Size", $this->slimeSize);
    }else{
			$this->setSlimeSize((int) $this->namedtag["Size"]);
		}
	}

	public function getSlimeSize(): int{
    return $this->slimeSize;
  }

  public function setSlimeSize(int $size = null): void{
    if($size == null){
      $size = [0, 1, 3];
      $size = $size[array_rand($size)];
    }
    $this->slimeSize = $size;
    switch($size){
      case self::SIZE_TINY:
        $this->height = 0.51;
        $this->width = 0.51;
        break;
      case self::SIZE_SMALL:
        $this->height = 1.02;
        $this->width = 1.02;
        break;
      case self::SIZE_BIG:
        $this->height = 2.04;
        $this->width = 2.04;
        break;
    }
    $this->setMaxHealth($this->getHealthFromSize());
		$this->setDataProperty(self::DATA_SLIME_SIZE, self::DATA_TYPE_INT, $this->slimeSize);
  }

  public function getHealthFromSize() : int{
		return match($this->slimeSize){
			self::SIZE_TINY => 3,
			self::SIZE_SMALL => 4,
			self::SIZE_BIG => 6,
			default => 3,
		};
  }

  public function getXpDropAmount(): int{
		return match($this->slimeSize){
			self::SIZE_TINY => 1,
			self::SIZE_SMALL => 2,
			self::SIZE_BIG => 4,
			default => parent::getXpDropAmount(),
		};
    return parent::getXpDropAmount();
  }

  public function saveNBT(){
    parent::saveNBT();
    $this->namedtag->Size = new IntTag("Size", $this->slimeSize);
  }
}
