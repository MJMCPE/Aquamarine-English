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
 * @link https://github.com/MaruselPlay/Aquamarine-Private
 * VK - https://vk.com/maruselplay
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\entity\hostile;

use pocketmine\entity\behavior\{
    AngerBehavior, LookAtPlayerBehavior, RandomLookaroundBehavior, StrollBehavior
};
use pocketmine\entity\object\Lightning;
use pocketmine\event\entity\CreeperPowerEvent;
use pocketmine\event\entity\ExplosionPrimeEvent;
use pocketmine\level\Explosion;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\item\Item as ItemItem;
use pocketmine\nbt\tag\IntTag;
use pocketmine\Player;

class Creeper extends Hostile{

	const NETWORK_ID = self::CREEPER;

	private int $timeSinceIgnited = 0;
	private int $fuseTime = 30;
  private bool $isPowered = false;
  private bool $isIgnited = false;

  public float $width = 0.6;
	public float $height = 1.8;

	public function initEntity(){
    $this->addBehavior(new AngerBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
    $this->setMaxHealth(20);
		parent::initEntity();

    if(isset($this->namedtag->powered)){
			$this->setPowered((bool) $this->namedtag["powered"]);
		}

    if(isset($this->namedtag->ignited)){
			$this->setIgnited((bool) $this->namedtag["ignited"]);
		}

    if(isset($this->namedtag->fuseTime)){
      $this->fuseTime = (int) $this->namedtag["fuseTime"];
    }
    $this->setDataProperty(self::DATA_FUSE_LENGTH, self::DATA_TYPE_INT, $this->fuseTime);
    
    $this->setDataProperty(self::DATA_SWELL_DIRECTION, self::DATA_TYPE_BYTE, -1);
	}

  public function saveNBT(): void{
    $this->namedtag->powered = new ByteTag("powered", (int) $this->isPowered());
    $this->namedtag->fuseTime = new IntTag("fuseTime", $this->fuseTime);
    $this->namedtag->ignited = new ByteTag("ignited", (int) $this->isIgnited());
  }

	public function getName(): string{
		return "Creeper";
	}

  public function getDamage(): int{
    return 0;
  }

  public function getMaxAttackDistance(): float{
    return 2.5;
  }

  public function getMaxArgDistance(): int{
    return 15;
  }

  public function onInteract(Player $player, ItemItem $item): void{
    if($item->getId() === ItemItem::FLINT_AND_STEEL){
      if(!$this->isIgnited()){
        $this->setIgnited();
        $item->setDamage($item->getDamage() + 1);
        if($item->getDamage() >= $item->getMaxDurability()){
          $item = ItemItem::get(ItemItem::AIR, 0, 0);
        }
				$player->getInventory()->setItemInHand($item);
      }
    }
		parent::onInteract($player, $item);
	}

  public function explode(){
		$this->server->getPluginManager()->callEvent($ev = new ExplosionPrimeEvent($this, $this->isPowered() ? 5 : 3, true));
		if(!$ev->isCancelled()){
			$explosion = new Explosion($this, $ev->getForce(), $this, $ev->dropItem());
			if($ev->isBlockBreaking()){
				$explosion->explodeA();
			}
			$explosion->explodeB();
		}
	}

  public function entityBaseTick(int $diff = 1) : bool{
		$hasUpdate = parent::entityBaseTick($diff);

		if($this->isIgnited()){
			if($this->timeSinceIgnited === 0){
        $this->setDataProperty(self::DATA_SWELL_DIRECTION, self::DATA_TYPE_BYTE, 1);
			}

      $this->setDataProperty(self::DATA_FUSE_LENGTH, self::DATA_TYPE_INT, $this->fuseTime - $this->timeSinceIgnited);

			if($this->timeSinceIgnited++ >= $this->fuseTime){
				$this->timeSinceIgnited = $this->fuseTime;
				$this->explode();
        $this->close();
			}

      $this->setDataProperty(self::DATA_SWELL, self::DATA_TYPE_BYTE, $this->timeSinceIgnited);
			if($this->timeSinceIgnited > 1){
        $this->setDataProperty(self::DATA_OLD_SWELL, self::DATA_TYPE_BYTE, $this->timeSinceIgnited - 1);
			}
		}else{
			if($this->timeSinceIgnited > 0){
        $this->timeSinceIgnited = 0;
        $this->setDataProperty(self::DATA_SWELL_DIRECTION, self::DATA_TYPE_BYTE, -1);
        $this->setDataProperty(self::DATA_SWELL, self::DATA_TYPE_BYTE, 0);
        $this->setDataProperty(self::DATA_OLD_SWELL, self::DATA_TYPE_BYTE, 0);
			}
		}

		return $hasUpdate;
	}

  public function setIgnited(bool $ignite = true): void{
    if($ignite){
      $this->getLevel()->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_FUSE, 2849);
    }

    $this->setGenericFlag(self::DATA_FLAG_IGNITED, $ignite);
    $this->isIgnited = $ignite;
  }

  public function isIgnited(): bool{
		return $this->isIgnited;
	}

	public function setPowered(bool $powered, Lightning $lightning = null): void{
		if($lightning != null){
			$powered = true;
			$cause = CreeperPowerEvent::CAUSE_LIGHTNING;
		}else $cause = $powered ? CreeperPowerEvent::CAUSE_SET_ON : CreeperPowerEvent::CAUSE_SET_OFF;

		$this->getLevel()->getServer()->getPluginManager()->callEvent($ev = new CreeperPowerEvent($this, $lightning, $cause));

		if(!$ev->isCancelled()){
			$this->isPowered = $powered;
      $this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_POWERED, $powered);
		}
	}

	public function isPowered(): bool{
		return $this->isPowered;
	}

  public function getXpDropAmount(): int{
    return 5;
  }

  public function getDrops(): array{
    $cause = $this->lastDamageCause;
    $drops = [];
    $lootingL = 0;
    if($cause instanceof EntityDamageByEntityEvent){
      $damager = $cause->getDamager();
      if($damager instanceof Player){
        if($damager->isAlive()){
					$lootingL = $damager->getInventory()->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
				}
      }
    }
    $drops[] = ItemItem::get(ItemItem::GUNPOWDER, 0, mt_rand(1, 2 + $lootingL));
    return $drops;
  }
}
