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
use pocketmine\inventory\AnvilInventory;

class AnvilProcessEvent extends InventoryEvent implements Cancellable {

	public static $handlerList = null;
	protected $inventory;

	/**
	 * AnvilProcessEvent constructor.
	 *
	 * @param AnvilInventory $inventory
	 */
	public function __construct(AnvilInventory $inventory){
		parent::__construct($inventory);
		$this->inventory = $inventory;
	}

	/**
	 * @return EventName|string
	 */
	public function getName(): string{
		return "AnvilProcessEvent";
	}
}
