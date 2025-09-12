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

namespace pocketmine\network\mcpe;

use pocketmine\thread\PacketHandlerThread;
use pocketmine\thread\ThreadTPSCounter;

class PacketHandler{

	public const int ENTRY_ENCODE_PACKET = 0;
	public const int ENTRY_ENCODE_CHUNK = 1;
	public const int ENTRY_DECODE_PACKET = 2;

	public const int REPLY_ENCODE_PACKET = 3;
	public const int REPLY_ENCODE_CHUNK = 4;
	public const int REPLY_DECODE_PACKET = 5;

	public function __construct(private PacketHandlerThread $thread, private int $networkCompressionLevel){}

	private function tickProcessor(): void{
		$tpsCounter = new ThreadTPSCounter(PacketHandlerThread::PACKET_HANDLER_TPS);
		while($this->thread->running){
			$start = microtime(true);
			
			$this->tick();

			$tpsCounter->updateTPS($start);
			$this->thread->setAverageTPS($tpsCounter->getTPSAverage());

			$time = microtime(true) - $start;
			if($time < PacketHandlerThread::PACKET_HANDLER_TIME_PER_TICK){
				@time_sleep_until(microtime(true) + PacketHandlerThread::PACKET_HANDLER_TIME_PER_TICK - $time);
			}
		}
	}

	public function tick(): void{
		$this->processMainToThreadQueue();
	}

	public function processMainToThreadQueue(): void{
		while(($data = $this->thread->readMainToThread()) !== null){
			try{
				if(is_string($data)){
					$this->processStringNotification(ord($data[0]), substr($data, 1));
					continue;
				}
				$data->bindToAndExecute($this);
			}catch(\Throwable $e){
				$this->thread->getLogger()->logException($e);
			}
		}
	}

	public function processStringNotification(int $id, string $data): void{
		
	}
}