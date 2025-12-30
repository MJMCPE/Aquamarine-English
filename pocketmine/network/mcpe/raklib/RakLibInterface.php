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
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\network\mcpe\raklib;

use pocketmine\event\player\PlayerCreationEvent;
use pocketmine\event\Timings;
use pocketmine\network\AdvancedSourceInterface;
use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\Network;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\snooze\SleeperNotifier;
use pocketmine\thread\entries\DecodeBatchEntry;
use pocketmine\utils\BinaryStream;
use raklib\generic\DisconnectReason;
use raklib\protocol\EncapsulatedPacket;
use raklib\protocol\PacketReliability;
use raklib\server\ServerEventListener;
use raklib\server\ipc\RakLibToUserThreadMessageReceiver;
use raklib\server\ipc\UserToRakLibThreadMessageSender;
use raklib\utils\InternetAddress;
use pmmp\thread\ThreadSafeArray;

use function addcslashes;
use function get_class;
use function implode;
use function rtrim;

class RakLibInterface implements ServerEventListener, AdvancedSourceInterface{
	/**
	 * Sometimes this gets changed when the MCPE-layer protocol gets broken to the point where old and new can't
	 * communicate. It's important that we check this to avoid catastrophes.
	 */
	private const MCPE_RAKNET_PROTOCOL_VERSION = 8;
	private const MCPE_RAKNET_PACKET_ID = "\xfe";

	public const INCOMING_PACKET_BATCH_PER_TICK = 2; //usually max 1 per tick, but transactions arrive separately
	public const INCOMING_PACKET_BATCH_BUFFER_TICKS = 100; //enough to account for a 5-second lag spike

	public const INCOMING_GAME_PACKETS_PER_TICK = 5;
	public const INCOMING_GAME_PACKETS_BUFFER_TICKS = 200;

	/** @var Server */
	private Server $server;

	/** @var Network */
	private Network $network;

	/** @var RakLibServer */
	private RakLibServer $rakLib;

	/** @var Player[] */
	private array $players = [];

	/** @var SleeperNotifier */
	private SleeperNotifier $notifier;

	private RakLibToUserThreadMessageReceiver $eventReceiver;
	private UserToRakLibThreadMessageSender $interface;

	public function __construct(Server $server){
		$this->server = $server;
		$this->notifier = new SleeperNotifier();
		$this->server->getTickSleeper()->addNotifier($this->notifier, function() : void{
			Timings::$connection->startTiming();
			try{
				$this->process();
			}finally{
				Timings::$connection->stopTiming();
			}
		});
		$mainToThreadBuffer = new ThreadSafeArray;
		$threadToMainBuffer = new ThreadSafeArray;
		$this->rakLib = new RakLibServer(
			$server->getLogger(),
			$mainToThreadBuffer,
			$threadToMainBuffer,
			new InternetAddress($server->getIp(), $server->getPort(), 4),
			(int) $server->getProperty("network.max-mtu-size", 1492),
			$this->notifier
		);

		$this->eventReceiver = new RakLibToUserThreadMessageReceiver(
			new PthreadsChannelReader($threadToMainBuffer)
		);
		$this->interface = new UserToRakLibThreadMessageSender(
			new PthreadsChannelWriter($mainToThreadBuffer)
		);
	}

	public function start(): void{
		$this->server->getLogger()->debug("Waiting for RakLib to start...");
		$this->rakLib->startAndWait();
		$this->server->getLogger()->debug("RakLib booted successfully");
	}

	public function setNetwork(Network $network): void{
		$this->network = $network;
	}

	public function process(): void{
		while($this->eventReceiver->handle($this));
	}

	public function onClientDisconnect(int $sessionId, int $reason) : void{
		if(isset($this->players[$sessionId])){
			$player = $this->players[$sessionId];
			unset($this->players[$sessionId]);
			$player->close($player->getLeaveMessage(), DisconnectReason::toString($reason));
		}
	}

	public function close(int $sessionId, string $reason = "unknown reason") : void{
		if (isset($this->players[$sessionId])) {
			$this->interface->closeSession($sessionId);
			unset($this->players[$sessionId]);
		}
	}

	public function shutdown(): void{
		$this->server->getTickSleeper()->removeNotifier($this->notifier);
		$this->rakLib->quit();
	}

	public function emergencyShutdown(): void{
		$this->server->getTickSleeper()->removeNotifier($this->notifier);
	}

	public function onClientConnect(int $sessionId, string $address, int $port, int $clientId) : void{
		$ev = new PlayerCreationEvent($this, Player::class, Player::class, $address, $port);
		$this->server->getPluginManager()->callEvent($ev);
		$class = $ev->getPlayerClass();

		$player = new $class($this, $ev->getAddress(), $ev->getPort(), $sessionId);
		$this->players[$sessionId] = $player;
		$this->server->addPlayer($player);
	}

	public function getPlayerBySessionId(int $sessionId): ?Player{
		return $this->players[$sessionId] ?? null;
	}

	public function onPacketReceive(int $sessionId, string $buffer): void{
		if(($player = $this->getPlayerBySessionId($sessionId)) === null){
			return;
		}
		if($buffer === ""){
			return;
		}

		if($this->server->getNetwork()->isBlockedAddress($player->getAddress())){
			return;
		}

		try{
			if($buffer[0] !== self::MCPE_RAKNET_PACKET_ID){
				throw new \UnexpectedValueException("Unexpected non-FE packet");
			}

			Timings::$playerNetworkDecodeTimer->startTiming();
			$cipher = $player->getCipher();
			if($cipher !== null){
				$buffer = substr($buffer, 1);
				$buffer = $cipher->decrypt($buffer);
				$buffer = self::MCPE_RAKNET_PACKET_ID . $buffer;
			}
			Timings::$playerNetworkDecodeTimer->stopTiming();

			if($player->packetBatchLimiter->isSpamming()){
				$this->server->getLogger()->warning("Exceeded rate of batch packets for " . $player->getName() . " (" . $player->getAddress() . ")");
				$this->interface->blockAddress($player->getAddress(), 300);
				return;
			}

			$packet = new BatchPacket;
			$packet->setBuffer($buffer, 1);
			$packet->decode();

			$rawLen = strlen($packet->payload);
			if($rawLen === 0){
				throw new \UnexpectedValueException("Decoded BatchPacket payload is empty for player " . $player->getName());
			}elseif($rawLen < 3){
				throw new \UnexpectedValueException("Not enough bytes, expected zlib header for player " . $player->getName());
			}

			if($rawLen > 524288){ // 512KB
				throw new \UnexpectedValueException("Compressed payload too large for player " . $player->getName());
			}

			$str = @zlib_decode($packet->payload, 1024 * 1024 * 2); //Max 2MB
			if($str === false || $str === ""){
				throw new \UnexpectedValueException("Failed to decompress BatchPacket payload for player " . $player->getName() . " (" . $player->getAddress() . ")");
			}

			if(strlen($str) > 2097152){ // 2MB
				throw new \UnexpectedValueException("Decompressed payload too large for player " . $player->getName());
			}

			$stream = new BinaryStream($str);
			$count = 0;
			$packetDebugInfo = []; // врменный дебаг
			while(!$stream->feof()){
				if(++$count >= 125){

          $packetStats = [];
          foreach($packetDebugInfo as $info){
            $name = $info['name'] ?? 'Unknown';
            if(!isset($packetStats[$name])){
              $packetStats[$name] = 0;
            }
            $packetStats[$name]++;
          }
          
          $statsString = "";
          foreach($packetStats as $name => $count){
            $statsString .= $name . " x" . $count . ", ";
          }
          $statsString = rtrim($statsString, ", ");

          $this->server->getLogger()->warning("═══════════════════════════════════════════════");
          $this->server->getLogger()->warning("PACKET FLOOD DETECTED!");
          $this->server->getLogger()->warning("Player: " . $player->getName() . " (" . $player->getAddress() . ")");
          $this->server->getLogger()->warning("Total packets: " . $count);
          $this->server->getLogger()->warning("Compressed size: " . $rawLen . " bytes");
          $this->server->getLogger()->warning("Decompressed size: " . strlen($str) . " bytes");
          $this->server->getLogger()->warning("Packet types: " . $statsString);
          
          $this->server->getLogger()->warning("First packets in batch:");
          for($i = 0; $i < min(10, count($packetDebugInfo)); $i++){
            $info = $packetDebugInfo[$i];
            $this->server->getLogger()->warning("  #" . ($i+1) . " - " . ($info['name'] ?? 'Unknown') . 
              " (ID: 0x" . dechex($info['id']) . ", Size: " . $info['size'] . " bytes)");
          }
          
          if(count($packetDebugInfo) > 10){
            $this->server->getLogger()->warning("  ... and " . (count($packetDebugInfo) - 10) . " more packets");
          }
          $this->server->getLogger()->warning("═══════════════════════════════════════════════");

					//$this->server->getLogger()->warning("Player " . $player->getName() . " (" . $player->getAddress() . ") exceeded packet limit in batch: " . $count . " packets");
					$this->interface->blockAddress($player->getAddress(), 3012);
					$player->close("", "Internal server error");
					break;
				}

				if($this->server->getNetwork()->isBlockedAddress($player->getAddress())){
					break;
				}

				try{
					$buf = $stream->getString();
					if(strlen($buf) > 1048576){ // 1MB
						throw new \UnexpectedValueException("Single packet too large");
					}
					
					if(strlen($buf) === 0){
						continue;
					}
					
					$pid = ord($buf[0]);

					$debugInfo = [
            'id' => $pid,
            'size' => strlen($buf),
            'name' => 'Unknown'
          ];

					$pk = Network::getPacket($pid);
					
					if($pk !== null){
						if(!$pk->canBeBatched()){
							throw new \UnexpectedValueException("Non-batchable packet in batch for player " . $player->getName());
						}

						if($pk->buffer === "\x21\x04\x00"){
							continue;
						}

						$pk->setBuffer($buf, 1);
						$pk->decode();
						
						if(!$pk->feof() && !$pk->mayHaveUnreadBytes()){
							$remains = substr($pk->buffer, $pk->offset);
							$this->server->getLogger()->debug("Still " . strlen($remains) . " bytes unread in " . $pk->getName() . ": 0x" . bin2hex($remains));
						}
						
						$player->handleDataPacket($pk);
					}

					$packetDebugInfo[] = $debugInfo;
				}catch(\Throwable $e){
					$this->server->getLogger()->logException($e);
					$this->server->getLogger()->warning("Error processing packet in batch for " . $player->getName() . ": " . $e->getMessage());
					$this->interface->blockAddress($player->getAddress(), 42);
					continue;
				}
			}
		}catch(\Throwable $e){
			$this->server->getLogger()->logException($e);
			$this->interface->blockAddress($player->getAddress(), 55);
			$player->close("", "Internal server error");
		}
	}

	public function blockAddress(string $address, int $timeout = 300): void{
		$this->interface->blockAddress($address, $timeout);
	}

	public function unblockAddress(string $address): void{
		$this->interface->unblockAddress($address);
	}

	public function onRawPacketReceive(string $address, int $port, string $payload): void{
		$this->server->handlePacket($this, $address, $port, $payload);
	}

	public function sendRawPacket(string $address, int $port, string $payload): void{
		$this->interface->sendRaw($address, $port, $payload);
	}

	public function addRawPacketFilter(string $regex): void{
		$this->interface->addRawPacketFilter($regex);
	}

	public function onPacketAck(int $sessionId, int $identifierACK): void{

	}

	public function setName(string $name): void{
		$info = $this->server->getQueryInformation();

		$this->interface->setName(implode(";",
			[
				"MCPE",
				rtrim(addcslashes($name, ";"), '\\'),
				ProtocolInfo::CURRENT_PROTOCOL,
				"",
				$info->getPlayerCount(),
				$info->getMaxPlayerCount(),
				$this->rakLib->getServerId(),
				$this->server->getSoftwareName(),
				Server::getGamemodeName($this->server->getGamemode())
			]) . ";"
		);
	}

	public function setPortCheck(bool $value): void{
		$this->interface->setPortCheck($value);
	}

	public function setPacketLimit(int $packetLimit): void{
		$this->interface->setPacketsPerTickLimit($packetLimit);
	}

	public function onBandwidthStatsUpdate(int $bytesSentDiff, int $bytesReceivedDiff): void{
		$this->network->addStatistics($bytesSentDiff, $bytesReceivedDiff);
	}

	public function onPingMeasure(int $sessionId, int $pingMS): void{
		if(isset($this->players[$sessionId])){
			$this->players[$sessionId]->setPing($pingMS);
		}
	}

	public function putPacket(int $sessionId, DataPacket $packet, bool $needACK = false, bool $immediate = true): void{
		if(isset($this->players[$sessionId])){
			$player = $this->players[$sessionId];

			if($packet instanceof BatchPacket){
				$buffer = $packet->buffer;

				Timings::getEncodeDataPacketTimings($packet)->startTiming();
				$cipher = $player->getCipher();
				$rawBuffer = substr($buffer, 1);
				$buffer = self::MCPE_RAKNET_PACKET_ID . ($cipher !== null ? $cipher->encrypt($rawBuffer) : $rawBuffer);
				Timings::getEncodeDataPacketTimings($packet)->stopTiming();

				$pk = new EncapsulatedPacket();
				$pk->buffer = $buffer;
				$pk->reliability = PacketReliability::RELIABLE_ORDERED;
				$pk->orderChannel = 0;

				$this->interface->sendEncapsulated($sessionId, $pk, $immediate);
			}else{
				$this->server->batchPackets([$player], [$packet], true, $immediate);
			}
		}
	}

	private function getPacket(string $buffer): ?BatchPacket{
		$pid = ord($buffer[0]);
		if(($data = Network::getPacket($pid)) === null){
			return null;
		}
		$data->setBuffer($buffer, 1);

		return $data;
	}
}
