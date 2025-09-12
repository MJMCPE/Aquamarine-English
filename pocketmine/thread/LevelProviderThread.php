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

declare(strict_types=1);

namespace pocketmine\thread;

use pmmp\thread\ThreadSafeArray;
use pocketmine\block\Block;
use pocketmine\level\format\io\LevelProviderThreadHandler;
use pocketmine\network\Network;
use pocketmine\Server;
use pocketmine\utils\MainLogger;

class LevelProviderThread extends Thread{

	public const int LEVEL_PROVIDER_TPS = 20;
	public const float PROVIDER_TIME_PER_TICK = 1 / self::LEVEL_PROVIDER_TPS;

	private ThreadSafeArray $externalQueue;
	private ThreadSafeArray $internalQueue;

	public bool $running = true;

	private float $averageTPS = 0;

	private int $maxBatchSize;
	private int $networkCompressionLevel;

	public function __construct(private MainLogger $logger){
		$this->externalQueue = new ThreadSafeArray;
		$this->internalQueue = new ThreadSafeArray;

		$this->maxBatchSize = Network::$BATCH_THRESHOLD;
		$this->networkCompressionLevel = Server::getInstance()->networkCompressionLevel;
	}

	public function onRun(): void{
		gc_enable();
		ini_set("display_errors", '1');
		ini_set("display_startup_errors", '1');
		register_shutdown_function([$this, "shutdownHandler"]);
		
		Block::init();
		$this->logger->registerStatic();
		new LevelProviderThreadHandler($this, $this->maxBatchSize, $this->networkCompressionLevel);
	}

	public function setAverageTPS(float $averageTPS): void{
		$this->averageTPS = $averageTPS;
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

	public function getLogger(): MainLogger{
		return $this->logger;
	}

	public function pushMainToThread(string|ThreadSafeClosure $closure): void{
		$this->internalQueue[] = $closure;
	}

	public function pushThreadToMain(string|ThreadSafeClosure $closure): void{
		$this->externalQueue[] = $closure;
	}

	public function readMainToThread(): string|ThreadSafeClosure|null{
		return $this->internalQueue->shift();
	}

	public function readThreadToMain(): string|ThreadSafeClosure|null{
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