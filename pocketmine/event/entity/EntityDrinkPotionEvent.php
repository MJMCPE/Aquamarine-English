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

use pocketmine\entity\Effect;
use pocketmine\entity\Entity;
use pocketmine\event\Cancellable;
use pocketmine\item\Potion;

class EntityDrinkPotionEvent extends EntityEvent implements Cancellable {

	public static $handlerList = null;

	/** @var Potion */
	private Potion $potion;

	/** @var Effect[] */
	private array $effects;

	/**
	 * EntityDrinkPotionEvent constructor.
	 *
	 * @param Entity $entity
	 * @param Potion $potion
	 */
	public function __construct(Entity $entity, Potion $potion)
	{
		$this->entity = $entity;
		$this->potion = $potion;
		$this->effects = $potion->getEffects();
	}

	/**
	 * @return array|Effect[]
	 */
	public function getEffects(): array
	{
		return $this->effects;
	}

	/**
	 * @return Potion
	 */
	public function getPotion(): Potion
	{
		return $this->potion;
	}
}
