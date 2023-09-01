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
use pocketmine\utils\BinaryStream;
use raklib\generic\DisconnectReason;
use raklib\protocol\EncapsulatedPacket;
use raklib\protocol\PacketReliability;
use raklib\server\ServerEventListener;
use raklib\server\ipc\RakLibToUserThreadMessageReceiver;
use raklib\server\ipc\UserToRakLibThreadMessageSender;
use raklib\utils\InternetAddress;
use pmmp\thread\ThreadSafeArray;
use pmmp\thread\Thread as NativeThread;

use function addcslashes;
use function base64_encode;
use function get_class;
use function implode;
use function rtrim;
use function spl_object_id;
use function unserialize;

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

	/** @var RaklibPacketLogger */
	private $packetLogger = null;

	private RakLibToUserThreadMessageReceiver $eventReceiver;
	private UserToRakLibThreadMessageSender $interface;

	public function __construct(Server $server){
		$this->server = $server;
    $this->notifier = new SleeperNotifier();
    $this->server->getTickSleeper()->addNotifier($this->notifier, function() : void{
      Timings::$connection->startTiming();
      try{
        while($this->eventReceiver->handle($this));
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
		if(!$this->rakLib->isRunning()){
			throw new \Exception("RakLib Thread crashed without crash information");
		}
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
			$this->interface->closeSession($sessionId, $reason);
			unset($this->players[$sessionId]);
		}
	}

	public function shutdown(): void{
		$this->server->getTickSleeper()->removeNotifier($this->notifier);
		$this->rakLib->quit();

		if($this->packetLogger !== null){
			$this->packetLogger->shutdown();
		}
	}

	public function emergencyShutdown(): void{
		$this->server->getTickSleeper()->removeNotifier($this->notifier);
		$this->interface->emergencyShutdown();
	}

	public function onClientConnect(int $sessionId, string $address, int $port, int $clientId) : void{
		$ev = new PlayerCreationEvent($this, Player::class, Player::class, $address, $port);
		$this->server->getPluginManager()->callEvent($ev);
		$class = $ev->getPlayerClass();

		$player = new $class($this, $ev->getAddress(), $ev->getPort(), $sessionId);
		$this->players[$sessionId] = $player;
		$this->server->addPlayer($player);
	}

	public function onPacketReceive(int $sessionId, string $buffer): void{
		if(!isset($this->players[$sessionId])){
			return;
		}
		if($buffer === ""){
			return;
		}

		try{
			if($buffer[0] !== self::MCPE_RAKNET_PACKET_ID){
				throw new \UnexpectedValueException("Unexpected non-FE packet");
			}

			$player = $this->players[$sessionId];
			$cipher = $player->getCipher();
			if($cipher !== null){
				$buffer = substr($buffer, 1);
				$buffer = $cipher->decrypt($buffer);
				$buffer = self::MCPE_RAKNET_PACKET_ID . $buffer;
			}

			$pk = $this->getPacket($buffer);
			$pk->decode();
			$this->handleBatchPacket($pk, $player);
		}catch(\Throwable $e){
			$this->server->getLogger()->logException($e);
			$this->interface->blockAddress($this->players[$sessionId]->getAddress(), 5);
		}
	}

	public function handleBatchPacket(BatchPacket $packet, Player $player){
		$player->packetBatchLimiter->decrement();

		$rawLen = strlen($packet->payload);
		if($rawLen === 0){
			throw new \InvalidArgumentException("BatchPacket payload is empty or packet decode error");
		}elseif($rawLen < 3){
			throw new \InvalidArgumentException("Not enough bytes, expected zlib header");
		}

		$str = zlib_decode($packet->payload, 1024 * 1024 * 2); //Max 2MB
		if($str === ""){
			throw new \InvalidStateException("Decoded BatchPacket payload is empty");
		}

		$stream = new BinaryStream($str);
		$count = 0;
		while(!$stream->feof()){
			$player->gamePacketLimiter->decrement();

			if($this->network->isBlockedAddress($player->getAddress())){
				break;
			}

			if(++$count >= 150){
				$this->server->getLogger()->notice("Too many packets in a single batch for player " . $player->getName());
				break;
			}

			$buf = $stream->getString();
			if(($pk = $this->network->getPacket(ord($buf[0]))) !== null){
				if(!$pk->canBeBatched()){
					throw new \UnexpectedValueException("Received invalid " . get_class($pk) . " inside BatchPacket");
				}

				if($pk->buffer === "\x21\x04\x00"){
					return;
				}

				$pk->setBuffer($buf, 1);
				$pk->decode();
				if(!$pk->feof() and !$pk->mayHaveUnreadBytes()){
					$remains = substr($pk->buffer, $pk->offset);
					$this->server->getLogger()->debug("Still " . strlen($remains) . " bytes unread in " . $pk->getName() . ": 0x" . bin2hex($remains));
				}
				$player->handleDataPacket($pk);
			}
		}
	}

	public function handleEncapsulated(string $identifier, EncapsulatedPacket $packet, int $flags) : void{
		if(isset($this->players[$identifier])){
			//get this now for blocking in case the player was closed before the exception was raised
			$player = $this->players[$identifier];
			$address = $player->getAddress();
			try{
				$player->packetBatchLimiter->decrement();

				if($packet->buffer !== ""){
					$cipher = $player->getCipher();
					if($cipher !== null){
						$packet->buffer = substr($packet->buffer, 1);
						$packet->buffer = $cipher->decrypt($packet->buffer);
						$packet->buffer = self::MCPE_RAKNET_PACKET_ID . $packet->buffer;
					}

			    $pk = $this->getPacket($packet->buffer);
					if($this->packetLogger !== null){
						$this->packetLogger->putPacket($address, $packet->buffer);
					}

					$pk->decode();
					$rawLen = strlen($pk->payload);
			 		if($rawLen === 0){
			 			throw new \InvalidArgumentException("BatchPacket payload is empty or packet decode error");
			 		}elseif($rawLen < 3){
			 			throw new \InvalidArgumentException("Not enough bytes, expected zlib header");
			 		}

			 		$str = zlib_decode($pk->payload, 1024 * 1024 * 2); //Max 2MB
			    if($str === ""){
			 			throw new \InvalidStateException("Decoded BatchPacket payload is empty");
			 		}

			 		$stream = new BinaryStream($str);
			 		$count = 0;
			 		while(!$stream->feof()){
						$player->gamePacketLimiter->decrement();

			 			if($this->network->isBlockedAddress($address)){
			 				break;
			 			}
			 			if(++$count >= 100){
			 				throw new \UnexpectedValueException("Too many packets in a single batch");
			 			}

			 			$buf = $stream->getString();
			 			if(($pk = $this->network->getPacket(ord($buf[0]))) !== null){
			 				if(!$pk->canBeBatched()){
			 					throw new \UnexpectedValueException("Received invalid " . get_class($pk) . " inside BatchPacket");
			 				}

							if($pk->buffer === "\x21\x04\x00"){
								return;
							}

			 				$pk->setBuffer($buf, 1);
			 				$pk->decode();
			 				if(!$pk->feof() and !$pk->mayHaveUnreadBytes()){
			 					$remains = substr($pk->buffer, $pk->offset);
			 					$this->server->getLogger()->debug("Still " . strlen($remains) . " bytes unread in " . $pk->getName() . ": 0x" . bin2hex($remains));
			 				}
			 				$player->handleDataPacket($pk);
			 			}
			 		}
				}
			}catch(\Throwable $e){
				$logger = $this->server->getLogger();
				$logger->debug("Packet " . (isset($pk) ? get_class($pk) : "unknown") . ": " . base64_encode($packet->buffer));
				$logger->logException($e);
				if($e instanceof PacketLimitExeption){
					$player->close("", $e->getMessage());
				}else{
					$player->close($player->getLeaveMessage(), "Internal server error");
				}
				$this->interface->blockAddress($address, 5);
			}
		}
	}

	public function blockAddress(string $address, int $timeout = 300): void{
		$this->interface->blockAddress($address, $timeout);
	}

	public function unblockAddress(string $address): void{
		$this->interface->unblockAddress($address);
	}

	public function onRawPacketReceive(string $address, int $port, string $payload): void{
		$this->server->handlePacket($address, $port, $payload);
	}

	public function sendRawPacket(string $address, int $port, string $payload): void{
		$this->interface->sendRaw($address, $port, $payload);
	}

	public function addRawPacketFilter(string $regex): void{
		$this->interface->addRawPacketFilter($regex);
	}

	public function onPacketAck(int $sessionId, int $identifierACK): void{

	}

	public function unlimitAddress(string $address): void{
		$this->interface->unlimitAddress($address);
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
	    	$cipher = $player->getCipher();
	    	$rawBuffer = substr($buffer, 1);
	    	$buffer = self::MCPE_RAKNET_PACKET_ID . ($cipher !== null ? $cipher->encrypt($rawBuffer) : $rawBuffer);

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

	private function getPacket($buffer){
		$pid = ord($buffer[0]);
		if(($data = $this->network->getPacket($pid)) === null){
			return null;
		}
		$data->setBuffer($buffer, 1);

		return $data;
	}

	public function updatePing(string $identifier, int $pingMS) : void{
		if(isset($this->players[$identifier])){
			$player = $this->players[$identifier];
			$player->setPing($pingMS);
		}
	}
}
