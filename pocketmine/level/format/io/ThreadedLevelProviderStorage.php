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

namespace pocketmine\level\format\io;

use pocketmine\thread\LevelProviderThread;
use pocketmine\thread\ThreadTPSCounter;

/**
 * This class is used to manage threaded level providers.
 */
class ThreadedLevelProviderStorage{

	/**
	 * @var LevelProvider[]
	 */
	private array $providers;

	private int $providerGarbageCollectionTicker = 0;

	public function __construct(private LevelProviderThread $thread){
		$this->tickProcessor();
	}

	public function getThread(): LevelProviderThread{
		return $this->thread;
	}

	public function loadProviderForLevel(int $levelId, string $provider, string $path): void{
		if(isset($this->providers[$levelId])){
			throw new \RuntimeException("Provider for level with ID $levelId already loaded");
		}
		$this->providers[$levelId] = new $provider($path);
	}

	public function getProvider(int $levelId): LevelProvider{
		if(!isset($this->providers[$levelId])){
			throw new \RuntimeException("Provider for level with ID $levelId not loaded");
		}
		return $this->providers[$levelId];
	}

	public function removeProvider(int $levelId): void{
		if(!isset($this->providers[$levelId])){
			throw new \RuntimeException("Provider for level with ID $levelId not loaded");
		}
		$this->providers[$levelId]->close();
		unset($this->providers[$levelId]);
	}

	private function tickProcessor(): void{
		$tpsCounter = new ThreadTPSCounter(LevelProviderThread::LEVEL_PROVIDER_TPS);
		while($this->thread->running){
			$start = microtime(true);
			if(!str_contains(cli_get_process_title(), $this->thread->getThreadName())) {
				cli_set_process_title(\pocketmine\NAME . " " .\pocketmine\VERSION . " {$this->thread->getThreadName()}");
			}
			$this->tick();

			$tpsCounter->updateTPS($start);
			$tps = $tpsCounter->getTPSAverage();
			$this->thread->synchronized(function() use ($tps): void{
				$this->thread->averageTPS = $tps;
				$this->thread->notify();
			});

			$time = microtime(true) - $start;
			if($time < LevelProviderThread::PROVIDER_TIME_PER_TICK){
				@time_sleep_until(microtime(true) + LevelProviderThread::PROVIDER_TIME_PER_TICK - $time);
			}
		}
		
		$this->stop();
	}

	public function tick(): void{
		while(($closure = $this->thread->readMainToThread()) !== null){
			try{
				$closure->execute($this);
			}catch(\Throwable $e){
				$this->thread->getLogger()->logException($e);
			}
		}
	}

	/**
	 * Only for calling from the inside of the thread
	 */
	public function stop(): void{
		while(($closure = $this->thread->readMainToThread()) !== null){
			try{
				$closure->execute($this);
			}catch(\Throwable $e){
				$this->thread->getLogger()->logException($e);
			}
		}

		foreach($this->providers as $provider){
			$provider->close();
		}
		$this->providers = [];
	}
}
