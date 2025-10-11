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

declare(strict_types=1);

namespace pocketmine\entity\passive;

use pocketmine\event\entity\{EntityDamageByEntityEvent, EntityDamageEvent};
use pocketmine\item\enchantment\Enchantment;
use pocketmine\level\sound\MilkSound;
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;

class Cow extends Passive {
	public const int NETWORK_ID = self::COW;

	public float $width = 0.9;
	public float $height = 1.12;

	public function initEntity(): void{
		$this->setMaxHealth(10);
		parent::initEntity();
	}

	public function getName() : string{
		return "Cow";
	}

	public function onInteract(Player $player, ItemItem $item): void{
		if($item->getId() === ItemItem::BUCKET and $item->getDamage() === 0){
			$item->setCount($item->getCount() - 1);
			$player->getInventory()->setItemInHand($item);
			$milkBucket = ItemItem::get(ItemItem::BUCKET, 1, 1);
			if($player->getInventory()->canAddItem($milkBucket)){
				$player->getInventory()->addItem($milkBucket);
			}else{
				$player->getLevel()->dropItem($player, $milkBucket);
			}
			$player->getLevel()->addSound(new MilkSound($this));
		}
		parent::onInteract($player, $item);
	}

	public function getDrops(): array{
		$cause = $this->lastDamageCause;
		$lootingL = 0;
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$lootingL = $damager->getInventory()->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
			}
		}

		if($cause instanceof EntityDamageEvent and in_array($cause->getCause(), [EntityDamageEvent::CAUSE_LAVA, EntityDamageEvent::CAUSE_FIRE_TICK, EntityDamageEvent::CAUSE_FIRE])){
			$drops[] = ItemItem::get(ItemItem::STEAK, 0, mt_rand(1, 3 + $lootingL));
		}else{
			$drops[] = ItemItem::get(ItemItem::RAW_BEEF, 0, mt_rand(1, 3 + $lootingL));
		}
		$drops[] = ItemItem::get(ItemItem::LEATHER, 0, mt_rand(0, 2 + $lootingL));

		return $drops;
	}

	public function getXpDropAmount(): int{
		return mt_rand(1, 3);
	}
}
