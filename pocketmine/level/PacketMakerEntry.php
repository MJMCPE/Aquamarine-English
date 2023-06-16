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
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\level;

class PacketMakerEntry{

	public $packet;
	public ?array $targets;
	public ?array $chunks;
	public bool $encodeChunk;
	public int $levelId;

	public function __construct($packet = null, array $targets = null, bool $encodeChunk = false, array $chunks = null, int $levelId = 0){
		$this->packet = $packet;
		$this->targets = $targets;
		$this->encodeChunk = $encodeChunk;
		$this->chunks = $chunks;
		$this->levelId = $levelId;
	}
}
