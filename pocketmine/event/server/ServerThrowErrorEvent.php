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

namespace pocketmine\event\server;

class ServerThrowErrorEvent extends ServerEvent{
	public static $handlerList = null;

	public function __construct(private string $threadName, private string $exceptionMessage){}

	public function getThreadName(): string{
		return $this->threadName;
	}

	public function getFullErrorMessage(): string{
		return "[{$this->threadName}] {$this->exceptionMessage}";
	}
}
