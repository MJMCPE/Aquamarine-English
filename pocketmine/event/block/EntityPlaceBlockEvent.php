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

namespace pocketmine\event\block;

use pocketmine\block\Block;
use pocketmine\event\Cancellable;
use pocketmine\entity\Entity;
use pocketmine\item\Item;

/**
 * Called when an entity (e.g. Enderman) places a block
 */
class EntityPlaceBlockEvent extends BlockEvent implements Cancellable {
	public static $handlerList = null;
	
	/** @var Entity */
	protected Entity $entity;
	
	/** @var Block */
	protected Block $blockAgainst;
	
	/** @var Item|null */
	protected Item|null $item;

	/**
	 * @param Entity $entity
	 * @param Block $block
	 * @param Block $blockAgainst
	 * @param Item|null $item
	 */
	public function __construct(Entity $entity, Block $block, Block $blockAgainst, Item $item = null)
	{
		parent::__construct($block);
		$this->entity = $entity;
		$this->blockAgainst = $blockAgainst;
		$this->item = $item;
	}

	/**
	 * @return Entity
	 */
	public function getEntity(): Entity
	{
		return $this->entity;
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