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
use pocketmine\entity\Monster;
use pocketmine\entity\object\Lightning;
use pocketmine\event\entity\CreeperPowerEvent;
use pocketmine\event\entity\ExplosionPrimeEvent;
use pocketmine\level\Explosion;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\SetEntityDataPacket;
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;

class Creeper extends Hostile{

	const NETWORK_ID = self::CREEPER;

	const DATA_SWELL = 19;
	const DATA_SWELL_OLD = 20;
	const DATA_SWELL_DIRECTION = 21;

  public float $width = 0.6;
	public float $height = 1.8;

	public int $bombTime = 30;
	public bool $startExplosion = false;

	public function initEntity(){
    $this->addBehavior(new AngerBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
    $this->setMaxHealth(20);
		parent::initEntity();

    if(!isset($this->namedtag->powered)){
			$this->namedtag->powered = new ByteTag("powered", 0);
		}
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_POWERED, (bool) $this->namedtag["powered"]);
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

  public function onInteract(Player $player, ItemItem $item){
    if($item->getId() === ItemItem::FLINT_AND_STEEL){
      if(!$this->startExplosion){
        $this->startExplosion = true;
        $item->setDamage($item->getDamage() + 1);
        if($item->getDamage() >= $item->getMaxDurability()){
          $item = ItemItem::get(ItemItem::AIR, 0, 0);
        }
				$player->getInventory()->setItemInHand($item);
      }
    }
		parent::onInteract($player, $item);
	}

  public function ignite(){
    $pk = new SetEntityDataPacket();
		$pk->eid = $this->getId();
		$pk->metadata = [
			0 => [7, 8590459904],
			56 => [2, 29]
		];
		foreach($this->getViewers() as $player){
			$player->dataPacket($pk);
		}
    $this->getLevel()->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_FUSE, 2849);
    $this->startExplosion = true;
  }

  public function deIgnite(){
    $this->startExplosion = false;
    $this->bombTime = 30;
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

  public function entityBaseTick(int $tickDiff = 1): bool{
		$hasUpdate = parent::entityBaseTick($tickDiff);

		if($this->startExplosion){
			if($this->bombTime > 0){
				$this->bombTime--;
			}else{
				$this->explode();
				$this->startExplosion = false;
				$this->close();
			}
		}

		return $hasUpdate;
	}

	public function setPowered(bool $powered, Lightning $lightning = null): void{
		if($lightning != null){
			$powered = true;
			$cause = CreeperPowerEvent::CAUSE_LIGHTNING;
		}else $cause = $powered ? CreeperPowerEvent::CAUSE_SET_ON : CreeperPowerEvent::CAUSE_SET_OFF;

		$this->getLevel()->getServer()->getPluginManager()->callEvent($ev = new CreeperPowerEvent($this, $lightning, $cause));

		if(!$ev->isCancelled()){
			$this->namedtag->powered = new ByteTag("powered", (int) $powered);
      $this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_POWERED, $powered);
		}
	}

	public function isPowered(): bool{
		return (bool) $this->namedtag["powered"];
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
