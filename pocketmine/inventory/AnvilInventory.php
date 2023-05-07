<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
*/

namespace pocketmine\inventory;

use pocketmine\event\inventory\AnvilProcessEvent;
use pocketmine\item\EnchantedBook;
use pocketmine\item\Item;
use pocketmine\level\Position;
use pocketmine\Player;
use pocketmine\Server;

class AnvilInventory extends TemporaryInventory {

	private array $players = [];

	public function __construct(Position $pos){
		parent::__construct(new FakeBlockMenu($this, $pos), InventoryType::get(InventoryType::ANVIL));
	}

	public function getHolder(){
		return $this->holder;
	}

	public function onClose(Player $who){
		parent::onClose($who);
		if(isset($this->players[$who->getName()])){
			unset($this->players[$who->getName()]);
		}
	}

	public function onResolve(Player $player, int $takeOffLevel){
		if($player->getXpLevel() < $takeOffLevel){
			return;
		}

		$this->players[$player->getName()] = $takeOffLevel;
	}

	public function onRename(Player $player, Item $before, Item $after, int $slot): bool{
		if(!$this->equals($before, $after)){
			return false;
		}
		Server::getInstance()->getPluginManager()->callEvent($ev = new AnvilProcessEvent($this));
		if($ev->isCancelled()){
			return false;
		}
		$player->getInventory()->setItem($slot, $after);
		return true;
	}

	public function onRepair(Player $player, Item $before, Item $before1, Item $after, int $slot): bool{
		$result = $this->pairItems($before, $before1);
		if($result === null){
			return false;
		}
		if(!$this->equals($result, $after)){
			return false;
		}
		Server::getInstance()->getPluginManager()->callEvent($ev = new AnvilProcessEvent($this));
		if($ev->isCancelled()){
			return false;
		}
		$player->getInventory()->setItem($slot, $after);
		return true;
	}

	public function handleChange(Player $player, Item $real, Item $item, int $slot){
		if(!isset($this->players[$player->getName()])){
			return;
		}

		$floatingContents = $player->getFloatingInventory()->getContents();
		if(count($floatingContents) === 1){
			if($this->onRename($player, $floatingContents[0], $item, $slot)){
				$player->takeXpLevel($this->players[$player->getName()]);
				$player->getFloatingInventory()->clearAll();
				if($real->getId() !== Item::AIR){
					$player->getFloatingInventory()->addItem($real);
				}
			}
		}elseif(count($floatingContents) === 2){
			if($this->onRepair($player, $floatingContents[0], $floatingContents[1], $item, $slot)){
				$player->takeXpLevel($this->players[$player->getName()]);
				$player->getFloatingInventory()->clearAll();
				if($real->getId() !== Item::AIR){
					$player->getFloatingInventory()->addItem($real);
				}
			}
		}
		unset($this->players[$player->getName()]);
	}

	public function equals(Item $item1, Item $item2): bool{
		if($item1->getId() !== $item2->getId()){
			return false;
		}
		if($item1->getDamage() !== $item2->getDamage()){
			return false;
		}
		$enchantments1 = $item1->getEnchantments();
		$enchantments2 = $item2->getEnchantments();
		if(count($enchantments1) !== count($enchantments2)){
			return false;
		}
		foreach($enchantments1 as $ench){
			if(!$item2->hasEnchantment($ench->getId(), $ench->getLevel(), true)){
				return false;
			}
		}
		return true;
	}

	public function pairItems(Item $item1, Item $item2): ?Item{
		if($item1->getId() === 0 or $item2->getId() === 0){
			return null;
		}
		if(($item1->getId() === $item2->getId()) or ($item1->getId() === Item::ENCHANTED_BOOK or $item2->getId() === Item::ENCHANTED_BOOK)){
			if($item1->getId() !== Item::ENCHANTED_BOOK){
				$result = clone $item1;
				foreach($item2->getEnchantments() as $ench){
					$result->addEnchantment($ench);
				}
			}elseif($item2->getId() !== Item::ENCHANTED_BOOK){
				$result = clone $item2;
				foreach($item1->getEnchantments() as $ench){
					$result->addEnchantment($ench);
				}
			}elseif($item1->getId() === Item::ENCHANTED_BOOK and $item2->getId() === Item::ENCHANTED_BOOK){
				$result = clone $item1;
				foreach($item2->getEnchantments() as $ench){
					$result->addEnchantment($ench);
				}
			}
			if($item1->getId() === $item2->getId()){
				if($item1->getDamage() > 0){
					$damage = $item2->getDamage() - $item1->getDamage();
					$damage = $damage < 0 ? 0 : $damage;
					$result->setDamage($damage);
				}elseif($item2->getDamage() > 0){
					$damage = $item1->getDamage() - $item2->getDamage();
					$damage = $damage < 0 ? 0 : $damage;
					$result->setDamage($damage);
				}
			}
			return $result;
		}elseif($item1->isTool() or $item1->isArmor()){
			if(($repairItem = $this->getRepairItemId($item1)) !== null){
				if($item2->getId() === $repairItem){
					$damage = $item1->getDamage() - (8 * $item2->getCount());
					$damage = $damage < 0 ? 0 : $damage;
					$result = clone $item1;
					$result->setDamage($damage);
					return $result;
				}
			}
		}elseif($item2->isTool() or $item2->isArmor()){
			if(($repairItem = $this->getRepairItemId($item2)) !== null){
				if($item1->getId() === $repairItem){
					$damage = $item2->getDamage() - (8 * $item1->getCount());
					$damage = $damage < 0 ? 0 : $damage;
					$result = clone $item2;
					$result->setDamage($damage);
					return $result;
				}
			}
		}
		return null;
	}

	public function getRepairItemId(Item $item): ?int{
		return match($item->getId()){
			Item::DIAMOND_AXE => Item::DIAMOND,
			Item::DIAMOND_BOOTS => Item::DIAMOND,
			Item::DIAMOND_CHESTPLATE => Item::DIAMOND,
			Item::DIAMOND_HELMET => Item::DIAMOND,
			Item::DIAMOND_HOE => Item::DIAMOND,
			Item::DIAMOND_HORSE_ARMOR => Item::DIAMOND,
			Item::DIAMOND_LEGGINGS => Item::DIAMOND,
			Item::DIAMOND_PICKAXE => Item::DIAMOND,
			Item::DIAMOND_SHOVEL => Item::DIAMOND,
			Item::DIAMOND_SWORD => Item::DIAMOND,

			Item::GOLD_AXE => Item::GOLD_INGOT,
			Item::GOLD_BOOTS => Item::GOLD_INGOT,
			Item::GOLD_CHESTPLATE => Item::GOLD_INGOT,
			Item::GOLD_HELMET => Item::GOLD_INGOT,
			Item::GOLD_HOE => Item::GOLD_INGOT,
			Item::GOLD_HORSE_ARMOR => Item::GOLD_INGOT,
			Item::GOLD_LEGGINGS => Item::GOLD_INGOT,
			Item::GOLD_PICKAXE => Item::GOLD_INGOT,
			Item::GOLD_SHOVEL => Item::GOLD_INGOT,
			Item::GOLD_SWORD => Item::GOLD_INGOT,

			Item::IRON_AXE => Item::IRON_INGOT,
			Item::IRON_BOOTS => Item::IRON_INGOT,
			Item::IRON_CHESTPLATE => Item::IRON_INGOT,
			Item::IRON_HELMET => Item::IRON_INGOT,
			Item::IRON_HOE => Item::IRON_INGOT,
			Item::IRON_HORSE_ARMOR => Item::IRON_INGOT,
			Item::IRON_LEGGINGS => Item::IRON_INGOT,
			Item::IRON_PICKAXE => Item::IRON_INGOT,
			Item::IRON_SHOVEL => Item::IRON_INGOT,
			Item::IRON_SWORD => Item::IRON_INGOT,

			Item::LEATHER_BOOTS => Item::LEATHER,
			Item::LEATHER_CAP => Item::LEATHER,
			Item::LEATHER_HORSE_ARMOR => Item::LEATHER,
			Item::LEATHER_PANTS => Item::LEATHER,
			Item::LEATHER_TUNIC => Item::LEATHER,

			default => null
		};
	}
}
