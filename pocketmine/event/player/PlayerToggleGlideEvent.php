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

namespace pocketmine\event\player;

use pocketmine\event\Cancellable;
use pocketmine\Player;

class PlayerToggleGlideEvent extends PlayerEvent implements Cancellable {

	public static $handlerList = null;
	/** @var bool */
	protected $isGliding;

	/**
	 * PlayerToggleGlideEvent constructor.
	 *
	 * @param Player $player
	 * @param        $isGliding
	 */
	public function __construct(Player $player, $isGliding){
		$this->player = $player;
		$this->isGliding = (bool) $isGliding;
	}

	/**
	 * @return bool
	 */
	public function isGliding(){
		return $this->isGliding;
	}

	/**
	 * @return EventName|string
	 */
	public function getName(): string{
		return "PlayerToggleGlideEvent";
	}

}
