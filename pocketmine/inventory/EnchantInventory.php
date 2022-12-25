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

class EnchantInventory extends TemporaryInventory {
	private $bookshelfAmount = 0;

	private $levels = [];
	/** @var EnchantmentEntry[] */
	private $entries = null;
	private $temporalSlots = [];

	/**
	 * EnchantInventory constructor.
	 *
	 * @param Position $pos
	 */
	public function __construct(Position $pos){
		parent::__construct(new FakeBlockMenu($this, $pos), InventoryType::get(InventoryType::ENCHANT_TABLE));
	}

	/**
	 * @return EnchantTable
	 */
	public function getHolder(){
		return $this->holder;
	}

	/**
	 * @return int
	 */
	public function getResultSlotIndex(){
		return -1; //enchanting tables don't have result slots, they modify the item in the target slot instead
	}

	/**
	 * @param Player $who
	 */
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

	private function randomFloat($min = 0, $max = 1) {
		return $min + mt_rand() / mt_getrandmax() * ($max - $min);
	}


	public function onSlotChange($index, $before, $send){
		parent::onSlotChange($index, $before, $send);
	}

	public function sendEnchantmentList(){

	//	Server::getInstance()->broadcastPacket($this->getViewers(), $pk);
	}


	/**
	 * @param Player $who
	 */
	public function onClose(Player $who){
		parent::onClose($who);

		$level = $this->getHolder()->getLevel();
		for($i = 0; $i < 2; ++$i){
			if($level instanceof Level) $level->dropItem($this->getHolder()->add(0.5, 0.5, 0.5), $this->getItem($i));
			$this->clear($i);
		}

		if(count($this->getViewers()) === 0){
			$this->levels = null;
			$this->entries = null;
			$this->bookshelfAmount = 0;
		}
	}

	/**
	 * @param Enchantment[] $ent1
	 * @param Enchantment[] $ent2
	 *
	 * @return bool
	 */
	public function checkEnts(array $ent1, array $ent2){
		foreach($ent1 as $enchantment){
			$hasResult = false;
			foreach($ent2 as $enchantment1){
				if($enchantment->equals($enchantment1)){
					$hasResult = true;
					continue;
				}
			}
			if(!$hasResult){
				return false;
			}
		}
		return true;
	}

	public function getTemporalSlot(int $index): ?Item{
		if(isset($this->temporalSlots[$index])){
			return $this->temporalSlots[$index];
		}
		return null;
	}

	public function setTemporalSlot(int $index, Item $item): void{
		$this->temporalSlots[$index] = $item;
	}

	public function handleChange(Player $player, Item $real, Item $item, int $slot): void{
		if($item->getId() === Item::AIR){
			if($real->getId() === Item::DYE and $real->getDamage() === 4){
				$this->handleLapisSlotPut($player, $real, $item, $slot);
			}else{
				$this->handleEnchantingSlotPut($player, $real, $item, $slot);
			}
		}elseif($real->getId() === Item::DYE and $real->getDamage() === 4 and $real->equals($item)){
			//нам никак не надо обрабатывать это действие, пк клиент даун
		}elseif($real->getId() !== Item::AIR){
			$this->swapSlot($player, $real, $item, $slot);
		}else{
			if($item->hasEnchantments() and (!$player->getInventory()->contains($item) or $real->getId() === 0)){
				$this->onEnchantFully($player, $this->getItem(0), $item, $slot);
			}else{
				if($item->getId() === Item::DYE and $item->getDamage() === 4){
					$this->handleLapisSlotTake($player, $real, $item, $slot);
				}else{
					$this->handleEnchantingSlotTake($player, $real, $item, $slot);
				}
			}
		}
	}

	public function swapSlot(Player $player, Item $real, Item $item, int $slot): void{
		//TODO сделать чтобы пока ты в чарке, можно было менять ресы местами
	}

	public function handleLapisSlotPut(Player $player, Item $real, Item $item, int $slot): void{
		if($this->getItem(1)->getId() === Item::AIR){
			$this->setItem(1, $real, false);
			$player->getInventory()->setItem($slot, Item::get(0, 0, 0), false);
		}else{
			if($this->getItem(1)->getCount() + $real->getCount() > 64){
				$new = clone $real;
				$new->setCount(64);
				$this->setItem(1, $new, false);
				$new->setCount($this->getItem(1)->getCount() + $real->getCount() - 64);
				$player->getInventory()->setItem($slot, $new, false);
			}else{
				$real->setCount($this->getItem(1)->getCount() + $real->getCount());
				$this->setItem(1, $real, false);
				$player->getInventory()->setItem($slot, Item::get(0, 0, 0), false);
			}
		}
	}

	public function handleLapisSlotTake(Player $player, Item $real, Item $item, int $slot): void{
		if($this->getItem(1)->equals($item)){
			$player->getInventory()->setItem($slot, $item, false);
			$this->setItem(1, Item::get(Item::AIR, 0, 0), false);
		}elseif($this->getTemporalSlot(-2) !== null and $this->getTemporalSlot(-2)->equals($item)){
			$player->getInventory()->setItem($slot, $item, false);
			$this->setItem(1, Item::get(Item::AIR, 0, 0), false);
		}
	}

	public function handleEnchantingSlotPut(Player $player, Item $real, Item $item, int $slot): void{
		if($this->getItem(0)->getId() === Item::AIR){
			$this->setItem(0, $real, false);
			$player->getInventory()->setItem($slot, Item::get(0, 0, 0), false);
		}
	}

	public function handleEnchantingSlotTake(Player $player, Item $real, Item $item, int $slot): void{
		if($this->getItem(0)->equals($item)){
			$player->getInventory()->setItem($slot, $item, false);
			$this->setItem(0, Item::get(Item::AIR, 0, 0), false);
		}elseif($this->getTemporalSlot(-1) !== null and $this->getTemporalSlot(-1)->equals($item)){
			$player->getInventory()->setItem($slot, $item, false);
			$this->setItem(0, Item::get(Item::AIR, 0, 0), false);
		}
	}

	/**
	 * @param Player $who
	 * @param Item   $before
	 * @param Item   $after
	 */
	public function onEnchant(Player $who, int $level){
		$who->takeLevel = $level;
	}
	public function onEnchantFully(Player $who, Item $before, Item $after, $slot){
		if(!$who->canEnchant) return;
		$who->canEnchant = false;
		$result = ($before->getId() === Item::BOOK) ? new EnchantedBook() : $before;
		if(!$before->hasEnchantments() and $after->hasEnchantments() and $after->getId() == $result->getId() and
			$this->levels !== null
		){
				$enchantments = $after->getEnchantments();
				if($this->checkEnchantments($after)){
					$lapis = $this->getItem(1);
					$level = $who->getXpLevel();
				if($lapis->getId() === Item::DYE and $lapis->getDamage() === Dye::BLUE and $level >= abs($who->takeLevel)){
						foreach($enchantments as $enchantment){
							$result->addEnchantment($enchantment);
						}
						$who->getInventory()->setItem($slot, $result);
						$lapis->setCount($lapis->getCount() - abs($who->takeLevel));
						$this->setItem(1, $lapis);
						$this->setItem(0, Item::get(0, 0, 9));
						$who->takeXpLevel(abs($who->takeLevel));
					}
				}else{
				}
		}
	}

	public function checkEnchantments(Item $item): bool{
		$enchantAbility = Enchantment::getEnchantAbility($item);
		$possible = EnchantmentLevelTable::getPossibleEnchantments($item);
		foreach($item->getEnchantments() as $enchantment){
			foreach($possible as $ench){
				if($enchantment->getId() === $ench){
					$checked = true;
					break;
				}else{
					$checked = false;
				}
			}
		}
		if(!$checked){
			return false;
		}
		$old = $possible;
		foreach($item->getEnchantments() as $enchantment){
			$possible = $this->removeConflictEnchantment($enchantment, $possible);
		}
		return $old === $possible;
	}

	/**
	 * @return int
	 */
	public function countBookshelf() : int{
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

	/**
	 * @param Enchantment   $enchantment
	 * @param Enchantment[] $enchantments
	 *
	 * @return Enchantment[]
	 */
	public function removeConflictEnchantment(Enchantment $enchantment, array $enchantments){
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
