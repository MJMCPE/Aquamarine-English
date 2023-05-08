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

namespace pocketmine\entity\neutral;

use pocketmine\entity\Monster;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;
use pocketmine\entity\behavior\{StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior, AngerBehavior};
use pocketmine\item\enchantment\Enchantment;

class Spider extends Neutral {
	const NETWORK_ID = self::SPIDER;

	public float $width = 1.4;
	public float $height = 0.9;

	public function getName(): string{
		return "Spider";
	}

	public function initEntity(){
		$this->addBehavior(new AngerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
    $this->setMaxHealth(16);
		parent::initEntity();
	}

	public function getDamage(): int{
    return match($this->getLevel()->getServer()->getDifficulty()){
      1 => 2,
      2 => 2,
      3 => 3,
      default => 0
    };
  }

  public function getMaxAttackDistance(): float{
    return 1.4;
  }

  public function getMaxArgDistance(): int{
    return 15;
  }

	public function getDrops(): array{
		$cause = $this->lastDamageCause;
		$drops = [];
		$lootingL = 0;
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$lootingL = $damager->getInventory()->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
			}
		}

		$drops[] = ItemItem::get(ItemItem::SPIDER_EYE, 0, mt_rand(0, 2 + $lootingL));
		$drops[] = ItemItem::get(ItemItem::FERMENTED_SPIDER_EYE, 0, mt_rand(0, 1 + $lootingL));
		$drops[] = ItemItem::get(ItemItem::STRING, 0, mt_rand(1, 2 + $lootingL));

		return $drops;
	}

  public function getXpDropAmount(): int{
    return 5;
  }
}
