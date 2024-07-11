<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link   http://www.pocketmine.net/
 *
 *
 */

namespace pocketmine\event\player\cheat;

use pocketmine\command\CommandSender;
use pocketmine\event\player\PlayerEvent;
use pocketmine\event\Cancellable;
use pocketmine\Player;
use pocketmine\Server;

class PlayerUseCheat extends PlayerEvent implements Cancellable {

    public static $handlerList = null;
    protected $functionUse;
    protected $cheatName;
    protected $packet;

	/**
	 * PlayerUseCheat.
	 *
	 * @param Player     $player
	 * @param string     $functionUse
	 * @param string     $cheatName
	 * @param array|null $packet
	 */
	public function __construct(Player $player, $functionUse, $cheatName, $packet = null){
		$this->player = $player;
		$this->functionUse = $functionUse;
		$this->cheatName = $cheatName;
		$this->packet = $packet;

	}

	/**
	 * @return string
	 */
	public function getFunction(){
		return $this->functionUse;
	}

	/**
	 * @param $functionUse
	 */
	public function setFunction($functionUse){
		$this->functionUse = $functionUse;
	}

	/**
	 * @param Player $player
	 */
	public function setPlayer(Player $player){
		$this->player = $player;
	}

	/**
	 * @return string
	 */
	public function getCheatName(){
		return $this->cheatName;
	}

	/**
	 * @param $cheatName
	 */
	public function setCheatName($cheatName){
		$this->cheatName = $cheatName;
	}

	/**
	 * @return array|null
	 */
	public function getPacket(){
		return $this->packet;
	}

	/**
	 * @param array $packet
	 */
	public function setPacket(array $packet){
		$this->packet = $packet;
	}

    /**
	 * @return array|null
	 */
	public function getOffset(){
		return $this->packet->offset;
	}

    /**
	 * @return array|null
	 */
	public function getBuffer(){
		return $this->packet->buffer;
	}

}