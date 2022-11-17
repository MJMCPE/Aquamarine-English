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
use pocketmine\item\GoldSword;;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\level\Level;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\Player;

class PigZombie extends WalkingMonster{

	const NETWORK_ID = 36;

	public float $width = 0.72;
	public float $height = 1.8;

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(20);
		$this->setHealth(20);
	}

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);

		if(mt_rand(1, 32) == 1){
			$this->setBaby();
		}
	}

	public function isFireProof() : bool{
		return true;
	}

	public function getName(){
		return "PigZombie";
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		return $force and $entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure());
	}

	public function getSpeed(){
		return $this->getTarget() instanceof Entity ? 2 : 1;
	}

	public function spawnTo(Player $player){
		parent::spawnTo($player);
		$pk = new MobEquipmentPacket();
		$pk->eid = $this->getId();
		$pk->item = new GoldSword();
		$pk->slot = 10;
		$pk->selectedSlot = 10;
		$player->dataPacket($pk);
	}

	public function attackEntity(Entity $player){
		if($this->attackDelay <= 0){
			if($this->distance($player) <= 1.5){
				$ev = new EntityDamageByEntityEvent($this, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 4);
				$player->attack($ev->getFinalDamage(), $ev);
				$this->attackDelay = 20;
			}
		}
	}

	public function attack($damage, EntityDamageEvent $source){
		parent::attack($damage, $source);

		if(!$source->isCancelled() and $source instanceof EntityDamageByEntityEvent and $source->getDamager() instanceof Player){
			foreach($this->getLevel()->getEntities() as $entity){
				if($this->distance($entity) <= 45 and $entity instanceof PigZombie){
					$entity->setTarget($source->getDamager());
				}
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
				if(mt_rand(0, 100) < (5 + 2 * $lootingL)){
					switch(mt_rand(0, 1)){
						case 0:
							$drops[] = ItemItem::get(ItemItem::GOLD_INGOT, 0, 1);
							break;
						case 1:
							$drops[] = ItemItem::get(ItemItem::GOLD_SWORD, 0, 1);
							break;
					}
				}
				$count = mt_rand(1, 2 + $lootingL);
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::ROTTEN_FLESH, 0, $count);
				}
			}
		}
		return $drops;
	}
}
