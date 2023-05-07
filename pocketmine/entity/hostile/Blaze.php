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

use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\entity\Entity;
use pocketmine\entity\behavior\{AngerBehavior, StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior};
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;

class Blaze extends Hostile{
	const NETWORK_ID = self::BLAZE;

	public float $width = 0.5;
	public float $height = 1.8;

	public float $gravity = 0;
	public float $drag = 0.15;

	public function getName(): string{
		return "Blaze";
	}

	public function initEntity(){
		$this->addBehavior(new AngerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
    $this->setMaxHealth(20);
		parent::initEntity();
	}

  public function getDamage(): int{
    return match($this->getLevel()->getServer()->getDifficulty()){
      1 => 2,
      2 => 3,
      3 => 4,
      default => 0
    };
  }

  public function getMaxAttackDistance(): float{
    return 1.5;
  }

  public function getMaxArgDistance(): int{
    return 48;
  }

	public function isShooting(): bool{
		return true;
	}

	public function shoot(Entity $entity){

	}

	public function attack(EntityDamageEvent $source): bool{
		if($source->getCause() === EntityDamageEvent::CAUSE_FALL){
			return false;
		}
		return parent::attack($source);
	}

  public function getDrops(): array{
		$cause = $this->lastDamageCause;
		$lootingL = 0;
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				if($damager->isAlive()){
					$lootingL = $damager->getInventory()->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
				}
			}
		}
		return [ItemItem::get(ItemItem::BLAZE_ROD, 0, mt_rand(0, 1 + $lootingL))];
	}

	public function getXpDropAmount(): int{
    return 10;
  }
}
