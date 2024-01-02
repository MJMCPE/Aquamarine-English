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
use pocketmine\level\format\SubChunk;

class SaveChunkSubEntry{

  public int $x;
  public int $z;
  public bool $isPopulated;
  public bool $isGenerated;
  public bool $isLightPopulated;
  public array $subChunks = [];
  public string $biomeIdArray;
  public array $heightMapArray;
  public array $entities = [];
  public array $tiles = [];

  public function __construct(Chunk $chunk){
    $this->x = $chunk->getX();
    $this->z = $chunk->getZ();
    $this->isPopulated = $chunk->isPopulated();
    $this->isGenerated = $chunk->isGenerated();
    $this->isLightPopulated = $chunk->isLightPopulated();

		foreach($chunk->getSubChunks() as $y => $subChunk){
			if(!($subChunk instanceof SubChunk) or $subChunk->isEmpty()){
				continue;
			}
      $this->subChunks[$y] = $subChunk;
		}

    $this->biomeIdArray = $chunk->getBiomeIdArray();
    $this->heightMapArray = $chunk->getHeightMapArray();

    foreach($chunk->getSavableEntities() as $entity){
      try{
        $entity->saveNBT();
        $this->entities[] = $entity->namedtag;
      }catch(\Throwable $e){

      }
		}

		foreach($chunk->getTiles() as $tile){
      try{
        $tile->saveNBT();
			  $this->tiles[] = $tile->namedtag;
      }catch(\Throwable $e){
        
      }
		}
  }
}