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

namespace pocketmine\entity;

use pocketmine\block\Block;
use pocketmine\level\SimpleChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\thread\EntityThread;
use pocketmine\thread\ThreadTPSCounter;

class EntityMoveHandler{

  public const HANDLE_MOVEMENT = 0;
  public const HANDLE_COLLISION = 1;

	private const ENTITY_MOVE_TIME_PER_TICK = 1 / 100;

  private SimpleChunkManager $level;

	public function __construct(
    private EntityThread $thread
  ){
    Block::init();
		$this->level = new SimpleChunkManager(0, 256);
    $this->tickProcessor();
	}

  private function tickProcessor(): void{
    $tpsCounter = new ThreadTPSCounter;
		while($this->thread->running){
			$start = microtime(true);
			$this->tick();
      $tpsCounter->updateTPS($start);
      $tps = $tpsCounter->getTPSAverage();
      $this->thread->synchronized(function() use ($tps): void{
        $this->thread->averageTPS = $tps;
        $this->thread->notify();
      });
			$time = microtime(true) - $start;
			if($time < self::ENTITY_MOVE_TIME_PER_TICK){
				@time_sleep_until(microtime(true) + self::ENTITY_MOVE_TIME_PER_TICK - $time);
			}
		}
	}

  private function tick(): void{
    while(($data = $this->thread->readMainToThread()) !== null){
      $id = $data["requestID"];
      unset($data["requestID"]);
      $result = match($id){
        self::HANDLE_MOVEMENT => $this->handleMovement($data),
        self::HANDLE_COLLISION => $this->handleCollision($data)
      };
      $result["responceID"] = $id;
      $this->thread->pushThreadToMain($result);
    }
    $this->level->cleanChunks();
  }

  public function handleCollision(array $parameters): array{
    $entityList = $parameters["entityList"];
    unset($parameters["entityList"]);
    $result = [];
    $processed = 0;
    foreach($entityList as $levelId => $entities){
      foreach($parameters[$levelId] as $entry){
        foreach($entities as $entity){
          $processed++;
          if($processed > 500){
            return $result;
          }
          if($entity["bb"]->intersectsWith($entry["bb"]) and !$entity["bb"]->equals($entry["bb"])){
            $result[] = [
              "eid" => $entry["eid"],
              "collidesWith" => $entity["eid"],
              "levelId" => $levelId,
              "power" => $entry["power"]
            ];
            break;
          }
        }
      }
    }
    return $result;
  }

  public function handleMovement(array $parameters): array{
    $result = [];
    foreach($parameters as $entry){
      $entry["ySize"] *= Entity::STEP_CLIP_MULTIPLIER;
      $axisalignedbb = clone $entry["boundingBox"];

      $chunk = Chunk::fastDeserialize($entry["chunk"]);
      $this->level->setChunk($chunk->getX(), $chunk->getZ(), $chunk);

      $list = $this->level->getCollisionCubes($entry["boundingBox"]->addCoord($entry["dx"], $entry["dy"], $entry["dz"]));

      foreach($list as $bb){
				$entry["dy"] = $bb->calculateYOffset($entry["boundingBox"], $entry["dy"]);
			}
			$entry["boundingBox"]->offset(0, $entry["dy"], 0);
			$fallingFlag = ($entry["onGround"] or ($entry["dy"] != $entry["movY"] and $entry["movY"] < 0));
			foreach($list as $bb){
				$entry["dx"] = $bb->calculateXOffset($entry["boundingBox"], $entry["dx"]);
			}
			$entry["boundingBox"]->offset($entry["dx"], 0, 0);
			foreach($list as $bb){
				$entry["dz"] = $bb->calculateZOffset($entry["boundingBox"], $entry["dz"]);
			}
      $entry["boundingBox"]->offset(0, 0, $entry["dz"]);

      if($entry["stepHeight"] > 0 and $fallingFlag and ($entry["movX"] != $entry["dx"] or $entry["movZ"] != $entry["dz"])){
        $cx = $entry["dx"];
        $cy = $entry["dy"];
        $cz = $entry["dz"];
        $entry["dx"] = $entry["movX"];
        $entry["dy"] = $entry["stepHeight"];
        $entry["dz"] = $entry["movZ"];
        $axisalignedbb1 = clone $entry["boundingBox"];
        $entry["boundingBox"]->setBB($axisalignedbb);
        $list = $this->level->getCollisionCubes($entry["boundingBox"]->addCoord($entry["dx"], $entry["dy"], $entry["dz"]), false);
        foreach($list as $bb){
          $entry["dy"] = $bb->calculateYOffset($entry["boundingBox"], $entry["dy"]);
        }
        $entry["boundingBox"]->offset(0, $entry["dy"], 0);
        foreach($list as $bb){
          $entry["dx"] = $bb->calculateXOffset($entry["boundingBox"], $entry["dx"]);
        }
        $entry["boundingBox"]->offset($entry["dx"], 0, 0);
        foreach($list as $bb){
          $entry["dz"] = $bb->calculateZOffset($entry["boundingBox"], $entry["dz"]);
        }
        $entry["boundingBox"]->offset(0, 0, $entry["dz"]);
        $reverseDY = -$entry["dy"];
        foreach($list as $bb){
          $reverseDY = $bb->calculateYOffset($entry["boundingBox"], $reverseDY);
        }
        $entry["dy"] += $reverseDY;
        $entry["boundingBox"]->offset(0, $reverseDY, 0);
        if(($cx ** 2 + $cz ** 2) >= ($entry["dx"] ** 2 + $entry["dz"] ** 2)){
          $entry["dx"] = $cx;
          $entry["dy"] = $cy;
          $entry["dz"] = $cz;
          $entry["boundingBox"]->setBB($axisalignedbb1);
        }else{
          $entry["ySize"] += $entry["dy"];
        }
      }
      $result[] = $entry;
    }
    return $result;
  }
}
