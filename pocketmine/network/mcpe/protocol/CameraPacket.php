<?php

/*
 *
 *    _______                                _
 *   |__   __|                              | |
 *      | | ___  ___ ___  ___ _ __ __ _  ___| |_
 *      | |/ _ \/ __/ __|/ _ \  __/ _` |/ __| __|
 *      | |  __/\__ \__ \  __/ | | (_| | (__| |_
 *      |_|\___||___/___/\___|_|  \__,_|\___|\__|
 *
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author Tessetact Team
 * @link http://www.github.com/TesseractTeam/Tesseract
 * 
 *
 */

#include <rules/DataPacket.h>
namespace pocketmine\network\mcpe\protocol;


class CameraPacket extends DataPacket {

	public const int NETWORK_ID = ProtocolInfo::CAMERA_PACKET;

	/** @var int */
	public $cameraUniqueId;
	/** @var int */
	public $playerUniqueId;

	/**
	 *
	 */
	public function decode(): void{
		$this->cameraUniqueId = $this->getEntityId();
		$this->playerUniqueId = $this->getEntityId();
	}

	/**
	 *
	 */
	public function encode(): void{
		$this->reset();
		$this->putEntityId($this->cameraUniqueId);
		$this->putEntityId($this->playerUniqueId);
	}

	/**
	 * @return string Current packet name
	 */
	public function getName(): string{
		return "CameraPacket";
	}

}
