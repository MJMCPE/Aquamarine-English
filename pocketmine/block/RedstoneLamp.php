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

namespace pocketmine\block;

class RedstoneLamp extends RedstoneSource {
	protected $id = self::REDSTONE_LAMP;

	/**
	 * RedstoneLamp constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	/**
	 * @return string
	 */
	public function getName() : string{
		return "Redstone Lamp";
	}

	public function activateInTheread(): void{
		if(!$this->activated){
			$this->activated = true;
			$lamp = new LitRedstoneLamp();
			$lamp->x = $this->x;
			$lamp->y = $this->y;
			$lamp->z = $this->z;
			$this->task->pushThreadToMain($lamp);
		}
	}

	public function deactivateInTheread(): void{
		if($this->activated){
			$this->activated = false;
			$lamp = new RedstoneLamp();
			$lamp->x = $this->x;
			$lamp->y = $this->y;
			$lamp->z = $this->z;
			$this->task->pushThreadToMain($lamp);
		}
	}

	public function getHardness(): float{
		return 0.3;
	}
}
