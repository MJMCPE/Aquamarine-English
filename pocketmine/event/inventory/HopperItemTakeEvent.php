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

namespace pocketmine\event\inventory;

use pocketmine\event\Cancellable;
use pocketmine\inventory\Inventory;
use pocketmine\entity\Item as EntityItem;
use pocketmine\item\Item;

class HopperItemTakeEvent extends InventoryEvent implements Cancellable {
	public static $handlerList = null;

	public const int EVENT_TAKE_ITEM_FROM_INVENTORY = 0;
	public const int EVENT_TAKE_ITEM = 1;

	public function __construct(private EntityItem|Item $item, Inventory $inventory, private int $type = self::EVENT_TAKE_ITEM, private ?Inventory $inventoryFrom = null)
	{
		$this->inventory = $inventory;
	}

	public function getInventoryFrom(): Inventory
	{
		return $this->inventoryFrom;
	}

	public function getType(): int
	{
		return $this->type;
	}

	public function getItem(): EntityItem|Item
	{
		return $this->item;
	}
}
