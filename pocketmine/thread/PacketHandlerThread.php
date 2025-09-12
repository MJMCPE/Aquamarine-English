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

namespace pocketmine\thread;

use pocketmine\network\mcpe\PacketHandler;
use pmmp\thread\ThreadSafeArray;
use pocketmine\block\Block;
use pocketmine\item\Item;
use pocketmine\inventory\InventoryType;
use pocketmine\network\Network;
use pocketmine\Server;
use ThreadedLogger;

class PacketHandlerThread extends Thread{

	private const int PACKET_HANDLER_TPS = 100;
	private const float PACKET_HANDLER_TIME_PER_TICK = 1 / self::PACKET_HANDLER_TPS;

	public bool $running = true;

	private float $averageTPS = 0;

	private ThreadSafeArray $externalQueue;
	private ThreadSafeArray $internalQueue;

	private int $maxBatchSize;
	private int $networkCompressionLevel;

	public function __construct(private ThreadedLogger $logger){
		$this->externalQueue = new ThreadSafeArray;
		$this->internalQueue = new ThreadSafeArray;

		$this->networkCompressionLevel = Server::getInstance()->networkCompressionLevel;
	}

	public function onRun(): void{
		gc_enable();
		ini_set("display_errors", '1');
		ini_set("display_startup_errors", '1');
		register_shutdown_function([$this, "shutdownHandler"]);
		ini_set('memory_limit', '2048M');

		Network::registerPackets();
		Block::init();
		InventoryType::init();
		Item::init();

		new PacketHandler($this, $this->networkCompressionLevel);
	}

	public function setAverageTPS(float $averageTPS): void{
		$this->averageTPS = $averageTPS;
	}

	public function getTicksPerSecondAverage(): float{
		return $this->averageTPS;
	}

	public function shutdownHandler(): void{
		if($this->running){
			$error = error_get_last();
			if($error !== null){
				$this->logger->emergency("Fatal error: " . $error["message"] . " in " . $error["file"] . " on line " . $error["line"]);
			}else{
				$this->logger->emergency("PacketHandler shutdown unexpectedly");
			}
		}
	}

	public function getLogger(): ThreadedLogger{
		return $this->logger;
	}

	public function pushMainToThread(string|ThreadSafeClosure $closure): void{
		$this->internalQueue[] = $closure;
	}

	public function pushThreadToMain(string|ThreadSafeClosure $closure): void{
		$this->externalQueue[] = $closure;
	}

	public function readMainToThread(): string|ThreadSafeClosure|null{
		return $this->internalQueue->shift();
	}

	public function readThreadToMain(): string|ThreadSafeClosure|null{
		return $this->externalQueue->shift();
	}

	public function processThreadToMain(): void{

	}

	public function quit(): void{
		$this->synchronized(function() : void{
			$this->running = false;
			$this->notify();
		});
		parent::quit();
	}

	public function getThreadName(): string{
		return "PacketHandler";
	}
}