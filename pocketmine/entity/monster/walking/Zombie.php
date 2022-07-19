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
use pocketmine\entity\Ageable;
use pocketmine\entity\Entity;
use pocketmine\event\entity\{EntityDamageByEntityEvent, EntityDamageEvent, EntityShootBowEvent};
use pocketmine\nbt\tag\{CompoundTag, ListTag, DoubleTag, FloatTag};
use pocketmine\math\{Vector3, AxisAlignedBB};
use pocketmine\level\Level;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\enchantment\Enchantment;

class Zombie extends WalkingMonster implements Ageable{

	const NETWORK_ID = 32;

	public $width = 0.72;
	public $height = 1.8;
	public $canBeBaby = true;
	protected $agrDistance = 40;
	private $attackTicks = 0;

	public function getSpeed(){
		return $this->isBaby() ? 1.5 : 1;
	}

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);

		if(mt_rand(1, 20) == 1){
			$this->setBaby();
		}
	}

	public function canAttackEntity(Entity $entity): bool{
		if(($entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure())) or $entity instanceof Villager){
			return true;
		}
		return false;
	}

	public function initEntity(){
		parent::initEntity();

		$this->setMaxHealth(20);
		$this->setHealth(20);
	}

	public function getName(){
		return "Zombie";
	}

	public function attackEntity(Entity $player){
		if($this->attackDelay >= 20){
			if($this->distanceSquared($player) <= 1.5){
				$ev = new EntityDamageByEntityEvent($this, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 2);
				$player->attack($ev->getFinalDamage(), $ev);
				$this->attackDelay = 0;
			}
		}
	}

	public function entityBaseTick($tickDiff = 1, $EnchantL = 0){
		//Timings::$timerEntityBaseTick->startTiming();

		if($this->attackDelay < 20){
			$this->attackDelay++;
		}

		$hasUpdate = parent::entityBaseTick($tickDiff);

		$time = $this->getLevel() !== null ? $this->getLevel()->getTime() % Level::TIME_FULL : Level::TIME_NIGHT;
		if((!$this->isInsideOfWater()) && ($time < Level::TIME_NIGHT || $time > Level::TIME_SUNRISE) && (!$this->hasHeadBlock())){
			$this->setOnFire(1);
		}

		//Timings::$timerEntityBaseTick->startTiming();
		return $hasUpdate;
	}

	public function processMove(){
		parent::processMove();

    /*$isTarget = false;
    $entities2 = $this->getLevel()->getNearbyEntities(new AxisAlignedBB($this->x - 1, $this->y - 1, $this->z - 1, $this->x + 1, $this->y + 1, $this->z + 1));
    $entities = $this->getLevel()->getNearbyEntities(new AxisAlignedBB($this->x - 8, $this->y - 8, $this->z - 8, $this->x + 8, $this->y + 8, $this->z + 8));
    foreach($entities as $entity){
      if($entity instanceof Player){
       if($entity->isSurvival()){
       $this->setRandomPosition(null);
       $this->setNearPlayer(null);
       $this->setTarget($entity);
       $isTarget = true;

        }
      }
    }
    foreach($entities2 as $entity2){
			if($entity2 instanceof Player){
      	if($entity2->isSurvival()){
       		$this->setRandomPosition(null);
       		$this->setTarget(null);
       		$this->setNearPlayer($entity2);
       		$isTarget = true;
      	}
      }
    }
    if($isTarget === false){
      if($this->target instanceof Player || $this->nearby instanceof Player){
        $this->setTarget(null);
        $this->setNearPlayer(null);
      }
    }*/
  }

	public function getDrops(){
		$cause = $this->lastDamageCause;
		$drops = [];
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$lootingL = $damager->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
				if(mt_rand(0, 199) < (5 + 2 * $lootingL)){
					switch(mt_rand(0, 2)){
						case 0:
							$drops[] = ItemItem::get(ItemItem::IRON_INGOT, 0, 1);
							break;
						case 1:
							$drops[] = ItemItem::get(ItemItem::CARROT, 0, 1);
							break;
						case 2:
							$drops[] = ItemItem::get(ItemItem::POTATO, 0, 1);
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
