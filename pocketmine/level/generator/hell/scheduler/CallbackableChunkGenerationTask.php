<?php

namespace pocketmine\level\generator\hell\scheduler;

use pocketmine\level\Level;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\Generator;
use pocketmine\level\SimpleChunkManager;
use pocketmine\scheduler\AsyncTask;

class CallbackableChunkGenerationTask extends AsyncTask{

  public $state = true;

  private $levelId;
  private $chunk;
  private $structure;
  private $callback;

  public function __construct(Level $level, Chunk $chunk, $structure, callable $callback){
    $this->chunk = $chunk;
    $this->levelId = $level->getId();
    $this->structure = $structure;
    $this->callback = $callback;
  }

  public function onRun(){
    $manager = $this->getFromThreadStore("generation.level{$this->levelId}.manager");
    $generator = $this->getFromThreadStore("generation.level{$this->levelId}.generator");
    if(!($manager instanceof SimpleChunkManager) or !($generator instanceof Generator)){
      $this->state = false;
      return;
    }

    $chunk = Chunk::fastDeserialize($this->chunk);

    $manager->setChunk($chunk->getX(), $chunk->getZ(), $chunk);
    if(!$chunk->isGenerated()){
      $generator->generateChunk($chunk->getX(), $chunk->getZ());
      $chunk = $manager->getChunk($chunk->getX(), $chunk->getZ());
      $chunk->setGenerated();
    }
    //$this->onCompletionClosures = $generator->getClosures();
    $chunk = $manager->getChunk($chunk->getX(), $chunk->getZ());

    $chunk->recalculateHeightMap();
    $chunk->populateSkyLight();
    $chunk->setLightPopulated();

    $this->chunk = $chunk;

    $manager->cleanChunks();

    if($this->state and $this->chunk !== null){
      ($this->callback)($this->structure);
    }
  }
}
