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
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\level\Level;

class Cow extends WalkingAnimal{

	const NETWORK_ID = 11;

	public float $width = 1.1;
	public float $height = 1.12;
	public $canBeBaby = true;

	public function getName() : string{
		return "Cow";
	}

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);

		if(mt_rand(1, 32) == 1){
			$this->setBaby();
		}
	}

	public function getSpeed(){
      return 0.9;
  }

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(10);
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		return $entity instanceof Player and $entity->getInventory()->getItemInHand()->getId() === ItemItem::WHEAT;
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
					$drops[] = ItemItem::get(ItemItem::RAW_BEEF, 0, $count);
				}
				$count = mt_rand(0, 2 + $lootingL);
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::LEATHER, 0, $count);
				}
			}
		}
		return $drops;
	}

}
