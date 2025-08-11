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

namespace pocketmine\thread;

use pmmp\thread\ThreadSafeArray;
use pocketmine\block\Block;
use pocketmine\level\format\io\ThreadedLevelProviderStorage;
use pocketmine\snooze\SleeperNotifier;
use ThreadedLogger;

class LevelProviderThread extends Thread{

	public const int LEVEL_PROVIDER_TPS = 20;
	public const float PROVIDER_TIME_PER_TICK = 1 / self::LEVEL_PROVIDER_TPS;

	private ThreadSafeArray $externalQueue;
	private ThreadSafeArray $internalQueue;

	public bool $running = true;

	public float $averageTPS = 0;

	public function __construct(private SleeperNotifier $mainThreadNotifier, private ThreadedLogger $logger){
		$this->externalQueue = new ThreadSafeArray;
		$this->internalQueue = new ThreadSafeArray;
	}

	public function onRun(): void{
		@cli_set_process_title(\pocketmine\NAME . " " .\pocketmine\VERSION . " {$this->getThreadName()}");
		gc_enable();
		ini_set("display_errors", '1');
		ini_set("display_startup_errors", '1');
		register_shutdown_function([$this, "shutdownHandler"]);
		
		Block::init();
		new ThreadedLevelProviderStorage($this);
	}
	
	public function getTicksPerSecondAverage(): float{
		return $this->averageTPS;
	}

	public function close(): void{
		$this->quit();
	}

	public function shutdownHandler(): void{
		if($this->running){
			$error = error_get_last();
			if($error !== null){
				$this->logger->emergency("Fatal error: " . $error["message"] . " in " . $error["file"] . " on line " . $error["line"]);
			}else{
				$this->logger->emergency("LevelProvider shutdown unexpectedly");
			}
		}
	}

	public function getLogger(): ThreadedLogger{
		return $this->logger;
	}

	public function pushMainToThread(ThreadSafeClosure $closure): void{
		$this->internalQueue[] = $closure;
	}

	public function pushThreadToMain(ThreadSafeClosure $closure): void{
		$this->externalQueue[] = $closure;
		$this->mainThreadNotifier->wakeupSleeper();
	}

	public function readMainToThread(): ?ThreadSafeClosure{
		return $this->internalQueue->shift();
	}

	public function readThreadToMain(): ?ThreadSafeClosure{
		return $this->externalQueue->shift();
	}

	public function quit(): void{
		$this->synchronized(function() : void{
			$this->running = false;
			$this->notify();
		});
		parent::quit();
	}

	public function getThreadName(): string{
		return "ThreadedLevelProvider";
	}
}