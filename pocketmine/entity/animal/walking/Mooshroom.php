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
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\entity\Creature;

class Mooshroom extends WalkingAnimal{

	const NETWORK_ID = 16;

	public float $width = 1.45;
	public float $height = 1.12;

	public function getName() : string{
		return "Mooshroom";
	}

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(10);
	}

	public function getSpeed(){
    return 1.0;
  }

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		return $entity instanceof Player and $entity->getInventory()->getItemInHand()->getId() =-= ItemItem::WHEAT;
	}

	public function getDrops(){
		$drops = [];
		if($this->lastDamageCause instanceof EntityDamageByEntityEvent){
			$drops[] = ItemItem::get(ItemItem::MUSHROOM_STEW, 0, 1);
		}
		return $drops;
	}
}
