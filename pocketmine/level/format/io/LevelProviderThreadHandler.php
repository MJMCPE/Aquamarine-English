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

namespace pocketmine\level\format\io;

use pocketmine\level\Level;
use pocketmine\level\format\Chunk;
use pocketmine\thread\LevelProviderThread;
use pocketmine\thread\ThreadTPSCounter;

/**
 * This class is used to manage threaded level providers.
 */
class LevelProviderThreadHandler{

	public const int SIGNAL_LOAD_CHUNK = 0;
	public const int SIGNAL_SAVE_CHUNK = 1;
	public const int DATA_CHUNK = 2;
	public const int DATA_CHUNK_EMPTY = 3;

	/**
	 * @var LevelProvider[]
	 */
	private array $providers;

	private int $providerGarbageCollectionTicker = 0;

	public function __construct(private LevelProviderThread $thread){
		$this->tickProcessor();
	}

	public function getThread(): LevelProviderThread{
		return $this->thread;
	}

	public function loadProviderForLevel(int $levelId, string $provider, string $path): void{
		if(isset($this->providers[$levelId])){
			throw new \RuntimeException("Provider for level with ID $levelId already loaded");
		}
		$this->providers[$levelId] = new $provider($path);
	}

	public function getProvider(int $levelId): LevelProvider{
		if(!isset($this->providers[$levelId])){
			throw new \RuntimeException("Provider for level with ID $levelId not loaded");
		}
		return $this->providers[$levelId];
	}

	public function removeProvider(int $levelId): void{
		if(!isset($this->providers[$levelId])){
			throw new \RuntimeException("Provider for level with ID $levelId not loaded");
		}
		$this->providers[$levelId]->close();
		unset($this->providers[$levelId]);
	}

	private function tickProcessor(): void{
		$tpsCounter = new ThreadTPSCounter(LevelProviderThread::LEVEL_PROVIDER_TPS);
		while($this->thread->running){
			$start = microtime(true);
			
			$this->tick();

			$tpsCounter->updateTPS($start);
			$this->thread->setAverageTPS($tpsCounter->getTPSAverage());

			$time = microtime(true) - $start;
			if($time < LevelProviderThread::PROVIDER_TIME_PER_TICK){
				@time_sleep_until(microtime(true) + LevelProviderThread::PROVIDER_TIME_PER_TICK - $time);
			}
		}
		
		$this->stop();
	}

	public function tick(): void{
		$this->processMainToThreadQueue();
	}

	public function processMainToThreadQueue(): void{
		while(($data = $this->thread->readMainToThread()) !== null){
			try{
				if(is_string($data)){
					$this->processStringNotification( ord($data[0]), substr($data, 1));
					continue;
				}
				$data->bindToAndExecute($this);
			}catch(\Throwable $e){
				$this->thread->getLogger()->logException($e);
			}
		}
	}

	public function processStringNotification(int $id, string $data): void{
		if($id === self::SIGNAL_LOAD_CHUNK){
			$x = $data & 0x1FFFFF;
			$z = ($data >> 21) & 0x1FFFFF;
			$levelId = ($data >> 42) & 0x3FFFFF;
			if ($x & 0x100000) $x -= 0x200000;
			if ($z & 0x100000) $z -= 0x200000;

			$chunk = $this->getProvider($levelId)->loadChunk($x, $z);
			if($chunk !== null){
				//TODO: anti-xray here
				$chunk = $chunk->fastSerialize(true);
				$this->thread->pushThreadToMain(chr(self::DATA_CHUNK) . chr($levelId) . $chunk); //problems if more than 256 levels are loaded
			}else{
				$this->thread->pushThreadToMain(chr(self::DATA_CHUNK_EMPTY) . chr($levelId) . Level::chunkHash($x, $z)); //no chunk
			}
		}elseif($id === self::SIGNAL_SAVE_CHUNK){
			$levelId = ord($data[0]);
			$chunk = Chunk::fastDeserialize(substr($data, 1), true);
			$this->getProvider($levelId)->saveChunk($chunk);
		}
	}

	/**
	 * Only for calling from the inside of the thread
	 */
	public function stop(): void{
		while(($closure = $this->thread->readMainToThread()) !== null){
			try{
				if($closure instanceof ThreadSafeClosure){}
				$closure->execute($this);
			}catch(\Throwable $e){
				$this->thread->getLogger()->logException($e);
			}
		}

		foreach($this->providers as $provider){
			$provider->close();
		}
		$this->providers = [];
	}
}
