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

use pocketmine\entity\projectile\ProjectileSource;
use pocketmine\entity\Entity;
use pocketmine\level\Level;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityShootBowEvent;
use pocketmine\event\entity\ProjectileLaunchEvent;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\Potion;
use pocketmine\item\Projectile;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\Player;
use pocketmine\entity\behavior\{AngerBehavior, StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior, PanicBehavior};

class Skeleton extends Hostile implements ProjectileSource {
	const NETWORK_ID = self::SKELETON;

	public float $width = 0.6;
	public float $height = 1.9;
	public int $shootDelay = 40;
	public bool $readyForShoot = false;
	public ItemItem $bow;

	public function initEntity(){
		$this->addBehavior(new AngerBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
    $this->setMaxHealth(20);
		parent::initEntity();

		$this->bow = ItemItem::get(ItemItem::BOW, 0, 1);
		$this->bow->addEnchantment(Enchantment::getEnchantment(Enchantment::TYPE_BOW_INFINITY));
	}

  public function getDamage(): int{
    return 0;
  }

  public function getMaxAttackDistance(): float{
    return 10;
  }

  public function getMaxArgDistance(): int{
    return 20;
  }

	public function getName(): string{
		return "Skeleton";
	}

	public function entityBaseTick(int $tickDiff = 1): bool{
		$hasUpdate = parent::entityBaseTick($tickDiff);
		$time = $this->getLevel() !== null ? $this->getLevel()->getTime() % Level::TIME_FULL : Level::TIME_NIGHT;
		if((!$this->isInsideOfWater()) and ($time < Level::TIME_NIGHT or $time > Level::TIME_SUNRISE) and (!$this->hasHeadBlock())){
			if(!$this->isOnFire()){
				$this->setOnFire(1);
			}
		}
		if($this->shootDelay < 40){
			$this->shootDelay++;
		}

		if($this->getCurrentBehavior() instanceof AngerBehavior and ($target = $this->getCurrentBehavior()->getTarget()) !== null and $this->distance($target) <= $this->getMaxAttackDistance()){
			if(!$this->readyForShoot){
				$this->setDataProperty(self::DATA_TARGET_EID, self::DATA_TYPE_LONG, $target->getId());
				$this->readyForShoot = true;
			}
		}else{
			if($this->readyForShoot){
				$this->setDataProperty(self::DATA_TARGET_EID, self::DATA_TYPE_LONG, null);
				$this->readyForShoot = false;
			}
		}
		return $hasUpdate;
	}

	public function isShooting(): bool{
		return true;
	}

	public function shoot(Entity $entity){
		if($this->shootDelay < 40){
			return;
		}
		$this->shootDelay = 0;

		$nbt = $this->nbtShoot();

		$nbt->Fire = new ShortTag("Fire", $this->isOnFire() ? 45 * 60 : 0);
		$nbt->Potion = new ShortTag("Potion", $this instanceof Stray ? Potion::SLOWNESS : 0);

		$arrowEntity = Entity::createEntity("Arrow", $this->getLevel(), $nbt, $this, false, $this->bow);
		$arrowEntity->spawnToAll();

		$ev = new EntityShootBowEvent($this, $this->bow, $arrowEntity, 0);

		$this->getLevel()->getServer()->getPluginManager()->callEvent($ev);

		$projectile = $ev->getProjectile();
		if($ev->isCancelled()){
			$projectile->close();
		}elseif($projectile instanceof Projectile){
			$this->getLevel()->getServer()->getPluginManager()->callEvent($launch = new ProjectileLaunchEvent($projectile));
			if($launch->isCancelled()){
				$projectile->close();
			}else{
				$this->getLevel()->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_BOW, 2849);
			}
		}
	}

	public function spawnTo(Player $player): void{
		parent::spawnTo($player);

		$pk = new MobEquipmentPacket();
		$pk->eid = $this->getId();
		$pk->item = ItemItem::get(ItemItem::BOW);
		$pk->slot = 10;
		$pk->selectedSlot = 10;

		$player->dataPacket($pk);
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
		if(mt_rand(-2, 1 + $lootingL) > 0){
			$drops[] = ItemItem::get(ItemItem::BOW, 0, 1);
		}
    $drops[] = ItemItem::get(ItemItem::ARROW, 0, mt_rand(0, 2 + $lootingL));
    $drops[] = ItemItem::get(ItemItem::BONE, 0, mt_rand(1, 2 + $lootingL));

		return $drops;
	}

  public function getXpDropAmount(): int{
    return 5;
  }
}
