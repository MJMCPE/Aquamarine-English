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

class LevelProviderStorage{

  private LevelProvider $provider;
  private LevelProviderThread $thread;

  private bool $running = true;
  private int $shutdownTicks = -1;

  private int $providerGarbageCollectionTicker = 0;

  public function __construct(string $provider, string $path, int $levelId, LevelProviderThread $thread){
    $this->provider = new $provider($path, $levelId);
    $this->thread = $thread;
    $this->tickProcessor();
  }

  private function tickProcessor(): void{
    $tickCounter = 0;
		while($this->running){
			$start = microtime(true);
			$this->tick();
      if($tickCounter === 5){ //20 tps
        $this->additionalTick();
        $tickCounter = 0;
      }
      $tickCounter++;
			$time = microtime(true) - $start;
			if($time < LevelProviderThread::PROVIDER_TIME_PER_TICK){
				@time_sleep_until(microtime(true) + LevelProviderThread::PROVIDER_TIME_PER_TICK - $time);
			}
      if(!$this->thread->running){
        if($this->shutdownTicks === -1){
          $this->shutdownTicks = 50;
        }else{
          $this->shutdownTicks--;
          if($this->shutdownTicks === 0){
            $this->running = false;
          }
        }
      }
		}
    $this->provider->close();
	}

  public function tick(): void{
    while(($entry = $this->thread->readMainToThread()) !== null){
      $entry->execute($this->provider);
      if($entry->hasResult()){
        $this->thread->pushThreadToMain($entry);
      }
		}
  }

  public function additionalTick(): void{
    if(++$this->providerGarbageCollectionTicker >= 6000){
      $this->provider->doGarbageCollection();
      $this->providerGarbageCollectionTicker = 0;
    }
  }
}
