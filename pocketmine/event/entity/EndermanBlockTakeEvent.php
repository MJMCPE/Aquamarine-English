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

namespace pocketmine\event\entity;

use pocketmine\block\Block;
use pocketmine\event\Cancellable;
use pocketmine\entity\neutral\Enderman;
use pocketmine\item\Item;

/**
 * Called when an Enderman take block
 */
class EndermanBlockTakeEvent extends EntityEvent implements Cancellable {
	public static $handlerList = null;

  /** @var Block */
	protected Block $block;
	
	/** @var Item */
	protected Item $item;
	
	/** @var bool */
	protected bool $instaBreak;
	
	/** @var Item[] */
	protected array $drops;

	/**
	 * @param Enderman $enderman
	 * @param Block $block
	 * @param Item $item
	 * @param bool $instaBreak
	 * @param Item[] $drops
	 */
	public function __construct(Enderman $enderman, Block $block, Item $item, bool $instaBreak = false, array $drops = [])
	{
		$this->entity = $enderman;
    $this->block = $block;
		$this->item = $item;
		$this->instaBreak = (bool) $instaBreak;
		$this->drops = $drops;
	}

	/**
	 * @return Block
	 */
	public function getBlock(): Block
	{
		return $this->block;
	}

	public function getItem(): Item
	{
		return $this->item;
	}

	public function isInstaBreak(): bool
	{
		return $this->instaBreak;
	}

	/**
	 * @return Item[]
	 */
	public function getDrops(): array
	{
		return $this->drops;
	}

	/**
	 * @param Item[] $drops
	 */
	public function setDrops(array $drops): void
	{
		$this->drops = $drops;
	}

	public function setInstaBreak(bool $instaBreak): void
	{
		$this->instaBreak = $instaBreak;
	}
}