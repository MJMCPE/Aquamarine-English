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

use pocketmine\block\BlockIds;
use pocketmine\event\inventory\AnvilProcessEvent;
use pocketmine\item\Item;
use pocketmine\item\ItemIds;
use pocketmine\level\Position;
use pocketmine\nbt\tag\IntTag;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\item\enchantment\EnchantmentLevelTable;
use pocketmine\item\enchantment\Enchantment;

class AnvilInventory extends TemporaryInventory {

	private array $players = [];

	public function __construct(Position $pos){
		parent::__construct(new FakeBlockMenu($this, $pos), InventoryType::get(InventoryType::ANVIL));
	}

	public function getHolder(): InventoryHolder{
		return $this->holder;
	}

	public function onClose(Player $who): void{
		parent::onClose($who);
		if(isset($this->players[$who->getName()])){
			unset($this->players[$who->getName()]);
		}
	}

	public function onResolve(Player $player, int $takeOffLevel): void{
		if($player->getXpLevel() < $takeOffLevel){
			return;
		}

		$this->players[$player->getName()] = $takeOffLevel;
	}

	public function onRename(Player $player, Item $before, Item $after, int $slot): bool{
		if(!$this->equals($before, $after)){
			return false;
		}

		if($after->hasCustomName()){
			$after->setCustomName(str_replace("\n", " ", $after->getCustomName()));
		}

		Server::getInstance()->getPluginManager()->callEvent($ev = new AnvilProcessEvent($this));
		if($ev->isCancelled()){
			return false;
		}
		
		$player->getInventory()->setItem($slot, $after);
		return true;
	}

	public function onRepair(Player $player, Item $before, Item $before1, Item $after, int $slot): bool{
		$result = $this->tryRepair($before, $before1);
		if($result !== null){
			if(!$this->equals($result["result"], $after, false)){
				return false;
			}
			
			Server::getInstance()->getPluginManager()->callEvent($ev = new AnvilProcessEvent($this));
			if($ev->isCancelled()){
				return false;
			}

			$player->getInventory()->setItem($slot, $after);
			$player->getFloatingInventory()->clearAll();
			$player->getFloatingInventory()->addItem($result["left"]);
			return true;
		}

		$possibleResults = $this->pairItems($before, $before1);

		if(count($possibleResults) === 0){
			return false;
		}
		foreach($possibleResults as $result){
			if($this->equals($result, $after, false)){
				Server::getInstance()->getPluginManager()->callEvent($ev = new AnvilProcessEvent($this));
				if($ev->isCancelled()){
					return false;
				}
				$player->getInventory()->setItem($slot, $after);
				$player->getFloatingInventory()->clearAll();
				return true;
			}
		}
		return false;
	}

	public function handleChange(Player $player, Item $real, Item $item, int $slot): void{
		if(!isset($this->players[$player->getName()])){
			return;
		}

		$floatingContents = $player->getFloatingInventory()->getContents();
		$itemsToReplace = [
			ItemIds::CHAIN_BOOTS => "Chainmail Boots",
			ItemIds::CHAIN_LEGGINGS => "Chain Leggings",
			ItemIds::CHAIN_CHESTPLATE => "Chain Chestplate",
			ItemIds::CHAIN_HELMET => "Chainmail Helmet"
		];
		
		$customNames = [
			ItemIds::CHAIN_BOOTS => "§rНезеритовые ботинки",
			ItemIds::CHAIN_LEGGINGS => "§rНезеритовые поножи",
			ItemIds::CHAIN_CHESTPLATE => "§rНезеритовая кираса",
			ItemIds::CHAIN_HELMET => "§rНезеритовый шлем"
		];

		if(count($floatingContents) === 1){
			$firstItem = null;
			foreach($floatingContents as $unknownItem){
				if(!$unknownItem instanceof Item){
					continue;
				}
				if($firstItem === null){
					$firstItem = $unknownItem;
				}
			}

			if($firstItem === null or $firstItem->getId() === BlockIds::AIR){
				return;
			}

			if($this->onRename($player, $firstItem, $item, $slot)){
				$player->takeXpLevel($this->players[$player->getName()]);
				$player->getFloatingInventory()->clearAll();
				if($real->getId() !== BlockIds::AIR){
					if(in_array($real->getName(), $itemsToReplace)){
						$real->setCustomName($customNames[$real->getId()]);
					}
					$player->getFloatingInventory()->addItem($real);
				}
			}
		}elseif(count($floatingContents) === 2){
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

			if($firstItem === null or $secondItem === null or $firstItem->getId() === BlockIds::AIR or $secondItem->getId() === BlockIds::AIR){
				return;
			}

			if($this->onRepair($player, $firstItem, $secondItem, $item, $slot)){
				$player->takeXpLevel($this->players[$player->getName()]);
				if($real->getId() !== BlockIds::AIR){
					if(in_array($real->getName(), $itemsToReplace)){
						$real->setCustomName($customNames[$real->getId()]);
					}
					$player->getFloatingInventory()->addItem($real);
				}
			}
		}
		unset($this->players[$player->getName()]);
	}

	public function removeWrongEnchantmentsForItemType(Item $item): void{
		$possible = EnchantmentLevelTable::getPossibleEnchantments($item);
		foreach($item->getEnchantments() as $enchantment){
			if(!in_array($enchantment->getId(), $possible)){
				$item->removeEnchantment($enchantment->getId());
			}
		}
	}

	public function equals(Item $item1, Item $item2, bool $checkDamage = true): bool{
		if($item1->getId() !== $item2->getId()){
			return false;
		}
		if($item1->getCount() !== $item2->getCount()){
			return false;
		}
		if($item1->getDamage() !== $item2->getDamage() and $checkDamage){
			return false;
		}
		$enchantments1 = $item1->getEnchantments();
		$enchantments2 = $item2->getEnchantments();
		if(count($enchantments1) !== count($enchantments2)){
			return false;
		}

		$count = 0;
		foreach($enchantments1 as $ench){
			if(!$item2->hasEnchantment($ench->getId(), $ench->getLevel(), true)){
				$count++;
			}
		}
		foreach($enchantments2 as $ench){
			if(!$item1->hasEnchantment($ench->getId(), $ench->getLevel(), true)){
				$count++;
			}
		}
		if($count > 0){
			return false;
		}

		return true;
	}

	public function addEnchantments(Item $item1, Item $item2): Item{
		$result = clone $item1;
		foreach($result->getEnchantments() as $enchantment){
			$result->removeEnchantment($enchantment->getId());
		}

		$allowedEnchantments = $item1->getEnchantments();
		foreach($item2->getEnchantments() as $enchantment){
			$allowedEnchantments[] = $enchantment;
		}

		foreach($item1->getEnchantments() as $enchantment){
			$allowedEnchantments = $this->removeConflictEnchantment($enchantment, $allowedEnchantments);
		}

		foreach($allowedEnchantments as $enchantment){
			if(($level = $result->getEnchantmentLevel($enchantment->getId())) > 0){
				$finalLevel = $level === $enchantment->getLevel() ? min($level + 1, Enchantment::getEnchantMaxLevel($enchantment->getId())) : max($level, $enchantment->getLevel());
				$enchantment->setLevel($finalLevel);
			}
			$result->addEnchantment($enchantment);
		}
		
		$cost = 0;
		if($result->getNamedTag()->hasTag("RepairCost")){
			$cost = $result->getNamedTag()->getInt("RepairCost");
		}
		$result->getNamedTag()->setTag(new IntTag("RepairCost", $cost + 1));
		$this->removeWrongEnchantmentsForItemType($result);
		return $result;
	}

	public function removeConflictEnchantment(Enchantment $enchantment, array $enchantments): array{
		foreach($enchantments as $key => $ench){
			if($ench->getId() === $enchantment->getId()){
				continue;
			}

			$conflicts = [Enchantment::TYPE_WEAPON_SHARPNESS, Enchantment::TYPE_WEAPON_SMITE, Enchantment::TYPE_WEAPON_ARTHROPODS];
			if(in_array($ench->getId(), $conflicts) and in_array($enchantment->getId(), $conflicts)){
				unset($enchantments[$key]);
				continue;
			}

			$conflicts = [Enchantment::TYPE_ARMOR_PROJECTILE_PROTECTION, Enchantment::TYPE_ARMOR_PROTECTION, Enchantment::TYPE_ARMOR_FIRE_PROTECTION, Enchantment::TYPE_ARMOR_EXPLOSION_PROTECTION];
			if(in_array($ench->getId(), $conflicts) and in_array($enchantment->getId(), $conflicts)){
				unset($enchantments[$key]);
				continue;
			}

			$conflicts = [Enchantment::TYPE_MENDING, Enchantment::TYPE_BOW_INFINITY];
			if(in_array($ench->getId(), $conflicts) and in_array($enchantment->getId(), $conflicts)){
				unset($enchantments[$key]);
				continue;
			}

			$conflicts = [Enchantment::TYPE_MINING_FORTUNE, Enchantment::TYPE_MINING_SILK_TOUCH];
			if(in_array($ench->getId(), $conflicts) and in_array($enchantment->getId(), $conflicts)){
				unset($enchantments[$key]);
				continue;
			}
			
			$conflicts = [Enchantment::TYPE_WATER_SPEED, Enchantment::TYPE_FROST_WALKER];
			if(in_array($ench->getId(), $conflicts) and in_array($enchantment->getId(), $conflicts)){
				unset($enchantments[$key]);
				continue;
			}
		}
		return $enchantments;
	}

	/**
	 * @return Item[] possibleResults
	 */
	public function pairItems(Item $item1, Item $item2): array{
		if($item1->getId() === 0 or $item2->getId() === 0){
			return [];
		}
		if($item1->getId() !== $item2->getId() and $item1->getId() !== Item::ENCHANTED_BOOK and $item2->getId() !== Item::ENCHANTED_BOOK){
			return [];
		}
		$possibleResults = [];
		$possibleResults[] = $this->addEnchantments($item1, $item2);
		$possibleResults[] = $this->addEnchantments($item2, $item1);
		foreach($possibleResults as $result){
			if($item1->getId() === $item2->getId() and $item1->getId() !== Item::ENCHANTED_BOOK and $item2->getId() !== Item::ENCHANTED_BOOK){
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
		}
		return $possibleResults;
	}

	public function tryRepair(Item $item1, Item $item2): ?array{
		if(!($item1->isTool() or $item1->isArmor()) and !($item2->isTool() or $item2->isArmor())){
			return null;
		}

		if($item1->isTool() or $item1->isArmor()){
			$repaired = $item1;
			$repairItem = $item2;
		}else{
			$repaired = $item2;
			$repairItem = $item1;
		}

		if(($repairItemId = $this->getRepairItemId($repaired)) === null){
			return null;
		}
		if($repairItemId !== $repairItem->getId()){
			return null;
		}

		$damage = $repaired->getDamage();
		$used = 0;
		for($i = $repairItem->getCount(); $i > 0; $i--){
			$damage -= 8 * $i;
			$used++;
			if($damage <= 0){
				break;
			}
		}
		$damage = $damage < 0 ? 0 : $damage;
		$result = clone $repaired;
		$result->setDamage($damage);

		$left = clone $repairItem;
		$left->setCount($repairItem->getCount() - $used);

		return ["result" => $result, "left" => $left];
	}

	public function getRepairItemId(Item $item): ?int{
		$repairItems = [
			Item::DIAMOND => [
				Item::DIAMOND_AXE,
				Item::DIAMOND_BOOTS,
				Item::DIAMOND_CHESTPLATE,
				Item::DIAMOND_HELMET,
				Item::DIAMOND_HOE,
				Item::DIAMOND_HORSE_ARMOR,
				Item::DIAMOND_LEGGINGS,
				Item::DIAMOND_PICKAXE,
				Item::DIAMOND_SHOVEL,
				Item::DIAMOND_SWORD
			],
			Item::GOLD_INGOT => [
				Item::GOLD_AXE,
				Item::GOLD_BOOTS,
				Item::GOLD_CHESTPLATE,
				Item::GOLD_HELMET,
				Item::GOLD_HOE,
				Item::GOLD_HORSE_ARMOR,
				Item::GOLD_LEGGINGS,
				Item::GOLD_PICKAXE,
				Item::GOLD_SHOVEL,
				Item::GOLD_SWORD
			],
			Item::STONE => [
				Item::STONE_AXE,
				Item::STONE_HOE,
				Item::STONE_PICKAXE,
				Item::STONE_SHOVEL,
				Item::STONE_SWORD
			],
			Item::IRON_INGOT => [
				Item::IRON_AXE,
				Item::IRON_BOOTS ,
				Item::IRON_CHESTPLATE,
				Item::IRON_HELMET,
				Item::IRON_HOE,
				Item::IRON_HORSE_ARMOR ,
				Item::IRON_LEGGINGS,
				Item::IRON_PICKAXE,
				Item::IRON_SHOVEL,
				Item::IRON_SWORD
			],
			Item::LEATHER => [
				Item::LEATHER_BOOTS,
				Item::LEATHER_CAP,
				Item::LEATHER_HORSE_ARMOR,
				Item::LEATHER_PANTS,
				Item::LEATHER_TUNIC
			],
			Item::STRING => [
				Item::BOW
			]
		];
		foreach($repairItems as $repairItem => $canBeRepaired){
			if(in_array($item->getId(), $canBeRepaired)){
				return $repairItem;
			}
		}
		return null;
	}
}