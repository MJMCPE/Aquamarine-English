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

use pocketmine\entity\behavior\{
    LookAtPlayerBehavior, PanicBehavior, RandomLookaroundBehavior, StrollBehavior
};
use pocketmine\entity\Monster;
use pocketmine\entity\object\Lightning;
use pocketmine\event\entity\CreeperPowerEvent;
use pocketmine\nbt\tag\ByteTag;

class Creeper extends Hostile {
	const NETWORK_ID = self::CREEPER;
	const DATA_SWELL = 19;
	const DATA_SWELL_OLD = 20;
	const DATA_SWELL_DIRECTION = 21;

	public function initEntity(){
		$this->addBehavior(new PanicBehavior($this, 0.25, 2.0));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));

    $this->setMaxHealth(20);
		parent::initEntity();

    if(!isset($this->namedtag->powered)){
			$this->namedtag->powered = new ByteTag("powered", 0);
		}
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_POWERED, (bool) $this->namedtag["powered"]);
	}

	public function getName(): string{
		return "Creeper";
	}

	public function setPowered(bool $powered, Lightning $lightning = null): void{
		if($lightning != null){
			$powered = true;
			$cause = CreeperPowerEvent::CAUSE_LIGHTNING;
		}else $cause = $powered ? CreeperPowerEvent::CAUSE_SET_ON : CreeperPowerEvent::CAUSE_SET_OFF;

		$this->getLevel()->getServer()->getPluginManager()->callEvent($ev = new CreeperPowerEvent($this, $lightning, $cause));

		if(!$ev->isCancelled()){
			$this->namedtag->powered = new ByteTag("powered", (int) $powered);
      $this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_POWERED, $powered);
		}
	}

	public function isPowered(): bool{
		return (bool) $this->namedtag["powered"];
	}

  public function getXpDropAmount(): int{
    return 5;
  }
}
