<?php

namespace pocketmine\network\mcpe\protocol;

class TransferPacket extends DataPacket {

	public const int NETWORK_ID = ProtocolInfo::TRANSFER_PACKET;

	public $address;
	public $port = 19132; //default port

	/**
	 *
	 */
	public function decode(): void{

	}

	/**
	 *
	 */
	public function encode(): void{
		$this->reset();
		$this->putString($this->address);
		$this->putLShort($this->port);
	}
}
