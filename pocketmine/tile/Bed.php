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

namespace pocketmine\tile;

use pocketmine\level\Level;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;

class Bed extends Spawnable {

	private int $color = 14; //default to old red

	public function __construct(Level $level, CompoundTag $nbt)
	{
		if(!isset($nbt->color) or !($nbt->color instanceof ByteTag)){
			$nbt->color = new ByteTag("color", $this->color);
		}
		
		$this->color = $nbt->color->getValue();
		parent::__construct($level, $nbt);
	}

	public function getColor(): int
	{
		return $this->color;
	}

	public function saveNBT(): void
	{
		parent::saveNBT();
	  $this->namedtag->color = new ByteTag("color", $this->color);
	}

	public function setColor(int $color): void
	{
		$this->namedtag["color"] = $color & 0x0f;
		$this->onChanged();
	}

	public function getSpawnCompound(): CompoundTag
	{
		return new CompoundTag("", [
			new StringTag("id", Tile::BED),
			new IntTag("x", (int) $this->x),
			new IntTag("y", (int) $this->y),
			new IntTag("z", (int) $this->z),
			new ByteTag("color", $this->getColor()),
		]);
	}
}