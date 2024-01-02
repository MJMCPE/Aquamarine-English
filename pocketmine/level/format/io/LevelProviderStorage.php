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
    $tpsCounter = new ThreadTPSCounter;
		while($this->running){
			$start = microtime(true);
			$this->tick();
      if($tickCounter === 5){ //20 tps
        $this->additionalTick();
        $tickCounter = 0;
      }
      $tickCounter++;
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
    $this->provider->close();
	}

  public function tick(): void{
    while(($entry = $this->thread->readMainToThread()) !== null){
      try{
        $entry->execute($this->provider);
        if($entry->hasResult()){
          $this->thread->pushThreadToMain($entry);
        }
      }catch(\Throwable $e){
        $this->thread->getLogger()->logException($e);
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
