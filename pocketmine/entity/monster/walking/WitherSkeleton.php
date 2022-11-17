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
use pocketmine\entity\Effect;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\level\Level;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\Player;

class WitherSkeleton extends WalkingMonster{

	const NETWORK_ID = 48;

	public float $width = 0.72;
	public float $height = 1.8;

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(20);
		$this->setHealth(20);
	}

	/**
	 * @param Player $player
	 */
	public function spawnTo(Player $player){
		parent::spawnTo($player);
		$pk = new MobEquipmentPacket();
		$pk->eid = $this->getId();
		$pk->item = new ItemItem(272);
		$pk->slot = 0;
		$pk->selectedSlot = 0;
		$player->dataPacket($pk);
	}

	public function getName(){
		return "Wither Skeleton";
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		return $entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure());
	}

	public function getSpeed(){
		return $this->getTarget() instanceof Entity ? 1.6 : 1;
	}

	public function attackEntity(Entity $player){
		if($this->attackDelay <= 0){
			if($this->distance($player) <= 1.5){
				$ev = new EntityDamageByEntityEvent($this, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 4);
				$player->attack($ev->getFinalDamage(), $ev);
				$effect = Effect::getEffect(20);
				$effect->setDuration(20 * 5);
				$effect->setAmplifier(1);
				$player->addEffect($effect);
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
				if(mt_rand(1, 200) <= (5 + 2 * $lootingL)){
					$drops[] = ItemItem::get(ItemItem::SKULL, 1, 1);
				}
				$drops[] = ItemItem::get(ItemItem::BONE, 0, mt_rand(0, 2));
				$drops[] = ItemItem::get(ItemItem::COAL, 0, mt_rand(0, 1));
			}elseif($damager instanceof Creeper){
				if(($damager->isPowered()) and ($cause->getCause() == 10)){
					$drops[] = ItemItem::get(ItemItem::SKULL, 1, 1);
				}else{
					$drops[] = ItemItem::get(ItemItem::BONE, 0, mt_rand(0, 2));
					$drops[] = ItemItem::get(ItemItem::COAL, 0, mt_rand(0, 1));
				}
			}
		}

		return $drops;
	}
}
