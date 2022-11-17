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

use pocketmine\Player;
use pocketmine\entity\monster\WalkingMonster;
use pocketmine\entity\animal\walking\Villager;
use pocketmine\entity\Ageable;
use pocketmine\entity\Entity;
use pocketmine\event\entity\{EntityDamageByEntityEvent, EntityDamageEvent};
use pocketmine\nbt\tag\{CompoundTag, ListTag, DoubleTag, FloatTag};
use pocketmine\math\Vector3;
use pocketmine\level\Level;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\IronAxe;
use pocketmine\item\enchantment\Enchantment;

class Vindicator extends WalkingMonster implements Ageable{

	const NETWORK_ID = 57;

	public float $width = 0.6;
	public float $height = 1.9;
	public $agrDistance = 40;

	public function getSpeed(){
		return $this->getTarget() instanceof Entity ? 1.7 : 1;
	}

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);

		if(mt_rand(1, 32) == 1){
			$this->setBaby();
		}
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		return ($entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure())) or $entity instanceof Villager;
	}

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(24);
		$this->setHealth(24);
	}

	public function getName(){
		return "Vindicator";
	}

	public function spawnTo(Player $player){
		parent::spawnTo($player);

		$pk = new MobEquipmentPacket();
		$pk->eid = $this->getId();
		$pk->item = new IronAxe();
		$pk->slot = 10;
		$pk->selectedSlot = 10;
		$player->dataPacket($pk);
	}

	public function attackEntity(Entity $player){
		if($this->attackDelay <= 0){
			if($this->distance($player) <= 1){
				$ev = new EntityDamageByEntityEvent($this, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 10);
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
				$count = mt_rand(1, 2 + $lootingL);
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::EMERALD, 0, $count);
				}
			}
		}
		return $drops;
	}
}
