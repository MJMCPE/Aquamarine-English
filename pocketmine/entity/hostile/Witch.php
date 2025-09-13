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
 * @link https://github.com/MaruselPlay/Aquamarine-Private
 * VK - https://vk.com/maruselplay
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\entity\hostile;

use pocketmine\entity\Monster;

class Witch extends Hostile {
	public const int NETWORK_ID = self::WITCH;

	public function getName(): string{
		return "Witch";
	}

	public function initEntity(): void{
		$this->setMaxHealth(26);
		parent::initEntity();
	}

	public function getDrops(): array{
		//TODO
		return [];
	}

	public function getXpDropAmount(): int{
		return 5;
	}
}
