<?php

/*
 *
 *  _____            _               _____
 * / ____|          (_)             |  __ \
 *| |  __  ___ _ __  _ ___ _   _ ___| |__) | __ ___
 *| | |_ |/ _ \ '_ \| / __| | | / __|  ___/ '__/ _ \
 *| |__| |  __/ | | | \__ \ |_| \__ \ |   | | | (_) |
 * \_____|\___|_| |_|_|___/\__, |___/_|   |_|  \___/
 *                         __/ |
 *                        |___/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author GenisysPro
 * @link https://github.com/GenisysPro/GenisysPro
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

	public function getHardness(){
		return 0.3;
	}
}
