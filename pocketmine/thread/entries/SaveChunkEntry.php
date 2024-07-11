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

use pocketmine\level\format\Chunk;
use pocketmine\level\format\io\LevelProvider;
use pocketmine\level\Level;

class SaveChunkEntry extends LevelProviderEntry{

  private array $chunks = [];

  public function __construct(Chunk|array $chunks){
    if(!is_array($chunks)){
      $chunks = [$chunks];
    }
    foreach($chunks as $chunk){
      $this->chunks[] = new SaveChunkSubEntry($chunk);
    }
  }

  public function execute(LevelProvider $provider): void{
    foreach($this->chunks as $entry){
      $chunk = new Chunk($entry->x, $entry->z, $entry->subChunks, $entry->entities, $entry->tiles, $entry->biomeIdArray, $entry->heightMapArray);
      $chunk->setGenerated(true);
      $chunk->setPopulated($entry->isGenerated);
      $chunk->setLightPopulated($entry->isLightPopulated);
      $chunk->nbtSaved = true;
      $provider->saveChunk($chunk);
    }
  }

  public function hasResult(): bool{
    return false;
  }

  public function onComplition(Level $level): void{}
}