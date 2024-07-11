<?php

/**
 *
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * @author - MaruselPlay
 * @link https://vk.com/maruselplay
 * @link https://github.com/MaruselPlay
 *
 *
 */

namespace pocketmine\entity;

use pocketmine\event\player\PlayerFishEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\level\Level;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\network\mcpe\protocol\EntityEventPacket;
use pocketmine\Player;


class FishingHook extends Projectile {
  const NETWORK_ID = 77;

  public float $width = 0.2;
  public float $length = 0.2;
  public float $height = 0.2;

  public $data = 0;
  public $attractTimer = 100;
  public $coughtTimer = 0;
  public $damageRod = false;

  public function initEntity(){
    parent::initEntity();

    if(isset($this->namedtag->Data)){
      $this->data = $this->namedtag["Data"];
    }
  }

  /**
   * FishingHook constructor.
   *
   * @param Level       $level
   * @param CompoundTag $nbt
   * @param Entity|null $shootingEntity
   */
  public function __construct(Level $level, CompoundTag $nbt, Entity $shootingEntity = null){
      parent::__construct($level, $nbt, $shootingEntity);
  }

  /**
   * @param $id
   */
  public function setData($id){
      $this->data = $id;
  }

  /**
   * @return int
   */
  public function getData(){
      return $this->data;
  }

  /**
   * @param $currentTick
   *
   * @return bool
   */
  /*public function onUpdate(int $currentTick): bool{
    if($this->closed) return false;

    $pk = new EntityEventPacket();
    $pk->eid = $this->getId();
    $pk->event = EntityEventPacket::FISH_HOOK_POSITION;
    $pk->data = mt_rand(-10, 100);
    $this->server->broadcastPacket($this->getLevel()->getPlayers(), $pk);
    $this->move(0.04, 0, 0.04);
    $this->updateMovement();

    //$this->attractFish();

    if($this->isCollidedVertically and $this->isInsideOfWater()){
      $this->motionX = 0;
      $this->motionY += 0.20;
      $this->motionZ = 0;
      $this->move($this->motionX, $this->motionY, $this->motionZ);
      $this->updateMovement();
      $hasUpdate = true;
    }elseif($this->isCollided and $this->keepMovement){
      $this->motionX = 0;
      $this->motionY = 0;
      $this->motionZ = 0;
      $hasUpdate = true;
    }

    if($this->attractTimer === 0 && mt_rand(0, 100) <= 60){ // chance, that a fish bites
      $this->coughtTimer = mt_rand(5, 10) * 20; // random delay to catch fish
      $this->attractTimer = 10 * 20; // reset timer
      $this->attractFish();
      if(($player = $this->getOwningEntity()) instanceof Player){
  	    if(($item = $player->getItemInHand())->getId() !== ItemItem::FISHING_ROD){
          return true;
        }
  	    if($item->getDamage() >= $item->getMaxDurability()){
          $this->close();
          $player->getInventory()->setItemInHand(ItemItem::get(0, 0, 0));
          return false;
        }

        $
        switch($item->getEnchantmentLevel(Enchantment::TYPE_FISHING_FORTUNE)){
          case 0:
            $possible = [];
        }

      	$fishes = match($item->getEnchantmentLevel(Enchantment::TYPE_FISHING_FORTUNE)){
      		 1 => [ItemItem::RAW_FISH, ItemItem::GLASS_BOTTLE, ItemItem::POISONOUS_POTATO],
           2 => [ItemItem::RAW_FISH, ItemItem::RAW_SALMON, ItemItem::CLOWN_FISH, ItemItem::PUFFER_FISH, ItemItem::BONE, ItemItem::GLASS_BOTTLE];
           3 => [ItemItem::RAW_FISH, ItemItem::RAW_SALMON, ItemItem::CLOWN_FISH, ItemItem::PUFFER_FISH, ItemItem::BONE, ItemItem::ROTTEN_FLESH, ItemItem::ARROW, ItemItem::SUGAR, ItemItem::GLASS_BOTTLE, ItemItem::POTION, ItemItem::NETHER_WART, ItemItem::SOUL_SAND];
          default => [ItemItem::RAW_FISH];
      	};
        $fish = array_rand($fishes, 1);
        if(mt_rand(1, 100) < 3){
        	$item2 = ItemItem::get(346, 0, 1);
        	$item2->addEnchantment(Enchantment::getEnchantment(23)->setLevel(mt_rand(1, 2)));;
        	$item2->setDamage(mt_rand(280, 340));
        	$p->getInventory()->addItem($item2);
        }
        if(mt_rand(1, 100) < 2){
        	$item2 = ItemItem::get(mt_rand(310, 313));
        	$item2->addEnchantment(Enchantment::getEnchantment(0)->setLevel(mt_rand(1, 4)));;
        	$item2->setDamage(mt_rand(200, 340));
        	$p->getInventory()->addItem($item2);
        }
        $item = ItemItem::get($fishes[$fish]);
        $this->getLevel()->getServer()->getPluginManager()->callEvent($ev = new PlayerFishEvent($p, $item, $this));
        if(!$ev->isCancelled()){
    			$p->addXp(mt_rand(1, 4));
        	$ihand->setDamage($ihand->getDamage() + 2);
        	$p->getInventory()->setItemInHand($ihand);
    			$p->getInventory()->addItem($item);
        }
        $p->unlinkHookFromPlayer();
      }
    }elseif($this->attractTimer > 0){
      $this->attractTimer--;
    }
    if($this->coughtTimer > 0){
      $this->coughtTimer--;
      $this->fishBites();
    }
    return true;
  }*/

  public function fishBites(): void{
    $pk = new EntityEventPacket();
    $pk->eid = $this->getId();
    $pk->event = EntityEventPacket::FISH_HOOK_HOOK;
    $this->server->broadcastPacket($this->getViewers(), $pk);
  }

  public function attractFish(): void{
    $pk = new EntityEventPacket();
    $pk->eid = $this->getId();
    $pk->event = EntityEventPacket::FISH_HOOK_BUBBLE;
    $this->server->broadcastPacket($this->getViewers(), $pk);
  }

  /**
   * @return bool
   */
  public function reelLine(){
      $this->damageRod = false;

      if($this->getOwningEntity() instanceof Player && $this->coughtTimer > 0){
          $fishes = [ItemItem::RAW_FISH, ItemItem::RAW_SALMON, ItemItem::CLOWN_FISH, ItemItem::PUFFER_FISH];
          $fish = array_rand($fishes, 1);
          $item = ItemItem::get($fishes[$fish]);
          $this->getLevel()->getServer()->getPluginManager()->callEvent($ev = new PlayerFishEvent($this->getOwningEntity(), $item, $this));
          if(!$ev->isCancelled()){
              $this->getOwningEntity()->getInventory()->addItem($item);
              $this->getOwningEntity()->addXp(mt_rand(1, 6));
              $this->damageRod = true;
          }
      }

      if($this->getOwningEntity() instanceof Player){
          $this->getOwningEntity()->unlinkHookFromPlayer();
      }

      if(!$this->closed){
        $this->close();
      }

      return $this->damageRod;
  }

  public function spawnTo(Player $player){
    $pk = new AddEntityPacket();
    $pk->eid = $this->getId();
    $pk->type = FishingHook::NETWORK_ID;
    $pk->x = $this->x;
    $pk->y = $this->y;
    $pk->z = $this->z;
    $pk->speedX = $this->motionX;
    $pk->speedY = $this->motionY;
    $pk->speedZ = $this->motionZ;
    $pk->yaw = $this->yaw;
    $pk->pitch = $this->pitch;
    $pk->metadata = $this->dataProperties;
    $player->dataPacket($pk);

    parent::spawnTo($player);
  }
}
