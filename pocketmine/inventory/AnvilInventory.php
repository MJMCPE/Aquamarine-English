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
use pocketmine\item\ItemIds;
use pocketmine\level\Position;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\item\enchantment\EnchantmentLevelTable;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\event\player\cheat\PlayerUseCheat;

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
			if(!$this->equals($result["result"], $after)){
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

		$result = $this->pairItems($before, $before1);
		if($result === null){
			return false;
		}
		if(!$this->equals($result, $after, true)){
			return false;
		}

		Server::getInstance()->getPluginManager()->callEvent($ev = new AnvilProcessEvent($this));
		if($ev->isCancelled()){
			return false;
		}
		$player->getInventory()->setItem($slot, $after);
		$player->getFloatingInventory()->clearAll();
		return true;
	}

	public function handleChange(Player $player, Item $real, Item $item, int $slot){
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

			if($firstItem === null){
				return;
			}

			if($firstItem->getId() === Item::AIR){
				return;
			}

			if($this->onRename($player, $firstItem, $item, $slot)){
				$player->takeXpLevel($this->players[$player->getName()]);
				$player->getFloatingInventory()->clearAll();
				if($real->getId() !== Item::AIR){
					if(in_array($real->getName(), $itemsToReplace)){
						$real->setCustomName($customNames[$real->getId()]);
						$player->getFloatingInventory()->addItem($real);
					}else{
					    $player->getFloatingInventory()->addItem($real);
					}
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

			if($firstItem === null or $secondItem === null){
				return;
			}
			if($firstItem->getId() === Item::AIR or $secondItem->getId() === Item::AIR){
				return;
			}
			if($this->getNoConflict($firstItem, $secondItem) === false){//Tregger Cheat function ClearConflictEnchantmentMcpe(Varible)
				print_r("\nN1=ClearConflictEnchantmentMcpe(Item1->{$firstItem->getId()} Item2->{$secondItem->getId()} {$player->getName()}");
				//$ev = new PlayerUseCheat($player, "ClearConflictEnchantmentMcpe", "Varible");
				//Server::getInstance()->getPluginManager()->callEvent($ev);
				return;
			}

			if($this->onRepair($player, $firstItem, $secondItem, $item, $slot)){
				$player->takeXpLevel($this->players[$player->getName()]);
				if($real->getId() !== Item::AIR){
					if(in_array($real->getName(), $itemsToReplace)){
						$real->setCustomName($customNames[$real->getId()]);
						$player->getFloatingInventory()->addItem($real);
					}else{
					    $player->getFloatingInventory()->addItem($real);
					}
				}
			}
		}
		unset($this->players[$player->getName()]);
	}

	public static function getNoConflict(Item $item1, Item $item2){
		if($item1->getId() === ItemIds::ENCHANTED_BOOK and $item2->getId() === ItemIds::ENCHANTED_BOOK){
			//return true;
		}elseif($item1->isArmor() or $item2->isArmor()){
		  if($item1->isArmor()){
			foreach($item2->getEnchantments() as $enchantment){
				$enchantment = $enchantment->getId();
                if($enchantment === Enchantment::TYPE_ARMOR_PROTECTION or $enchantment === Enchantment::TYPE_ARMOR_FIRE_PROTECTION or $enchantment === Enchantment::TYPE_ARMOR_EXPLOSION_PROTECTION or $enchantment === Enchantment::TYPE_ARMOR_THORNS){
				   return true;
				}else{
				   return false;
				}
			}
		  }elseif($item2->isArmor()){
				foreach($item1->getEnchantments() as $enchantment){
					$enchantment = $enchantment->getId();
					if($enchantment === Enchantment::TYPE_ARMOR_PROTECTION or $enchantment === Enchantment::TYPE_ARMOR_FIRE_PROTECTION or $enchantment === Enchantment::TYPE_ARMOR_EXPLOSION_PROTECTION or $enchantment === Enchantment::TYPE_ARMOR_THORNS){
					   return true;
					}else{
					   return false;
					}
				}
		  }

			if($item1->isBoots() or $item2->isBoots()){
			  if($item1->isBoots()){
				foreach($item2->getEnchantments() as $enchantment){
					$enchantment = $enchantment->getId();
					if($enchantment === Enchantment::TYPE_ARMOR_FALL_PROTECTION){
					   return true;
					}else{
					   return false;
					}
				}
			  }elseif($item2->isBoots()){
				foreach($item2->getEnchantments() as $enchantment){
					$enchantment = $enchantment->getId();
					if($enchantment === Enchantment::TYPE_ARMOR_FALL_PROTECTION){
					   return true;
					}else{
					   return false;
					}
				}
			  }
			}

			if($item1->isHelmet() or $item2->isHelmet()){
			  if($item1->isHelmet()){
				foreach($item2->getEnchantments() as $enchantment){
					$enchantment = $enchantment->getId();
					if($enchantment === Enchantment::TYPE_WATER_BREATHING or $enchantment === Enchantment::TYPE_WATER_AFFINITY){
					   return true;
					}else{
					   return false;
					}
				}
			  }elseif($item2->isHelmet()){
				foreach($item1->getEnchantments() as $enchantment){
					$enchantment = $enchantment->getId();
					if($enchantment === Enchantment::TYPE_WATER_BREATHING or $enchantment === Enchantment::TYPE_WATER_AFFINITY){
					   return true;
					}else{
					   return false;
					}
				}
			  }	
			}

		}elseif($item1->isSword() or $item2->isSword()){
		  if($item1->isSword()){
			foreach($item2->getEnchantments() as $enchantment){
				$enchantment = $enchantment->getId();
				if($enchantment === Enchantment::TYPE_WEAPON_SHARPNESS or $enchantment === Enchantment::TYPE_WEAPON_SMITE or $enchantment === Enchantment::TYPE_WEAPON_ARTHROPODS or $enchantment === Enchantment::TYPE_WEAPON_KNOCKBACK or $enchantment === Enchantment::TYPE_WEAPON_FIRE_ASPECT or $enchantment === Enchantment::TYPE_WEAPON_LOOTING){
				   return true;
				}else{
				   return false;
				}
			}
		  }elseif($item2->isSword()){
			foreach($item1->getEnchantments() as $enchantment){
				$enchantment = $enchantment->getId();
				if($enchantment === Enchantment::TYPE_WEAPON_SHARPNESS or $enchantment === Enchantment::TYPE_WEAPON_SMITE or $enchantment === Enchantment::TYPE_WEAPON_ARTHROPODS or $enchantment === Enchantment::TYPE_WEAPON_KNOCKBACK or $enchantment === Enchantment::TYPE_WEAPON_FIRE_ASPECT or $enchantment === Enchantment::TYPE_WEAPON_LOOTING){
				   return true;
				}else{
				   return false;
				}
			}
		  }

		}elseif($item1->isTool() or $item2->isTool()){
		  if($item1->isTool()){
			foreach($item2->getEnchantments() as $enchantment){
				$enchantment = $enchantment->getId();
				if($enchantment === Enchantment::TYPE_MINING_EFFICIENCY or $enchantment === Enchantment::TYPE_MINING_SILK_TOUCH or $enchantment === Enchantment::TYPE_MINING_FORTUNE){
				   return true;
				}else{
				   return false;
				}
			}
		  }elseif($item2->isTool()){
			foreach($item1->getEnchantments() as $enchantment){
				$enchantment = $enchantment->getId();
				if($enchantment === Enchantment::TYPE_MINING_EFFICIENCY or $enchantment === Enchantment::TYPE_MINING_SILK_TOUCH or $enchantment === Enchantment::TYPE_MINING_FORTUNE){
				   return true;
				}else{
				   return false;
				}
			}
		  }

		}elseif($item1->getId() == Item::BOW or $item2->getId() == Item::BOW){
		  if($item1->getId() == Item::BOW){
			foreach($item2->getEnchantments() as $enchantment){
				$enchantment = $enchantment->getId();
				print_r($enchantment);
				if($enchantment === Enchantment::TYPE_BOW_POWER or $enchantment === Enchantment::TYPE_BOW_KNOCKBACK or $enchantment === Enchantment::TYPE_BOW_FLAME or $enchantment === Enchantment::TYPE_BOW_INFINITY){
				   return true;
				}else{
				   return false;
				}
			}
		  }elseif($item2->getId() == Item::BOW){
			foreach($item1->getEnchantments() as $enchantment){
				$enchantment = $enchantment->getId();
				print_r($enchantment);
				if($enchantment === Enchantment::TYPE_BOW_POWER or $enchantment === Enchantment::TYPE_BOW_KNOCKBACK or $enchantment === Enchantment::TYPE_BOW_FLAME or $enchantment === Enchantment::TYPE_BOW_INFINITY){
				   return true;
				}else{
				   return false;
				}
			}
		  }

		}elseif($item1->getId() == Item::FISHING_ROD or $item2->getId() == Item::FISHING_ROD){
		  if($item1->getId() == Item::FISHING_ROD){
			foreach($item2->getEnchantments() as $enchantment){
				$enchantment = $enchantment->getId();
				if($enchantment === Enchantment::TYPE_FISHING_FORTUNE or $enchantment === Enchantment::TYPE_FISHING_LURE){
				   return true;
				}else{
				   return false;
				}
			}
		  }elseif($item2->getId() == Item::FISHING_ROD){
			foreach($item1->getEnchantments() as $enchantment){
				$enchantment = $enchantment->getId();
				if($enchantment === Enchantment::TYPE_FISHING_FORTUNE or $enchantment === Enchantment::TYPE_FISHING_LURE){
				   return true;
				}else{
				   return false;
				}
			}
		  }
		}

		if($item1->isTool() or $item1->isArmor() or $item2->isTool() or $item2->isArmor()){
		  if($item1->isTool() or $item1->isArmor()){
			foreach($item2->getEnchantments() as $enchantment){
				$enchantment = $enchantment->getId();
				if($enchantment === Enchantment::TYPE_MINING_DURABILITY){
				   return true;
				}else{
				   return false;
				}
			}
		  }elseif($item2->isTool() or $item2->isArmor()){
			foreach($item2->getEnchantments() as $enchantment){
				$enchantment = $enchantment->getId();
				if($enchantment === Enchantment::TYPE_MINING_DURABILITY){
				   return true;
				}else{
				   return false;
				}
			}
		  }
		}

		return false;
	}

	public function equals(Item $item1, Item $item2, bool $paired = false): bool{
		if($item1->getId() !== $item2->getId()){
			return false;
		}
		if($item1->getCount() !== $item2->getCount()){
			return false;
		}
		if($item1->getDamage() !== $item2->getDamage()){
			return false;
		}
		$enchantments1 = $item1->getEnchantments();
		$enchantments2 = $item2->getEnchantments();
		if(count($enchantments1) !== count($enchantments2) and !$paired){
			return false;
		}
		$count = 0;
		foreach($enchantments1 as $ench){
			if(!$item2->hasEnchantment($ench->getId(), $ench->getLevel(), true)){
				$count++;
			}
		}
		if($count > 0 and !$paired or ($paired and $count > 1)){
			return false;
		}
		return true;
	}

	public function addEnchantments(Item $item, Item $result): Item{
		foreach($item->getEnchantments() as $ench){
			if(($level = $result->getEnchantmentLevel($ench->getId())) > 0){
				if($level == $ench->getLevel()){
					$finalLevel = $level + 1;
				}else{
					$finalLevel = max($level, $ench->getLevel());
				}
				$ench->setLevel($finalLevel);
			}
			$result->addEnchantment($ench);
		}
		return $result;
	}

	public function pairItems(Item $item1, Item $item2): ?Item{
		if($item1->getId() === 0 or $item2->getId() === 0){
			return null;
		}
		if(($item1->getId() === $item2->getId()) or ($item1->getId() === Item::ENCHANTED_BOOK or $item2->getId() === Item::ENCHANTED_BOOK)){
			if($item1->getId() !== Item::ENCHANTED_BOOK){
				$result = $this->addEnchantments($item2, clone $item1);
			}elseif($item2->getId() !== Item::ENCHANTED_BOOK){
				$result = $this->addEnchantments($item1, clone $item2);
			}elseif($item1->getId() === Item::ENCHANTED_BOOK and $item2->getId() === Item::ENCHANTED_BOOK){
				$result = $this->addEnchantments($item2, clone $item1);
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
		}
		return null;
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