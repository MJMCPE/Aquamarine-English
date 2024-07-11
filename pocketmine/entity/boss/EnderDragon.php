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

namespace pocketmine\entity\boss;

use pocketmine\entity\Monster;

class EnderDragon extends Monster {

	const NETWORK_ID = self::ENDER_DRAGON;

	public float $width = 16;
	public float $height = 8;

	public float $gravity = 0;
	public float $drag = 0;

	public function initEntity(){
		$this->setMaxHealth(200);
		parent::initEntity();
	}

	public function getName(): string{
		return "Ender Dragon";
	}

	public function getXpDropAmount(): int{
    return 12000;
  }
}
