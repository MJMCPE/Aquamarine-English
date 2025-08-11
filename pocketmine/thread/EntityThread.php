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

use pocketmine\entity\EntityMoveHandler;
use pocketmine\snooze\SleeperNotifier;
use pmmp\thread\ThreadSafeArray;
use ThreadedLogger;

class EntityThread extends Thread{

	private static array $store = [];

	public bool $running = true;

	public float $averageTPS = 0;

	private SleeperNotifier $notifier;

	private ThreadSafeArray $internalQueue;
	private ThreadSafeArray $externalQueue;

	public function __construct(SleeperNotifier $notifier, ThreadedLogger $logger){
		$this->notifier = $notifier;
		$this->logger = $logger;
		$this->internalQueue = new ThreadSafeArray;
		$this->externalQueue = new ThreadSafeArray;
		@cli_set_process_title(\pocketmine\NAME . " " .\pocketmine\VERSION . " {$this->getThreadName()}");
		$this->start(Thread::INHERIT_CONSTANTS);
	}

	public function getTicksPerSecondAverage(): float{
		return $this->averageTPS;
	}

	public function onRun(): void{
		ini_set('memory_limit', '1024M');
		gc_enable();
		new EntityMoveHandler($this);
	}

	public function pushMainToThread(array $data){
		$this->internalQueue[] = new NonThreadSafeValue($data);
	}

	public function pushThreadToMain(array $data){
		$this->externalQueue[] = new NonThreadSafeValue($data);
		$this->notifier->wakeupSleeper();
	}

	public function readMainToThread(): ?array{
		$data = $this->internalQueue->shift();
		if($data === null){
			return null;
		}
		return $data->deserialize();
	}

	public function readThreadToMain(): ?array{
		$data = $this->externalQueue->shift();
		if($data === null){
			return null;
		}
		return $data->deserialize();
	}

	public function getChunkManager(): SimpleChunkManager{
		return $this->manager;
	}

	public function quit(): void{
		$this->synchronized(function() : void{
			$this->running = false;
			$this->notify();
		});
		parent::quit();
	}

	public function getThreadName(): string{
		return "EntityThread";
	}
}
