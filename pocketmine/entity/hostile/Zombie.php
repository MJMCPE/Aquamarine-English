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

use pocketmine\event\entity\{EntityDamageByEntityEvent, EntityDamageEvent};
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;
use pocketmine\level\Level;
use pocketmine\network\mcpe\protocol\EntityEventPacket;
use pocketmine\entity\behavior\{AngerBehavior, StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior};

class Zombie extends Hostile {
	const NETWORK_ID = self::ZOMBIE;

	public float $width = 0.6;
	public float $height = 1.95;

	public function initEntity(){
		$this->addBehavior(new AngerBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
    $this->setMaxHealth(20);
		parent::initEntity();
	}

  public function getDamage(): int{
    return match($this->getLevel()->getServer()->getDifficulty()){
      1 => mt_rand(2, 3),
      2 => 3,
      3 => mt_rand(4, 5),
      default => 0
    };
  }

  public function getMaxAttackDistance(): float{
    return 1;
  }

	public function onAttack(EntityDamageEvent $source){
		$pk = new EntityEventPacket();
		$pk->eid = $this->getId();
		$pk->event = EntityEventPacket::ARM_SWING;
		$this->server->broadcastPacket($this->hasSpawned, $pk);
	}

  public function getMaxArgDistance(): int{
    return 40;
  }

	public function getName(): string{
		return "Zombie";
	}

	public function entityBaseTick(int $tickDiff = 1): bool{
		$hasUpdate = parent::entityBaseTick($tickDiff);
		$time = $this->getLevel() !== null ? $this->getLevel()->getTime() % Level::TIME_FULL : Level::TIME_NIGHT;
		if((!$this->isInsideOfWater()) and ($time < Level::TIME_NIGHT or $time > Level::TIME_SUNRISE) and (!$this->hasHeadBlock())){
			if(!$this->isOnFire()){
				$this->setOnFire(1);
			}
		}
		return $hasUpdate;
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
    if(mt_rand(0, 199) < (5 + 2 * $lootingL)){
      match(mt_rand(0, 2)){
        0 => $drops[] = ItemItem::get(ItemItem::IRON_INGOT, 0, 1),
        1 => $drops[] = ItemItem::get(ItemItem::CARROT, 0, 1),
        2 => $drops[] = ItemItem::get(ItemItem::POTATO, 0, 1),
      };
    }else{
      //TODO: сделать выпадание мечей и лопат
    }
    $drops[] = ItemItem::get(ItemItem::ROTTEN_FLESH, 0, mt_rand(1, 2 + $lootingL));

		return $drops;
	}

  public function getXpDropAmount(): int{
    return 5;
  }
}
