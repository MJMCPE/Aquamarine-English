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

	const TARGET = 0;
	const SACRIFICE = 1;
	const RESULT = 2;


	/**
	 * AnvilInventory constructor.
	 *
	 * @param Position $pos
	 */
	public function __construct(Position $pos){
		parent::__construct(new FakeBlockMenu($this, $pos), InventoryType::get(InventoryType::ANVIL));
	}

	/**
	 * @return FakeBlockMenu|InventoryHolder
	 */
	public function getHolder(){
		return $this->holder;
	}

	/**
	 * @return int
	 */
	public function getResultSlotIndex(){
		return self::RESULT;
	}

	public function handleChange(Player $player, Item $real, Item $item, int $slot): void{
		if($player->getEnchantedData() === null){
			return;
		}

		if($player->getXpLevel() < abs($player->getEnchantedData())){
			$player->setEnchantedData(null);
			return;
		}

		if(count($player->getFloatingInventory()->getContents()) === 1){
			$item1 = $player->getFloatingInventory()->getItem(0);
			if(!$this->equals($item1, $item)){
				return;
			}
			$player->takeXpLevel(abs($player->getEnchantedData()));
			$player->setEnchantedData(null);
			$player->getInventory()->setItem($slot, $item);
			$player->getFloatingInventory()->remove($item1);
			return;
		}

		foreach($player->getFloatingInventory()->getContents() as $item1){
			foreach($player->getFloatingInventory()->getContents() as $item2){
				$result = $this->pairItems($item1, $item2);
				if($result !== null){
					if($this->equals($result, $item)){
						Server::getInstance()->getPluginManager()->callEvent($ev = new AnvilProcessEvent($this));
						if($ev->isCancelled()){
							return;
						}
						$player->takeXpLevel(abs($player->getEnchantedData()));
						$player->setEnchantedData(null);
						$player->getInventory()->setItem($slot, $item);
						$player->getFloatingInventory()->remove($item1);
						$player->getFloatingInventory()->remove($item2);
						return;
					}
				}
			}
		}
		$player->setEnchantedData(null);
	}

	public function equals(Item $item1, Item $item2): bool{
		if($item1->getId() !== $item2->getId()){
			return false;
		}
		if($item1->getDamage() !== $item2->getDamage()){
			return false;
		}
		if(!($item1->hasEnchantments() and $item2->hasEnchantments())){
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
		if(($item1->getId() === $item2->getId()) or ($item1->getId() === Item::ENCHANTED_BOOK or $item2 === Item::ENCHANTED_BOOK)){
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
				if($result->getDamage() < $result->getMaxDurability()){
					if(($damage = $item1->getDamage() + $item2->getDamage()) >= $result->getMaxDurability()){
						$result->setDamage($result->getMaxDurability());
					}else{
						$result->setDamage($damage);
					}
				}
			}
			return $result;
		}
		return null;
	}
}
