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

use pocketmine\thread\CommonThreadPartsTrait;
use pocketmine\utils\Utils;
use pmmp\thread\Thread;
use function getmypid;
use function time;

class ServerKiller extends Thread{
  use CommonThreadPartsTrait;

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

  public function start(int $options = NativeThread::INHERIT_NONE) : bool{
		if(!$this->isRunning() and !$this->isJoined() and !$this->isTerminated()){
			if($this->getClassLoader() === null){
				$this->setClassLoader();
			}
			return parent::start($options);
		}

		return false;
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

	public function shutdown() : void{
    $this->synchronized(function() : void{
			$this->stopped = true;
			$this->notify();
		});
		$this->join();
	}
}
