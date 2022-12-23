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
use pocketmine\entity\Colorable;
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\block\Wool;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\entity\Creature;
use pocketmine\math\Vector3;
use pocketmine\level\sound\ShearSound;

class Sheep extends WalkingAnimal implements Colorable{

	const NETWORK_ID = 13;

	const DATA_COLOR_INFO = 16;

	public float $width = 1.45;
	public float $height = 1.12;
	public $shearedTicks = 0;

	public function getName() : string{
		return "Sheep";
	}

	public function getSpeed(){
    return 1.0;
  }

	public function shear(): bool{
		if($this->isSheared()){
			return false;
		}
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_SHEARED, true);
		$this->getLevel()->dropItem(new Vector3($this->x, $this->y + 1, $this->z), ItemItem::get(35, $this->getColor(), mt_rand(1, 3)));
		$this->getLevel()->addSound(new ShearSound($this));
		return true;
	}

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(8);
		if(isset($this->namedtag["Color"])){
			$this->setDataProperty(self::DATA_COLOR_INFO, self::DATA_TYPE_BYTE, $this->getColor());
		}else{
			$this->namedtag->Color = new ByteTag("Color", Wool::WHITE);
		}
	}

	/**
	 * @return int
	 */
	public function getColor() : int{
		return (int) $this->namedtag["Color"];
	}

	/**
	 * @param int $color
	 */
	public function setColor(int $color){
		$this->namedtag->Color = new ByteTag("Color", $color);
		$this->setDataProperty(self::DATA_COLOR_INFO, self::DATA_TYPE_BYTE, $this->getColor());
	}

	public function entityBaseTick($tickDiff = 1, $EnchantL = 0){
		$hasUpdate = parent::entityBaseTick($tickDiff);

		if($this->isSheared()){
			$this->shearedTicks--;
			if($this->shearedTicks <= 0){
				$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_SHEARED, false);
				$this->shearedTicks = 20 * 60 * 3;
			}
		}

		return $hasUpdate;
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
					$drops[] = ItemItem::get(ItemItem::WOOL, 0, $count);
				}
				$count = mt_rand(1, 2 + $lootingL);
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::RAW_MUTTON, 0, $count);
				}
			}
		}
		return $drops;
	}

}
