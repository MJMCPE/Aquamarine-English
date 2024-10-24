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

use pocketmine\block\Block;
use pocketmine\block\BlockIds;
use pocketmine\level\format\Chunk;
use pocketmine\level\format\EmptySubChunk;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\{BatchPacket, FullChunkDataPacket};
use pocketmine\network\Network;
use pocketmine\Server;
use stdClass;

class EncodeChunkEntry extends PacketHandlerEntry{

  const REPLACE_WITH = [
    BlockIds::GOLD_ORE, BlockIds::GOLD_BLOCK,
    BlockIds::IRON_ORE, BlockIds::IRON_BLOCK,
    BlockIds::LAPIS_ORE, BlockIds::LAPIS_BLOCK,
    BlockIds::DIAMOND_ORE, BlockIds::DIAMOND_BLOCK,
    BlockIds::REDSTONE_ORE, BlockIds::REDSTONE_BLOCK,
    BlockIds::EMERALD_ORE, BlockIds::EMERALD_BLOCK,
  ];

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
    foreach($this->chunks as $data){
      $batch = new BatchPacket();

      $chunk = Chunk::fastDeserialize($data->chunk);

      if($data->obfuscate){
        self::obfuscateChunk($chunk);
      }

      $pk = new FullChunkDataPacket();
      $pk->chunkX = $chunk->getX();
      $pk->chunkZ = $chunk->getZ();
      $pk->data = $chunk->networkSerialize($data->tiles);

      $batch->addPacket($pk);
      if($this->maxBatchSize >= 0 and strlen($batch->payload) >= $this->maxBatchSize){
        $batch->setCompressionLevel($this->networkCompressionLevel);
      }else{
        $batch->setCompressionLevel(0); //Do not compress packets under the threshold
      }
      $batch->encode();

      $result = new stdClass();
      $result->x = $chunk->getX();
      $result->z = $chunk->getZ();
      $result->buffer = $batch->buffer;
      $processed[] = $result;
    }
    $this->chunks = $processed;
  }

  public static function obfuscateChunk(Chunk $chunk): void{
    for($yy = 0; $yy <= 8; $yy++){
      $subchunk = $chunk->getSubChunk($yy);
      for($x = 1; $x < 15; $x++){
        for($z = 1; $z < 15; $z++){
          for($y = 1; $y < 15; $y++){
            if($subchunk->getBlockId($x, $y, $z) !== 1){
              continue;
            }

            $vector = new Vector3($chunk->getX() * 16 + $x, $yy * 16 + $y, $chunk->getZ() * 16 + $z);

            foreach([Vector3::SIDE_DOWN, Vector3::SIDE_UP, Vector3::SIDE_NORTH, Vector3::SIDE_SOUTH, Vector3::SIDE_WEST, Vector3::SIDE_EAST] as $side){
              $side = $vector->getSide($side);
              $blockId = $chunk->getBlockId($side->x & 0x0f, $side->y, $side->z & 0x0f);
              if($blockId !== Block::STONE){
                continue 2;
              }
            }

            $subchunk->setBlockId($x, $y, $z, self::REPLACE_WITH[array_rand(self::REPLACE_WITH)]);
          }
        }
      }
    }
  }

  public function onComplition(Server $server): void{
    $level = $server->getLevel($this->levelId);
    if($level instanceof Level){
      foreach($this->chunks as $chunk){
        $batch = new BatchPacket($chunk->buffer);
        $batch->isEncoded = true;
        $level->chunkRequestCallback($chunk->x, $chunk->z, $batch);
      }
    }
  }
}