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

namespace pocketmine\event\player\fish;

use pocketmine\entity\Entity;
use pocketmine\entity\projectile\FishingHook;
use pocketmine\event\Cancellable;
use pocketmine\event\player\PlayerEvent;
use pocketmine\Player;

class FishingRodCaughtEntityEvent extends PlayerEvent implements Cancellable{

	public static $handlerList = null;

	protected FishingHook $hook;
	protected Entity $hookedEntity;
	protected float $force;

	public function __construct(Player $fisher, FishingHook $hook, Entity $hookedEntity, float $force){
		$this->player = $fisher;
		$this->hook = $hook;
		$this->hookedEntity = $hookedEntity;
		$this->force = $force;
	}

	public function getHookedEntity(): Entity{
		return $this->hookedEntity;
	}

	public function getHook(): FishingHook{
		return $this->hook;
	}

	public function getForce(): float{
		return $this->force;
	}

	public function setForce(float $force): void{
		$this->force = $force;
	}
}