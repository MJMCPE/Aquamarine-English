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

declare(strict_types=1);

namespace pocketmine\item;


class GoldLeggings extends Armor{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(self::GOLD_LEGGINGS, $meta, $count, "Gold Leggings");
	}

	public function getArmorPoints() : int{
		return 3;
	}

	public function getMaxDurability() : int{
		return 106;
	}

	public function isLeggings(): bool{
		return true;
	}
}
