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

use pocketmine\thread\entries\PacketHandlerEntry;
use pmmp\thread\ThreadSafeArray;
use pocketmine\block\Block;
use pocketmine\item\Item;
use pocketmine\inventory\InventoryType;
use pocketmine\network\Network;
use pocketmine\snooze\SleeperNotifier;
use ThreadedLogger;

class PacketHandlerThread extends Thread{

	private const PACKET_HANDLER_TPS = 100;
	private const PACKET_HANDLER_TIME_PER_TICK = 1 / self::PACKET_HANDLER_TPS;

	protected bool $running = true;

	private float $averageTPS = 0;

	protected ThreadSafeArray $externalQueue;
	protected ThreadSafeArray $internalQueue;

	protected ThreadedLogger $logger;

	protected SleeperNotifier $mainThreadNotifier;

	public function __construct(SleeperNotifier $sleeper, ThreadedLogger $logger){
		$this->externalQueue = new ThreadSafeArray;
		$this->internalQueue = new ThreadSafeArray;
		$this->logger = $logger;
		$this->mainThreadNotifier = $sleeper;
	}

	public function onRun(): void{
		gc_enable();
		register_shutdown_function([$this, "shutdownHandler"]);
		ini_set('memory_limit', '2048M');
		Network::registerPackets();
		Block::init();
		InventoryType::init();
		Item::init();
		$this->tickProcessor();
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

	public function pushMainToThread(PacketHandlerEntry $data){
		$this->internalQueue[] = new NonThreadSafeValue($data);
	}

	public function pushThreadToMain(PacketHandlerEntry $data){
		$this->externalQueue[] = new NonThreadSafeValue($data);
		$this->mainThreadNotifier->wakeupSleeper();
	}

	public function readMainToThread(): ?PacketHandlerEntry{
		$data = $this->internalQueue->shift();
		if($data === null){
			return null;
		}
		return $data->deserialize();
	}

	public function readThreadToMain(): ?PacketHandlerEntry{
		$data = $this->externalQueue->shift();
		if($data === null){
			return null;
		}
		return $data->deserialize();
	}

	protected function tickProcessor(){
		@cli_set_process_title(\pocketmine\NAME . " " .\pocketmine\VERSION . " {$this->getThreadName()}");
		$tpsCounter = new ThreadTPSCounter(self::PACKET_HANDLER_TPS);
		while($this->running){
			$start = microtime(true);
			$this->tick();
			$time = microtime(true) - $start;

			$tpsCounter->updateTPS($start);
			$tps = $tpsCounter->getTPSAverage();
			$this->synchronized(function() use ($tps): void{
				$this->averageTPS = $tps;
				$this->notify();
			});

			if($time < self::PACKET_HANDLER_TIME_PER_TICK){
				@time_sleep_until(microtime(true) + self::PACKET_HANDLER_TIME_PER_TICK - $time);
			}
		}
	}

	protected function tick(): void{
		while(($entry = $this->readMainToThread()) !== null){
			try{
				$entry->execute();
				$this->pushThreadToMain($entry);
			}catch(\Throwable $e){
				$this->logger->logException($e);
			}
		}
	}

	public function getTicksPerSecondAverage(): float{
		return $this->averageTPS;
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