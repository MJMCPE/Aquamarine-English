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

namespace pocketmine\inventory\entity;

use pocketmine\level\Level;
use pocketmine\entity\MinecartChest;
use pocketmine\inventory\{ContainerInventory, InventoryHolder, InventoryType};
use pocketmine\Player;

class MinecartChestInventory extends ContainerInventory {

	public function __construct(private MinecartChest $minecart){
		parent::__construct($minecart, InventoryType::get(InventoryType::MINECART_CHEST));
	}

 	public function getHolder(): InventoryHolder{
		return $this->holder; 
	}

	public function getContents(bool $includeEmpty = false) : array{
		if($includeEmpty){
			$contents = [];
			for($i = 0; $i < $this->getSize(); ++$i){
				$contents[$i] = $this->getItem($i);
			}

			return $contents;
		}
		return parent::getContents();
	}
}
