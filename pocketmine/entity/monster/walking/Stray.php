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
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\entity\Entity;
use pocketmine\entity\Projectile;
use pocketmine\entity\ProjectileSource;
use pocketmine\event\entity\EntityShootBowEvent;
use pocketmine\event\entity\ProjectileLaunchEvent;
use pocketmine\event\Timings;
use pocketmine\item\Bow;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\Player;
use pocketmine\math\Vector3;

class Stray extends WalkingMonster implements ProjectileSource{

  const NETWORK_ID = 46;

  public float $width = 0.65;
  public float $height = 1.8;
  public $agrDistance = 30;

  public function getName(){
      return "Stray";
  }

  public function initEntity(){
    parent::initEntity();
    $this->setMaxHealth(20);
		$this->setHealth(20);
  }

  public function getSpeed(){
      return 1.1;
  }

  public function canDoAgr(Entity $entity, bool $force = false): bool{
		return ($entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure()));
	}

  public function attackEntity(Entity $player){
		if($this->attackDelay <= 0){
			if($this->distance($player) <= 10){
        $this->attackDelay = 30;
				$this->setImmobile();
				$f = 1.2;
				$nbt = Entity::createBaseNBT(
		        $this->add(0, $this->getEyeHeight() + 0.5, 0),
	            new Vector3(
	                -sin($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI),
	                sqrt($this->distanceSquared($player) / 10000),
	                cos($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI)
	            ),
	            $this->yaw,
	            $this->pitch + (abs($this->y - $player->y))
	        );
        $nbt->Potion = new ShortTag("Potion", 16);

				/** @var Projectile $arrow */
				$arrow = Entity::createEntity("Arrow", $this->level, $nbt, $this);

				$ev = new EntityShootBowEvent($this, ItemItem::get(ItemItem::ARROW, 0, 1), $arrow, $f);
				$this->server->getPluginManager()->callEvent($ev);

				$projectile = $ev->getProjectile();
				if($ev->isCancelled()){
					$projectile->kill();
				}elseif($projectile instanceof Projectile){
					$this->server->getPluginManager()->callEvent($launch = new ProjectileLaunchEvent($projectile));
					if($launch->isCancelled()){
						$projectile->kill();
					}else{
						$projectile->spawnToAll();
						$this->getLevel()->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_SHOOT, 2849);
					}
				}
			}else{
				$this->setImmobile(false);
			}
		}
	}

  public function spawnTo(Player $player){
      parent::spawnTo($player);

      $pk = new MobEquipmentPacket();
      $pk->eid = $this->getId();
      $pk->item = new Bow();
      $pk->slot = 10;
      $pk->selectedSlot = 10;

      $player->dataPacket($pk);
  }

  public function entityBaseTick($tickDiff = 1, $EnchantL = 0){
    $hasUpdate = parent::entityBaseTick($tickDiff, $EnchantL);

    $time = $this->getLevel() !== null ? $this->getLevel()->getTime() % Level::TIME_FULL : Level::TIME_NIGHT;
    if((!$this->isInsideOfWater()) && ($time < Level::TIME_NIGHT || $time > Level::TIME_SUNRISE) && (!$this->hasHeadBlock())){
      $this->setOnFire(1);
    }

    return $hasUpdate;
  }

  public function getDrops(){
    $cause = $this->lastDamageCause;
    $drops = [];
    if($cause instanceof EntityDamageByEntityEvent){
      $damager = $cause->getDamager();
      if($damager instanceof Player){
        $lootingL = $damager->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
        if(mt_rand(0, 100) < (5 + 2 * $lootingL)){
          $drops[] = ItemItem::get(ItemItem::BOW, 0, 1);
        }
        $count = mt_rand(1, 2 + $lootingL);
        if($count > 0){
          $drops[] = ItemItem::get(ItemItem::BONE, 0, $count);
        }
        $count = mt_rand(1, 2 + $lootingL);
        if($count > 0){
          $drops[] = ItemItem::get(ItemItem::ARROW, 0, $count);
        }
      }
    }
    return $drops;
  }
}
