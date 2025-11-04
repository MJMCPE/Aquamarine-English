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
 * @author - MaruselPlay, LoRd
 * @link https://vk.ru/maruselplay
 * @link https://vk.ru/MisterLoRdIk
 * @link https://github.com/MaruselPlay
 * @link https://github.com/MisterLoRd054
 *
 */

declare(strict_types=1);

namespace pocketmine\event\block;

use pocketmine\block\Block;
use pocketmine\entity\boss\Wither;
use pocketmine\event\Cancellable;
use pocketmine\item\Item;
use pocketmine\Player;

class WitherBlockBreakEvent extends BlockEvent implements Cancellable {
	public static $handlerList = null;
	protected Wither $wither;
	protected Item $item;
	protected bool $createParticles;

	public function __construct(Wither $wither, Block $block, Item $item, bool $createParticles = true){
		parent::__construct($block);
		$this->wither = $wither;
		$this->item = $item;
		$this->createParticles = $createParticles;
	}

	public function getWither(): Wither{
		return $this->wither;
	}

	public function getItem(): Item{
		return $this->item;
	}

	public function isCreateParticles(): bool{
		return $this->createParticles;
	}

	public function setCreateParticles(bool $createParticles = true): void{
		$this->createParticles = $createParticles;
	}
}
