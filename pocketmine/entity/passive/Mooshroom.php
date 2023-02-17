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

use pocketmine\entity\Animal;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;

class Mooshroom extends Passive {
	const NETWORK_ID = self::MOOSHROOM;

	public float $width = 0.3;
	public float $height = 1.8;

	public function getName() : string{
		return "Mooshroom";
	}

	public function getDrops(): array{
		$lootingL = 0;
		/** @var EntityDamageByEntityEvent $cause */
		$cause = $this->lastDamageCause;
		$damager = $cause->getDamager();
		if($cause instanceof EntityDamageByEntityEvent and $damager instanceof Player){
			$lootingL = $damager->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
		}
		$drops = [ItemItem::get(ItemItem::RAW_BEEF, 0, mt_rand(1, 3 + $lootingL))];
		$drops[] = ItemItem::get(ItemItem::LEATHER, 0, mt_rand(0, 2 + $lootingL));
		return $drops;
	}

	public function getXpDropAmount(): int{
    return !$this->isBaby() ? mt_rand(1,3) : 0;
  }
}
