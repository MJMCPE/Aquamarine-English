<?php

/**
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
 * @link   http://www.pocketmine.net/
 *
 *
 */

namespace pocketmine\event\inventory;

use pocketmine\entity\Item;
use pocketmine\item\Item as ItemItem;
use pocketmine\event\Cancellable;
use pocketmine\inventory\Inventory;

class InventoryPickupItemEvent extends InventoryEvent implements Cancellable {
	public static $handlerList = null;

	/** @var Item */
	private $item;
	/** @var ItemItem */
	private $itemItem;

	/**
	 * @param Inventory $inventory
	 * @param Item			$item
	 */
	public function __construct(Inventory $inventory, Item $item, ItemItem $itemItem){
		$this->item = $item;
		$this->itemItem = $itemItem;
		parent::__construct($inventory);
	}

	/**
	 * @return Item
	 */
	public function getEntityItem(): Item{
		return $this->item;
	}

	public function getItem(): ItemItem{
		return $this->itemItem;
	}

	public function setItem(ItemItem $itemItem): void{
		$this->itemItem = $itemItem;
	}

}