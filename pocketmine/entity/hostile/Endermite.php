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

class Endermite extends Hostile {
	const NETWORK_ID = self::ENDERMITE;

	public float $width = 0.3;
	public float $height = 0;

	public function getName(): string{
		return "Endermite";
	}

	public function initEntity(){
		$this->setMaxHealth(8);
		parent::initEntity();
	}

  public function getXpDropAmount(): int{
    return 3;
  }
}
