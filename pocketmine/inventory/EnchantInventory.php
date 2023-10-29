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

use pocketmine\block\Block;
use pocketmine\item\Dye;
use pocketmine\item\EnchantedBook;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\enchantment\EnchantmentEntry;
use pocketmine\item\enchantment\EnchantmentList;
use pocketmine\item\enchantment\EnchantmentLevelTable;
use pocketmine\network\mcpe\protocol\CraftingDataPacket;
use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\level\Position;
use pocketmine\Server;
use pocketmine\Player;
use pocketmine\tile\EnchantTable;

class EnchantInventory extends TemporaryInventory{

	private ?array $levels = null;
	private int $bookshelfAmount = 0;
	private array $players = [];

	public function __construct(Position $pos){
		parent::__construct(new FakeBlockMenu($this, $pos), InventoryType::get(InventoryType::ENCHANT_TABLE));
	}

	public function getHolder(){
		return $this->holder;
	}

	public function onOpen(Player $who){
		parent::onOpen($who);
		if($this->levels === null){
			$this->bookshelfAmount = $this->countBookshelf();

			if($this->bookshelfAmount < 0){
				$this->bookshelfAmount = 0;
			}

			if($this->bookshelfAmount > 15){
				$this->bookshelfAmount = 15;
			}

			$base = mt_rand(1, 8) + ($this->bookshelfAmount / 2) + mt_rand(0, $this->bookshelfAmount);
			$this->levels = [
				0 => max($base / 3, 1),
				1 => (($base * 2) / 3 + 1),
				2 => max($base, $this->bookshelfAmount * 2)
			];
		}
	}

	public function onResolve(Player $player, int $takeOffLevel){
		if($player->getXpLevel() < $takeOffLevel){
			return;
		}

		$this->players[$player->getName()] = $takeOffLevel;
	}

	public function onClose(Player $who){
		parent::onClose($who);

		if(isset($this->players[$who->getName()])){
			unset($this->players[$who->getName()]);
		}

		if(count($this->getViewers()) === 0){
			$this->levels = null;
			$this->bookshelfAmount = 0;
		}
	}

	public function handleChange(Player $player, Item $real, Item $item, int $slot){
		if(!isset($this->players[$player->getName()])){
			return;
		}

		$floatingContents = $player->getFloatingInventory()->getContents();
		if(count($floatingContents) === 2){
			$firstItem = null;
			$secondItem = null;
			foreach($floatingContents as $unknownItem){
				if(!$unknownItem instanceof Item){
					continue;
				}
				if($firstItem === null){
					$firstItem = $unknownItem;
				}elseif($secondItem === null){
					$secondItem = $unknownItem;
				}
			}
			if($firstItem === null or $secondItem === null){
				return;
			}
			if($firstItem->getId() === Item::AIR or $secondItem->getId() === Item::AIR){
				return;
			}
			if($firstItem->getId() === Item::DYE and $firstItem->getDamage() === 4){ //slot 0 is lapis
				$before = $secondItem;
				$lapis = $firstItem;
			}else{
				$before = $firstItem;
				$lapis = $secondItem;
			}
			if($before->isTool() or $before->isArmor() or $before->getId() === Item::BOOK){
				if($this->onEnchant($player, $before, $item, $slot)){
					$player->takeXpLevel($this->players[$player->getName()]);
					$player->getFloatingInventory()->clearAll();
					$lapis->setCount($lapis->getCount() - $this->players[$player->getName()]);
					$player->getFloatingInventory()->addItem($lapis);
					if($real->getId() !== Item::AIR){
						$player->getFloatingInventory()->addItem($real);
					}
				}
			}
		}
		unset($this->players[$player->getName()]);
	}

	public function onEnchant(Player $who, Item $before, Item $after, $slot): bool{
		$result = ($before->getId() === Item::BOOK) ? new EnchantedBook() : $before;
		if(!$before->hasEnchantments() and $after->hasEnchantments() and $after->getId() === $result->getId() and $this->levels !== null){
			$enchantments = $after->getEnchantments();
			if($this->checkEnchantments($after)){
				foreach($enchantments as $enchantment){
					$result->addEnchantment($enchantment);
				}
				$who->getInventory()->setItem($slot, $result);
				return true;
			}
		}
		return false;
	}

	public function checkEnchantments(Item $item): bool{
		$possible = EnchantmentLevelTable::getPossibleEnchantments($item);
		foreach($item->getEnchantments() as $enchantment){
			$possible = $this->removeConflictEnchantment($enchantment, $possible);
			$possible[] = $enchantment->getId();
		}

		foreach($item->getEnchantments() as $enchantment){
			if($enchantment->getLevel() > Enchantment::getEnchantMaxLevel($enchantment->getId())){
				Server::getInstance()->getLogger()->notice("Tried to enchant id {$enchantment->getId()} on item {$item->getName()} of level {$enchantment->getLevel()} when max level is " . Enchantment::getEnchantMaxLevel($enchantment->getId()));
				return false;
			}
			if(!in_array($enchantment->getId(), $possible)){
				return false;
			}
			if($enchantment->getLevel() === Enchantment::getEnchantMaxLevel($enchantment->getId()) and $this->bookshelfAmount < 15){
				return false;
			}
		}

		return true;
	}

	public function countBookshelf(): int{
		if($this->getHolder()->getLevel()->getServer()->countBookshelf){
			$count = 0;
			$pos = $this->getHolder();
			$offsets = [[2, 0], [-2, 0], [0, 2], [0, -2], [2, 1], [2, -1], [-2, 1], [-2, 1], [1, 2], [-1, 2], [1, -2], [-1, -2]];
			for($i = 0; $i < 3; $i++){
				foreach($offsets as $offset){
					if($pos->getLevel()->getBlockIdAt($pos->x + $offset[0], $pos->y + $i, $pos->z + $offset[1]) == Block::BOOKSHELF){
						$count++;
					}
					if($count >= 15){
						break 2;
					}
				}
			}
			return $count;
		}else{
			return mt_rand(0, 15);
		}
	}

	public function removeConflictEnchantment(Enchantment $enchantment, array $enchantments): array{
		if(count($enchantments) > 0){
			foreach($enchantments as $id){
				if($id == $enchantment->getId()){
					unset($enchantments[$id]);
					continue;
				}

				if($id >= 0 and $id <= 4 and $enchantment->getId() >= 0 and $enchantment->getId() <= 4){
					//Protection
					unset($enchantments[$id]);
					continue;
				}

				if($id >= 9 and $id <= 14 and $enchantment->getId() >= 9 and $enchantment->getId() <= 14){
					//Weapon
					unset($enchantments[$id]);
					continue;
				}

				if(($id === Enchantment::TYPE_MINING_SILK_TOUCH and $enchantment->getId() === Enchantment::TYPE_MINING_FORTUNE) or ($id === Enchantment::TYPE_MINING_FORTUNE and $enchantment->getId() === Enchantment::TYPE_MINING_SILK_TOUCH)){
					//Protection
					unset($enchantments[$id]);
					continue;
				}
			}
		}
		$result = [];
		if(count($enchantments) > 0){
			foreach($enchantments as $enchantment){
				$result[] = $enchantment;
			}
		}
		return $result;
	}
}
