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

/**
 * Network-related classes
 */

namespace pocketmine\network;

interface AdvancedSourceInterface extends SourceInterface {

	/**
	 * @param string $address
	 * @param int    $timeout Seconds
	 */
	public function blockAddress(string $address, int $timeout = 300): void;

	/**
	 * @param Network $network
	 */
	public function setNetwork(Network $network): void;

	/**
	 * @param string $address
	 * @param int    $port
	 * @param string $payload
	 */
	public function sendRawPacket(string $address, int $port, string $payload): void;

}
