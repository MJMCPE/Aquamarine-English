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
use pocketmine\entity\Rideable;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\Player;

class Mule extends WalkingAnimal implements Rideable{

  const NETWORK_ID = 25;

  public float $width = 0.75;
  public float $height = 1.562;

  public function getName() : string{
    return "Mule";
  }

  public function initEntity(){
    parent::initEntity();
    $this->setMaxHealth(15);
  }

  public function getSpeed(){
      return 1.1;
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
        $count = mt_rand(0, 2 + $lootingL);
        if($count > 0){
          $drops[] = ItemItem::get(ItemItem::LEATHER, 0, $count);
        }
      }
    }
    return $drops;
  }
}
