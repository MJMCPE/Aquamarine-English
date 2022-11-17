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
use pocketmine\entity\Creature;
use pocketmine\entity\Entity;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\math\Math;
use pocketmine\level\Level;
use pocketmine\math\Vector2;
use pocketmine\math\Vector3;
use pocketmine\Player;

class Spider extends WalkingMonster{

	const NETWORK_ID = 35;

	public float $width = 1.3;
	public float $height = 1.12;
	public $agrDistance = 15;

	public function getSpeed(){
		return 1.13;
	}

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(16);
		$this->setHealth(16);
	}

	public function getName(){
		return "Spider";
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		$time = $this->getLevel() !== null ? $this->getLevel()->getTime() % Level::TIME_FULL : Level::TIME_NIGHT;
		$night = $time < Level::TIME_NIGHT or $time > Level::TIME_SUNRISE;
		return ($entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure())) and $night;
	}


	public function attackEntity(Entity $player){
		if($this->attackDelay <= 0){
			if($this->distance($player) <= 1){
				$ev = new EntityDamageByEntityEvent($this, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 2);
				$player->attack($ev->getFinalDamage(), $ev);
				$this->attackDelay = 20;
			}
		}
	}

	public function getDrops(){
		$cause = $this->lastDamageCause;
		$drops = [];
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$lootingL = $damager->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
				$count = mt_rand(0, 2 + $lootingL);
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::SPIDER_EYE, 0, $count);
				}
				$count = mt_rand(0, 1 + $lootingL);
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::FERMENTED_SPIDER_EYE, 0, $count);
				}
				$count = mt_rand(1, 2 + $lootingL);
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::STRING, 0, $count);
				}
			}
		}

		return $drops;
	}

}
