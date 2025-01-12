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
use pocketmine\item\Item;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\ItemIds;
use pocketmine\level\Level;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\network\mcpe\protocol\EntityEventPacket;
use pocketmine\Player;


class FishingHook extends Projectile {
	const NETWORK_ID = 77;

	public float $width = 0.25;
	public float $length = 0.25;
	public float $height = 0.25;

	protected float $gravity = 0.1;
	protected float $drag = 0.05;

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
  	    if(($item = $player->getItemInHand())->getId() !== ItemIds::FISHING_ROD){
          return true;
        }
  	    if($item->getDamage() >= $item->getMaxDurability()){
          $this->close();
          $player->getInventory()->setItemInHand(ItemIds::get(0, 0, 0));
          return false;
        }

        /*
        switch($item->getEnchantmentLevel(Enchantment::TYPE_FISHING_FORTUNE)){
          case 0:
            $possible = [];
        }

      	$fishes = match($item->getEnchantmentLevel(Enchantment::TYPE_FISHING_FORTUNE)){
      		 1 => [ItemIds::RAW_FISH, ItemIds::GLASS_BOTTLE, ItemIds::POISONOUS_POTATO],
           2 => [ItemIds::RAW_FISH, ItemIds::RAW_SALMON, ItemIds::CLOWN_FISH, ItemIds::PUFFER_FISH, ItemIds::BONE, ItemIds::GLASS_BOTTLE],
           3 => [ItemIds::RAW_FISH, ItemIds::RAW_SALMON, ItemIds::CLOWN_FISH, ItemIds::PUFFER_FISH, ItemIds::BONE, ItemIds::ROTTEN_FLESH, ItemIds::ARROW, ItemIds::SUGAR, ItemIds::GLASS_BOTTLE, ItemIds::POTION, ItemIds::NETHER_WART, ItemIds::SOUL_SAND],
          default => [ItemIds::RAW_FISH]
      	};
        $fish = array_rand($fishes, 1);
        if(mt_rand(1, 100) < 3){
        	$item2 = ItemIds::get(346, 0, 1);
        	$item2->addEnchantment(Enchantment::getEnchantment(23)->setLevel(mt_rand(1, 2)));;
        	$item2->setDamage(mt_rand(280, 340));
        	$p->getInventory()->addItem($item2);
        }
        if(mt_rand(1, 100) < 2){
        	$item2 = ItemIds::get(mt_rand(310, 313));
        	$item2->addEnchantment(Enchantment::getEnchantment(0)->setLevel(mt_rand(1, 4)));;
        	$item2->setDamage(mt_rand(200, 340));
        	$p->getInventory()->addItem($item2);
        }
        $item = ItemIds::get($fishes[$fish]);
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

	/**
	 * @param $currentTick
	 *
	 * @return bool
	 */
	public function onUpdate(int $currentTick): bool{
		if($this->closed) return false;

		$this->timings->startTiming();
		$hasUpdate = parent::onUpdate($currentTick);
        if($this->isInsideOfWater()){
          var_dump("1514");
		    if($this->isCollidedVertically && $this->isInsideOfWater()){
			    $this->motionX = 0;
			    $this->motionY += 0.01;
			    $this->motionZ = 0;
			    $hasUpdate = true;
		    }elseif($this->isCollided && $this->keepMovement === true){
			    $this->motionX = 0;
			    $this->motionY = 0;
			    $this->motionZ = 0;
			    $this->keepMovement = false;
			    $hasUpdate = true;
		    }
        var_dump("1515");
		    if($this->attractTimer === 0 && mt_rand(0, 100) < 60){
			    $this->coughtTimer = mt_rand(5, 10) * 20;
			    $this->attractTimer = 10 * 20;
          var_dump("1516");
			    $this->attractFish();
			    if(!$this->getOwningEntity() instanceof Player) return false;
			    $p = $this->getOwningEntity();
			    if($p->getItemInHand()->getId() !== 346) return false;
			    $ihand = $p->getItemInHand();
			    if($ihand->getDamage() >= 380) return $p->getInventory()->setItemInHand(Item::get(0, 0, 0));
			    if($ihand->hasEnchantment(23)){
			    	switch($ihand->getEnchantment(23)->getLevel()){
			    		case 1: 
			    			$fishes = [ItemIds::RAW_FISH, ItemIds::GLASS_BOTTLE, ItemIds::POISONOUS_POTATO]; 
			    		break;
			    		case 2: 
			    			$fishes = [ItemIds::RAW_FISH, ItemIds::RAW_SALMON, ItemIds::CLOWN_FISH, ItemIds::PUFFER_FISH, ItemIds::BONE, ItemIds::GLASS_BOTTLE]; 
			    		break;
			    		case 3: 
			    			$fishes = [ItemIds::RAW_FISH, ItemIds::RAW_SALMON, ItemIds::CLOWN_FISH, ItemIds::PUFFER_FISH, ItemIds::BONE, ItemIds::ROTTEN_FLESH, ItemIds::ARROW, ItemIds::SUGAR, ItemIds::GLASS_BOTTLE, ItemIds::POTION, ItemIds::NETHER_WART, ItemIds::SOUL_SAND]; 
			    		break;
			    	}
			    }else $fishes = [ItemIds::RAW_FISH];
			    $fish = array_rand($fishes, 1);
			    if(mt_rand(1, 100) < 3){
			    	$item2 = Item::get(346, 0, 1);
			    	$item2->addEnchantment(Enchantment::getEnchantment(23)->setLevel(mt_rand(1, 2)));;
			    	$item2->setDamage(mt_rand(280, 340));
			    	$p->getInventory()->addItem($item2);
			    }
			    if(mt_rand(1, 100) < 2){
			    	$item2 = Item::get(mt_rand(310, 313));
			    	$item2->addEnchantment(Enchantment::getEnchantment(0)->setLevel(mt_rand(1, 4)));;
			    	$item2->setDamage(mt_rand(200, 340));
			    	$p->getInventory()->addItem($item2);
			    }
			    $item = Item::get($fishes[$fish]);
			    $this->getLevel()->getServer()->getPluginManager()->callEvent($ev = new PlayerFishEvent($p, $item, $this));
			    if(!$ev->isCancelled()){
					$p->addXp(mt_rand(1, 4));
			    	$ihand->setDamage($ihand->getDamage() + 2);
			    	$p->getInventory()->setItemInHand($ihand);
					$p->getInventory()->addItem($item);
			    }
			    $p->unlinkHookFromPlayer();
		    }elseif($this->attractTimer > 0) --$this->attractTimer;
        var_dump("1517");
		    if($this->coughtTimer > 0){
			    --$this->coughtTimer;
			    $this->fishBites();
		    }
		}
		$this->timings->stopTiming();

		return $hasUpdate;
	}

	public function fishBites(){
		if($this->getOwningEntity() instanceof Player){
			$pk = new EntityEventPacket();
			$pk->eid = $this->getOwningEntity()->getId();
			$pk->event = EntityEventPacket::FISH_HOOK_HOOK;
			$this->server->broadcastPacket($this->getOwningEntity()->hasSpawned, $pk);
		}
	}

	public function attractFish(){
		if($this->getOwningEntity() instanceof Player){
			$pk = new EntityEventPacket();
			$pk->eid = $this->getOwningEntity()->getId();
			$pk->event = EntityEventPacket::FISH_HOOK_BUBBLE;
			$this->server->broadcastPacket($this->getOwningEntity()->hasSpawned, $pk);
		}
	}

	/**
	 * @param Player $player
	 */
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

	/**
	 * @return bool
	 */
	public function reelLine(){
		$this->damageRod = false;

		if($this->shootingEntity instanceof Player && $this->coughtTimer > 0){
			$fishes = [ItemIds::RAW_FISH, ItemIds::RAW_SALMON, ItemIds::CLOWN_FISH, ItemIds::PUFFER_FISH];
			$fish = array_rand($fishes, 1);
			$item = ItemIds::get($fishes[$fish]);
			$this->getLevel()->getServer()->getPluginManager()->callEvent($ev = new PlayerFishEvent($this->shootingEntity, $item, $this));
			if(!$ev->isCancelled()){
				$this->shootingEntity->getInventory()->addItem($item);
				$this->shootingEntity->addXp(mt_rand(1, 6));
				$this->damageRod = true;
			}
		}

		if($this->shootingEntity instanceof Player){
			$this->shootingEntity->unlinkHookFromPlayer();
		}

		if(!$this->closed){
			$this->kill();
			$this->close();
		}

		return $this->damageRod;
	}
}
