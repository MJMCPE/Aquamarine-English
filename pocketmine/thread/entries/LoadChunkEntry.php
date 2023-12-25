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

namespace pocketmine\thread\entries;

use pocketmine\event\level\ChunkLoadEvent;
use pocketmine\event\Timings;
use pocketmine\level\format\io\exception\CorruptedChunkException;
use pocketmine\level\format\io\exception\UnsupportedChunkFormatException;
use pocketmine\level\format\io\LevelProvider;
use pocketmine\level\Level;
use pocketmine\Server;
use pocketmine\thread\LevelProviderThread;

class LoadChunkEntry extends LevelProviderEntry{

  private array $entries = [];
  private array $loadedChunks = [];

  public function __construct(array $entries){
    $this->entries = $entries;
  }

  public function execute(LevelProvider $provider): void{
    foreach($this->entries as $index => $entry){
      try{
        $this->loadedChunks[$index] = $provider->loadChunk($entry->x, $entry->z, $entry->create);
      }catch(CorruptedChunkException | UnsupportedChunkFormatException $e){
				LevelProviderThread::getInstance()->getLogger()->critical("Failed to load chunk x=$entry->x z=$entry->z: " . $e->getMessage());
			}
    }
  }

  public function hasResult(): bool{
    return true;
  }

  public function onComplition(Level $level): void{
    if($level->isClosed()){
      return;
    }

    Timings::$processChunkLoadResult->startTiming();

    foreach($this->loadedChunks as $index => $chunk){
      $level->getChunkStorage()->onChunkLoadFromProvider($chunk, $index);
    }

		Timings::$processChunkLoadResult->stopTiming();
  }
}