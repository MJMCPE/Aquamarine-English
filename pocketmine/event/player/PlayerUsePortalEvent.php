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

use pocketmine\entity\Human;
use pocketmine\level\Level;
use pocketmine\event\Cancellable;

class PlayerUsePortalEvent extends PlayerEvent implements Cancellable {
	public static $handlerList = null;

	public Level $targetLevel;
	public Level $fromLevel;

	public bool $useEnder = true;

	public function __construct(Human $player, Level $fromLevel, Level $targetLevel, bool $useEnder = true){
		$this->useEnder = $useEnder;
		$this->fromLevel = $fromLevel;
		$this->targetLevel = $targetLevel;
		$this->player = $player;
	}

	public function getTargetLevel(): Level{
		return $this->targetLevel;
	}

	public function getFromLevel(): Level{
		return $this->fromLevel;
	}

	public function setTargetLevel(Level $targetLevel){
		$this->targetLevel = $targetLevel;
	}

	public function setFromLevel(Level $fromLevel){
		$this->fromLevel = $fromLevel;
	}

	public function isUseEnder(): bool{
		return $this->useEnder;
	}
}
