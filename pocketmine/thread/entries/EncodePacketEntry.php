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

use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\Server;

class EncodePacketEntry extends PacketHandlerEntry{

  private DataPacket $packet;
  private array $targets;

  public function __construct(DataPacket $packet, array $targets){
    $this->packet = $packet;
    $this->targets = $targets;
  }

  public function execute(): void{
    $this->packet->encode();
    $this->packet->isEncoded = true;
  }

  public function onComplition(Server $server): void{
    foreach($this->targets as $hash){
      if(($player = $server->getPlayerByHash($hash)) !== null){
        $player->dataPacket($this->packet);
      }
    }
  }
}