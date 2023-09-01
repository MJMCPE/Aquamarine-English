<?php

namespace pocketmine\level\generator\hell\populator;

use pocketmine\Server;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;
use pocketmine\level\generator\hell\Nether;
use pocketmine\level\generator\hell\math\BoundingBox;
use pocketmine\level\generator\hell\scheduler\CallbackableChunkGenerationTask;
use pocketmine\level\generator\hell\structure\NetherBridgePieces;
use pocketmine\level\generator\hell\structure\StructurePiece;
use pocketmine\level\generator\hell\structure\StructureStart;
use pocketmine\level\generator\hell\structure\StartPiece;

class PopulatorNetherFortress extends Populator{

  //public Nether $nether;

  //public function __construct(Nether $nether){
    //$this->nether = $nether;
  //}

  public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random, Generator $generator): void{
    $chunk = $level->getChunk($chunkX, $chunkZ);
    $gx = $chunkX >> 4;
    $gz = $chunkZ >> 4;
    $seed = $level->getSeed();
    $random->setSeed($gx ^ $gz << 4 ^ $seed);
    $random->nextInt();
    //if($random->nextBoundedInt(3) == (0x51d8e999 & 3) and $chunkX == ($gx << 4) + 4 + $random->nextBoundedInt(8) && $chunkZ == ($gz << 4) + 4 + $random->nextBoundedInt(8)){
      $random->setSeed($seed);
      $r1 = $random->nextInt();
      $r2 = $random->nextInt();

      $start = new NetherFortressStart($level, $chunkX, $chunkZ);
      $start->generatePieces($level, $chunkX, $chunkZ);

      if($start->isValid()){
        $boundingBox = $start->getBoundingBox();
        for($cx = $boundingBox->x0 >> 4; $cx <= $boundingBox->x1 >> 4; $cx++){
          for($cz = $boundingBox->z0 >> 4; $cz <= $boundingBox->z1 >> 4; $cz++){
            $rand = new Random($cx * $r1 ^ $cz * $r2 ^ $seed);
            $x = $cx << 4;
            $z = $cz << 4;
            $ck = $level->getChunk($cx, $cz);
            if($ck === null){
              $ck = $chunk->getProvider()->getChunk($cx, $cz, true);
            }

            if($ck->isGenerated()){
              $start->postProcess($level, $rand, new BoundingBox($x, $z, $x + 15, $z + 15), $cx, $cz);
            }else{
              $f_cx = $cx;
              $f_cz = $cz;
              $this->level->getProvider()->getGenerator()->addClosure(function($world) use ($chunk, $ck, $start, $level, $rand, $x, $z, $f_cx, $f_cz){
                Server::getInstance()->getScheduler()->scheduleAsyncTask(new CallbackableChunkGenerationTask(
                  $world, $ck, $start,
                  function($structure) use ($level, $rand, $x, $z, $f_cx, $f_cz){
                    $structure->postProcess($level, $rand, new BoundingBox($x, $z, $x + 15, $z + 15), $f_cx, $f_cz);
                  }
                ));
              });
            }
          }
        }
        //NetherFortressPlugin::debug(self::class, $chunkX << 4, $chunkZ << 4);
      }
    //}
  }
}

class NetherFortressStart extends StructureStart{

  public function generatePieces(ChunkManager $level, int $chunkX, int $chunkZ): void{
    $start = new StartPiece($this->random, ($chunkX << 4) + 2, ($chunkZ << 4) + 2);
    $this->pieces[] = $start;
    $start->addChildren($start, $this->pieces, $this->random);

    $pendingChildren = $start->pendingChildren;
    while(!empty($pendingChildren)){
      array_splice($pendingChildren, $this->random->nextBoundedInt(count($pendingChildren)), 1)[0]->addChildren($start, $this->pieces, $this->random);
    }

    $this->calculateBoundingBox();
    $this->moveInsideHeights($this->random, 48, 70);
  }

  public function getType(): string{
    return "Fortress";
  }
}
