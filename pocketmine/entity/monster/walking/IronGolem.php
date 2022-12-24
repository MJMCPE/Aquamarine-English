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
use pocketmine\item\Item as ItemItem;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\math\Vector3;
use pocketmine\entity\Creature;
use pocketmine\entity\monster\Monster;

class IronGolem extends WalkingMonster{

	const NETWORK_ID = 20;

	public float $width = 1;
	public float $height = 2.1;
	public $agrDistance = 40;

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(100);
		$this->setHealth(100);
	}

	public function getName(){
		return "IronGolem";
	}

	public function getSpeed(){
		return $this->getTarget() instanceof Entity ? 1.5 : 0.5;
	}

	public function attackEntity(Entity $player){
		if($this->attackDelay <= 0){
			if($this->distance($player) <= 2){
				$ev = new EntityDamageByEntityEvent($this, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 20);
				$player->setMotion(new Vector3(0, 0.6, 0)); //Woohoo!
				$player->attack($ev->getFinalDamage(), $ev);
				$this->attackDelay = 20;
			}
		}
	}

	public function attack($damage, EntityDamageEvent $source){
		if($source->getCause() === EntityDamageEvent::CAUSE_ENTITY_ATTACK){
			$source->setKnockBack(0);
		}
		parent::attack($damage, $source);
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		return ($entity instanceof WalkingMonster and !$entity instanceof IronGolem) or ($force and $entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure()));
	}

	public function getDrops(){
		$cause = $this->lastDamageCause;
		$drops = [];
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$lootingL = $damager->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
				$count = mt_rand(1, 5 * ($lootingL / 1.5));
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::IRON_INGOT, 0, $count);
				}
				$count = mt_rand(0, 2 * ($lootingL / 1.5));
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::POPPY, 0, $count);
				}
			}
		}
		return $drops;
	}
}
