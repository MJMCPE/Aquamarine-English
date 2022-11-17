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

namespace pocketmine\entity\monster\walking;

use pocketmine\entity\monster\WalkingMonster;
use pocketmine\entity\Entity;
use pocketmine\Player;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;

class Silverfish extends WalkingMonster{

	const NETWORK_ID = 39;

	public float $width = 0.4;
	public float $height = 0.2;
	public $agrDistance = 20;

	public function getSpeed(){
		return 0.8;
	}

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(8);
		$this->setHealth(8);
	}

	public function getName(){
		return "Silverfish";
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		return ($entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure()));
	}

	public function attackEntity(Entity $player){
		if($this->attackDelay <= 0){
			if($this->distance($player) <= 1){
				$ev = new EntityDamageByEntityEvent($this, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 1);
				$player->attack($ev->getFinalDamage(), $ev);
				$this->attackDelay = 20;
			}
		}
	}

	public function getDrops(){
		return [];
	}
}
