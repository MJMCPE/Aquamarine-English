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

namespace pocketmine\entity\neutral;

use pocketmine\entity\Animal;
use pocketmine\item\Item as ItemItem;
use pocketmine\entity\behavior\{StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior, PanicBehavior};

class PolarBear extends Neutral {
	public const int NETWORK_ID = self::POLAR_BEAR;

	public float $width = 0.6;
	public float $height = 0;

	public array $dropExp = [5, 5];

	public float $drag = 0.2;
	public float $gravity = 0.3;

	public function getName(): string{
		return "Polar Bear";
	}

	public function initEntity(): void{
		$this->addBehavior(new PanicBehavior($this, 0.25, 2.0));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));

		$this->setMaxHealth(30);
		parent::initEntity();
	}

	public function getDrops(): array{
		return [
			ItemItem::get(ItemItem::RAW_SALMON, 0, mt_rand(0, 2)),
			ItemItem::get(ItemItem::RAW_FISH, 0, mt_rand(0, 2))
		];
	}

	public function getXpDropAmount(): int{
		return !$this->isBaby() ? mt_rand(1, 3) : 1;
	}
}
