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

use pocketmine\item\Item as ItemItem;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;
use pocketmine\entity\monster\WalkingMonster;
use pocketmine\entity\Entity;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;

class Evoker extends WalkingMonster {
	const NETWORK_ID = 104;

	public float $width = 0.6;
	public float $length = 0.6;
	public float $height = 2;
	public $agrDistance = 20;

	/**
	 * @return string
	 */
	public function getName() : string{
		return "Evoker";
	}

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(24);
		$this->setHealth(24);
	}

	public function getSpeed(){
		return $this->getTarget() instanceof Entity ? 2 : 1;
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		return ($entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure()));
	}

	public function attackEntity(Entity $player){
		if($this->attackDelay == 20){
			$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_EVOKER_SPELL, true);
			if($this->attackDelay <= 0){
				if($this->distance($player) <= 15){
					$ev = new EntityDamageByEntityEvent($this, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 4);
					$player->attack($ev->getFinalDamage(), $ev);
					$this->attackDelay = 80;
				}
			}
		}elseif($this->attackDelay <= 0){
			$this->attackDelay = 30;
		}elseif($this->attackDelay > 75){
			$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_EVOKER_SPELL, false);
		}
	}

	/**
	 * @return array
	 */
	public function getDrops(){
		$drops[] = ItemItem::get(ItemItem::EMERALD, 0, mt_rand(0, 3));
		$drops[] = ItemItem::get(ItemItem::TOTEM, 0, 1);

		return $drops;
	}
}
