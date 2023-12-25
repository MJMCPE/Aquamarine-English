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
use pocketmine\item\Item;
use pocketmine\inventory\InventoryType;
use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\network\Network;
use pocketmine\Server;
use pocketmine\utils\BinaryStream;

class DecodeBatchEntry extends PacketHandlerEntry{

  public const TOO_MANY_PACKETS = 0;
  public const PAYLOAD_EMPTY = 1;
  public const BATCH_INSIDE_BATCH = 2;
  public const BATCH_DECODE_ERROR = 3;
  public const NOT_ENOUGH_BYTES = 4;

  private array $packets = [];
  private string $buffer;
  private int $sessionId;
  private ?int $error = null;

  public function __construct(string $buffer, int $sessionId){
    $this->buffer = $buffer;
    $this->sessionId = $sessionId;
  }

  public function execute() : void{
    Block::init();
    InventoryType::init();
    Item::init();

    $packet = new BatchPacket;
    $packet->setBuffer($this->buffer, 1);
    $packet->decode();

    $rawLen = strlen($packet->payload);
    if($rawLen === 0){
      $this->error = self::PAYLOAD_EMPTY;
      return;
    }elseif($rawLen < 3){
      $this->error = self::NOT_ENOUGH_BYTES;
      return;
    }

    $str = zlib_decode($packet->payload, 1024 * 1024 * 2); //Max 2MB
		if($str === ""){
			$this->error = self::PAYLOAD_EMPTY;
      return;
		}

		$stream = new BinaryStream($str);
		$count = 0;
    $packets = [];
		while(!$stream->feof()){
			if(++$count >= 150){
				$this->error = self::TOO_MANY_PACKETS;
				return;
			}

			$buf = $stream->getString();
			if(($pk = Network::getPacket(ord($buf[0]))) !== null){
				if(!$pk->canBeBatched()){
					$this->error = self::BATCH_INSIDE_BATCH;
          return;
				}

				if($pk->buffer === "\x21\x04\x00"){
					continue;
				}

				$pk->setBuffer($buf, 1);
				$pk->decode();
        $packets[] = $pk;
			}
		}
    $this->packets = $packets;
  }

  public function onComplition(Server $server): void{
    $interface = Server::getInstance()->getMainInterface();
    $player = $interface->getPlayerBySessionId($this->sessionId);

    if($player === null){
      return;
    }

    if($this->error !== null){
      switch($this->error){
        case self::TOO_MANY_PACKETS:
          $server->getLogger()->notice("Too many packets in a single batch for player " . $player->getName());
          $interface->blockAddress($player->getAddress(), 2);
          return;
        case self::PAYLOAD_EMPTY:
          $server->getLogger()->notice("Decoded BatchPacket payload is empty for player " . $player->getName());
          $interface->blockAddress($player->getAddress(), 5);
          $player->close("", "Internal server error");
          return;
        case self::BATCH_INSIDE_BATCH:
          $server->getLogger()->notice("BatchPacket inside BatchPacket detected for player " . $player->getName());
          $interface->blockAddress($player->getAddress(), 2500);
          $player->close("", "Internal server error");
          return;
        case self::NOT_ENOUGH_BYTES:
          $server->getLogger()->notice("Not enough bytes, expected zlib header for player" . $player->getName());
          $interface->blockAddress($player->getAddress(), 5);
          $player->close("", "Internal server error");
          return;
      }
    }

    try{
      foreach($this->packets as $pk){
        if($server->getNetwork()->isBlockedAddress($player->getAddress())){
          break;
        }

        if($player->gamePacketLimiter->isSpamming()){
          $server->getLogger()->notice("Exceeded rate of game packets for " . $player->getName());
          $interface->blockAddress($player->getAddress(), 4);
          return;
        }

        if(!$pk->feof() and !$pk->mayHaveUnreadBytes()){
          $remains = substr($pk->buffer, $pk->offset);
          $server->getLogger()->debug("Still " . strlen($remains) . " bytes unread in " . $pk->getName() . ": 0x" . bin2hex($remains));
        }
        $player->handleDataPacket($pk);
      }
    }catch(\Throwable $e){
			$server->getLogger()->logException($e);
			$interface->blockAddress($player->getAddress(), 5);
			$player->close("", "Internal server error");
		}
  }
}