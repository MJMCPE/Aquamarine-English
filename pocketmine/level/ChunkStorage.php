<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
*/

declare(strict_types=1);

namespace pocketmine\level;

use pocketmine\event\level\ChunkLoadEvent;
use pocketmine\event\level\ChunkPopulateEvent;
use pocketmine\event\level\ChunkUnloadEvent;
use pocketmine\event\Timings;
use pocketmine\level\format\Chunk;
use pocketmine\level\format\EmptySubChunk;
use pocketmine\level\generator\PopulationTask;
use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\Player;
use pocketmine\scheduler\AsyncClosureTask;
use pocketmine\Server;
use pocketmine\thread\entries\EncodeChunkEntry;
use pocketmine\thread\entries\LoadChunkEntry;
use pocketmine\thread\entries\LoadChunkSubEntry;
use pocketmine\thread\NonThreadSafeValue;
use stdClass;

class ChunkStorage{

  private Level $level;
  private array $chunks = [];
  private array $chunkCache = [];
  private array $chunkSendTasks = [];
  private array $chunkSendQueue = [];
  private array $chunkRequestQueue = [];
  private array $chunkLoaders = [];
  private array $playerLoaders = [];
  private array $loaders = [];
  private array $loadQueue = [];
  private array $loadQueueLock = [];
  private array $unloadQueue = [];
  private array $chunkTickList = [];
  private array $chunkPopulationQueue = [];
  private array $chunkPopulationLock = [];
  private array $chunksToPopulate = [];
  private array $loaderCounter = [];
  private int $chunksPerTick;
  private int $chunkTickRadius;
  private bool $clearChunksOnTick;
  private int $chunkPopulatePerTick = 10;

  public function __construct(Level $level){
    $this->level = $level;
    $this->chunksPerTick = (int) $this->level->getServer()->getProperty("chunk-ticking.per-tick", 40);
    $this->chunkTickRadius = min($this->level->getServer()->getViewDistance(), max(1, (int) $this->level->getServer()->getProperty("chunk-ticking.tick-radius", 4)));
    $this->chunkPopulatePerTick = (int) $this->level->getServer()->getProperty("chunk-generation.population-queue-size", 2);
    $this->clearChunksOnTick = (bool) $this->level->getServer()->getProperty("chunk-ticking.clear-tick-list", true);
  }

  public function doTick(int $currentTick): void{
    if($currentTick % 5 === 0){
      $this->executeChunkLoadQueue();
      $this->processChunkPopulation();
      $this->processChunkRequest();
      $this->processChunkRequestQueue();
    }

    if($currentTick % 10 === 0){
      $this->unloadChunks();
    }

    $this->level->timings->doTickTiles->startTiming();
    $this->tickChunks();
    $this->level->timings->doTickTiles->stopTiming();
  }

  public function executeChunkLoadQueue(): void{
    /*$queue = [];
    $count = 0;
    foreach($this->loadQueue as $index => $chunk){
      if($count === 10){
        break;
      }
      $queue[$index] = $chunk;
      unset($this->loadQueue[$index]);
      $count++;
    }
    if($count > 0){
      $this->level->getProvider()->pushMainToThread(new LoadChunkEntry($queue));
    }*/
    $this->level->getProvider()->pushMainToThread(new LoadChunkEntry($this->loadQueue));
    $this->loadQueue = [];
  }

  public function processChunkRequestQueue(): void{
    if(count($this->chunkRequestQueue) > 0){
      $entry = new NonThreadSafeValue(new EncodeChunkEntry($this->chunkRequestQueue, $this->level->getId()));
      $this->level->getServer()->getScheduler()->scheduleAsyncTask(new AsyncClosureTask(function() use ($entry): void{
        ini_set("memory_limit", '-1');
        $entry = $entry->deserialize();
        $entry->execute();
        $this->setResult($entry);
      }, function(Server $server): void{
        $this->getResult()->onComplition($server);
      }));
      $this->chunkRequestQueue = [];
    }
  }

  public function chunkRequestCallback(int $x, int $z, BatchPacket $payload): void{
    $this->level->timings->syncChunkSendTimer->startTiming();

    $index = Level::chunkHash($x, $z);
    if(isset($this->chunkSendTasks[$index])){
      unset($this->chunkSendTasks[$index]);

      $this->chunkCache[$index] = $payload;
      $this->sendChunkFromCache($x, $z);
      /*if(!$this->server->getMemoryManager()->canUseChunkCache()){
          unset($this->chunkCache[$index]);
      }*/
    }

    $this->level->timings->syncChunkSendTimer->stopTiming();
  }

  public function registerChunkLoader(ChunkLoader $loader, int $chunkX, int $chunkZ, bool $autoLoad = true): void{
		$loaderId = $loader->getLoaderId();
    $chunkHash = Level::chunkHash($chunkX, $chunkZ);

		if(isset($this->chunkLoaders[$chunkHash][$loaderId])){
			return;
		}

		$this->chunkLoaders[$chunkHash][$loaderId] = $loader;

		if($loader instanceof Player){
			$this->playerLoaders[$chunkHash][$loaderId] = $loader;
		}

		if(!isset($this->loaders[$loaderId])){
			$this->loaderCounter[$loaderId] = 1;
			$this->loaders[$loaderId] = $loader;
		}else{
			++$this->loaderCounter[$loaderId];
		}

		$this->cancelUnloadChunkRequest($chunkX, $chunkZ);

		if($autoLoad){
			$this->loadChunk($chunkX, $chunkZ);
		}
	}

	public function unregisterChunkLoader(ChunkLoader $loader, int $chunkX, int $chunkZ): void{
		if(isset($this->chunkLoaders[$index = Level::chunkHash($chunkX, $chunkZ)][$hash = $loader->getLoaderId()])){
			unset($this->chunkLoaders[$index][$hash]);
			unset($this->playerLoaders[$index][$hash]);
			if(count($this->chunkLoaders[$index]) === 0){
				unset($this->chunkLoaders[$index]);
				unset($this->playerLoaders[$index]);
				$this->unloadChunkRequest($chunkX, $chunkZ);
			}

			if(--$this->loaderCounter[$hash] === 0){
				unset($this->loaderCounter[$hash]);
				unset($this->loaders[$hash]);
			}
		}
	}

  public function loadChunk(int $x, int $z, bool $create = true): void{
    $index = Level::chunkHash($x, $z);

    if(isset($this->chunks[$index])){
      return;
    }

    if(isset($this->loadQueue[$index])){
      return;
    }

    if(isset($this->loadQueueLock[$index])){
      return;
    }

    if(isset($this->chunkPopulationQueue[$index])){
      return;
    }

    if(isset($this->chunkPopulationLock[$index])){
      return;
    }

    for($xx = -1; $xx <= 1; ++$xx){
      for($zz = -1; $zz <= 1; ++$zz){
        if(isset($this->chunkPopulationLock[Level::chunkHash($x + $xx, $z + $zz)])){
          return;
        }
      }
    }

    $this->cancelUnloadChunkRequest($x, $z);
    $this->loadQueueLock[$index] = true;
    $this->loadQueue[$index] = new LoadChunkSubEntry($x, $z, $create);
  }
  

  public function onChunkLoadFromProvider(?Chunk $chunk, int $index): void{
    unset($this->loadQueueLock[$index]);
      
    if($chunk === null){
      return;
    }

    if(!$chunk->isPopulated()){
      $this->populateChunk($chunk);
      return;
    }
    
    $this->onChunkLoad($chunk, $index);
  }

  public function onChunkLoad(Chunk $chunk, int $index, bool $overwrite = false): void{
    if(isset($this->chunks[$index]) and $this->chunks[$index] !== null and !$overwrite){
      throw new \InvalidStateException("Should never happen");
    }

    $this->chunks[$index] = $chunk;
    $this->level->clearChunkBlockCache($index);

    if(!$overwrite){
      $chunk->initChunk($this->level);
    }

    $this->level->getServer()->getPluginManager()->callEvent(new ChunkLoadEvent($this->level, $chunk, false));

    if(!$chunk->isLightPopulated() and $chunk->isPopulated()){
      //$level->getServer()->getScheduler()->scheduleAsyncTask(new LightPopulationTask($level, $chunk));
    }

    if($this->isChunkInUse($chunk->getX(), $chunk->getZ())){
      foreach($this->level->getChunkLoaders($chunk->getX(), $chunk->getZ()) as $loader){
        if($overwrite){
          $loader->onChunkChanged($chunk);
        }else{
          $loader->onChunkLoaded($chunk);
        }
      }
    }else{
      $this->level->getServer()->getLogger()->debug("Newly loaded chunk {$chunk->getX()} {$chunk->getZ()} has no loaders registered, will be unloaded at next available opportunity");
      $this->unloadChunkRequest($chunk->getX(), $chunk->getZ());
    }
  }

  public function unloadChunkRequest(int $x, int $z): void{
    if($this->isChunkInUse($x, $z) or $this->level->isSpawnChunk($x, $z)){
      return;
    }

    $index = Level::chunkHash($x, $z);

    unset($this->loadQueue[$index]);
    unset($this->loadQueueLock[$index]);
    $this->unloadQueue[$index] = microtime(true);
    unset($this->chunkTickList[$index]);
  }

  public function cancelUnloadChunkRequest(int $x, int $z): void{
    unset($this->unloadQueue[Level::chunkHash($x, $z)]);
  }

  public function isChunkLoaded(int $x, int $z): bool{
    return isset($this->chunks[Level::chunkHash($x, $z)]);
  }

  public function unloadChunk(int $x, int $z, bool $safe = true, bool $trySave = true, bool $notify = true): bool{
    if($safe and $this->isChunkInUse($x, $z)){
      return false;
    }

    if(!$this->isChunkLoaded($x, $z)){
      return true;
    }

    $this->level->timings->doChunkUnload->startTiming();

    $index = Level::chunkHash($x, $z);

    $chunk = $this->chunks[$index];

    if($notify){
      $this->level->getServer()->getPluginManager()->callEvent($ev = new ChunkUnloadEvent($this->level, $chunk));
      if($ev->isCancelled()){
        $this->level->timings->doChunkUnload->stopTiming();
        return false;
      }
    }

    if($trySave and $this->level->getAutoSave() and $chunk->isGenerated()){
      if($chunk->hasChanged() or count($chunk->getTiles()) > 0 or count($chunk->getSavableEntities()) > 0){
        $this->level->timings->syncChunkSaveTimer->startTiming();
        try{
          $this->level->getProvider()->saveChunk($chunk);
        }finally{
          $this->level->timings->syncChunkSaveTimer->stopTiming();
        }
      }
    }

    if($notify){
      foreach($this->getChunkLoaders($x, $z) as $loader){
        $loader->onChunkUnloaded($chunk);
      }
    }

    $chunk->onUnload();

    unset($this->chunks[$index]);
    unset($this->chunkTickList[$index]);
    unset($this->chunkCache[$index]);
    unset($this->level->blockCache[$index]);
    unset($this->level->changedBlocks[$index]);
    unset($this->chunkSendQueue[$index]);
    unset($this->chunkSendTasks[$index]);

    $this->level->timings->doChunkUnload->stopTiming();

    return true;
    }

  public function unloadChunks(): void{
    if(count($this->unloadQueue) > 0){
      foreach($this->unloadQueue as $index => $time){
        Level::getXZ($index, $X, $Z);

        //If the chunk can't be unloaded, it stays on the queue
        if ($this->unloadChunk($X, $Z)){
          unset($this->unloadQueue[$index]);
        }
      }
    }
  }

  public function doChunkGarbageCollection(): void{
    $this->level->timings->doChunkGC->startTiming();

    foreach($this->chunks as $index => $chunk){
      if(!isset($this->unloadQueue[$index])){
        Level::getXZ($index, $X, $Z);
        if(!$this->level->isSpawnChunk($X, $Z)){
          $this->unloadChunkRequest($X, $Z);
        }
      }
      $chunk->collectGarbage();
    }

    $this->level->timings->doChunkGC->stopTiming();
  }

  public function setChunk(int $chunkX, int $chunkZ, Chunk $chunk, bool $deleteEntitiesAndTiles = true): void{
    $chunk->setX($chunkX);
    $chunk->setZ($chunkZ);

    $index = Level::chunkHash($chunkX, $chunkZ);
    $oldChunk = $this->getChunk($chunkX, $chunkZ);
    if ($oldChunk !== null and $oldChunk !== $chunk){
      if($deleteEntitiesAndTiles){
        foreach($oldChunk->getEntities() as $player){
          if(!($player instanceof Player)){
            continue;
          }
          $chunk->addEntity($player);
          $oldChunk->removeEntity($player);
          $player->chunk = $chunk;
        }
        $this->unloadChunk($chunkX, $chunkZ, false, false, false);
      }else{
        foreach($oldChunk->getEntities() as $entity){
          $chunk->addEntity($entity);
          $oldChunk->removeEntity($entity);
          $entity->chunk = $chunk;
        }

        foreach($oldChunk->getTiles() as $tile){
          $chunk->addTile($tile);
          $oldChunk->removeTile($tile);
        }
      }
    }

    $this->onChunkLoad($chunk, $index, true);

    unset($this->chunkCache[$index]);
    unset($this->level->changedBlocks[$index]);
    unset($this->chunkSendTasks[$index]);
    $chunk->setChanged();
  }

  public function requestChunk(int $x, int $z, Player $player): void{
    $this->chunkSendQueue[Level::chunkHash($x, $z)][$player->getLoaderId()] = $player;
  }

  private function sendChunkFromCache(int $x, int $z): void{
    $index = Level::chunkHash($x, $z);

    if(isset($this->chunkSendQueue[$index])){
      foreach($this->chunkSendQueue[$index] as $player){
        if($player->isConnected() and isset($player->usedChunks[$index])){
          if(!$player->closed){
            $player->sendChunk($x, $z, $this->chunkCache[$index]);
          }
        }
      }
      unset($this->chunkSendQueue[$index]);
    }
  }

  private function processChunkRequest(): void{
    if(count($this->chunkSendQueue) === 0){
      return;
    }
    
    $this->level->timings->syncChunkSendTimer->startTiming();

    foreach ($this->chunkSendQueue as $index => $players) {
      Level::getXZ($index, $x, $z);

      if(isset($this->chunkSendTasks[$index])){
        continue;
      }
      if(isset($this->chunkCache[$index])){
        $this->sendChunkFromCache($x, $z);
        continue;
      }
      $this->level->timings->syncChunkSendPrepareTimer->startTiming();

      $chunk = $this->chunks[$index] ?? null;
      if($chunk === null){
        continue;
      }
      assert($chunk->getX() === $x and $chunk->getZ() === $z, "Chunk coordinate mismatch: expected $x $z, but chunk has coordinates " . $chunk->getX() . " " . $chunk->getZ() . ", did you forget to clone a chunk before setting?");

      $entry = new stdClass();
      $entry->x = $x;
      $entry->z = $z;
      $entry->data = $chunk->networkSerialize();
      $this->chunkRequestQueue[] = $entry;

      $this->chunkSendTasks[$index] = true;

      $this->level->timings->syncChunkSendPrepareTimer->stopTiming();
    }

    $this->level->timings->syncChunkSendTimer->stopTiming();
  }

  public function generateChunkCallback(int $x, int $z, ?Chunk $chunk): void{
    Timings::$generationCallbackTimer->startTiming();
    if (isset($this->chunkPopulationQueue[$index = Level::chunkHash($x, $z)])) {
      for ($xx = -1; $xx <= 1; ++$xx) {
        for ($zz = -1; $zz <= 1; ++$zz) {
          unset($this->chunkPopulationLock[Level::chunkHash($x + $xx, $z + $zz)]);
        }
      }
      unset($this->chunkPopulationQueue[$index]);
      if($chunk !== null){
				$oldChunk = $this->getChunk($x, $z);
				$this->setChunk($x, $z, $chunk, false);
				if(($oldChunk === null or !$oldChunk->isPopulated()) and $chunk->isPopulated()){
					$this->level->getServer()->getPluginManager()->callEvent(new ChunkPopulateEvent($this->level, $chunk));

					foreach($this->getChunkLoaders($x, $z) as $loader){
						$loader->onChunkPopulated($chunk);
					}
        }
      }
    }elseif(isset($this->chunkPopulationLock[$index])){
      unset($this->chunkPopulationLock[$index]);
      if($chunk !== null){
				$this->setChunk($x, $z, $chunk, false);
			}
		}elseif($chunk !== null){
      $this->setChunk($x, $z, $chunk, false);
    }
    Timings::$generationCallbackTimer->stopTiming();
  }

  public function getChunk(int $x, int $z): ?Chunk{
    return $this->chunks[Level::chunkHash($x, $z)] ?? null;
  }

  public function getChunks(): array{
    return $this->chunks;
  }

  public function clearAllChunkCache(): void{
    $this->chunkCache = [];
  }

  public function clearChunkCache(int $x, int $z): void{
    unset($this->chunkCache[Level::chunkHash($x, $z)]);
  }

  public function clearChunkCacheByIndex(string $index): void{
    unset($this->chunkCache[$index]);
  }

  public function isChunkInUse(int $x, int $z): bool{
		return isset($this->chunkLoaders[$index = Level::chunkHash($x, $z)]) and count($this->chunkLoaders[$index]) > 0;
	}

  public function getChunkLoaders(int $chunkX, int $chunkZ) : array{
    return $this->chunkLoaders[Level::chunkHash($chunkX, $chunkZ)] ?? [];
  }

  public function getChunkPlayers(int $chunkX, int $chunkZ) : array{
    return $this->playerLoaders[Level::chunkHash($chunkX, $chunkZ)] ?? [];
  }

  public function getChunksCountForLoader(ChunkLoader $loader): int{
    return $this->loaderCounter[$loader->getLoaderId()] ?? 0;
  }

  public function getLoaders(): array{
    return $this->loaders;
  }

  public function processChunkPopulation(): void{
    Timings::$populationTimer->startTiming();

    $count = 0;
    foreach($this->chunksToPopulate as $index => $chunk){
      unset($this->chunksToPopulate[$index]);

      $x = $chunk->getX();
      $z = $chunk->getZ();

      for($xx = -1; $xx <= 1; ++$xx){
        for($zz = -1; $zz <= 1; ++$zz){
          if(isset($this->chunkPopulationLock[Level::chunkHash($x + $xx, $z + $zz)])){
            continue;
          }
        }
      }

      if(!$chunk->isPopulated()){
        for($xx = -1; $xx <= 1; ++$xx){
          for($zz = -1; $zz <= 1; ++$zz){
            $this->chunkPopulationLock[Level::chunkHash($x + $xx, $z + $zz)] = true;
          }
        }

        $this->level->getServer()->getScheduler()->scheduleAsyncTask(new PopulationTask($this->level, $chunk));
      }

      if($count++ > $this->chunkPopulatePerTick){
        break;
      }
    }

    Timings::$populationTimer->stopTiming();
  }

  public function populateChunk(Chunk $chunk): void{
    $index = Level::chunkHash($chunk->getX(), $chunk->getZ());
    if(isset($this->chunkPopulationQueue[$index])){
      return;
    }
    $this->chunksToPopulate[$index] = $chunk;
    $this->chunkPopulationQueue[$index] = true;
  }

  public function saveChunks(): void{
    $this->level->timings->syncChunkSaveTimer->startTiming();
    try{
      $toSave = [];
      foreach($this->chunks as $chunk){
        if(($chunk->hasChanged() or count($chunk->getTiles()) > 0 or count($chunk->getSavableEntities()) > 0) and $chunk->isGenerated()){
          $toSave[] = $chunk;
          $chunk->setChanged(false);
        }
      }
      if(count($toSave) > 0){
        $this->level->getProvider()->saveChunk($toSave);
      }
    }finally{
      $this->level->timings->syncChunkSaveTimer->stopTiming();
    }
  }

  private function tickChunks(): void{
    if($this->chunksPerTick <= 0 or count($this->loaders) === 0){
      $this->chunkTickList = [];
      return;
    }

    $chunksPerLoader = min(200, max(1, (int)((($this->chunksPerTick - count($this->loaders)) / count($this->loaders)) + 0.5)));
    $randRange = 3 + $chunksPerLoader / 30;
    $randRange = (int)($randRange > $this->chunkTickRadius ? $this->chunkTickRadius : $randRange);

    foreach ($this->loaders as $loader) {
      $chunkX = (int) floor($loader->getX()) >> 4;
      $chunkZ = (int) floor($loader->getZ()) >> 4;

      $index = Level::chunkHash($chunkX, $chunkZ);
      $existingLoaders = max(0, $this->chunkTickList[$index] ?? 0);
      $this->chunkTickList[$index] = $existingLoaders + 1;
      for ($chunk = 0; $chunk < $chunksPerLoader; ++$chunk) {
        $dx = mt_rand(-$randRange, $randRange);
        $dz = mt_rand(-$randRange, $randRange);
        $hash = Level::chunkHash($dx + $chunkX, $dz + $chunkZ);
        if (!isset($this->chunkTickList[$hash]) and isset($this->chunks[$hash])) {
          $this->chunkTickList[$hash] = -1;
        }
      }
    }

    foreach ($this->chunkTickList as $index => $loaders) {
      Level::getXZ($index, $chunkX, $chunkZ);

      for($cx = -1; $cx <= 1; ++$cx){
        for($cz = -1; $cz <= 1; ++$cz){
          if(!isset($this->chunks[Level::chunkHash($chunkX + $cx, $chunkZ + $cz)])){
            unset($this->chunkTickList[$index]);
            goto skip_to_next; //no "continue 3" thanks!
          }
        }
      }

      if($loaders <= 0){
        unset($this->chunkTickList[$index]);
      }

      $chunk = $this->chunks[$index];

      foreach ($chunk->getSubChunks() as $Y => $subChunk) {
        if(!($subChunk instanceof EmptySubChunk)){
          $k = mt_rand(0, 0xfffffffff); //36 bits
          for($i = 0; $i < 3; ++$i){
            $x = $k & 0x0f;
            $y = ($k >> 4) & 0x0f;
            $z = ($k >> 8) & 0x0f;
            $k >>= 12;

            $blockId = $subChunk->getBlockId($x, $y, $z);
            if (isset($this->level->getRandomTickedBlocks()[$blockId])) {
              $class = $this->level->getRandomTickedBlocks()[$blockId];
              $block = new $class($subChunk->getBlockData($x, $y, $z));
              $block->x = $chunkX * 16 + $x;
              $block->y = ($Y << 4) + $y;
              $block->z = $chunkZ * 16 + $z;
              $block->level = $this->level;
              $block->onUpdate(Level::BLOCK_UPDATE_RANDOM);
            }
          }
        }
      }
      skip_to_next: //dummy label to break out of nested loops
    }

    if ($this->clearChunksOnTick) {
      $this->chunkTickList = [];
    }
  }
}