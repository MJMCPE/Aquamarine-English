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

namespace pocketmine\event\player;

use pocketmine\level\Level;
use pocketmine\event\Cancellable;
use pocketmine\level\NetherPortal;
use pocketmine\Player;

class PlayerUsePortalEvent extends PlayerEvent implements Cancellable {
	public static $handlerList = null;

	public function __construct(protected Player $player, private Level $fromLevel, private Level $targetLevel, private ?NetherPortal $netherPortal = null){}

	public function getTargetLevel(): Level{
		return $this->targetLevel;
	}

	public function getFromLevel(): Level{
		return $this->fromLevel;
	}

	public function setTargetLevel(Level $targetLevel): void{
		$this->targetLevel = $targetLevel;
	}

	public function setFromLevel(Level $fromLevel): void{
		$this->fromLevel = $fromLevel;
	}

	public function isNetherPortal(): bool{
		return $this->netherPortal !== null;
	}

	public function getNetherPortal(): ?NetherPortal{
		return $this->netherPortal;
	}
}
