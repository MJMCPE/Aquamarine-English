<?php

/*
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * Author - MaruselPlay
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\entity\animal\walking;

use pocketmine\entity\animal\WalkingAnimal;
use pocketmine\entity\Entity;
use pocketmine\Player;
use pocketmine\item\Item as ItemItem;

class Ocelot extends WalkingAnimal{

	const NETWORK_ID = 22;

	public float $width = 0.72;
	public float $height = 0.9;

	public function getSpeed(){
		return 1.4;
	}

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(10);
	}

	public function getName() : string{
		return "Ocelot";
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
	  return $entity instanceof Player and $entity->getInventory()->getItemInHand()->getId() === ItemItem::RAW_FISH;
	}

	public function getDrops(){
		return [];
	}
}
