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
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\entity;

use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;
use pocketmine\item\Item as ItemItem;
use pocketmine\block\Block;

class MinecartHopper extends Minecart {
	const NETWORK_ID = 96;

	/**
	 * @return string
	 */
	public function getName() : string{
		return "Minecart Hopper";
	}

	/**
	 * @return int
	 */
	public function getType(): int{
		return self::TYPE_HOPPER;
	}

	public function getDrops(){
		return [
			ItemItem::get(ItemItem::MINECART, 0, 1),
			ItemItem::get(Block::HOPPER, 0, 1),
		];
	}
}
