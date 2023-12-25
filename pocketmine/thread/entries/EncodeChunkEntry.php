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

use pocketmine\level\Level;
use pocketmine\network\mcpe\protocol\{BatchPacket, FullChunkDataPacket};
use pocketmine\network\Network;
use pocketmine\Server;
use stdClass;

class EncodeChunkEntry extends PacketHandlerEntry{

  private array $chunks;
  private int $levelId;
  private int $maxBatchSize;
  private int $networkCompressionLevel;

  public function __construct(array $chunkRequestQueue, int $levelId){
    $this->chunks = $chunkRequestQueue;
    $this->levelId = $levelId;
    $this->maxBatchSize = Network::$BATCH_THRESHOLD;
    $this->networkCompressionLevel = Server::getInstance()->networkCompressionLevel;
  }

  public function execute(): void{
    $processed = [];
    foreach($this->chunks as $chunk){
      $batch = new BatchPacket();

      $pk = new FullChunkDataPacket();
      $pk->chunkX = $chunk->x;
      $pk->chunkZ = $chunk->z;
      $pk->data = $chunk->data;

      $batch->addPacket($pk);
      if($this->maxBatchSize >= 0 and strlen($batch->payload) >= $this->maxBatchSize){
        $batch->setCompressionLevel($this->networkCompressionLevel);
      }else{
        $batch->setCompressionLevel(0); //Do not compress packets under the threshold
      }
      $batch->encode();

      $result = new stdClass();
      $result->x = $chunk->x;
      $result->z = $chunk->z;
      $result->buffer = $batch->buffer;
      $processed[] = $result;
    }
    $this->chunks = $processed;
  }

  public function onComplition(Server $server): void{
    $level = $server->getLevel($this->levelId);
    if($level instanceof Level){
      foreach($this->chunks as $chunk){
        $batch = new BatchPacket($chunk->buffer);
        $batch->isEncoded = true;
        $level->getChunkStorage()->chunkRequestCallback($chunk->x, $chunk->z, $batch);
      }
    }
  }
}