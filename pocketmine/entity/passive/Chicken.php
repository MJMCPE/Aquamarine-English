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

namespace pocketmine\entity\passive;

use pocketmine\event\entity\{EntityDamageByEntityEvent, EntityDamageEvent};
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;

class Chicken extends Passive {
	const NETWORK_ID = self::CHICKEN;

	public float $width = 0.6;
	public float $height = 0.8;

	public float $gravity = 0.04;

	public function initEntity(){
		$this->setMaxHealth(4);
		parent::initEntity();
	}

	public function getName() : string{
		return "Chicken";
	}

	public function getDrops(): array{
		return [
			ItemItem::get(ItemItem::FEATHER, 0, mt_rand(0, 2)),
			ItemItem::get(ItemItem::RAW_CHICKEN, 0, 1)
		];;
		$cause = $this->lastDamageCause;
		$lootingL = 0;
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$lootingL = $damager->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
			}
		}

		if($cause instanceof EntityDamageEvent and in_array($cause->getCause(), [EntityDamageEvent::CAUSE_LAVA, EntityDamageEvent::CAUSE_FIRE_TICK, EntityDamageEvent::CAUSE_FIRE])){
			$drops[] = ItemItem::get(ItemItem::COOKED_CHICKEN, 0, mt_rand(1, 2 + $lootingL));
		}else{
			$drops[] = ItemItem::get(ItemItem::RAW_CHICKEN, 0, mt_rand(1, 2 + $lootingL));
		}
		$drops[] = ItemItem::get(ItemItem::FEATHER, 0, mt_rand(0, 2 + $lootingL));

		return $drops;
	}

	public function getXpDropAmount(): int{
    return mt_rand(1, 3);
  }
}
