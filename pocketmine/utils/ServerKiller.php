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

namespace pocketmine\utils;

use pocketmine\thread\Thread;
use function getmypid;
use function time;

class ServerKiller extends Thread{

	public float $time;

	/** @var bool */
	private bool $stopped = false;

	/**
	 * ServerKiller constructor.
	 *
	 * @param int $time
	 */
	public function __construct($time = 15){
		$this->time = $time;
	}

	public function onRun(): void{
		$start = time();
		while(!$this->stopped){
			if(time() - $start >= $this->time){
				echo "\nTook too long to stop, server was killed forcefully!\n";
				@Utils::kill(getmypid());
			}
			sleep(1);
		}
	}

	public function quit() : void{
		$this->synchronized(function() : void{
			$this->stopped = true;
			$this->notify();
		});
		parent::quit();
	}

	/**
	 * @return string
	 */
	public function getThreadName(): string{
		return "Server Killer";
	}
}
