<?php

namespace pocketmine\level\generator\hell\scheduler;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;
use pocketmine\scheduler\AsyncTask;

class ChunkPopulationTask extends AsyncTask{

  private $level;
  private $chunk;
  private $populators;

  public function __construct(ChunkManager $level, Chunk $chunk, array $populators){
    $this->level = $level;
    $this->chunk = $chunk;
    $this->populators = $populators;
  }

  public function onRun(){
    $chunkX = $this->chunk->getX();
    $chunkZ = $this->chunk->getZ();
    $random = new Random(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());
    foreach ($this->populators as $populator){
      $populator->populate($this->level, $chunkX, $chunkZ, $random, $this->chunk);
    }
  }
}
