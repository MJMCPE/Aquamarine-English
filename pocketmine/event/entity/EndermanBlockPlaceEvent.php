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
 * Called when an Enderman places block
 */
class EndermanBlockPlaceEvent extends EntityEvent implements Cancellable {
	public static $handlerList = null;
	
	/** @var Block */
	protected Block $block;

	/** @var Block */
	protected Block $blockAgainst;
	
	/** @var Item|null */
	protected Item|null $item;

	/**
	 * @param Enderman $enderman
	 * @param Block $block
	 * @param Block $blockAgainst
	 * @param Item|null $item
	 */
	public function __construct(Enderman $enderman, Block $block, Block $blockAgainst, Item $item = null)
	{
		$this->entity = $enderman;
    $this->block = $block;
		$this->blockAgainst = $blockAgainst;
		$this->item = $item;
	}

	/**
	 * @return Block
	 */
	public function getBlock(): Block
	{
		return $this->block;
	}

	/**
	 * @return Block
	 */
	public function getBlockAgainst(): Block
	{
		return $this->blockAgainst;
	}

	/**
	 * @return Item|null
	 */
	public function getItem(): ?Item
	{
		return $this->item;
	}
}