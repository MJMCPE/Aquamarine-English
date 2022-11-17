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
use pocketmine\entity\Effect;
use pocketmine\event\entity\{EntityDamageByEntityEvent, EntityDamageEvent};
use pocketmine\nbt\tag\{CompoundTag, ListTag, DoubleTag, FloatTag};
use pocketmine\math\Vector3;
use pocketmine\level\Level;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\enchantment\Enchantment;

class Husk extends WalkingMonster implements Ageable{

  const NETWORK_ID = 47;

  public float $width = 0.72;
  public float $height = 1.8;
  public $canBeBaby = true;
  protected $agrDistance = 40;

  public function getSpeed(){
    return $this->isBaby() ? 1.7 : 1;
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
    $this->setMaxHealth(20);
    $this->setHealth(20);
  }

  public function getName(){
    return "Zombie";
  }

  public function attackEntity(Entity $player){
    if($this->attackDelay <= 0){
      if($this->distance($player) <= 1){
        $ev = new EntityDamageByEntityEvent($this, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 2);
        $player->attack($ev->getFinalDamage(), $ev);
        $this->addEffect(Effect::getEffect(Effect::HUNGER)->setDuration(7 * 20 * $this->server->getDifficulty()));
        $this->attackDelay = 20;
      }
    }
  }

  public function entityBaseTick($tickDiff = 1, $EnchantL = 0){
    $hasUpdate = parent::entityBaseTick($tickDiff, $EnchantL);
    if($this->attackDelay < 20){
      $this->attackDelay++;
    }
    $time = $this->getLevel() !== null ? $this->getLevel()->getTime() % Level::TIME_FULL : Level::TIME_NIGHT;
    if((!$this->isInsideOfWater()) and ($time < Level::TIME_NIGHT or $time > Level::TIME_SUNRISE) and (!$this->hasHeadBlock())){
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
