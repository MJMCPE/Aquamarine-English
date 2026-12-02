<?php

namespace pocketmine\player\handler;

use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\Player;

abstract class PacketHandler
{

	protected $player;

	public function __construct(Player $player)
	{
		$this->player = $player;
	}

	/**
	 * @param DataPacket $packet
	 * @return bool true if handling should be passed further to Player::handleDataPacket
	 */
	public abstract function handle(DataPacket $packet): bool;

}
