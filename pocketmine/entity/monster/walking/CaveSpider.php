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
use pocketmine\item\enchantment\Enchantment;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;
use pocketmine\level\Level;

class CaveSpider extends WalkingMonster{

	const NETWORK_ID = 40;

	public float $width = 0.9;
	public float $height = 0.8;
	public $agrDistance = 15;

	public function getSpeed(){
		return 1.3;
	}

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(12);
		$this->setHealth(12);
	}

	public function getName(){
		return "CaveSpider";
	}

	public function attackEntity(Entity $player){
		if($this->attackDelay <= 0){
			if($this->distanceSquared($player) <= 1.5){
				$ev = new EntityDamageByEntityEvent($this, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 2);
				$player->attack($ev->getFinalDamage(), $ev);
				$this->attackDelay = 20;
			}
		}
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		$time = $this->getLevel() !== null ? $this->getLevel()->getTime() % Level::TIME_FULL : Level::TIME_NIGHT;
		$night = $time < Level::TIME_NIGHT or $time > Level::TIME_SUNRISE;
		return ($entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure())) and $night;
	}


	public function getDrops(){
		$cause = $this->lastDamageCause;
		$drops = [];
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$lootingL = $damager->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
				$count = mt_rand(0, 1 + $lootingL);
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::SPIDER_EYE, 0, $count);
				}
				$count = mt_rand(0, 1 + $lootingL);
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::FERMENTED_SPIDER_EYE, 0, $count);
				}
				$count = mt_rand(0, 2 + $lootingL);
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::STRING, 0, $count);
				}
			}
		}

		return $drops;
	}

}
