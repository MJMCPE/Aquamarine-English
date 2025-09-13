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
 * @link http://www.pocketmine.net/
 *
 *
*/

namespace pocketmine\network\mcpe\protocol;

class GameRulesChangedPacket extends DataPacket{

	public const int NETWORK_ID = ProtocolInfo::GAME_RULES_CHANGED_PACKET;

	public array $gameRules = [];

	public function decode(): void{
		$this->gameRules = $this->getGameRules();
	}

	public function encode(): void{
		$this->reset();
		$this->putGameRules($this->gameRules);
	}

	public function getName(): string{
		return "GameRulesChangedPacket";
	}
}
